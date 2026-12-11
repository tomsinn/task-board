<?php

declare(strict_types=1);

use App\Filament\Resources\WikiPages\Pages\CreateWikiPage;
use App\Filament\Resources\WikiPages\Pages\EditWikiPage;
use App\Models\Team;
use App\Models\User;
use App\Models\WikiPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * Ensure the given admin role exists.
 */
function wikiPageAdminRole(string $role): void
{
    Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
}

it('redirects guests from the wiki pages admin page to the panel login', function (): void {
    $this->get('/admin/wiki-pages')
        ->assertRedirect(route('filament.admin.auth.login'));
});

it('forbids non-admin users from the wiki pages admin page', function (): void {
    wikiPageAdminRole('member');
    $user = User::factory()->create();
    $user->assignRole('member');

    $this->actingAs($user)
        ->get('/admin/wiki-pages')
        ->assertForbidden();
});

it('renders the wiki pages list with page and team details', function (): void {
    wikiPageAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $team = Team::factory()->create(['name' => 'Knowledge Crew']);
    WikiPage::factory()->for($team)->create(['title' => 'Onboarding Guide']);

    $this->actingAs($admin)
        ->get('/admin/wiki-pages')
        ->assertOk()
        ->assertSee('Onboarding Guide')
        ->assertSee('Knowledge Crew');
});

it('creates a wiki page from the admin panel with a generated slug and audit fields', function (): void {
    wikiPageAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $team = Team::factory()->create();

    $this->actingAs($admin);

    Livewire::test(CreateWikiPage::class)
        ->fillForm([
            'team_id' => $team->getKey(),
            'title' => 'Onboarding',
            'content' => 'Welcome aboard',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = WikiPage::query()->where('team_id', $team->getKey())->firstOrFail();

    expect($page->slug)->toBe('onboarding')
        ->and($page->position)->toBe(1)
        ->and($page->content)->toBe('Welcome aboard')
        ->and((int) $page->author_id)->toBe((int) $admin->getKey())
        ->and((int) $page->updated_by_id)->toBe((int) $admin->getKey());
});

it('generates a unique slug when the title collides within the team', function (): void {
    wikiPageAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $team = Team::factory()->create();
    WikiPage::factory()->for($team)->create(['title' => 'Onboarding', 'slug' => 'onboarding']);

    $this->actingAs($admin);

    Livewire::test(CreateWikiPage::class)
        ->fillForm(['team_id' => $team->getKey(), 'title' => 'Onboarding'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(WikiPage::query()
        ->where('team_id', $team->getKey())
        ->where('slug', 'onboarding-2')
        ->exists())->toBeTrue();
});

it('regenerates the slug when the title changes on the edit page', function (): void {
    wikiPageAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $team = Team::factory()->create();
    $page = WikiPage::factory()->for($team)->create([
        'title' => 'Onboarding',
        'slug' => 'onboarding',
        'updated_by_id' => null,
    ]);

    $this->actingAs($admin);

    Livewire::test(EditWikiPage::class, ['record' => $page->getKey()])
        ->fillForm(['title' => 'Getting Started'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->slug)->toBe('getting-started')
        ->and((int) $page->updated_by_id)->toBe((int) $admin->getKey());
});

it('deletes a wiki page from the admin panel', function (): void {
    wikiPageAdminRole('admin');
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $page = WikiPage::factory()->create();

    $this->actingAs($admin);

    Livewire::test(EditWikiPage::class, ['record' => $page->getKey()])
        ->callAction('delete');

    $this->assertModelMissing($page);
});
