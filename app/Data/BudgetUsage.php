<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Spending of a budget within one period, the period end is exclusive.
 */
final readonly class BudgetUsage
{
    private function __construct(
        public CarbonImmutable $periodStart,
        public CarbonImmutable $periodEnd,
        public float $budgeted,
        public float $spent,
        public float $remaining,
        public float $percentage,
    ) {}

    /**
     * Creates the usage of one period and rejects a period that does not end after its start.
     */
    public static function make(
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
        float $budgeted,
        float $spent,
        float $remaining,
        float $percentage,
    ): self {
        throw_unless($periodEnd->greaterThan($periodStart), InvalidArgumentException::class, 'The period must end after it starts.');

        return new self($periodStart, $periodEnd, $budgeted, $spent, $remaining, $percentage);
    }

    /**
     * Returns the last day that belongs to the period, since the period end is exclusive.
     */
    public function lastDay(): CarbonImmutable
    {
        return $this->periodEnd->subDay();
    }

    /**
     * Whether the spending has reached or passed the given percentage threshold.
     */
    public function hasReachedThreshold(int $threshold): bool
    {
        return $this->percentage >= $threshold;
    }
}
