<?php

declare(strict_types=1);

use App\Data\BudgetUsage;
use Carbon\CarbonImmutable;

it('rejects a period that does not end after its start', function (): void {
    $start = CarbonImmutable::instance(fake()->dateTime());

    expect(fn (): BudgetUsage => BudgetUsage::make(
        periodStart: $start,
        periodEnd: $start,
        budgeted: fake()->randomFloat(2, 1, 1000),
        spent: 0.0,
        remaining: 0.0,
        percentage: 0.0,
    ))->toThrow(InvalidArgumentException::class);
});
