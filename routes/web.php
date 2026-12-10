<?php

declare(strict_types=1);

use App\Http\Controllers\BoardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SprintController;
use App\Http\Controllers\TaskCommentController;
use App\Http\Controllers\TaskSubtaskController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('search', SearchController::class)->name('search');

    Route::patch('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('board/{project?}', [BoardController::class, 'show'])->name('board.show');
    Route::get('backlog/{project?}', [SprintController::class, 'index'])->name('board.backlog');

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

            Route::post('tasks/{task}/subtasks', [TaskSubtaskController::class, 'store'])->name('tasks.subtasks.store');
            Route::patch('tasks/{task}/subtasks/{subtask}/toggle', [TaskSubtaskController::class, 'toggle'])->name('tasks.subtasks.toggle');
            Route::delete('tasks/{task}/subtasks/{subtask}', [TaskSubtaskController::class, 'destroy'])->name('tasks.subtasks.destroy');

            Route::patch('columns/reorder', [BoardController::class, 'reorderColumns'])->name('columns.reorder');

            Route::post('sprints', [SprintController::class, 'store'])->name('sprints.store');
            Route::patch('sprints/{sprint}/start', [SprintController::class, 'start'])->name('sprints.start');
            Route::patch('sprints/{sprint}/complete', [SprintController::class, 'complete'])->name('sprints.complete');
            Route::patch('tasks/{task}/sprint', [SprintController::class, 'assignTask'])->name('tasks.sprint.update');
        });
});

require __DIR__.'/settings.php';
