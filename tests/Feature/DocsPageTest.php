<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('guests are redirected to the login page', function (): void {
    $this->get(route('docs.index'))->assertRedirect(route('login'));
});

test('authenticated users across all roles can view the docs page', function (string $role): void {
    $user = createUserWithRole($role);

    $this->actingAs($user)
        ->get(route('docs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('docs/index'));
})->with(['super-admin', 'admin', 'editor', 'member', 'viewer']);
