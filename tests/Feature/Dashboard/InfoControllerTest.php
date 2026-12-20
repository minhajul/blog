<?php

declare(strict_types=1);

use App\Livewire\Dashboard\Profile\Index as ProfileForm;
use App\Livewire\Dashboard\Profile\Password as PasswordForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class)->group('dashboard', 'info');

it('redirects unauthenticated users when accessing the dashboard', function () {
    $this->get(route('dashboard'))
        ->assertRedirect();
});

it('authenticated user can view the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

it('authenticated user can view the contact page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('contacts.index'))
        ->assertOk();
});

it('shows the profile and password forms on the settings page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard.settings'));

    $response->assertOk()
        ->assertSeeLivewire(ProfileForm::class)
        ->assertSeeLivewire(PasswordForm::class);
});

it('redirects guests away from the settings page', function () {
    $this->get(route('dashboard.settings'))
        ->assertRedirect(route('login'));
});
