<?php

namespace App\Services;

use App\Models\FloodAlertEvent;

class FloodNotificationProvenance
{
    /** Clean legacy scenario copy for presentation only. Never change stored events. */
    public static function displayText(?string $value): ?string
    {
        $text = trim((string) $value);
        $text = preg_replace('/^(?:(?:\[SIMULASI\]|Mode latihan|Skenario SiagaNow|Bukan peringatan resmi\.?|Ini adalah pesan uji, bukan peringatan resmi\.?)[\s:·—-]*)+/iu', '', $text);
        $text = trim(preg_replace('/\s*Bukan peringatan resmi\.?$/iu', '', $text));

        if ($text === '' || preg_match('/^(?:test(?:ing)?|tes|uji coba|pesan uji|uji perangkat|data pengujian teknis)\b|jalur evakuasi lokal terpantau dapat dilalui dengan aman|\b(?:BMKG|BNPB|BPBD)\b/iu', $text)) {
            return null;
        }

        if (preg_match('/^Simulasi\s+(.+)$/iu', $text, $matches)) {
            $text = ucfirst($matches[1]);
        }

        return $text;
    }

    public static function displayFields(FloodAlertEvent $event): array
    {
        return [
            'location' => self::displayText($event->location) ?? 'Lokasi belum tersedia',
            'message' => self::displayText($event->message),
        ];
    }

    /** @return array{label: string, push_label: string}|null */
    public static function simulationSource(FloodAlertEvent $event): ?array
    {
        return match ($event->source) {
            'admin_manual_simulation' => ['label' => 'SIMULASI', 'push_label' => 'SIMULASI · Admin manual'],
            'yolo_webcam' => ['label' => 'YOLO', 'push_label' => 'YOLO · Webcam'],
            // The migration also assigned this source to legacy events.
            'ai_webcam' => $event->detection?->is_simulation === true
                ? ['label' => 'AI Webcam', 'push_label' => 'AI Webcam']
                : null,
            default => null,
        };
    }
}
