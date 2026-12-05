<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Data\Notifications\DatabaseConfig;
use App\Data\Notifications\EmailConfig;
use App\Data\Notifications\GenericWebhookConfig;
use App\Data\Notifications\NotificationConfig;
use App\Enums\NotificationProviderType;

final readonly class NotificationConfigFactory
{
    /**
     * Choose the correct notification config for the given provider type
     *
     * @param  array<string, mixed>  $data
     */
    public static function make(NotificationProviderType $type, array $data): NotificationConfig
    {
        return match ($type) {
            NotificationProviderType::DATABASE => DatabaseConfig::fromArray($data),
            NotificationProviderType::EMAIL => EmailConfig::fromArray($data),
            NotificationProviderType::GENERIC_WEBHOOK => GenericWebhookConfig::fromArray($data),
        };
    }
}
