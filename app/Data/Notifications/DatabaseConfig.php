<?php

declare(strict_types=1);

namespace App\Data\Notifications;

use Override;

/**
 * Settings of a target that stores notifications in the database, which needs none.
 */
final readonly class DatabaseConfig implements NotificationConfig
{
    private function __construct() {}

    /**
     * Creates the settings.
     */
    public static function make(): self
    {
        return new self;
    }

    #[Override]
    public static function fromArray(array $data): self
    {
        return self::make();
    }

    #[Override]
    public function toArray(): array
    {
        return [];
    }
}
