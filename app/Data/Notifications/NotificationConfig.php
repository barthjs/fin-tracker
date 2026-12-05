<?php

declare(strict_types=1);

namespace App\Data\Notifications;

/**
 * Settings of a notification target, stored encrypted as an array on the target.
 */
interface NotificationConfig
{
    /**
     * Reads the settings from their stored array, with defaults for missing or invalid values.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
