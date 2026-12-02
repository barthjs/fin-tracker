<?php

declare(strict_types=1);

use App\Models\User;

it('sets the application locale when a user is created without one', function (): void {
    app()->setLocale('de');

    $user = User::factory()->create(['locale' => null]);

    expect($user->fresh()?->locale)->toBe('de');
});
