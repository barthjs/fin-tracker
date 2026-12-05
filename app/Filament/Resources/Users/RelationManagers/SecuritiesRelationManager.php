<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Concerns\HasResourceActions;
use App\Filament\Resources\Securities\SecurityResource;
use App\Models\Security;
use App\Models\User;
use BackedEnum;
use Exception;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @codeCoverageIgnore
 */
final class SecuritiesRelationManager extends RelationManager
{
    use HasResourceActions;

    protected static string $relationship = 'securities';

    protected static string|BackedEnum|null $icon = 'tabler-file-percent';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return Str::ucfirst(__('security.plural_label'));
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): string
    {
        /** @var Security $ownerRecord */
        return (string) Security::query()->withoutGlobalScopes()->where('user_id', $ownerRecord->id)->count();
    }

    public function form(Schema $schema): Schema
    {
        return SecurityResource::form($schema);
    }

    /**
     * @throws Exception
     */
    public function table(Table $table): Table
    {
        /** @var User $owner */
        $owner = $this->getOwnerRecord();
        $userId = $owner->id;

        return SecurityResource::table($table)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutGlobalScopes())
            ->headerActions([
                self::tableCreateAction()
                    ->mutateDataUsing(function (array $data) use ($userId): array {
                        $data['user_id'] = $userId;

                        return $data;
                    }),
            ]);
    }
}
