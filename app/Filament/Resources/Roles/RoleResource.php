<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $recordTitleAttribute = 'Role';

    protected static string|\UnitEnum|null $navigationGroup = 'Access Control';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Role Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('guard_name')
                            ->default('web')
                            ->required()
                            ->maxLength(255),
                    ]),

                Section::make('Permissions')
                    ->description('Select the permissions granted to users with this role.')
                    ->columns(3)
                    ->columnSpanFull()
                    ->collapsible()
                    ->schema(static::makePermissionCards()),
            ]);
    }

    /**
     * Build one permission card per module prefix found in the permissions table.
     *
     * @return array<int, Section>
     */
    protected static function makePermissionCards(): array
    {
        $preferredPrefixes = ['panel', 'users', 'posts'];

        $prefixes = Permission::query()
            ->pluck('name')
            ->map(fn (string $name): string => Str::before($name, '.'))
            ->unique()
            ->values();

        $orderedPrefixes = collect($preferredPrefixes)
            ->filter(fn (string $prefix): bool => $prefixes->contains($prefix))
            ->merge(
                $prefixes
                    ->reject(fn (string $prefix): bool => in_array($prefix, $preferredPrefixes, true))
                    ->sort()
                    ->values()
            )
            ->values();

        return $orderedPrefixes
            ->map(fn (string $prefix): Section => static::makePermissionCard(
                $prefix,
                match ($prefix) {
                    'panel' => 'Panel Access',
                    default => Str::headline($prefix),
                },
            ))
            ->all();
    }

    protected static function makePermissionCard(string $prefix, string $heading): Section
    {
        return Section::make($heading)
            ->schema([
                CheckboxList::make("permissions_{$prefix}")
                    ->hiddenLabel()
                    ->options(
                        fn (): array => Permission::query()
                            ->where('name', 'like', "{$prefix}.%")
                            ->pluck('name', 'id')
                            ->mapWithKeys(fn (string $name, int $id): array => [
                                $id => Str::headline(Str::after($name, "{$prefix}.")),
                            ])
                            ->toArray()
                    )
                    ->afterStateHydrated(function (CheckboxList $component, ?Role $record) use ($prefix): void {
                        if (! $record) {
                            return;
                        }

                        $component->state(
                            $record->permissions()
                                ->where('name', 'like', "{$prefix}.%")
                                ->pluck('id')
                                ->map(fn ($id): string => (string) $id)
                                ->toArray()
                        );
                    })
                    ->dehydrated(false)
                    ->bulkToggleable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('guard_name')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('permissions_count')
                    ->counts('permissions')
                    ->label('Permissions')
                    ->sortable(),

                TextColumn::make('users_count')
                    ->counts('users')
                    ->label('Users')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => $record->name === 'super-admin'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
