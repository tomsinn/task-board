<?php

declare(strict_types=1);

namespace App\Filament\Resources\Epics\Pages;

use App\Filament\Resources\Epics\EpicResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEpic extends CreateRecord
{
    protected static string $resource = EpicResource::class;
}
