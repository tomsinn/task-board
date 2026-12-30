<?php

declare(strict_types=1);

use App\Http\Controllers\BoardColumnController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SprintController;
use App\Http\Controllers\TaskCommentController;
use App\Http\Controllers\TaskSubtaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\WikiPageController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('search', SearchController::class)->name('search');

    Route::get('docs', DocsController::class)->name('docs.index');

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
            Route::post('columns', [BoardColumnController::class, 'store'])->name('columns.store');
            Route::patch('columns/{column}', [BoardColumnController::class, 'update'])->name('columns.update');
            Route::delete('columns/{column}', [BoardColumnController::class, 'destroy'])->name('columns.destroy');

            Route::post('sprints', [SprintController::class, 'store'])->name('sprints.store');
            Route::patch('sprints/{sprint}/start', [SprintController::class, 'start'])->name('sprints.start');
            Route::patch('sprints/{sprint}/complete', [SprintController::class, 'complete'])->name('sprints.complete');
            Route::patch('tasks/{task}/sprint', [SprintController::class, 'assignTask'])->name('tasks.sprint.update');
        });

    Route::prefix('time-entries')->name('time-entries.')->group(function () {
        Route::get('/', [TimeEntryController::class, 'index'])->name('index');
        Route::post('/', [TimeEntryController::class, 'store'])->name('store');
        Route::post('start', [TimeEntryController::class, 'start'])->name('start');
        Route::patch('{timeEntry}', [TimeEntryController::class, 'update'])->name('update');
        Route::post('{timeEntry}/stop', [TimeEntryController::class, 'stop'])->name('stop');
        Route::delete('{timeEntry}', [TimeEntryController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('wiki')->name('wiki.')->group(function () {
        Route::get('/', [WikiPageController::class, 'index'])->name('index');
        Route::post('/', [WikiPageController::class, 'store'])->name('store');
        Route::patch('{wikiPage}', [WikiPageController::class, 'update'])->name('update');
        Route::delete('{wikiPage}', [WikiPageController::class, 'destroy'])->name('destroy');
    });

    Route::resource('teams', TeamController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::prefix('clients')->name('clients.')->group(function () {
        Route::get('/', [ClientController::class, 'index'])->name('index');
        Route::post('/', [ClientController::class, 'store'])->name('store');
        Route::patch('{client}', [ClientController::class, 'update'])->name('update');
        Route::delete('{client}', [ClientController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::post('generate', [InvoiceController::class, 'generate'])->name('generate');
        Route::get('{invoice}', [InvoiceController::class, 'show'])->name('show');
        Route::get('{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('pdf');
        Route::post('{invoice}/email', [InvoiceController::class, 'sendEmail'])->name('email.send');
        Route::patch('{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('status.update');
        Route::delete('{invoice}', [InvoiceController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/settings.php';
