<?php

use App\Models\AdminRole;
use App\Models\ReportAiAnalysis;
use App\Models\User;
use App\Services\AdminAccountMutations;
use App\Services\FloodAlertOutboxRecovery;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reports:reconcile-ai-analysis', function () {
    try {
        $count = ReportAiAnalysis::reconcileInterrupted();
    } catch (QueryException) {
        $this->error('Report AI reconciliation could not update the database.');

        return 1;
    }

    $this->info("Interrupted report analyses marked failed: {$count}");

    return 0;
})->purpose('Mark expired report AI claims as interrupted');

Schedule::command('reports:reconcile-ai-analysis')->everyMinute()->withoutOverlapping(5);

// Recover committed outbox events if the process stopped before queue dispatch.
Schedule::call(fn () => app(FloodAlertOutboxRecovery::class)->run())
    ->name('flood-alert-outbox')->everyMinute()->withoutOverlapping();

Artisan::command('admin:assign-role {email} {role}', function (string $email, string $role) {
    $user = User::query()->where('email', $email)->first();
    $adminRole = AdminRole::query()->where('slug', $role)->first();

    if (! $user || ! $adminRole) {
        $this->error('Pengguna atau role tidak ditemukan.');

        return self::FAILURE;
    }

    if (! $this->confirm("Tetapkan role {$adminRole->name} pada akun {$user->email}?")) {
        $this->comment('Tidak ada perubahan.');

        return self::SUCCESS;
    }

    try {
        $changed = app(AdminAccountMutations::class)->assignRole($user->id, $adminRole->id);
    } catch (ModelNotFoundException) {
        $this->error('Pengguna atau role tidak ditemukan.');

        return self::FAILURE;
    } catch (HttpExceptionInterface $exception) {
        $this->error($exception->getStatusCode() === 422 ? $exception->getMessage() : 'Pengguna atau role tidak ditemukan.');

        return self::FAILURE;
    }
    if (!$changed) {
        $this->comment('Tidak ada perubahan.');

        return self::SUCCESS;
    }

    $this->info('Role admin berhasil ditetapkan. Tidak ada kredensial yang dicetak.');

    return self::SUCCESS;
})->purpose('Tetapkan role dashboard admin ke akun yang sudah ada setelah konfirmasi');

Artisan::command('admin:revoke-role {email} {role}', function (string $email, string $role) {
    $user = User::query()->where('email', $email)->first();
    $adminRole = AdminRole::query()->where('slug', $role)->first();

    if (! $user || ! $adminRole) {
        $this->error('Pengguna atau role tidak ditemukan.');

        return self::FAILURE;
    }

    if (! $this->confirm("Cabut role {$adminRole->name} dari akun {$user->email}?")) {
        $this->comment('Tidak ada perubahan.');

        return self::SUCCESS;
    }

    try {
        $changed = app(AdminAccountMutations::class)->revokeRole($user->id, $adminRole->id);
    } catch (ModelNotFoundException) {
        $this->error('Pengguna atau role tidak ditemukan.');

        return self::FAILURE;
    } catch (HttpExceptionInterface $exception) {
        $this->error($exception->getStatusCode() === 422 ? $exception->getMessage() : 'Pengguna atau role tidak ditemukan.');

        return self::FAILURE;
    }
    if (!$changed) {
        $this->comment('Tidak ada perubahan.');

        return self::SUCCESS;
    }

    $this->info('Role berhasil dicabut.');

    return self::SUCCESS;
})->purpose('Cabut role dashboard admin dari akun setelah konfirmasi');

Artisan::command('weather:refresh-nowcast', function (\App\Services\BmkgNowcast $nowcast, \App\Services\BmkgNowcastSnapshot $store) {
    $result = $nowcast->refresh($store);
    if (in_array($result, ['complete', 'partial'], true)) {
        $this->info('BMKG nowcast: '.$result);

        return self::SUCCESS;
    }

    $this->error('BMKG nowcast: '.$result);

    return self::FAILURE;
})->purpose('Refresh the shared BMKG nowcast snapshot');

Schedule::command('weather:refresh-nowcast')->everyMinute()->withoutOverlapping(10);

Schedule::command('siaganow:sync-news')->hourly()->withoutOverlapping(15);
