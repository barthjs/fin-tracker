<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use Filament\Actions\Exports\Jobs\CompleteExport;
use Illuminate\Support\Number;

final class CompleteExportWithLocale extends CompleteExport
{
    /**
     * @codeCoverageIgnore Thin locale wrapper; only runs inside the Filament export batch pipeline.
     */
    public function handle(): void
    {
        // CompleteExport inherits every member from the deprecated ExportCompletion, which it replaces
        /** @var User $user */
        $user = $this->getExport()->user; // @phpstan-ignore method.deprecatedClass

        app()->setLocale($user->locale);
        Number::useLocale($user->locale);

        parent::handle();
    }
}
