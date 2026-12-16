<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

final class ReportEventTime
{
    public const OFFSET_PATTERN = '/\A[+-](?:(?:0[0-9]|1[0-3]):[0-5][0-9]|14:00)\z/';

    private const MIN_REPORT_TIMESTAMP = 1;
    private const MAX_REPORT_TIMESTAMP = 2_147_483_647;

    public static function toUtc(string $date, string $time, ?string $offset): CarbonImmutable
    {
        // Existing clients omitted an offset while the application default was UTC.
        $wallTime = $date.' '.$time;
        $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $wallTime, new DateTimeZone($offset ?? 'UTC'));
        if ($local === false || $local->format('Y-m-d H:i') !== $wallTime || $local->format('Y') === '0000') {
            throw ValidationException::withMessages(['event_date' => 'Tanggal atau waktu kejadian tidak valid.']);
        }

        $utc = CarbonImmutable::instance($local)->utc();
        // The report column is a MySQL TIMESTAMP. Check the normalized instant before writing.
        if ($utc->timestamp < self::MIN_REPORT_TIMESTAMP || $utc->timestamp > self::MAX_REPORT_TIMESTAMP) {
            throw ValidationException::withMessages(['event_date' => 'Tanggal kejadian berada di luar rentang yang didukung.']);
        }

        return $utc;
    }
}
