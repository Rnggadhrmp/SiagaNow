<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FamilyGroup;
use App\Models\FamilyMember;
use App\Models\Shelter;
use App\Models\User;
use App\Services\FamilyParticipants;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FamilyGroupController extends Controller
{
    public function __construct(private readonly FamilyParticipants $participants) {}

    public function index(Request $request): JsonResponse
    {
        return DB::transaction(fn () => response()->json([
            'data' => $request->user()->familyGroups()->sharedLock()->with('members')->get()->map(fn (FamilyGroup $group) => [
                ...$group->toArray(),
                ...$group->managementData(),
                'participants' => $this->participants->roster($group, $request->user()->id),
            ]),
        ])->header('Cache-Control', 'private, no-store'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        if ($request->user()->familyGroups()->exists()) {
            return $this->ownerConflict();
        }

        try {
            $group = FamilyGroup::create([
                'user_id' => $request->user()->id,
                'name' => $validated['name'],
            ]);
        } catch (QueryException $exception) {
            if ($exception instanceof UniqueConstraintViolationException && $this->isOwnerConflict($exception)) {
                return $this->ownerConflict();
            }

            Log::error('Pembuatan grup keluarga gagal', ['reason' => 'database_write_failed']);
            abort(500);
        }

        return response()->json(['data' => [
            ...$group->refresh()->load('members')->toArray(), ...$group->managementData(),
        ]], 201);
    }

    private function ownerConflict(): JsonResponse
    {
        return response()->json(['message' => 'Akun ini sudah memiliki grup keluarga.'], 409);
    }

    private function isOwnerConflict(UniqueConstraintViolationException $exception): bool
    {
        $connection = DB::connection($exception->getConnectionName());

        return match ($connection->getDriverName()) {
            'mysql', 'mariadb' => $exception->index === 'family_groups_user_id_unique',
            'sqlite' => ($exception->errorInfo[2] ?? null)
                === 'UNIQUE constraint failed: '.$connection->getTablePrefix().'family_groups.user_id',
            default => false,
        };
    }

    public function show(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $familyGroup) {
            return response()->json(['data' => [
                ...$familyGroup->load('members')->toArray(), ...$familyGroup->managementData(),
            ]]);
        });
    }

    public function update(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $familyGroup) use ($request) {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:120'],
            ]);
            $familyGroup->update($validated);

            return response()->json(['data' => [
                ...$familyGroup->load('members')->toArray(), ...$familyGroup->managementData(),
            ]]);
        });
    }

    public function destroy(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $familyGroup) {
            $familyGroup->delete();

            return response()->json(['message' => 'Grup keluarga dihapus.']);
        });
    }

    public function meetingPoint(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $group) use ($request) {
            abort_unless($group->managementAvailable(), 503);
            $data = $request->validate([
                'shelter_id' => ['nullable', 'integer', 'min:1', 'prohibits:name,latitude,longitude'],
                'name' => ['required_without:shelter_id', 'nullable', 'string', 'max:120'],
                'latitude' => ['required_without:shelter_id', 'nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['required_without:shelter_id', 'nullable', 'numeric', 'between:-180,180'],
            ]);
            if (isset($data['shelter_id'])) {
                $shelter = Shelter::query()->lockForUpdate()->find($data['shelter_id']);
                if (! $shelter?->canNavigate()) {
                    throw ValidationException::withMessages(['shelter_id' => 'Shelter belum dapat dijadikan titik kumpul.']);
                }
                $group->meeting_point = ['shelter_id' => $shelter->id];
            } else {
                $group->meeting_point = [
                    'shelter_id' => null, 'name' => $data['name'],
                    'latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude'],
                ];
            }
            abort_unless($group->save(), 500);

            return response()->json(['data' => $group->meetingPointData()]);
        });
    }

    public function leave(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        return DB::transaction(function () use ($request, $familyGroup) {
            $group = FamilyGroup::query()->lockForUpdate()->findOrFail($familyGroup->id);
            $id = $request->user()->id;
            abort_if($group->user_id === $id, 409, 'Alihkan kepemilikan grup sebelum keluar.');
            $memberships = $group->members()->where('user_id', $id)->lockForUpdate()->get();
            abort_if($memberships->isEmpty(), 404);
            $request->validate(['confirm' => ['required', 'accepted']]);
            // Revoke every legacy duplicate, including its check-in and contact consent.
            if (Schema::hasTable('family_reports')) {
                DB::table('family_reports')->where('family_group_id', $group->id)->where('user_id', $id)->delete();
            }
            foreach ($memberships as $membership) {
                abort_unless($membership->delete(), 500);
            }

            return response()->json(['message' => 'Anda telah keluar dari grup keluarga.']);
        });
    }

    public function transfer(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        try {
            return $this->asOwner($request, $familyGroup, function (FamilyGroup $group) use ($request) {
                $data = $request->validate([
                    'confirm' => ['required', 'accepted'],
                    'member_id' => ['required', 'integer', 'min:1'],
                ]);
                $target = $group->members()->lockForUpdate()->findOrFail($data['member_id']);
                $next = $target->user_id;
                abort_if(! $next || $next === $group->user_id ||
                    ! User::whereKey($next)->where('account_status', 'active')->lockForUpdate()->first(),
                    409, 'Pilih anggota yang terhubung dengan akun aktif.');
                abort_if(FamilyGroup::where('user_id', $next)->exists(), 409, 'Anggota sudah memiliki grup keluarga.');
                abort_if($group->members()->whereIn('user_id', [$next, $group->user_id])->count() !== 1,
                    409, 'Periksa keanggotaan ganda sebelum mengalihkan kepemilikan.');

                // Never recycle a member ID. Pending requests for that ID must not affect another account.
                $former = $group->members()->make(['name' => mb_substr($request->user()->name, 0, 120)]);
                $former->user_id = $group->user_id;
                abort_unless($former->save(), 500);
                if (Schema::hasTable('family_reports')) {
                    $reports = DB::table('family_reports')->where('family_group_id', $group->id);
                    (clone $reports)->where('user_id', $next)->where('family_member_id', $target->id)
                        ->update(['family_member_id' => null]);
                    (clone $reports)->where('user_id', $group->user_id)->whereNull('family_member_id')
                        ->update(['family_member_id' => $former->id]);
                }
                abort_unless($target->delete(), 500);
                $group->members()->whereNotNull('invite_code_hash')->update([
                    'invite_code_hash' => null, 'invite_expires_at' => null,
                ]);
                $group->user_id = $next;
                abort_unless($group->save(), 500);

                return response()->json(['message' => 'Kepemilikan grup berhasil dialihkan.']);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($this->isOwnerConflict($exception)) {
                return response()->json(['message' => 'Anggota sudah memiliki grup keluarga.'], 409);
            }

            throw $exception;
        }
    }

    public function storeMember(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $familyGroup) use ($request) {
            $member = $familyGroup->members()->create($this->validatedMember($request));

            return response()->json(['data' => $member], 201);
        });
    }

    public function updateMember(
        Request $request,
        FamilyGroup $familyGroup,
        FamilyMember $member,
    ): JsonResponse {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $familyGroup) use ($request, $member) {
            $member = $familyGroup->members()->whereKey($member->id)->lockForUpdate()->firstOrFail();
            $member->update($this->validatedMember($request));

            return response()->json(['data' => $member]);
        });
    }

    public function destroyMember(
        Request $request,
        FamilyGroup $familyGroup,
        FamilyMember $member,
    ): JsonResponse {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $familyGroup) use ($request, $member) {
            $member = $familyGroup->members()->whereKey($member->id)->lockForUpdate()->firstOrFail();
            $member->delete();

            return response()->json(['message' => 'Anggota dihapus.']);
        });
    }

    public function createInvitation(
        Request $request,
        FamilyGroup $familyGroup,
        FamilyMember $member,
    ): JsonResponse {
        return $this->asOwner($request, $familyGroup, function (FamilyGroup $familyGroup) use ($request, $member) {
            $member = $familyGroup->members()->whereKey($member->id)->lockForUpdate()->firstOrFail();
            abort_if($member->user_id !== null, 409, 'Anggota sudah terhubung ke akun.');

            $code = Str::random(48);
            $expiresAt = Carbon::now('UTC')->addDay();
            $member->invite_code_hash = hash('sha256', $code);
            $member->invite_expires_at = $expiresAt;
            $member->save();

            return response()->json([
                'data' => ['code' => $code, 'expires_at' => $expiresAt->toIso8601String()],
            ], 201);
        });
    }

    public function acceptInvitation(Request $request): JsonResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:100']]);
        $member = FamilyMember::query()
            ->where('invite_code_hash', hash('sha256', $validated['code']))
            ->first();

        abort_if(
            $member === null || $member->invite_expires_at === null ||
            $member->invite_expires_at->isPast(),
            422,
            'Kode undangan tidak berlaku atau sudah kedaluwarsa.',
        );
        abort_if($member->user_id !== null && $member->user_id !== $request->user()->id, 409);

        return DB::transaction(function () use ($member, $request, $validated) {
            $group = FamilyGroup::query()->lockForUpdate()->findOrFail($member->family_group_id);
            $account = $request->user()->id;
            abort_if($group->user_id === $account || $group->members()->where('user_id', $account)->exists(),
                409, 'Akun ini sudah menjadi anggota keluarga.');

            // Atomically consume the invitation: a competing acceptance cannot overwrite its winner.
            $claimed = FamilyMember::query()->whereKey($member->id)
                ->where('invite_code_hash', hash('sha256', $validated['code']))
                ->where('invite_expires_at', '>', now())
                ->whereNull('user_id')
                ->update([
                    'user_id' => $request->user()->id,
                    'invite_code_hash' => null,
                    'invite_expires_at' => null,
                ]);
            abort_unless($claimed === 1, 409, 'Undangan sudah digunakan atau tidak berlaku.');

            return response()->json(['data' => $this->membershipData($member->refresh()->load('familyGroup'))])
                ->header('Cache-Control', 'private, no-store');
        });
    }

    public function memberships(Request $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $id = $request->user()->id;
            $groups = FamilyGroup::query()->whereHas('members', fn ($query) => $query->where('user_id', $id))
                ->orderBy('id')->sharedLock()->with('members')->get();
            $memberships = $groups->flatMap(fn (FamilyGroup $group) => $group->members
                ->whereStrict('user_id', $id)
                ->map(fn (FamilyMember $member) => $this->membershipData($member->setRelation('familyGroup', $group))))
                ->sortBy('id')->values();

            return response()->json(['data' => $memberships])->header('Cache-Control', 'private, no-store');
        });
    }

    public function checkIns(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        return DB::transaction(function () use ($request, $familyGroup) {
            $group = FamilyGroup::query()->lockForUpdate()->findOrFail($familyGroup->id);
            $this->ensureCanViewCheckIns($request, $group);

            return response()->json(['data' => $this->checkInData($group)])->header('Cache-Control', 'private, no-store');
        });
    }

    public function checkIn(Request $request, FamilyMember $member): JsonResponse
    {
        return $member->getConnection()->transaction(function () use ($request, $member): JsonResponse {
            $member = $this->lockMember($member);
            abort_unless($member->user_id === $request->user()->id, 404);
            $validated = $request->validate([
                'request_id' => ['required', 'string', 'max:100'],
            ]);

            $duplicate = $member->last_check_in_request_id === $validated['request_id'];
            if (! $duplicate) {
                $checkedAt = Carbon::now('UTC');
                $member->check_in_at = $checkedAt;
                $member->last_check_in_request_id = $validated['request_id'];
                $member->next_reminder_at = $member->reminder_enabled
                    ? $checkedAt->copy()->addHours($member->reminder_frequency_hours)
                    : null;
                abort_unless($member->save(), 500);
                $member->refresh();
            }

            return response()->json(['data' => [
                'member_id' => $member->id,
                'check_in_at' => $member->check_in_at?->toIso8601String(),
                'next_reminder_at' => $member->next_reminder_at?->toIso8601String(),
                'duplicate' => $duplicate,
            ]]);
        });
    }

    public function updateReminder(Request $request, FamilyMember $member): JsonResponse
    {
        return $member->getConnection()->transaction(function () use ($request, $member): JsonResponse {
            $member = $this->lockMember($member);
            $this->ensureCanManageReminder($request, $member);
            $validated = $request->validate([
                'enabled' => ['required', 'boolean'],
                'frequency_hours' => ['required', 'integer', 'in:24,168'],
                'timezone' => ['required', 'string', 'max:64', function ($attribute, $value, $fail) {
                    if (! in_array($value, timezone_identifiers_list(), true)) {
                        $fail('Zona waktu harus menggunakan nama IANA yang valid.');
                    }
                }],
            ]);

            $member->reminder_enabled = (bool) $validated['enabled'];
            $member->reminder_frequency_hours = (int) $validated['frequency_hours'];
            $member->reminder_timezone = $validated['timezone'];
            $member->next_reminder_at = $member->reminder_enabled
                ? Carbon::now('UTC')->addHours($member->reminder_frequency_hours)
                : null;
            abort_unless($member->save(), 500);
            $member->refresh();

            return response()->json(['data' => [
                'member_id' => $member->id,
                'enabled' => $member->reminder_enabled,
                'frequency_hours' => $member->reminder_frequency_hours,
                'timezone' => $member->reminder_timezone,
                'next_reminder_at' => $member->next_reminder_at?->toIso8601String(),
            ]]);
        });
    }

    private function lockMember(FamilyMember $member): FamilyMember
    {
        FamilyGroup::query()->lockForUpdate()->findOrFail($member->family_group_id);

        return $member->newQuery()->useWritePdo()->lockForUpdate()->findOrFail($member->getKey());
    }

    private function membershipData(FamilyMember $member): array
    {
        $group = $member->familyGroup;
        return [
            'id' => $member->id,
            'name' => $member->name,
            'relation' => $member->relation,
            'check_in_at' => $member->check_in_at?->toIso8601String(),
            'reminder_enabled' => $member->reminder_enabled,
            'reminder_frequency_hours' => $member->reminder_frequency_hours,
            'reminder_timezone' => $member->reminder_timezone,
            'next_reminder_at' => $member->next_reminder_at?->toIso8601String(),
            'group' => ['id' => $group->id, 'name' => $group->name, ...$group->managementData()],
            'members' => $this->checkInData($group),
            'participants' => $this->participants->roster($group, $member->user_id),
        ];
    }

    private function checkInData(FamilyGroup $familyGroup): array
    {
        $now = Carbon::now('UTC');
        return $familyGroup->members->map(function (FamilyMember $member) use ($now) {
            $overdue = $member->reminder_enabled && $member->next_reminder_at !== null
                && $member->next_reminder_at->lessThanOrEqualTo($now);
            $status = $member->check_in_at === null
                ? ($overdue ? 'waiting' : 'never_confirmed')
                : ($overdue ? 'waiting' : 'confirmed');

            return [
                'id' => $member->id,
                'name' => $member->name,
                'status' => $status,
                'overdue' => $overdue,
                'check_in_at' => $member->check_in_at?->toIso8601String(),
                'reminder_enabled' => $member->reminder_enabled,
                'reminder_frequency_hours' => $member->reminder_frequency_hours,
                'reminder_timezone' => $member->reminder_timezone,
                'next_reminder_at' => $member->next_reminder_at?->toIso8601String(),
            ];
        })->values()->all();
    }

    private function ensureCanViewCheckIns(Request $request, FamilyGroup $familyGroup): void
    {
        abort_unless(
            $familyGroup->user_id === $request->user()->id ||
            $familyGroup->members()->where('user_id', $request->user()->id)->exists(),
            404,
        );
    }

    private function ensureCanManageReminder(Request $request, FamilyMember $member): void
    {
        $isOwner = $member->familyGroup()->useWritePdo()->where('user_id', $request->user()->id)->exists();
        abort_unless($isOwner || $member->user_id === $request->user()->id, 404);
    }

    private function validatedMember(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'relation' => ['nullable', 'string', 'max:80'],
            'emergency_phone' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    private function asOwner(Request $request, FamilyGroup $group, Closure $operation): JsonResponse
    {
        // Route binding runs before this transaction. Recheck ownership after taking the lock.
        return DB::transaction(function () use ($request, $group, $operation) {
            $current = FamilyGroup::query()->lockForUpdate()->findOrFail($group->id);
            abort_unless($current->user_id === $request->user()->id, 404);

            return $operation($current)->header('Cache-Control', 'private, no-store');
        });
    }
}
