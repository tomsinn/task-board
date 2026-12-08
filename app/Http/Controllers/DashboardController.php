<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildDashboardPropsAction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BuildDashboardPropsAction $buildDashboardProps): Response
    {
        return Inertia::render(
            'dashboard',
            $buildDashboardProps->execute($request->user()),
        );
    }
}
