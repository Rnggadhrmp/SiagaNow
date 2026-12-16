<?php

namespace Database\Seeders;

use App\Models\AdminRole;
use App\Models\DisasterReport;
use App\Models\FloodAlertEvent;
use App\Models\FloodAlertEventRead;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class LocalDemoSyncSeeder extends Seeder
{
    /**
     * Deterministic simulation notification UUIDs (safe for idempotent updateOrCreate).
     *
     * @var array<int, string>
     */
    public const DEMO_EVENT_IDS = [
        '22222222-2222-4222-8222-220000000001',
        '22222222-2222-4222-8222-220000000002',
        '22222222-2222-4222-8222-220000000003',
        '22222222-2222-4222-8222-220000000004',
        '22222222-2222-4222-8222-220000000005',
        '22222222-2222-4222-8222-220000000006',
        '22222222-2222-4222-8222-220000000007',
        '22222222-2222-4222-8222-220000000008',
        '22222222-2222-4222-8222-220000000009',
        '22222222-2222-4222-8222-220000000010',
    ];

    public function run(): void
    {
        $roles = $this->seedAdminRoles();
        $accounts = $this->seedDemoAccounts($roles);
        $events = $this->seedDemoNotifications();
        $this->seedInitialReadStates($events, $accounts['resident']);
        $this->seedDemoShelters();
        $this->seedDemoReports($accounts['resident']);

        if ($this->command !== null) {
            $this->command->info('LocalDemoSyncSeeder selesai secara non-destruktif (akun demo, 10 notifikasi simulasi, 3 shelter simulasi, dan 2 laporan simulasi).');
        }
    }

    /**
     * @return array<string, AdminRole>
     */
    private function seedAdminRoles(): array
    {
        $definitions = [
            'super-admin' => [
                'name' => 'Super Admin',
                'permissions' => ['*'],
            ],
            'disaster-officer' => [
                'name' => 'Petugas Kebencanaan',
                'permissions' => [
                    'dashboard.view',
                    'alerts.manage',
                    'shelters.manage',
                    'zones.manage',
                    'reports.manage',
                    'ai.manage',
                    'roads.manage',
                    'flood.simulate',
                ],
            ],
            'content-admin' => [
                'name' => 'Admin Konten',
                'permissions' => [
                    'dashboard.view',
                    'news.manage',
                ],
            ],
        ];

        $roles = [];
        foreach ($definitions as $slug => $meta) {
            $roles[$slug] = AdminRole::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $meta['name'],
                    'permissions' => $meta['permissions'],
                ],
            );
        }

        return $roles;
    }

    /**
     * @param array<string, AdminRole> $roles
     * @return array<string, User>
     */
    private function seedDemoAccounts(array $roles): array
    {
        $specs = [
            'resident' => [
                'email' => 'resident@siaganow.example.test',
                'name' => 'Warga Demo SiagaNow',
                'password' => 'SiagaDemo123!',
                'phone' => '081275001001',
                'address' => 'Kecamatan Kuranji, Kota Padang, Sumatera Barat',
                'role_slug' => null,
            ],
            'admin' => [
                'email' => 'admin@siaganow.example.test',
                'name' => 'Super Admin Demo',
                'password' => 'SiagaAdmin123!',
                'phone' => '081275001002',
                'address' => 'Pusat Kendali BPBD, Kota Padang, Sumatera Barat',
                'role_slug' => 'super-admin',
            ],
            'officer' => [
                'email' => 'officer@siaganow.example.test',
                'name' => 'Petugas Kebencanaan Demo',
                'password' => 'SiagaOfficer123!',
                'phone' => '081275001003',
                'address' => 'Posko Siaga Padang Utara, Sumatera Barat',
                'role_slug' => 'disaster-officer',
            ],
            'content' => [
                'email' => 'content@siaganow.example.test',
                'name' => 'Admin Konten Demo',
                'password' => 'SiagaContent123!',
                'phone' => '081275001004',
                'address' => 'Redaksi Informasi Kebencanaan, Kota Padang',
                'role_slug' => 'content-admin',
            ],
        ];

        $users = [];
        foreach ($specs as $key => $spec) {
            $user = User::query()->firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'password' => Hash::make($spec['password']),
                    'phone' => $spec['phone'],
                    'address' => $spec['address'],
                    'account_status' => 'active',
                    'email_verified_at' => now(),
                ],
            );

            if ($spec['role_slug'] !== null && isset($roles[$spec['role_slug']])) {
                $user->adminRoles()->syncWithoutDetaching([$roles[$spec['role_slug']]->id]);
            }

            $users[$key] = $user;
        }

        return $users;
    }

    /**
     * @return array<int, FloodAlertEvent>
     */
    private function seedDemoNotifications(): array
    {
        $baseTime = Carbon::now('UTC')->subMinutes(20);

        $rows = [
            [
                'id' => self::DEMO_EVENT_IDS[0],
                'source' => 'yolo_webcam',
                'previous_status' => 'warning',
                'status' => 'danger',
                'location' => 'DAS Batang Arau · Jembatan Siti Nurbaya, Padang',
                'water_level_cm' => 86,
                'observed_at' => $baseTime->copy()->subMinutes(0),
                'message' => 'Simulasi lonjakan muka air sungai pascahujan deras. Warga bantaran diminta bersiap menuju titik kumpul terdekat.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[1],
                'source' => 'admin_manual_simulation',
                'previous_status' => 'normal',
                'status' => 'warning',
                'location' => 'Koridor Sitinjau Lauik · Lubuk Kilangan, Padang',
                'water_level_cm' => null,
                'observed_at' => $baseTime->copy()->subMinutes(45),
                'message' => 'Hujan berlangsung lebih dari tiga jam. Kondisi lereng masih dipantau.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[2],
                'source' => 'yolo_webcam',
                'previous_status' => 'normal',
                'status' => 'warning',
                'location' => 'Batang Kuranji · Kecamatan Kuranji, Kota Padang',
                'water_level_cm' => 48,
                'observed_at' => $baseTime->copy()->subHours(2),
                'message' => 'Simulasi debit air meningkat pada pos pantau hulu Kuranji. Amankan dokumen penting dan pantau pembaruan berkala.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[3],
                'source' => 'admin_manual_simulation',
                'previous_status' => 'warning',
                'status' => 'danger',
                'location' => 'Lembah Anai · Kecamatan X Koto, Kabupaten Tanah Datar',
                'water_level_cm' => 74,
                'observed_at' => $baseTime->copy()->subHours(4),
                'message' => 'Pemantauan mencakup aliran air dan lereng di sekitar jalan utama.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[4],
                'source' => 'yolo_webcam',
                'previous_status' => 'normal',
                'status' => 'warning',
                'location' => 'Kecamatan Nanggalo · Kota Padang',
                'water_level_cm' => 42,
                'observed_at' => $baseTime->copy()->subHours(6),
                'message' => 'Simulasi genangan saluran drainase permukiman mencapai 42 cm. Periksa aliran listrik rumah dan saluran air sekitar.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[5],
                'source' => 'admin_manual_simulation',
                'previous_status' => 'normal',
                'status' => 'warning',
                'location' => 'Nagari Maninjau · Kabupaten Agam, Sumatera Barat',
                'water_level_cm' => null,
                'observed_at' => $baseTime->copy()->subHours(9),
                'message' => 'Kelembapan tanah di lereng perbukitan sedang dipantau.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[6],
                'source' => 'yolo_webcam',
                'previous_status' => 'warning',
                'status' => 'danger',
                'location' => 'Kecamatan Lubuk Begalung · Kota Padang',
                'water_level_cm' => 72,
                'observed_at' => $baseTime->copy()->subHours(13),
                'message' => 'Simulasi pertemuan pasang laut dan aliran sungai memicu genangan pesisir. Siapkan tas siaga bencana keluarga.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[7],
                'source' => 'yolo_webcam',
                'previous_status' => 'warning',
                'status' => 'normal',
                'location' => 'Kecamatan Bungus Teluk Kabung · Kota Padang',
                'water_level_cm' => 16,
                'observed_at' => $baseTime->copy()->subHours(18),
                'message' => 'Tinggi muka air menurun hingga 16 cm.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[8],
                'source' => 'admin_manual_simulation',
                'previous_status' => 'warning',
                'status' => 'normal',
                'location' => 'Kecamatan Bayang · Kabupaten Pesisir Selatan',
                'water_level_cm' => 18,
                'observed_at' => $baseTime->copy()->subDay(),
                'message' => 'Genangan mulai surut. Kondisi jalur evakuasi belum dikonfirmasi.',
            ],
            [
                'id' => self::DEMO_EVENT_IDS[9],
                'source' => 'yolo_webcam',
                'previous_status' => 'normal',
                'status' => 'normal',
                'location' => 'Kabupaten Padang Pariaman · Sumatera Barat',
                'water_level_cm' => 12,
                'observed_at' => $baseTime->copy()->subDays(2),
                'message' => 'Pemantauan berkala mencatat tinggi muka air 12 cm.',
            ],
        ];

        $events = [];
        foreach ($rows as $row) {
            $events[] = FloodAlertEvent::query()->updateOrCreate(
                ['id' => $row['id']],
                [
                    'camera_source_id' => null,
                    'detection_id' => null,
                    'source' => $row['source'],
                    'previous_status' => $row['previous_status'],
                    'status' => $row['status'],
                    'location' => $row['location'],
                    'water_level_cm' => $row['water_level_cm'],
                    'observed_at' => $row['observed_at'],
                    'message' => $row['message'],
                    'delivery_status' => 'not_required',
                ],
            );
        }

        return $events;
    }

    /**
     * Mark the 3 oldest demo notifications as read for the demo resident and existing local
     * non-admin users so pagination shows both unread and read badges immediately.
     *
     * @param array<int, FloodAlertEvent> $events
     */
    private function seedInitialReadStates(array $events, User $demoResident): void
    {
        $oldestReadIds = array_slice(self::DEMO_EVENT_IDS, -3);
        $eventsById = [];
        foreach ($events as $event) {
            $eventsById[$event->id] = $event;
        }

        $targetUsers = User::query()
            ->where('account_status', 'active')
            ->whereDoesntHave('adminRoles')
            ->get()
            ->push($demoResident)
            ->unique('id');

        foreach ($targetUsers as $user) {
            foreach ($oldestReadIds as $eventId) {
                if (! isset($eventsById[$eventId])) {
                    continue;
                }

                FloodAlertEventRead::query()->firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'flood_alert_event_id' => $eventId,
                    ],
                    [
                        'read_at' => now()->subHours(6),
                    ],
                );
            }
        }
    }

    private function seedDemoShelters(): void
    {
        $shelters = [
            [
                'name' => 'SIMULASI Titik Alfa · GOR H. Agus Salim Padang',
                'address' => 'Koordinat simulasi kawasan Rimbo Kaluang, Padang (bukan fasilitas evakuasi resmi)',
                'latitude' => -0.9296000,
                'longitude' => 100.3596000,
                'capacity' => 120,
                'status' => 'open',
                'source' => 'SIMULASI SiagaNow Local Demo',
            ],
            [
                'name' => 'SIMULASI Titik Beta · Shelter Kuranji',
                'address' => 'Koordinat simulasi Kecamatan Kuranji, Padang (bukan fasilitas evakuasi resmi)',
                'latitude' => -0.9168000,
                'longitude' => 100.4085000,
                'capacity' => 85,
                'status' => 'open',
                'source' => 'SIMULASI SiagaNow Local Demo',
            ],
            [
                'name' => 'SIMULASI Titik Gamma · Posko Lubuk Begalung',
                'address' => 'Koordinat simulasi Lubuk Begalung, Padang (bukan fasilitas evakuasi resmi)',
                'latitude' => -0.9554000,
                'longitude' => 100.3912000,
                'capacity' => 60,
                'status' => 'closed',
                'source' => 'SIMULASI SiagaNow Local Demo',
            ],
        ];

        foreach ($shelters as $shelter) {
            Shelter::query()->firstOrCreate(
                ['name' => $shelter['name']],
                $shelter,
            );
        }
    }

    private function seedDemoReports(User $resident): void
    {
        $reports = [
            [
                'title' => '[SIMULASI] Genangan Banjir Jalan Raya Kuranji Padang',
                'latitude' => -0.9182000,
                'longitude' => 100.4021000,
                'occurred_at' => Carbon::now('UTC')->subHours(5),
                'event_type' => 'banjir',
                'injured' => 0,
                'deceased' => 0,
                'damage_level' => 'sedang',
                'description' => 'Skenario SiagaNow · Air menggenang di jalan setelah hujan di Kuranji, Kota Padang.',
                'evidence_paths' => [],
                'status' => 'verified',
            ],
            [
                'title' => '[SIMULASI] Longsoran Tebing Kecil Dekat Jalur Sitinjau Lauik',
                'latitude' => -0.9531000,
                'longitude' => 100.4648000,
                'occurred_at' => Carbon::now('UTC')->subHours(2),
                'event_type' => 'tanah_longsor',
                'injured' => 0,
                'deceased' => 0,
                'damage_level' => 'ringan',
                'description' => 'Skenario SiagaNow · Warga melaporkan material tanah di tepi jalan.',
                'evidence_paths' => [],
                'status' => 'submitted',
            ],
        ];

        foreach ($reports as $report) {
            DisasterReport::query()->firstOrCreate(
                [
                    'user_id' => $resident->id,
                    'title' => $report['title'],
                ],
                $report,
            );
        }
    }
}
