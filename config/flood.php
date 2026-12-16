<?php

return [
    // All thresholds here are demonstration settings, never official warning levels.
    'camera_id' => env('FLOOD_WEBCAM_CAMERA_ID'),
    'service_url' => env('FLOOD_WEBCAM_SERVICE_URL', 'http://127.0.0.1:8091'),
    'warning_cm' => env('FLOOD_ALERT_WASPADA_CM'),
    'danger_cm' => env('FLOOD_ALERT_SIAGA_CM'),
    'minimum_confidence' => (float) env('FLOOD_MIN_CONFIDENCE', 0.7),
    'consecutive_frames' => (int) env('FLOOD_CONSECUTIVE_FRAMES', 3),
    'hysteresis_cm' => (float) env('FLOOD_HYSTERESIS_CM', 1),
    'cooldown_seconds' => (int) env('FLOOD_NOTIFICATION_COOLDOWN_SECONDS', 300),
    'fresh_seconds' => (int) env('FLOOD_WEBCAM_FRESH_SECONDS', 10),
    'calibration' => [
        'id' => env('FLOOD_CALIBRATION_ID'),
        'width' => 640, 'height' => 480,
        'bottom_y' => env('FLOOD_CALIBRATION_BOTTOM_Y'),
        'top_y' => env('FLOOD_CALIBRATION_TOP_Y'),
        'gauge_x' => env('FLOOD_CALIBRATION_GAUGE_X'),
        'min_cm' => env('FLOOD_CALIBRATION_MIN_CM'),
        'max_cm' => env('FLOOD_CALIBRATION_MAX_CM'),
        'gauge_tolerance_px' => 15,
    ],
    'fcm_credentials' => env('FLOOD_FCM_CREDENTIALS'),
    'fcm_topic' => env('FLOOD_FCM_TOPIC', 'siaganow-demo-all-users'),
];
