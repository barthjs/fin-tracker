<?php

declare(strict_types=1);

use App\Data\Notifications\GenericWebhookConfig;

it('rejects a content type other than json or form', function (): void {
    expect(fn (): GenericWebhookConfig => GenericWebhookConfig::make(fake()->url(), contentType: 'xml'))
        ->toThrow(InvalidArgumentException::class);
});

it('maps the settings from and to their stored array', function (): void {
    $url = fake()->url();
    $secret = fake()->password();

    $config = GenericWebhookConfig::fromArray([
        'url' => $url,
        'secret' => $secret,
        'verify_ssl' => false,
        'content_type' => 'form',
    ]);

    expect($config->toArray())->toBe([
        'url' => $url,
        'secret' => $secret,
        'verify_ssl' => false,
        'content_type' => 'form',
    ]);
});

it('reads missing and unknown stored values with their defaults', function (): void {
    expect(GenericWebhookConfig::fromArray(['content_type' => 'xml'])->toArray())->toBe([
        'url' => '',
        'secret' => null,
        'verify_ssl' => true,
        'content_type' => 'json',
    ]);
});
