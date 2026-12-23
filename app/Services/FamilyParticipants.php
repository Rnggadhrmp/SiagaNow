<?php

namespace App\Services;

use App\Models\FamilyGroup;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FamilyParticipants
{
    // The owner is a participant even when no family_members row exists.
    // Do not change the legacy member array used for management and alarms.
    public function roster(FamilyGroup $group, int $viewer): array
    {
        $users = User::query()->whereIn('id', $group->members->pluck('user_id')->push($group->user_id))
            ->get(['id', 'name', 'account_status'])->keyBy('id');
        $reports = Schema::hasTable('family_reports')
            ? DB::table('family_reports')->where('family_group_id', $group->id)->get()->keyBy('user_id')
            : collect();
        $rows = [];
        foreach ([null, ...$group->members] as $member) {
            $id = $member ? $member->user_id : $group->user_id;
            if ($member && $id === $group->user_id) {
                continue;
            }
            $account = $users->get($id);
            $active = $account && ($account->account_status ?? 'active') === 'active';
            $self = $active && $viewer === $id;
            $report = $active ? $reports->get($id) : null;
            if ($report && $report->family_member_id !== $member?->id) {
                $report = null;
            }
            $rows[] = [
                'key' => $member ? (string) $member->id : 'owner',
                'name' => $active ? $account->name : ($member?->name ?? 'Pemilik grup'),
                'relation' => $self ? 'Saya' : ($member ? $member->relation : 'Pemilik grup'),
                'check_in_at' => $member?->check_in_at?->toIso8601String(),
                'is_self' => $self,
                'linked' => (bool) $id,
                ...($self ? ['share_phone' => (bool) ($report->share_phone ?? false)] : []),
                ...$this->status($report),
            ];
        }

        return $rows;
    }

    public function status(?object $report): array
    {
        $confirmed = isset($report->confirmed_at) ? CarbonImmutable::parse($report->confirmed_at, 'UTC') : null;
        $expiry = isset($report->expires_at) ? CarbonImmutable::parse($report->expires_at, 'UTC') : null;
        $valid = $confirmed && ! $confirmed->isFuture() && $expiry && $expiry->isFuture();

        return [
            'safety_status' => $valid ? $report->safety_status : 'unknown',
            'message' => $valid ? ($report->message ?? null) : null,
            'confirmed_at' => $confirmed?->toIso8601String(),
            'expires_at' => $expiry?->toIso8601String(),
        ];
    }
}
