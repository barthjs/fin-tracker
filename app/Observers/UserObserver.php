<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;

/**
 * Fills defaults of new users that depend on the current request.
 */
final class UserObserver
{
    /**
     * Sets the application locale when the new user has no locale of its own.
     */
    public function creating(User $user): void
    {
        if ($user->getAttribute('locale') !== null) {
            return;
        }

        $user->locale = app()->getLocale();
    }
}
