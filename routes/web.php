<?php

declare(strict_types=1);

use App\Http\Controllers\BoardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskCommentController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('board/{project?}', [BoardController::class, 'show'])->name('board.show');

    Route::prefix('board/{project}')
        ->name('board.')
        ->scopeBindings()
        ->group(function () {
            Route::post('tasks', [BoardController::class, 'store'])->name('tasks.store');
            Route::patch('tasks/reorder', [BoardController::class, 'reorderTasks'])->name('tasks.reorder');
            Route::patch('tasks/{task}', [BoardController::class, 'update'])->name('tasks.update');
            Route::delete('tasks/{task}', [BoardController::class, 'destroy'])->name('tasks.destroy');

            Route::post('tasks/{task}/comments', [TaskCommentController::class, 'store'])->name('tasks.comments.store');
            Route::delete('tasks/{task}/comments/{comment}', [TaskCommentController::class, 'destroy'])->name('tasks.comments.destroy');

            Route::patch('columns/reorder', [BoardController::class, 'reorderColumns'])->name('columns.reorder');
        });
});

require __DIR__.'/settings.php';
