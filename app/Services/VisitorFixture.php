<?php

namespace App\Services;

use App\Models\DisasterReport;
use App\Models\FamilyGroup;
use App\Models\FloodAlertEvent;
use App\Models\RiskAssessment;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class VisitorFixture
{
    public static function seed(): User
    {
        abort_unless(DB::connection()->getDriverName() === 'sqlite'
            && DB::getDefaultConnection() === 'visitor', 503);
        $data = require resource_path('content/visitor.php');
        $owner = null;
        $point = ['name' => $data['family']['meeting_point'].' · latihan', 'latitude' => -0.919, 'longitude' => 100.409, 'shelter_id' => null];
        $base = random_int(100000000, 1999999999);
        // No password login route is available inside this disposable workspace.
        $unusable = \Illuminate\Support\Facades\Hash::make(Str::random(64));
        foreach ($data['family']['members'] as $i => $row) {
            $user = User::forceCreate([
                'id' => $base + $i, 'name' => $row['name'], 'email' => "pengunjung$i@example.invalid",
                'address' => $data['profile']['region'], 'phone' => $i === 0 ? '080000000000' : null,
                'account_status' => 'active', 'password' => $unusable,
            ]);
            if ($i === 0) {
                $owner = $user;
                $group = FamilyGroup::forceCreate(['user_id' => $user->id, 'name' => $data['family']['name'], 'meeting_point' => $point]);
            }
            $time = now()->subMinutes(5 + 12 * $i);
            $member = $i === 0 ? null : $group->members()->create([
                'name' => $row['name'], 'relation' => explode(' · ', $row['relation'])[0], 'notes' => $row['relation'],
            ]);
            $member?->forceFill(['user_id' => $user->id, 'check_in_at' => $time])->save();
            DB::table('family_reports')->insert([
                'family_group_id' => $group->id, 'family_member_id' => $member?->id, 'user_id' => $user->id,
                'safety_status' => ['safe', 'unsafe', 'unknown', 'safe'][$i],
                'message' => ['Sudah di rumah', 'Menunggu pendamping', 'Dalam perjalanan', 'Bersama keluarga'][$i],
                'confirmed_at' => $time, 'expires_at' => now()->addHours(4), 'share_phone' => false,
            ]);
        }
        foreach ($data['reports'] as $i => $item) {
            $time = now()->subHours(6 + 20 * $i);
            $report = DisasterReport::forceCreate([
                'user_id' => $owner->id, 'title' => $item['description'], 'description' => $item['description'].' di '.$item['district'].'.',
                'latitude' => [-0.85,-0.946,-0.955][$i], 'longitude' => [100.35,100.36,100.47][$i],
                'occurred_at' => $time, 'event_type' => 'Banjir', 'damage_level' => 'Rendah',
                'injured' => 0, 'deceased' => 0, 'evidence_paths' => [], 'status' => ['submitted','verified','rejected'][$i],
                'created_at' => $time, 'updated_at' => $time->copy()->addHour(),
            ]);
            DB::table('report_status_notifications')->insert([
                'user_id' => $owner->id, 'disaster_report_id' => $report->id, 'status' => $report->status,
                'created_at' => $report->updated_at, 'read_at' => $i === 2 ? now() : null,
            ]);
            FloodAlertEvent::create([
                'id' => (string) Str::uuid(), 'source' => FloodAlertEvent::RESIDENT_SOURCE,
                'previous_status' => 'normal', 'status' => 'warning', 'location' => $item['district'],
                'observed_at' => $time, 'water_level_cm' => 100 + 6 * $i, 'delivery_status' => 'simulation',
                'message' => 'Latihan pemantauan wilayah '.$item['district'], 'created_at' => $time,
            ]);
        }
        foreach ($data['assessments'] as $i => $assessment) {
            $coords = ['latitude' => [-0.919,-0.928][$i], 'longitude' => [100.409,100.461][$i]];
            RiskAssessment::forceCreate($coords + [
                'user_id' => $owner->id, 'input_parameters' => $coords + [
                    'distance_to_river' => 200 + $i * 300, 'elevation' => 15 + $i * 20,
                    'flood_history' => ! $i, 'landslide_history' => false, 'rainfall_category' => 'unknown',
                ],
                'limitations' => ['Kategori curah hujan belum diketahui.'], 'status' => 'pending',
                'created_at' => now()->subDays($i + 1),
            ]);
        }
        foreach ($data['shelters'] as $i => $place) {
            Shelter::create([
                'name' => 'SIMULASI · '.$place['name'], 'source' => 'Latihan SiagaNow',
                'address' => $place['district'].', Kota Padang', 'status' => 'simulation',
                'capacity' => $place['capacity'], 'occupied' => 30 + $i * 8, 'facilities' => $place['facilities'],
                'latitude' => [-0.965,-0.943][$i], 'longitude' => [100.374,100.474][$i],
            ]);
        }

        return $owner;
    }
}
