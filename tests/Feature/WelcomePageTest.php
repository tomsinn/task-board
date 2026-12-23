<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('welcome page renders the product showcase', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('welcome'));
});

test('welcome page links guests to login and registration', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Log in')
        ->assertSee('Get started');
});
