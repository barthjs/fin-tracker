<?php

declare(strict_types=1);

use App\Data\NotificationPayload;

it('rejects an empty title', function (): void {
    expect(fn (): NotificationPayload => NotificationPayload::make(' ', fake()->sentence()))
        ->toThrow(InvalidArgumentException::class);
});

it('builds the array of the payload with the metadata only when there is some', function (): void {
    $withMeta = NotificationPayload::make('Title', 'Body', ['key' => 'value']);
    $withoutMeta = NotificationPayload::make('Title', 'Body');

    expect($withMeta->toArray())
        ->toMatchArray(['title' => 'Title', 'body' => 'Body', 'meta' => ['key' => 'value']])
        ->toHaveKeys(['timestamp', 'version'])
        ->and($withoutMeta->toArray())->not->toHaveKey('meta');
});
