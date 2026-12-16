<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Carbon;

class BmkgNowcastBudget
{
    public const FRESHNESS_SECONDS = 120;

    private const REFRESH_SECONDS = 110;

    private float $deadline;

    public function __construct(private readonly ?Closure $clock = null) {}

    public function start(): void
    {
        $this->deadline = $this->monotonic() + self::REFRESH_SECONDS;
    }

    public function timeout(int $maximum, ?Carbon $fetchedAt = null): int
    {
        $remaining = $this->deadline - $this->monotonic();
        if ($fetchedAt !== null) {
            $remaining = min($remaining, $fetchedAt->getTimestamp() + self::FRESHNESS_SECONDS - (float) now()->format('U.u'));
        }

        return max(0, min($maximum, (int) floor($remaining)));
    }

    private function monotonic(): float
    {
        return $this->clock ? ($this->clock)() : hrtime(true) / 1e9;
    }
}
