<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Services\WebAccountLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class AdminAuthController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request, AdminAuditLogger $audit, WebAccountLogin $login): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $denied = false;
        if (!$login->attempt($credentials, $request->boolean('remember'), static function (User $user) use (&$denied): bool {
            $denied = ! $user->hasAdminPermission('dashboard.view');

            return ! $denied;
        })) {
            if ($denied) {
                return back()->withErrors(['email' => 'Akun ini tidak memiliki akses Admin SiagaNow.']);
            }
            $audit->record($request, 'admin.login_failed', 'Upaya login admin gagal.');
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $audit->record($request, 'admin.login', 'Admin masuk ke dashboard.');

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, AdminAuditLogger $audit): RedirectResponse
    {
        $actorId = $request->user()->id;
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Logout is complete even if neither the audit store nor the diagnostic sink is available.
        try {
            $audit->record($request, 'admin.logout', 'Admin keluar dari dashboard.', requirePersisted: true, actorId: $actorId);
        } catch (Throwable) {
            try {
                Log::warning('Admin logout audit persistence failed.');
            } catch (Throwable) {
                // The fallback is best-effort and has no secondary destination.
            }
        }

        return redirect()->route('admin.login')->with('success', 'Anda telah keluar dari dashboard.');
    }
}
