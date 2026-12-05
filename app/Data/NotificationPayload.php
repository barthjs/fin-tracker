<?php

declare(strict_types=1);

namespace App\Data;

use Illuminate\Contracts\Support\Arrayable;
use InvalidArgumentException;

/**
 * @implements Arrayable<string, mixed>
 */
final readonly class NotificationPayload implements Arrayable
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    private function __construct(
        public string $title,
        public string $body,
        public array $metadata,
    ) {}

    /**
     * Creates a payload and rejects an empty title.
     *
     * @param  array<string, mixed>  $metadata
     */
    public static function make(string $title, string $body, array $metadata = []): self
    {
        throw_if(mb_trim($title) === '', InvalidArgumentException::class, 'The title must not be empty.');

        return new self($title, $body, $metadata);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            ...($this->metadata !== [] ? ['meta' => $this->metadata] : []),
            'timestamp' => now()->toIso8601String(),
            'version' => config('app.version'),
        ];
    }
}
