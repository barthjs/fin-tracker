<?php

declare(strict_types=1);

use App\Services\Oidc\OidcProvider;

arch()->preset()->php();
arch()->preset()->laravel()->ignoring([
    'App\Http\Controllers',
    'App\Notifications\Channels',
    'App\Providers\Filament',
]);
arch()->preset()->security();

arch('actions')
    ->expect('App\Actions')
    ->toBeReadonly()
    ->toBeInvokable();

arch('controllers')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller')
    ->not->toBeUsed();

arch('dtos')
    ->expect('App\Data')
    ->classes()->toBeReadonly()
    ->classes()->toHaveMethod('make');

arch('dtos and enums depend on no other layer')
    ->expect(['App\Data', 'App\Enums'])
    ->not->toUse(['App\Actions', 'App\Http', 'App\Models', 'App\Services']);

// The OIDC provider extends the mutable provider of Socialite
arch('services')
    ->expect('App\Services')
    ->classes()
    ->toBeReadonly()
    ->ignoring(OidcProvider::class);

arch('strict mode')
    ->expect('App')
    ->toUseStrictEquality()
    ->toUseStrictTypes()
    ->classes()->toBeFinal();
