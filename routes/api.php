<?php

declare(strict_types=1);

use App\Http\Middleware\MarkAsDeprecated;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.')->group(base_path('routes/api/v1.php'));

// Clients from before the versioned prefix keep working until v1 reaches its end of life
Route::middleware(MarkAsDeprecated::class.':2026-12-03')
    ->name('api.unversioned.')
    ->group(base_path('routes/api/v1.php'));
