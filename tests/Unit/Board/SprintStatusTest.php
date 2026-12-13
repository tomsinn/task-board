<?php

declare(strict_types=1);

use App\Enums\SprintStatus;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('exposes the sprint lifecycle states', function (): void {
    expect(array_map(fn (SprintStatus $status): string => $status->value, SprintStatus::cases()))
        ->toBe(['planning', 'active', 'completed']);
});

test('labels each sprint state', function (SprintStatus $status, string $label): void {
    expect($status->getLabel())->toBe($label);
})->with([
    'planning' => [SprintStatus::Planning, 'Planning'],
    'active' => [SprintStatus::Active, 'Active'],
    'completed' => [SprintStatus::Completed, 'Completed'],
]);

test('colors each sprint state badge', function (SprintStatus $status, string $color): void {
    expect($status->getColor())->toBe($color);
})->with([
    'planning is warning' => [SprintStatus::Planning, 'warning'],
    'active is success' => [SprintStatus::Active, 'success'],
    'completed is info' => [SprintStatus::Completed, 'info'],
]);

test('seeds new projects with default board columns in canonical colors', function (): void {
    $project = Project::factory()->create();

    // There is no PHP BoardColumnColor enum; the canonical color vocabulary
    // lives on the seeded default columns (mirrored by the TS type).
    expect($project->boardColumns->pluck('color')->all())->toBe(['gray', 'info', 'warning', 'success'])
        ->and($project->boardColumns->where('is_completed', true)->pluck('name')->all())->toBe(['Done']);
});
