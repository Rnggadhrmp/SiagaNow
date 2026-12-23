<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ReportInbox
{
    public function available(): bool
    {
        return DB::getSchemaBuilder()->hasTable('report_status_notifications');
    }

    public function owned(User $user): Builder
    {
        return DB::table('report_status_notifications')
            ->where('user_id', $user->getKey())
            ->whereIn('disaster_report_id', DB::table('disaster_reports')->select('id')->where('user_id', $user->getKey()));
    }

    public function markRead(User $user, int $notice): void
    {
        abort_unless($this->available(), 503);
        $query = $this->owned($user)->where('id', $notice);
        abort_unless($query->exists(), 404);
        $query->whereNull('read_at')->update(['read_at' => now()]);
    }
}
