<?php

namespace App\Console\Commands;

use App\Services\NewsRssSyncService;
use Illuminate\Console\Command;

final class SyncDisasterNews extends Command
{
    protected $signature = 'siaganow:sync-news
        {--limit=20 : Jumlah maksimal artikel yang disinkronkan}
        {--dry-run : Simulasikan sinkronisasi tanpa menulis ke database}';

    protected $description = 'Sinkronisasi berita kebencanaan (Banjir, Tanah Longsor, Kesiapsiagaan) dari feed RSS publik ke database SiagaNow.';

    public function handle(NewsRssSyncService $service): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun
            ? "Menjalankan simulasi sinkronisasi RSS berita kebencanaan (batas {$limit})..."
            : "Menyinkronkan berita kebencanaan dari RSS publik (batas {$limit})...");

        $result = $service->sync($limit, $dryRun);

        $this->line(sprintf(
            'Terambil: %d | Baru: %d | Diperbarui: %d | Dilewati: %d',
            $result['fetched'],
            $result['created'],
            $result['updated'],
            $result['skipped'],
        ));

        if ($result['failed_feeds'] !== []) {
            $this->warn('Feed gagal dijangkau: '.implode(', ', $result['failed_feeds']));
        }

        if ($result['created'] + $result['updated'] === 0 && $result['failed_feeds'] !== []) {
            $this->error('Tidak ada artikel yang berhasil disinkronkan.');

            return self::FAILURE;
        }

        $this->info('Sinkronisasi berita kebencanaan selesai.');

        return self::SUCCESS;
    }
}
