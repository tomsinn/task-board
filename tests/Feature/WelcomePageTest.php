<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

test('welcome page renders the product showcase', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('welcome'));
});

test('welcome page links guests to login and registration', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->where('auth.user', null)
        );
});
