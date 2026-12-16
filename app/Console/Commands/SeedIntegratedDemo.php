<?php

namespace App\Console\Commands;

use App\Models\AdminAuditLog;
use App\Models\AdminRole;
use App\Models\AiCameraSource;
use App\Models\DisasterReport;
use App\Models\FamilyGroup;
use App\Models\FloodAlertEvent;
use App\Models\FloodAlertEventRead;
use App\Models\NewsArticle;
use App\Models\RiskAssessment;
use App\Models\Shelter;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class SeedIntegratedDemo extends Command
{
    protected $signature = 'demo:seed-integrated';

    protected $description = 'Initialize the owned, isolated Batch 11 simulation fixture';

    public function handle(): int
    {
        $expected = realpath(sys_get_temp_dir().'/siaganow-demo11');
        $root = realpath((string) getenv('SIAGANOW_DEMO11_ROOT'));
        if (! $expected || $expected !== $root
            || ! app()->environment('siaganow-demo11')
            || ! is_file($root.'/.siaganow-demo11-owned')
            || trim((string) file_get_contents($root.'/.siaganow-demo11-owned')) !== 'siaganow-demo11'
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.url')
            || realpath((string) config('database.connections.sqlite.database')) !== realpath($root.'/demo.sqlite')
            || ! is_file($root.'/demo.sqlite')
            || realpath(storage_path()) !== realpath($root.'/storage')
            || realpath((string) config('filesystems.disks.local.root')) !== realpath($root.'/storage/app/private')
            || ! config('siaganow.demo_mode')
            || config('mail.default') !== 'array'
            || config('queue.default') !== 'sync'
            || config('session.driver') !== 'file'
            || config('services.yolo_reports.enabled')
            || filled(config('flood.fcm_credentials'))) {
            $this->error('Batch 11 synthetic runtime isolation was not established.');

            return self::FAILURE;
        }
        $passwordPath = $root.'/private/demo.password';
        $password = is_file($passwordPath) && ! is_link($passwordPath) ? trim((string) file_get_contents($passwordPath)) : '';
        if (strlen($password) < 24) {
            $this->error('The private synthetic account passphrase is missing or too short.');

            return self::FAILURE;
        }

        $database = collect(DB::select('PRAGMA database_list'))->firstWhere('name', 'main');
        if (! $database || realpath($database->file) !== realpath($root.'/demo.sqlite')) {
            $this->error('The effective SQLite target is not the owned synthetic database.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($password): void {
            $users = [];
            foreach (['family-owner', 'member-one', 'member-two', 'resident', 'admin', 'officer', 'content'] as $identity) {
                $email = $identity.'@siaganow.example.test';
                $user = User::query()->where('email', $email)->first();
                if (! $user) {
                    $user = User::create(['name' => 'SIMULASI '.$identity, 'email' => $email, 'password' => Hash::make($password)]);
                    $role = match ($identity) {
                        'admin' => 'super-admin',
                        'officer' => 'disaster-officer',
                        'content' => 'content-admin',
                        default => null,
                    };
                    if ($role !== null) {
                        $user->adminRoles()->attach(AdminRole::where('slug', $role)->sole()->id);
                    }
                } elseif ($user->name !== 'SIMULASI '.$identity) {
                    throw new RuntimeException('Synthetic account identity conflicts with an existing record.');
                }
                $users[$identity] = $user;
            }

            $owner = $users['family-owner'];
            $family = FamilyGroup::firstOrCreate(['user_id' => $owner->id], ['name' => 'SIMULASI Keluarga Padang']);
            if ($family->wasRecentlyCreated) {
                foreach (['member-one' => 1, 'member-two' => 3] as $identity => $hours) {
                    $family->members()->make(['name' => $users[$identity]->name, 'relation' => 'Keluarga'])
                        ->forceFill(['user_id' => $users[$identity]->id, 'check_in_at' => now()->subHours($hours),
                            'reminder_enabled' => true, 'reminder_frequency_hours' => 24,
                            'reminder_timezone' => 'Asia/Jakarta', 'next_reminder_at' => now()->addHours(24 - $hours)])->save();
                }
            }

            foreach ([
                ['SIMULASI Titik Alfa', -0.9310000, 100.3600000, 75, 'open'],
                ['SIMULASI Titik Beta', -0.9490000, 100.3850000, 120, 'open'],
                ['SIMULASI Titik Gamma', -0.9170000, 100.4100000, 60, 'closed'],
            ] as [$name, $latitude, $longitude, $capacity, $status]) {
                Shelter::firstOrCreate(['name' => $name, 'source' => 'SIMULASI SiagaNow Batch 11'], [
                    'address' => 'Koordinat contoh wilayah Padang, bukan fasilitas evakuasi',
                    'latitude' => $latitude, 'longitude' => $longitude, 'capacity' => $capacity,
                    'status' => $status,
                ]);
            }

            AiCameraSource::firstOrCreate(['name' => 'SIMULASI Kamera Batch 11'], [
                'location' => 'Wilayah contoh Padang', 'latitude' => -0.94, 'longitude' => 100.37,
                'is_enabled' => true, 'notes' => 'Sumber sintetis, bukan kamera operasional.', 'created_by' => $users['officer']->id,
            ]);

            $attachment = $this->fixtureImage('demo11/report-attachment.png');
            foreach ([
                ['resident', 'SIMULASI Laporan resident', [], 'pending'],
                ['family-owner', 'SIMULASI Laporan family-owner', ['under_review'], 'failed'],
                ['resident', 'SIMULASI Laporan Terverifikasi Batch 12', ['under_review', 'verified'], 'pending'],
                ['resident', 'SIMULASI Laporan Ditolak Batch 12', ['under_review', 'rejected'], 'failed'],
                ['resident', 'SIMULASI Laporan Ditutup Batch 12', ['under_review', 'verified', 'closed'], 'pending'],
            ] as [$identity, $title, $transitions, $analysis]) {
                $report = DisasterReport::firstOrCreate(
                    ['user_id' => $users[$identity]->id, 'title' => $title],
                    ['latitude' => -0.94, 'longitude' => 100.37, 'occurred_at' => now()->subHour(),
                        'event_type' => 'Banjir', 'injured' => 0, 'deceased' => 0, 'damage_level' => 'Rendah',
                        'description' => 'Skenario akademik. Tidak ada kejadian operasional.', 'status' => 'submitted',
                        'evidence_paths' => [$attachment]],
                );
                if ($report->wasRecentlyCreated) {
                    $report->aiAnalysis()->create(['status' => $analysis, 'verification_status' => 'pending',
                        'error_code' => $analysis === 'failed' ? 'yolo_service_not_configured' : null]);
                    foreach ($transitions as $status) {
                        $previous = $report->status;
                        $report->update(['status' => $status]);
                        AdminAuditLog::create(['actor_user_id' => $users['officer']->id, 'action' => 'report.status_changed',
                            'subject_type' => 'DisasterReport', 'subject_id' => $report->id,
                            'summary' => 'SIMULASI riwayat peninjauan', 'metadata' => ['from' => $previous, 'to' => $status, 'reason' => 'Skenario akademik']]);
                    }
                }
            }

            RiskAssessment::firstOrCreate(['user_id' => $owner->id, 'latitude' => -0.94, 'longitude' => 100.37], [
                'input_parameters' => ['source' => 'simulation_batch11'], 'status' => 'pending', 'result' => null,
            ]);
            foreach (['read' => '11111111-1111-4111-8111-110000000001', 'unread' => '11111111-1111-4111-8111-110000000002'] as $state => $uuid) {
                FloodAlertEvent::firstOrCreate(['id' => $uuid], [
                    'previous_status' => 'normal', 'status' => 'warning', 'location' => 'SIMULASI Padang',
                    'observed_at' => now()->subMinutes(10), 'source' => 'admin_manual_simulation',
                    'message' => 'Peringatan simulasi akademik.', 'delivery_status' => 'not_configured',
                ]);
                if ($state === 'read') {
                    FloodAlertEventRead::firstOrCreate(['user_id' => $owner->id, 'flood_alert_event_id' => $uuid], ['read_at' => now()]);
                }
            }
            foreach (['draft', 'published', 'archived'] as $state) {
                $image = $this->fixtureImage('news/managed/simulasi-batch11-'.$state.'.png');
                NewsArticle::firstOrCreate(['slug' => 'simulasi-batch11-'.$state], [
                    'title' => 'SIMULASI Berita '.$state, 'category' => 'Banjir', 'summary' => 'Contoh alur editorial akademik.',
                    'body' => 'Materi sintetis untuk menguji alur administrasi berita.', 'source_name' => 'SIMULASI SiagaNow',
                    'is_simulation' => true, 'publication_status' => $state, 'author_user_id' => $users['content']->id,
                    'image_path' => $image, 'image_alt' => 'Gambar uji sintetis',
                    'published_at' => $state === 'published' ? now()->subMinute() : null,
                ]);
            }
        });

        $this->info('Batch 11 synthetic fixture is initialized.');

        return self::SUCCESS;
    }

    private function fixtureImage(string $path): string
    {
        $disk = Storage::disk('local');
        // A one-pixel PNG gives the authorized media paths a valid, non-sensitive fixture.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jIzsAAAAASUVORK5CYII=', true);
        if (! $disk->exists($path) && ! $disk->put($path, $png)) {
            throw new RuntimeException('Could not write the isolated synthetic image.');
        }

        return $path;
    }
}
