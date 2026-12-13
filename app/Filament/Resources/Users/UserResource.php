<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static string|\UnitEnum|null $navigationGroup = 'Access Control';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('User Details')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->maxLength(255),

                        Select::make('roles')
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->required(),
                    ]),

                Section::make('Direct Permissions')
                    ->description('Assign individual permissions directly to this user (in addition to role permissions).')
                    ->columns(3)
                    ->columnSpanFull()
                    ->collapsible()
                    ->collapsed()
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
                    ->afterStateHydrated(function (CheckboxList $component, ?User $record) use ($prefix): void {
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
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('roles.name')
                    ->badge()
                    ->searchable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
