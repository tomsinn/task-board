<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class DocsController extends Controller
{
    /**
     * Display the internal application documentation & technical overview.
     *
     * Read-only and safe for every authenticated user: only lightweight
     * runtime version metadata is passed as props.
     */
    public function __invoke(): Response
    {
        return Inertia::render('docs/index', [
            'runtime' => [
                'phpVersion' => PHP_VERSION,
                'laravelVersion' => app()->version(),
            ],
        ]);
    }
}
