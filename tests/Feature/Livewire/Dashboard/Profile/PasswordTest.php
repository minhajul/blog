<?php

declare(strict_types=1);

use App\Livewire\Dashboard\Profile\Password;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['password' => 'old-password']);
    $this->actingAs($this->user);
});

test('updates the password and confirms with a toast', function () {
    Livewire::test(Password::class)
        ->set('current_password', 'old-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('update')
        ->assertHasNoErrors()
        ->assertSet('current_password', null)
        ->assertSet('password', null)
        ->assertDispatched('show-message', message: 'Password updated.', type: 'success');

    expect(Hash::check('new-password', $this->user->fresh()->password))->toBeTrue();
});

test('rejects an incorrect current password without changing it', function () {
    Livewire::test(Password::class)
        ->set('current_password', 'wrong-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('update')
        ->assertHasErrors(['current_password'])
        ->assertSet('current_password', null)
        ->assertNotDispatched('show-message');

    expect(Hash::check('old-password', $this->user->fresh()->password))->toBeTrue();
});

test('requires the new password to be confirmed', function () {
    Livewire::test(Password::class)
        ->set('current_password', 'old-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'different-password')
        ->call('update')
        ->assertHasErrors(['password' => 'confirmed']);

    expect(Hash::check('old-password', $this->user->fresh()->password))->toBeTrue();
});
