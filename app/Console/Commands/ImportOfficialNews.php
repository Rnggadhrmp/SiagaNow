<?php

namespace App\Console\Commands;

use App\Models\NewsArticle;
use App\Services\OfficialNewsCatalog;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ImportOfficialNews extends Command
{
    use ConfirmableTrait;

    protected $signature = 'news:import-official {--publish : Publikasikan artikel baru sebagai arsip sumber} {--force : Konfirmasi operasi pada lingkungan produksi}';

    protected $description = 'Impor katalog berita resmi secara offline. Artikel baru disimpan sebagai draf secara default.';

    public function handle(OfficialNewsCatalog $catalog): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        try {
            $entries = $catalog->entries();
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($entries === []) {
            $this->error('Katalog berita resmi kosong.');

            return self::FAILURE;
        }

        $publish = $this->option('publish');
        $created = 0;
        $skipped = 0;
        try {
            (new NewsArticle)->getConnection()->transaction(function () use ($entries, $publish, &$created, &$skipped): void {
                foreach ($entries as $slug => $entry) {
                    $existing = NewsArticle::query()->useWritePdo()->where('slug', $slug)->first();
                    if ($existing !== null && ($existing->source_url !== $entry['url']
                        || $existing->source_name !== $entry['source_name'] || $existing->is_simulation)) {
                        throw new RuntimeException('Identitas artikel kurasi bertabrakan dengan data yang ada.');
                    }

                    if ($existing !== null || NewsArticle::query()->useWritePdo()->whereIn('source_url', $entry['aliases'])->exists()) {
                        $skipped++;

                        continue;
                    }

                    // The unique slug arbitrates simultaneous imports without overwriting editorial fields.
                    $article = NewsArticle::query()->createOrFirst(['slug' => $slug], [
                        'title' => $entry['title'], 'category' => $entry['category'],
                        'summary' => $entry['summary'], 'body' => $entry['summary'],
                        'source_name' => $entry['source_name'], 'source_url' => $entry['url'],
                        'is_simulation' => false,
                        'publication_status' => $publish ? 'published' : 'draft',
                        'published_at' => $publish ? now() : null,
                    ]);
                    if ($article->getKey() === null || $article->source_url !== $entry['url']
                        || $article->source_name !== $entry['source_name'] || $article->is_simulation) {
                        throw new RuntimeException('Identitas artikel kurasi bertabrakan dengan data yang ada.');
                    }
                    $created += (int) $article->wasRecentlyCreated;
                    $skipped += (int) ! $article->wasRecentlyCreated;
                }
            });
        } catch (Throwable) {
            $this->error('Impor tidak dapat dikonfirmasi. Periksa kondisi database dan konflik identitas sebelum mencoba lagi.');

            return self::FAILURE;
        }

        $this->info("Artikel baru: {$created}; artikel yang dilewati: {$skipped}.");

        return self::SUCCESS;
    }
}
