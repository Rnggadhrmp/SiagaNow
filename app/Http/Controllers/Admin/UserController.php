<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminAccountMutations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()->select(['id', 'name', 'email', 'phone', 'address', 'account_status', 'created_at'])
            ->with('adminRoles:id,name,slug')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('email', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('account_status', $request->string('status')))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        $user->makeHidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes']);
        $user->load('adminRoles:id,name,slug');

        return view('admin.users.show', compact('user'));
    }

    public function updateStatus(Request $request, User $user, AdminAccountMutations $mutations): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'Admin tidak dapat menonaktifkan akunnya sendiri.');
        $data = $request->validate(['account_status' => ['required', Rule::in(['active', 'suspended'])]]);
        $changed = $mutations->updateStatus($request, $user->id, $data['account_status']);

        return back()->with('success', $changed ? 'Status akun diperbarui.' : 'Status akun tidak berubah.');
    }

    public function updateRoles(Request $request, User $user, AdminAccountMutations $mutations): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'Gunakan akun Super Admin lain untuk mengubah role akun sendiri.');
        $data = $request->validate(['role_ids' => ['nullable', 'array'], 'role_ids.*' => ['integer', 'exists:admin_roles,id']]);
        $mutations->updateRoles($request, $user->id, $data['role_ids'] ?? []);

        return back()->with('success', 'Role dan hak akses diperbarui.');
    }
}
