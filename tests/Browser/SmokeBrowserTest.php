<?php

declare(strict_types=1);

test('login page renders without javascript errors', function (): void {
    visit('/login')
        ->assertSee('Log in')
        ->assertNoJavaScriptErrors();
});
