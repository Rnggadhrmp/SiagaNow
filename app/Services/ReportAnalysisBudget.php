<?php

namespace App\Services;

use Closure;
use RuntimeException;

final class ReportAnalysisBudget
{
    private const DEADLINE_SECONDS = 120;
    private const FINALIZATION_RESERVE_SECONDS = 10;
    private const IMAGE_TIMEOUT_SECONDS = 20;

    private readonly Closure $clock;
    private readonly int $workDeadline;

    public function __construct(?Closure $clock = null)
    {
        $this->clock = $clock ?? static fn (): int => hrtime(true);
        $this->workDeadline = ($this->clock)()
            + (self::DEADLINE_SECONDS - self::FINALIZATION_RESERVE_SECONDS) * 1_000_000_000;
    }

    public function requestTimeout(): int
    {
        $remaining = $this->remainingNanoseconds();
        if ($remaining < 2_000_000_000) {
            throw new RuntimeException('analysis_budget_exhausted');
        }

        return min(self::IMAGE_TIMEOUT_SECONDS, intdiv($remaining, 1_000_000_000));
    }

    public function ensureWorkTimeRemains(): void
    {
        if ($this->remainingNanoseconds() <= 0) {
            throw new RuntimeException('analysis_budget_exhausted');
        }
    }

    private function remainingNanoseconds(): int
    {
        return $this->workDeadline - ($this->clock)();
    }
}
