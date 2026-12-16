<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AdminAccountMutations
{
    private const SUPER_ADMIN = 'super-admin';

    public function __construct(private AdminAuditLogger $audit) {}

    public function updateStatus(Request $request, int $userId, string $status): bool
    {
        return $this->mutate($userId, $request->user()->id, function (User $user, AdminRole $superAdmin) use ($request, $status): bool {
            $previous = $user->account_status ?? 'active';
            if ($previous === $status) {
                return false;
            }
            if ($status === 'suspended') {
                $this->guardRemoval($user, $superAdmin, $this->roleIds($user), [], 'Setidaknya satu Super Admin aktif harus dipertahankan.');
            }

            $user->account_status = $status;
            if ($status === 'suspended' || ($previous === 'suspended' && (int) $user->auth_session_generation === 0)) {
                $user->auth_session_generation = (int) $user->auth_session_generation + 1;
                $user->setRememberToken(null);
                $user->tokens()->delete();
            }
            if (! $user->save()) {
                throw new RuntimeException('Account status could not be saved.');
            }
            $this->audit->record($request, 'user.status_changed', 'Status akun pengguna diubah.', $user, ['from' => $previous, 'to' => $user->account_status], requirePersisted: true);

            return true;
        });
    }

    public function updateRoles(Request $request, int $userId, array $requestedIds): bool
    {
        return $this->mutate($userId, $request->user()->id, function (User $user, AdminRole $superAdmin) use ($request, $requestedIds): bool {
            $newIds = array_values(array_unique(array_map('intval', $requestedIds)));
            sort($newIds);
            $currentIds = $this->roleIds($user);
            if ($newIds === $currentIds) {
                return false;
            }
            if (AdminRole::query()->whereKey($newIds)->orderBy('id')->lockForUpdate()->get(['id'])->count() !== count($newIds)) {
                throw ValidationException::withMessages(['role_ids' => 'Role admin yang dipilih sudah tidak tersedia.']);
            }
            $this->guardRemoval($user, $superAdmin, $currentIds, $newIds, 'Role Super Admin terakhir tidak boleh dicabut.');

            // Use the current membership read above, not a repeatable-read snapshot inside sync().
            $roles = $user->adminRoles();
            $roles->detach(array_diff($currentIds, $newIds));
            $pivot = ['assigned_by' => $request->user()->id];
            foreach ($newIds as $roleId) {
                if (in_array($roleId, $currentIds, true)) {
                    $roles->updateExistingPivot($roleId, $pivot);
                } else {
                    $roles->attach($roleId, $pivot);
                }
            }
            $this->audit->record($request, 'user.roles_changed', 'Role admin akun diubah.', $user, ['role_ids' => array_values($requestedIds)]);

            return true;
        });
    }

    public function assignRole(int $userId, int $roleId): bool
    {
        return $this->changeCliRole($userId, $roleId, assign: true);
    }

    public function revokeRole(int $userId, int $roleId): bool
    {
        return $this->changeCliRole($userId, $roleId, assign: false);
    }

    private function changeCliRole(int $userId, int $roleId, bool $assign): bool
    {
        return $this->mutate($userId, null, function (User $user, AdminRole $superAdmin) use ($roleId, $assign): bool {
            $role = AdminRole::query()->lockForUpdate()->findOrFail($roleId);
            $currentIds = $this->roleIds($user);
            if (in_array($roleId, $currentIds, true) === $assign) {
                return false;
            }

            if ($assign) {
                $user->adminRoles()->attach($roleId, ['assigned_by' => null]);
            } else {
                $this->guardRemoval($user, $superAdmin, $currentIds, array_diff($currentIds, [$roleId]), 'Role Super Admin terakhir tidak boleh dicabut.');
                $user->adminRoles()->detach($roleId);
            }
            $verb = $assign ? 'ditetapkan' : 'dicabut';
            AdminAuditLog::create([
                'actor_user_id' => null,
                'action' => $assign ? 'admin.role_assigned' : 'admin.role_revoked',
                'subject_type' => 'User',
                'subject_id' => $user->id,
                'summary' => "Role {$role->slug} {$verb} melalui perintah CLI.",
                'metadata' => ['role_id' => $roleId],
            ]);

            return true;
        });
    }

    private function mutate(int $userId, ?int $actorId, Closure $change): bool
    {
        return DB::transaction(function () use ($userId, $actorId, $change): bool {
            // The seeded, unique role row serializes every administrative account mutation.
            $superAdmin = AdminRole::query()->where('slug', self::SUPER_ADMIN)->lockForUpdate()->firstOrFail();
            $ids = $actorId === null ? [$userId] : [$userId, $actorId];
            $users = User::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $user = $users->get($userId);
            abort_if($user === null, 404);

            if ($actorId !== null) {
                $actor = $users->get($actorId);
                abort_if($actor === null, 403, 'Akun Anda tidak memiliki hak akses untuk halaman ini.');
                $actor->setRelation('adminRoles', $this->currentRoles($actor));
                abort_unless($actor->hasAdminPermission('users.manage'), 403, 'Akun Anda tidak memiliki hak akses untuk halaman ini.');
            }

            return $change($user, $superAdmin);
        }, 3);
    }

    private function currentRoles(User $user): Collection
    {
        return $user->adminRoles()->orderBy('admin_roles.id')->lockForUpdate()->get();
    }

    private function roleIds(User $user): array
    {
        return $this->currentRoles($user)->modelKeys();
    }

    private function guardRemoval(User $user, AdminRole $superAdmin, array $currentIds, array $remainingIds, string $message): void
    {
        if (($user->account_status ?? 'active') !== 'active' || !in_array('*', $superAdmin->permissions ?? [], true)
            || !in_array($superAdmin->id, $currentIds, true) || in_array($superAdmin->id, $remainingIds, true)) {
            return;
        }

        $other = DB::table('admin_user_roles')
            ->join('users', 'users.id', '=', 'admin_user_roles.user_id')
            ->where('admin_user_roles.admin_role_id', $superAdmin->id)
            ->where('users.id', '<>', $user->id)
            ->where(fn ($query) => $query->where('users.account_status', 'active')->orWhereNull('users.account_status'))
            ->orderBy('users.id')
            ->lockForUpdate()
            ->first(['users.id']);

        abort_if($other === null, 422, $message);
    }
}
