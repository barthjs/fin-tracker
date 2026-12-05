<?php

declare(strict_types=1);

use App\Data\Notifications\EmailConfig;

it('maps the address from and to its stored array', function (): void {
    $email = fake()->safeEmail();

    expect(EmailConfig::fromArray(['email' => $email])->toArray())->toBe(['email' => $email])
        ->and(EmailConfig::fromArray([])->email)->toBeEmpty();
});
