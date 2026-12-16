<?php

return [
    'active_key_id' => env('REPORT_IDEMPOTENCY_ACTIVE_KEY_ID'),
    'keys' => json_decode((string) env('REPORT_IDEMPOTENCY_KEYS'), true),
];
