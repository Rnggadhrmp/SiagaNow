<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WebAccountLogin
{
    public function attempt(array $credentials, bool $remember, Closure $eligible): bool
    {
        return DB::transaction(function () use ($credentials, $remember, $eligible): bool {
            // Serialize Laravel's credential and remember-token issuance with account suspension.
            User::query()->where('email', $credentials['email'])->lockForUpdate()->first();

            return Auth::guard('web')->attemptWhen($credentials, $eligible, $remember);
        });
    }
}
