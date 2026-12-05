<?php

declare(strict_types=1);

namespace App\Data\Notifications;

use InvalidArgumentException;
use Override;

/**
 * Settings of a target that posts notifications to a webhook, an empty URL sends nothing.
 */
final readonly class GenericWebhookConfig implements NotificationConfig
{
    /** @var list<string> */
    private const array CONTENT_TYPES = [
        'json',
        'form',
    ];

    private function __construct(
        public string $url,
        public ?string $secret,
        public bool $verifySsl,
        public string $contentType,
    ) {}

    /**
     * Creates the settings and rejects a content type other than json or form.
     */
    public static function make(string $url, ?string $secret = null, bool $verifySsl = true, string $contentType = 'json'): self
    {
        throw_unless(in_array($contentType, self::CONTENT_TYPES, true), InvalidArgumentException::class, 'The content type must be json or form.');

        return new self($url, $secret, $verifySsl, $contentType);
    }

    #[Override]
    public static function fromArray(array $data): self
    {
        $contentType = $data['content_type'] ?? null;

        return self::make(
            url: isset($data['url']) && is_string($data['url']) ? $data['url'] : '',
            secret: isset($data['secret']) && is_string($data['secret']) ? $data['secret'] : null,
            verifySsl: ! isset($data['verify_ssl']) || $data['verify_ssl'] === true,
            contentType: is_string($contentType) && in_array($contentType, self::CONTENT_TYPES, true) ? $contentType : 'json',
        );
    }

    #[Override]
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'secret' => $this->secret,
            'verify_ssl' => $this->verifySsl,
            'content_type' => $this->contentType,
        ];
    }
}
