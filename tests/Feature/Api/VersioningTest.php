<?php

declare(strict_types=1);

use App\Enums\ApiAbility;
use App\Enums\Currency;
use App\Models\Account;
use App\Models\User;
use Dedoc\Scramble\Generator;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

test('unversioned routes serve the same api and are marked as deprecated', function (): void {
    $user = User::factory()->verified()->create();
    $account = Account::factory()->create(['user_id' => $user->id]);
    actingAsWithAbilities($user, ApiAbility::ACCOUNT->all());

    getJson(route('api.accounts.show', $account))
        ->assertOk()
        ->assertHeaderMissing('Deprecation');

    getJson('/api/accounts/'.$account->id)
        ->assertOk()
        ->assertHeader('Deprecation')
        ->assertJsonPath('data.id', $account->id);

    postJson('/api/accounts', [
        'name' => fake()->words(2, true),
        'currency' => Currency::EUR->value,
        'color' => fake()->hexColor(),
    ])
        ->assertCreated()
        ->assertHeader('Deprecation');
});

test('api reference only contains the versioned routes', function (): void {
    $versionedUris = collect(Route::getRoutes()->getRoutes())
        ->map(fn (RouteDefinition $route): string => $route->uri())
        ->filter(fn (string $uri): bool => str_starts_with($uri, 'api/v1/'))
        ->unique();

    $document = resolve(Generator::class)();

    expect($document['servers'][0]['url'])->toEndWith('/api/v1')
        ->and($document['paths'])->toHaveCount($versionedUris->count());
});
