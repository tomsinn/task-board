<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class WorkspaceQuickLinksWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -1;

    protected string $view = 'filament.widgets.workspace-quick-links-widget';
}
