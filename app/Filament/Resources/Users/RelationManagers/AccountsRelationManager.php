<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Concerns\HasResourceActions;
use App\Filament\Resources\Accounts\AccountResource;
use App\Models\Account;
use App\Models\User;
use App\Services\AccountService;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @codeCoverageIgnore
 */
final class AccountsRelationManager extends RelationManager
{
    use HasResourceActions;

    protected static string $relationship = 'accounts';

    protected static string|BackedEnum|null $icon = 'tabler-building-bank';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return Str::ucfirst(__('account.plural_label'));
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): string
    {
        /** @var Account $ownerRecord */
        return (string) Account::query()->withoutGlobalScopes()->where('user_id', $ownerRecord->id)->count();
    }

    public function form(Schema $schema): Schema
    {
        // Notification targets belong to the current user, so an admin must not assign them to another user's account
        return $schema->components(AccountResource::getFormFields(withNotifications: false));
    }

    public function table(Table $table): Table
    {
        /** @var User $owner */
        $owner = $this->getOwnerRecord();
        $userId = $owner->id;

        return AccountResource::table($table)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withoutGlobalScopes())
            ->headerActions([
                self::tableCreateAction()
                    ->mutateDataUsing(function (array $data) use ($userId): array {
                        $data['user_id'] = $userId;

                        return $data;
                    })
                    // @phpstan-ignore-next-line
                    ->using(fn (AccountService $service, array $data): Account => $service->create($data)),
            ]);
    }
}
