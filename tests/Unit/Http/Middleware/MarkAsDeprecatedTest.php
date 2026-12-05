<?php

declare(strict_types=1);

use App\Http\Middleware\MarkAsDeprecated;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

describe('handle', function (): void {
    test('sets the deprecation date as a unix timestamp', function (): void {
        $deprecatedAt = CarbonImmutable::instance(fake()->dateTime())->startOfDay();

        $response = new MarkAsDeprecated()->handle(new Request(), fn (): Response => new Response(), $deprecatedAt->toDateString());

        expect($response->headers->get('Deprecation'))->toBe('@'.$deprecatedAt->utc()->getTimestamp())
            ->and($response->headers->has('Sunset'))->toBeFalse();
    });

    test('sets the sunset date as an http date', function (): void {
        $deprecatedAt = CarbonImmutable::instance(fake()->dateTime())->startOfDay();
        $sunsetAt = $deprecatedAt->addDays(fake()->numberBetween(1, 365));

        $response = new MarkAsDeprecated()->handle(new Request(), fn (): Response => new Response(), $deprecatedAt->toDateString(), $sunsetAt->toDateString());

        expect($response->headers->get('Sunset'))->toBe($sunsetAt->utc()->toRfc7231String());
    });
});
