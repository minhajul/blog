<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public sign-ups are closed', function () {
    $this->get('/register')
        ->assertNotFound();
});
