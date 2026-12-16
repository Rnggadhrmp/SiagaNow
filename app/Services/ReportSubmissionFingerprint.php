<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ReportSubmissionFingerprint
{
    public const VERSION = 1;

    private const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public function canonical(array &$data, CarbonImmutable $instant, array $files): string
    {
        foreach (['latitude', 'longitude'] as $field) {
            $data[$field] = $this->decimal($field, (string) $data[$field]);
        }

        return json_encode([
            'version' => self::VERSION,
            'title' => $data['title'],
            'description' => $data['description'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'occurred_at' => $instant->format('Y-m-d\TH:i\Z'),
            'time_mode' => isset($data['event_utc_offset']) ? 'explicit_offset' : 'legacy_utc',
            'event_type' => $data['event_type'],
            'damage_level' => $data['damage_level'],
            'injured' => isset($data['injured']) ? (int) $data['injured'] : null,
            'deceased' => isset($data['deceased']) ? (int) $data['deceased'] : null,
            'attachments' => array_values(array_map($this->attachment(...), $files)),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function hmac(string $canonical, string $keyId, int $version): string
    {
        if ($version !== self::VERSION || !preg_match('/\A[A-Za-z0-9_-]{1,32}\z/', $keyId)) {
            throw new RuntimeException('Unsupported report fingerprint configuration.');
        }
        $keys = config('report_idempotency.keys');
        $encoded = is_array($keys) ? ($keys[$keyId] ?? null) : null;
        $secret = is_string($encoded) ? base64_decode($encoded, true) : false;
        if ($secret === false || strlen($secret) !== 32 || base64_encode($secret) !== $encoded) {
            throw new RuntimeException('Report fingerprint key unavailable.');
        }

        return hash_hmac('sha256', "report.create\0".$canonical, $secret, true);
    }

    private function decimal(string $field, string $value): string
    {
        // Bound exponent handling before arbitrary-precision normalization.
        if (strlen($value) > 128 || (preg_match('/e([+-]?\d+)\z/i', $value, $parts) && abs((int) $parts[1]) > 256)) {
            throw ValidationException::withMessages([$field => 'Format koordinat melebihi batas yang didukung.']);
        }

        return (string) BigDecimal::of($value)->toScale(7, RoundingMode::HalfUp);
    }

    private function attachment(UploadedFile $file): array
    {
        $stream = @fopen($file->getPathname(), 'rb');
        if ($stream === false) {
            throw new RuntimeException('Cannot read report attachment for fingerprint.');
        }
        try {
            $hash = hash_init('sha256');
            $bytes = @hash_update_stream($hash, $stream, self::MAX_FILE_BYTES + 1);
            if ($bytes < 1 || $bytes > self::MAX_FILE_BYTES || !feof($stream)) {
                throw new RuntimeException('Cannot fingerprint report attachment within bounds.');
            }

            return ['bytes' => $bytes, 'sha256' => hash_final($hash), 'media' => $file->getMimeType()];
        } finally {
            fclose($stream);
        }
    }
}
