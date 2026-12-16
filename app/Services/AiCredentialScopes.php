<?php

namespace App\Services;

final class AiCredentialScopes
{
    public static function ingest(): ?string
    {
        $credential = self::distinct('services.flood_ai.ingest_token');

        return $credential !== null && strlen(trim($credential)) >= 32 ? $credential : null;
    }

    public static function webcamSigning(): ?string
    {
        $credential = self::distinct('services.flood_ai.webcam_signing_key');

        return $credential !== null && strlen(trim($credential)) >= 32 && self::ingest() !== null
            ? $credential : null;
    }

    public static function report(): ?string
    {
        return self::distinct('services.yolo_reports.token');
    }

    private static function distinct(string $purpose): ?string
    {
        $credential = config($purpose);
        if (! is_string($credential) || trim($credential) === '') {
            return null;
        }

        foreach (['services.flood_ai.ingest_token', 'services.flood_ai.webcam_signing_key', 'services.yolo_reports.token'] as $otherPurpose) {
            $other = config($otherPurpose);
            if ($otherPurpose !== $purpose && is_string($other) && hash_equals(trim($credential), trim($other))) {
                return null;
            }
        }

        return $credential;
    }
}
