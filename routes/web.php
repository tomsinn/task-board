<?php

declare(strict_types=1);

use App\Http\Controllers\BoardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('board/{project?}', [BoardController::class, 'show'])->name('board.show');
    Route::post('board/{project}/tasks', [BoardController::class, 'store'])->name('board.tasks.store');
    Route::patch('board/{project}/tasks/reorder', [BoardController::class, 'reorderTasks'])->name('board.tasks.reorder');
    Route::patch('board/{project}/tasks/{task}', [BoardController::class, 'update'])->name('board.tasks.update');
    Route::delete('board/{project}/tasks/{task}', [BoardController::class, 'destroy'])->name('board.tasks.destroy');
    Route::post('board/{project}/tasks/{task}/comments', [BoardController::class, 'storeComment'])->name('board.tasks.comments.store');
    Route::delete('board/{project}/tasks/{task}/comments/{comment}', [BoardController::class, 'destroyComment'])->name('board.tasks.comments.destroy');
    Route::patch('board/{project}/columns/reorder', [BoardController::class, 'reorderColumns'])->name('board.columns.reorder');
});

require __DIR__.'/settings.php';
