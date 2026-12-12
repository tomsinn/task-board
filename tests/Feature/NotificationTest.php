<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Seed the standard permissions and roles.
 */
function notificationRole(): void
{
    (new PermissionSeeder)->run();
    (new RoleSeeder)->run();
}

/**
 * Create a project attached to a team the given users belong to.
 */
function notificationProject(User ...$members): Project
{
    $project = Project::factory()->create();
    $team = Team::factory()->create();

    $project->teams()->attach($team);
    $team->users()->attach(collect($members)->pluck('id'));

    return $project;
}

test('creating a task assigned to another user notifies the assignee', function (): void {
    $actor = User::factory()->create();
    $assignee = User::factory()->create();
    $project = notificationProject($actor, $assignee);

    $this->actingAs($actor);
    $task = Task::factory()->for($project)->create(['assignee_id' => $assignee->id]);

    $notification = $assignee->notifications()->sole();

    expect($notification->type)->toBe(TaskAssignedNotification::class)
        ->and($notification->data['kind'])->toBe('task_assigned')
        ->and($notification->data['task_id'])->toBe($task->id)
        ->and($notification->data['task_key'])->toBe($task->key)
        ->and($notification->data['project_id'])->toBe($project->id)
        ->and($notification->data['actor_name'])->toBe($actor->name)
        ->and($actor->notifications()->count())->toBe(0);
});

test('updating a task assignee notifies the new assignee', function (): void {
    $actor = User::factory()->create();
    $assignee = User::factory()->create();
    $project = notificationProject($actor, $assignee);
    $task = Task::factory()->for($project)->create();

    $this->actingAs($actor);
    $task->update(['assignee_id' => $assignee->id]);

    expect($assignee->notifications()->count())->toBe(1)
        ->and($assignee->notifications()->sole()->data['kind'])->toBe('task_assigned')
        ->and($actor->notifications()->count())->toBe(0);
});

test('self-assignment does not notify the acting user', function (): void {
    $user = User::factory()->create();
    $project = notificationProject($user);

    $this->actingAs($user);
    Task::factory()->for($project)->create(['assignee_id' => $user->id]);

    $task = Task::factory()->for($project)->create();
    $task->update(['assignee_id' => $user->id]);

    $this->assertDatabaseCount('notifications', 0);
});

test('commenting on a task notifies the assignee and reporter but not the commenter', function (): void {
    notificationRole();
    $commenter = User::factory()->create();
    $commenter->assignRole('member');
    $assignee = User::factory()->create();
    $reporter = User::factory()->create();
    $project = notificationProject($commenter, $assignee, $reporter);
    $task = Task::factory()->for($project)->create();
    $task->forceFill([
        'assignee_id' => $assignee->id,
        'reporter_id' => $reporter->id,
    ])->saveQuietly();

    $this->actingAs($commenter)
        ->post(route('board.tasks.comments.store', ['project' => $project->id, 'task' => $task->id]), [
            'body' => 'Any updates here?',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $notification = $assignee->notifications()->sole();

    expect($assignee->notifications()->count())->toBe(1)
        ->and($reporter->notifications()->count())->toBe(1)
        ->and($commenter->notifications()->count())->toBe(0)
        ->and($notification->data['kind'])->toBe('task_commented')
        ->and($notification->data['task_id'])->toBe($task->id)
        ->and($notification->data['actor_name'])->toBe($commenter->name)
        ->and($notification->data['comment_excerpt'])->toBe('Any updates here?');
});

test('a user who is both assignee and reporter receives a single comment notification', function (): void {
    notificationRole();
    $commenter = User::factory()->create();
    $commenter->assignRole('member');
    $assignee = User::factory()->create();
    $project = notificationProject($commenter, $assignee);
    $task = Task::factory()->for($project)->create();
    $task->forceFill([
        'assignee_id' => $assignee->id,
        'reporter_id' => $assignee->id,
    ])->saveQuietly();

    $this->actingAs($commenter)
        ->post(route('board.tasks.comments.store', ['project' => $project->id, 'task' => $task->id]), [
            'body' => 'Ping',
        ])
        ->assertRedirect();

    $this->assertDatabaseCount('notifications', 1);
    expect($assignee->notifications()->sole()->data['kind'])->toBe('task_commented');
});

test('the dashboard shares the notification summary for authenticated users', function (): void {
    $user = User::factory()->create();
    $project = notificationProject($user);
    Task::factory()->for($project)->create(['assignee_id' => $user->id]);

    $this->actingAs($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notifications')
            ->where('notifications.unreadCount', 1)
            ->has('notifications.items', 1)
            ->where('notifications.items.0.data.kind', 'task_assigned')
            ->where('notifications.items.0.data.project_id', $project->id)
            ->where('notifications.items.0.read_at', null));
});

test('a user can mark their own notification as read', function (): void {
    $user = User::factory()->create();
    $project = notificationProject($user);
    Task::factory()->for($project)->create(['assignee_id' => $user->id]);

    $notification = $user->notifications()->sole();

    $this->actingAs($user)
        ->patch(route('notifications.read', $notification->id))
        ->assertRedirect();

    expect($notification->fresh()?->read_at)->not->toBeNull();
});

test('a user can mark all of their notifications as read', function (): void {
    $user = User::factory()->create();
    $project = notificationProject($user);
    $otherProject = notificationProject($user);
    Task::factory()->for($project)->create(['assignee_id' => $user->id]);
    Task::factory()->for($otherProject)->create(['assignee_id' => $user->id]);

    expect($user->unreadNotifications()->count())->toBe(2);

    $this->actingAs($user)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($user->notifications()->count())->toBe(2);
});

test('a user cannot mark another users notification as read', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $project = notificationProject($owner);
    Task::factory()->for($project)->create(['assignee_id' => $owner->id]);

    $notification = $owner->notifications()->sole();

    $this->actingAs($intruder)
        ->patch(route('notifications.read', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()?->read_at)->toBeNull();
});
