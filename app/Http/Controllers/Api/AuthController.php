<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($validated);
        $token = $user->createToken(
            'SiagaNow Mobile',
            ['mobile'],
            now()->addDays(30),
        );

        return response()->json([
            'message' => 'Akun berhasil dibuat.',
            'data' => $user->refresh()->profileData(),
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);
        $candidate = User::query()
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first(['id']);

        return DB::transaction(function () use ($candidate, $identifier, $validated): JsonResponse {
            $user = $candidate ? User::query()->whereKey($candidate->id)
                ->where(fn ($query) => $query->where('email', $identifier)->orWhere('phone', $identifier))
                ->lockForUpdate()->first() : null;
            if (!$user || !Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'message' => 'Email/nomor HP atau password tidak sesuai.',
                ], 422);
            }

            if (($user->account_status ?? 'active') !== 'active') {
                return response()->json(['message' => 'Akun ini sedang dinonaktifkan.'], 403);
            }

            $token = $user->createToken(
                'SiagaNow Mobile',
                ['mobile'],
                now()->addDays(30),
            );

            return response()->json([
                'message' => 'Login berhasil.',
                'data' => $user->profileData(),
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            ]);
        });
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Token sesi ini telah dicabut.']);
    }

    public function me(Request $request, \App\Services\ReportInbox $inbox, \App\Services\FloodNotificationCenter $flood): JsonResponse
    {
        $user = $request->user();
        $profile = $user->profileData();
        try {
            $profile['unread_count'] = $flood->unreadCount($user)
                + ($inbox->available() ? $inbox->owned($user)->whereNull('read_at')->count() : 0);
        } catch (\Illuminate\Database\QueryException) {
            // Optional inbox schema availability must never determine authentication.
        }

        return response()->json(['data' => $profile])
            ->header('Cache-Control', 'private, no-store');
    }
}
