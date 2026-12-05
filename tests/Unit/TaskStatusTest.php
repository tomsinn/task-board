<?php

declare(strict_types=1);

use App\Enums\TaskStatus;

it('has the expected cases with backing values', function () {
    expect(TaskStatus::cases())->toBe([
        TaskStatus::Todo,
        TaskStatus::InProgress,
        TaskStatus::Done,
    ])
        ->and(TaskStatus::Todo->value)->toBe('todo')
        ->and(TaskStatus::InProgress->value)->toBe('in_progress')
        ->and(TaskStatus::Done->value)->toBe('done');
});

it('can be created from a backing value', function () {
    expect(TaskStatus::from('in_progress'))->toBe(TaskStatus::InProgress)
        ->and(TaskStatus::tryFrom('invalid'))->toBeNull();
});

it('returns a human-readable label for each case', function () {
    expect(TaskStatus::Todo->label())->toBe('To Do')
        ->and(TaskStatus::InProgress->label())->toBe('In Progress')
        ->and(TaskStatus::Done->label())->toBe('Done');
});
