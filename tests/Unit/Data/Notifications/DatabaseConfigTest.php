<?php

declare(strict_types=1);

use App\Data\Notifications\DatabaseConfig;

it('stores no settings', function (): void {
    expect(DatabaseConfig::fromArray([])->toArray())->toBeEmpty();
});
