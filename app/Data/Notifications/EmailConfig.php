<?php

declare(strict_types=1);

namespace App\Data\Notifications;

use Override;

/**
 * Settings of a target that sends notifications by mail, an empty address sends nothing.
 */
final readonly class EmailConfig implements NotificationConfig
{
    private function __construct(
        public string $email,
    ) {}

    /**
     * Creates the settings for the given address.
     */
    public static function make(string $email): self
    {
        return new self($email);
    }

    #[Override]
    public static function fromArray(array $data): self
    {
        return self::make(
            email: isset($data['email']) && is_string($data['email']) ? $data['email'] : '',
        );
    }

    #[Override]
    public function toArray(): array
    {
        return [
            'email' => $this->email,
        ];
    }
}
