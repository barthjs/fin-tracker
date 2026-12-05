<?php

declare(strict_types=1);

namespace App\Providers;

use App\Filament\Concerns\HasResourceActions;
use App\Jobs\CompleteExportWithLocale;
use App\Jobs\ExportCsvWithLocale;
use App\Jobs\ImportCsvWithLocale;
use App\Models\PersonalAccessToken;
use App\Services\Oidc\OidcProvider;
use App\Services\Oidc\OidcService;
use BezhanSalleh\LanguageSwitch\Events\LocaleChanged;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Carbon\CarbonImmutable;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Filament\Actions\Exports\Jobs\CompleteExport;
use Filament\Actions\Exports\Jobs\ExportCsv as BaseExportCsv;
use Filament\Actions\Imports\Jobs\ImportCsv as BaseImportCsv;
use Filament\Facades\Filament;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\Support\View\Components\ModalComponent;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;
use SocialiteProviders\Manager\SocialiteWasCalled;

final class AppServiceProvider extends ServiceProvider
{
    use HasResourceActions;

    public function register(): void
    {
        $this->app->bind(BaseImportCsv::class, ImportCsvWithLocale::class);
        $this->app->bind(BaseExportCsv::class, ExportCsvWithLocale::class);
        $this->app->bind(CompleteExport::class, CompleteExportWithLocale::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureModels();
        $this->configureApi();
        $this->configureAuth();
        $this->configureFilament();
    }

    private function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(app()->isProduction());

        Model::shouldBeStrict();

        // @codeCoverageIgnoreStart
        Password::defaults(fn (): ?Password => app()->isProduction() ? Password::min(12) : null);
        // @codeCoverageIgnoreEnd
    }

    private function configureModels(): void
    {
        Model::unguard();

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }

    private function configureApi(): void
    {
        // Scramble only calls the transformers while it generates the documentation
        // @codeCoverageIgnoreStart
        Scramble::configure()
            ->preferPatchMethod()
            ->withDocumentTransformers(function (OpenApi $openApi): void {
                /** @var SecurityScheme $scheme */
                $scheme = SecurityScheme::http('bearer');

                $openApi->secure($scheme);
            });
        // @codeCoverageIgnoreEnd
    }

    private function configureAuth(): void
    {
        Event::listen(function (SocialiteWasCalled $event): void {
            $oidcService = $this->app->make(OidcService::class);

            foreach (array_keys($oidcService->getEnabledProviders()) as $provider) {
                $class = 'SocialiteProviders\\'.str($provider)->studly().'\\Provider';

                // @codeCoverageIgnoreStart
                if (class_exists($class)) {
                    $event->extendSocialite($provider, $class);

                    continue;
                }

                // @codeCoverageIgnoreEnd

                if (config()->boolean('services.oidc.oidc_enabled')) {
                    $event->extendSocialite($provider, OidcProvider::class);
                }
            }
        });
    }

    private function configureFilament(): void
    {
        Filament::serving(function (): void {
            // @codeCoverageIgnoreStart
            Event::listen(function (LocaleChanged $event): void {
                if (auth()->check()) {
                    auth()->user()->setLocale($event->locale);
                } else {
                    Session::put('locale', $event->locale);
                }
            });
            // @codeCoverageIgnoreEnd

            FilamentAsset::register([
                Js::make('main', Vite::asset('resources/js/main.ts'))->module(),
            ]);

            FilamentView::registerRenderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => Blade::render('<x-auth.oidc mode="login" />'),
            );

            FilamentView::registerRenderHook(
                PanelsRenderHook::AUTH_REGISTER_FORM_AFTER,
                fn (): string => Blade::render('<x-auth.oidc mode="register" />'),
            );

            ModalComponent::closedByClickingAway(! app()->isProduction());

            Table::configureUsing(fn (Table $table): Table => $table
                ->paginationPageOptions([10, 25, 50, 100, 'all'])
                ->extremePaginationLinks()
                ->reorderableColumns()
                ->deferColumnManager(false)
                ->defaultSort('name')
                ->persistSortInSession()
                ->striped()
                ->deferFilters(false)
                ->persistFiltersInSession()
                ->recordActions([
                    self::tableEditAction(),
                    self::tableDeleteAction(),
                ])
                ->emptyStateDescription(null)
            );
        });

        LanguageSwitch::configureUsing(function (LanguageSwitch $switch): void {
            $switch
                ->visible(outsidePanels: true)
                ->locales(['de', 'en']);
        });
    }
}
