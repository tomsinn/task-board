<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Team;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WikiPage;
use App\Policies\ClientPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\ProjectPolicy;
use App\Policies\TimeEntryPolicy;
use App\Policies\WikiPagePolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Create a team, optionally attached to a project, with the given users
 * attached as members.
 *
 * @param  array<int, User>  $members
 */
function policyTeam(?Project $project = null, User ...$members): Team
{
    $team = Team::factory()->create();

    if ($project !== null) {
        $project->teams()->attach($team);
    }

    if ($members !== []) {
        $team->users()->attach(collect($members)->pluck('id'));
    }

    return $team;
}

describe('ClientPolicy', function (): void {
    test('admins access any client regardless of team membership', function (string $role): void {
        $user = createUserWithRole($role);
        $client = Client::factory()->create();

        $policy = new ClientPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $client))->toBeTrue()
            ->and($policy->create($user, $client->team))->toBeTrue()
            ->and($policy->update($user, $client))->toBeTrue()
            ->and($policy->delete($user, $client))->toBeTrue();
    })->with(['super-admin', 'admin']);

    test('an editor on the client team manages clients', function (): void {
        $user = createUserWithRole('editor');
        $client = Client::factory()->for(policyTeam(null, $user))->create();

        $policy = new ClientPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $client))->toBeTrue()
            ->and($policy->create($user, $client->team))->toBeTrue()
            ->and($policy->update($user, $client))->toBeTrue()
            ->and($policy->delete($user, $client))->toBeTrue();
    });

    test('a member on the client team can only view clients', function (): void {
        $user = createUserWithRole('member');
        $client = Client::factory()->for(policyTeam(null, $user))->create();

        $policy = new ClientPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $client))->toBeTrue()
            ->and($policy->create($user, $client->team))->toBeFalse()
            ->and($policy->update($user, $client))->toBeFalse()
            ->and($policy->delete($user, $client))->toBeFalse();
    });

    test('a viewer cannot access clients even on their team', function (): void {
        $user = createUserWithRole('viewer');
        $client = Client::factory()->for(policyTeam(null, $user))->create();

        $policy = new ClientPolicy;

        expect($policy->viewAny($user))->toBeFalse()
            ->and($policy->view($user, $client))->toBeFalse()
            ->and($policy->create($user, $client->team))->toBeFalse()
            ->and($policy->update($user, $client))->toBeFalse()
            ->and($policy->delete($user, $client))->toBeFalse();
    });

    test('an editor outside the client team cannot access clients', function (): void {
        $user = createUserWithRole('editor');
        $client = Client::factory()->create();

        $policy = new ClientPolicy;

        expect($policy->viewAny($user))->toBeFalse()
            ->and($policy->view($user, $client))->toBeFalse()
            ->and($policy->create($user, $client->team))->toBeFalse()
            ->and($policy->update($user, $client))->toBeFalse()
            ->and($policy->delete($user, $client))->toBeFalse();
    });

});
describe('InvoicePolicy', function (): void {
    test('admins manage draft invoices but cannot delete sent ones', function (string $role): void {
        $user = createUserWithRole($role);
        $draft = Invoice::factory()->create();
        $sent = Invoice::factory()->sent()->create();

        $policy = new InvoicePolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $draft))->toBeTrue()
            ->and($policy->create($user, $draft->team))->toBeTrue()
            ->and($policy->updateStatus($user, $draft))->toBeTrue()
            ->and($policy->delete($user, $draft))->toBeTrue()
            ->and($policy->delete($user, $sent))->toBeFalse();
    })->with(['super-admin', 'admin']);

    test('an editor on the invoice team moves invoices through their lifecycle', function (): void {
        $user = createUserWithRole('editor');
        $draft = Invoice::factory()->for(policyTeam(null, $user))->create();
        $sent = Invoice::factory()->for($draft->team)->sent()->create();

        $policy = new InvoicePolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $draft))->toBeTrue()
            ->and($policy->create($user, $draft->team))->toBeTrue()
            ->and($policy->updateStatus($user, $draft))->toBeTrue()
            ->and($policy->delete($user, $draft))->toBeTrue()
            ->and($policy->delete($user, $sent))->toBeFalse();
    });

    test('a member on the invoice team can only view invoices', function (): void {
        $user = createUserWithRole('member');
        $draft = Invoice::factory()->for(policyTeam(null, $user))->create();

        $policy = new InvoicePolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $draft))->toBeTrue()
            ->and($policy->create($user, $draft->team))->toBeFalse()
            ->and($policy->updateStatus($user, $draft))->toBeFalse()
            ->and($policy->delete($user, $draft))->toBeFalse();
    });

    test('a viewer cannot access invoices even on their team', function (): void {
        $user = createUserWithRole('viewer');
        $draft = Invoice::factory()->for(policyTeam(null, $user))->create();

        $policy = new InvoicePolicy;

        expect($policy->viewAny($user))->toBeFalse()
            ->and($policy->view($user, $draft))->toBeFalse()
            ->and($policy->create($user, $draft->team))->toBeFalse()
            ->and($policy->updateStatus($user, $draft))->toBeFalse()
            ->and($policy->delete($user, $draft))->toBeFalse();
    });
});

describe('WikiPagePolicy', function (): void {
    test('admins access any wiki page regardless of team membership', function (string $role): void {
        $user = createUserWithRole($role);
        $page = WikiPage::factory()->create();

        $policy = new WikiPagePolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $page))->toBeTrue()
            ->and($policy->create($user, $page->team))->toBeTrue()
            ->and($policy->update($user, $page))->toBeTrue()
            ->and($policy->delete($user, $page))->toBeTrue();
    })->with(['super-admin', 'admin']);

    test('a team member with wiki permissions manages pages', function (string $role): void {
        $user = createUserWithRole($role);
        $page = WikiPage::factory()->for(policyTeam(null, $user))->create();

        $policy = new WikiPagePolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $page))->toBeTrue()
            ->and($policy->create($user, $page->team))->toBeTrue()
            ->and($policy->update($user, $page))->toBeTrue()
            ->and($policy->delete($user, $page))->toBeTrue();
    })->with(['editor', 'member']);

    test('a viewer on the team can view but not manage pages', function (): void {
        $user = createUserWithRole('viewer');
        $page = WikiPage::factory()->for(policyTeam(null, $user))->create();

        $policy = new WikiPagePolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $page))->toBeTrue()
            ->and($policy->create($user, $page->team))->toBeFalse()
            ->and($policy->update($user, $page))->toBeFalse()
            ->and($policy->delete($user, $page))->toBeFalse();
    });

    test('an editor outside the page team sees the wiki index but not the pages', function (): void {
        $user = createUserWithRole('editor');
        $page = WikiPage::factory()->create();

        $policy = new WikiPagePolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $page))->toBeFalse()
            ->and($policy->create($user, $page->team))->toBeFalse()
            ->and($policy->update($user, $page))->toBeFalse()
            ->and($policy->delete($user, $page))->toBeFalse();
    });
});
describe('TimeEntryPolicy', function (): void {
    test('admins manage any time entry regardless of ownership', function (string $role): void {
        $user = createUserWithRole($role);
        $entry = TimeEntry::factory()->create();
        $project = Project::factory()->create();

        $policy = new TimeEntryPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $entry))->toBeTrue()
            ->and($policy->update($user, $entry))->toBeTrue()
            ->and($policy->delete($user, $entry))->toBeTrue()
            ->and($policy->create($user, $project))->toBeTrue();
    })->with(['super-admin', 'admin']);

    test('a team member manages only their own time entries', function (string $role): void {
        $user = createUserWithRole($role);
        $team = policyTeam(null, $user);
        $project = Project::factory()->create();
        $project->teams()->attach($team);

        $own = TimeEntry::factory()->for($user)->for($project)->create();
        $intruder = TimeEntry::factory()->for($project)->create();

        $policy = new TimeEntryPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $own))->toBeTrue()
            ->and($policy->view($user, $intruder))->toBeFalse()
            ->and($policy->update($user, $own))->toBeTrue()
            ->and($policy->update($user, $intruder))->toBeFalse()
            ->and($policy->delete($user, $own))->toBeTrue()
            ->and($policy->delete($user, $intruder))->toBeFalse()
            ->and($policy->create($user, $project))->toBeTrue();
    })->with(['editor', 'member']);

    test('a team member cannot track time on a project outside their teams', function (): void {
        $user = createUserWithRole('member');
        $hiddenProject = Project::factory()->create();

        expect((new TimeEntryPolicy)->create($user, $hiddenProject))->toBeFalse();
    });

    test('a viewer cannot access time entries', function (): void {
        $user = createUserWithRole('viewer');
        $team = policyTeam(null, $user);
        $project = Project::factory()->create();
        $project->teams()->attach($team);
        $own = TimeEntry::factory()->for($user)->for($project)->create();

        $policy = new TimeEntryPolicy;

        expect($policy->viewAny($user))->toBeFalse()
            ->and($policy->view($user, $own))->toBeFalse()
            ->and($policy->create($user, $project))->toBeFalse()
            ->and($policy->update($user, $own))->toBeFalse()
            ->and($policy->delete($user, $own))->toBeFalse();
    });
});

describe('ProjectPolicy', function (): void {
    test('admins manage any project without membership', function (string $role): void {
        $user = createUserWithRole($role);
        $project = Project::factory()->create();

        $policy = new ProjectPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $project))->toBeTrue()
            ->and($policy->create($user))->toBeTrue()
            ->and($policy->update($user, $project))->toBeTrue()
            ->and($policy->delete($user, $project))->toBeTrue();
    })->with(['super-admin', 'admin']);

    test('team members can view but not manage projects', function (string $role): void {
        $user = createUserWithRole($role);
        $team = policyTeam(null, $user);
        $project = Project::factory()->create();
        $project->teams()->attach($team);

        $policy = new ProjectPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $project))->toBeTrue()
            ->and($policy->create($user))->toBeFalse()
            ->and($policy->update($user, $project))->toBeFalse()
            ->and($policy->delete($user, $project))->toBeFalse();
    })->with(['editor', 'member', 'viewer']);

    test('a non-member cannot access a project even with project permissions', function (): void {
        $user = createUserWithRole('editor');
        $project = Project::factory()->create();

        $policy = new ProjectPolicy;

        expect($policy->viewAny($user))->toBeTrue()
            ->and($policy->view($user, $project))->toBeFalse()
            ->and($policy->update($user, $project))->toBeFalse()
            ->and($policy->delete($user, $project))->toBeFalse();
    });
});
