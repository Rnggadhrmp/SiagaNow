<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FamilyGroup;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\FamilyParticipants;
use App\Services\ResidentTraining;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FamilyParticipantController extends Controller
{
    public function __construct(private readonly FamilyParticipants $participants) {}

    public function safety(Request $request, FamilyGroup $familyGroup, string $participant): JsonResponse
    {
        return $this->change($request, $familyGroup, $participant, false);
    }

    public function sharing(Request $request, FamilyGroup $familyGroup, string $participant): JsonResponse
    {
        return $this->change($request, $familyGroup, $participant, true);
    }

    private function change(Request $request, FamilyGroup $group, string $key, bool $sharing): JsonResponse
    {
        return DB::transaction(function () use ($request, $group, $key, $sharing) {
            $actor = $request->user()->id;
            $group = FamilyGroup::query()->lockForUpdate()->findOrFail($group->id);
            $member = $this->participant($group, $key);
            abort_unless(($member ? $member->user_id : $group->user_id) === $actor, 404);
            abort_unless(Schema::hasTable('family_reports'), 503);
            abort_if($member && ($group->user_id === $actor ||
                $group->members()->where('user_id', $actor)->first()?->id !== $member->id), 409);
            $identity = ['family_group_id' => $group->id, 'user_id' => $actor, 'family_member_id' => $member?->id];
            $query = DB::table('family_reports')->where($identity);
            if ($sharing) {
                $input = $request->validate(['share_phone' => ['required', 'boolean']]);
                $consent = (bool) $input['share_phone'];
                DB::table('family_reports')->updateOrInsert($identity, ['share_phone' => $consent]);

                return $this->reply(['share_phone' => $consent]);
            }

            $values = $this->report($request);
            $previous = $query->first();
            if (($previous->request_id ?? null) !== $values['request_id']) {
                DB::table('family_reports')->updateOrInsert($identity, $values);
                if ($member) {
                    $member->check_in_at = $values['confirmed_at'];
                    $member->next_reminder_at = $member->reminder_enabled
                        ? $values['confirmed_at']->addHours($member->reminder_frequency_hours) : null;
                    abort_unless($member->save(), 500);
                }
            }

            return $this->reply([
                ...$this->participants->status($query->first()),
                'next_reminder_at' => $member?->next_reminder_at?->toIso8601String(),
            ]);
        });
    }

    public function contact(Request $request, FamilyGroup $familyGroup, string $participant): JsonResponse
    {
        return DB::transaction(function () use ($request, $familyGroup, $participant) {
            $viewer = $request->user()->id;
            $group = FamilyGroup::query()->lockForUpdate()->findOrFail($familyGroup->id);
            abort_unless($group->user_id === $viewer ||
                $group->members()->where('user_id', $viewer)->lockForUpdate()->first(), 404);
            $member = $this->participant($group, $participant);
            $target = $member ? $member->user_id : $group->user_id;
            $phone = null;
            if ($target && Schema::hasTable('family_reports') && DB::table('family_reports')->where([
                'family_group_id' => $group->id, 'family_member_id' => $member?->id,
                'user_id' => $target, 'share_phone' => true,
            ])->exists()) {
                $phone = User::query()->whereKey($target)->where('account_status', 'active')->value('phone');
            }

            return $this->reply(['phone' => $phone]);
        });
    }

    private function participant(FamilyGroup $group, string $key): ?FamilyMember
    {
        if ($key === 'owner') {
            return null;
        }
        abort_unless(ctype_digit($key), 404);

        return $group->members()->whereKey($key)->lockForUpdate()->firstOrFail();
    }

    private function report(Request $request): array
    {
        $values = $request->validate([
            'request_id' => ['required', 'string', 'max:100'],
            'safety_status' => ['required', 'in:safe,unsafe,unknown'],
            'message' => ['nullable', 'string', 'max:250'],
        ]);
        $now = CarbonImmutable::now('UTC')->startOfSecond();

        return [
            ...$values,
            'message' => $values['message'] ?? null,
            'confirmed_at' => $now,
            'expires_at' => $now->addDay(),
        ];
    }

    // The fictional family has no real group or contacts. Return a personal,
    // session-only receipt without persisting example messages as real reports.
    public function example(Request $request, ResidentTraining $training): JsonResponse
    {
        $user = $request->user();
        abort_unless($training->read() && ! $user->familyGroups()->exists() &&
            ! FamilyMember::where('user_id', $user->id)->exists(), 404);

        return $this->reply($this->participants->status((object) $this->report($request)));
    }

    private function reply(array $data): JsonResponse
    {
        return response()->json(['data' => $data])->header('Cache-Control', 'private, no-store');
    }
}
