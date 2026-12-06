<?php

declare(strict_types=1);

namespace App\Filament\Resources\Epics;

use App\Filament\Resources\Epics\Pages\CreateEpic;
use App\Filament\Resources\Epics\Pages\EditEpic;
use App\Filament\Resources\Epics\Pages\ListEpics;
use App\Filament\Resources\Epics\RelationManagers\TasksRelationManager;
use App\Filament\Resources\Epics\Schemas\EpicForm;
use App\Filament\Resources\Epics\Tables\EpicsTable;
use App\Models\Epic;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EpicResource extends Resource
{
    protected static ?string $model = Epic::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Project Management';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return EpicForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EpicsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            TasksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEpics::route('/'),
            'create' => CreateEpic::route('/create'),
            'edit' => EditEpic::route('/{record}/edit'),
        ];
    }
}
