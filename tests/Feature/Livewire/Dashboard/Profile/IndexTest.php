<?php

declare(strict_types=1);

use App\Livewire\Dashboard\Profile\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Ada Lovelace', 'bio' => null]);
    $this->actingAs($this->user);
});

test('saves the name and bio and confirms with a toast', function () {
    Livewire::test(Index::class)
        ->set('name', 'Ada King')
        ->set('bio', '<div>Mathematician</div>')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('show-message', message: 'Profile updated.', type: 'success');

    expect($this->user->fresh())
        ->name->toBe('Ada King')
        ->bio->toBe('<div>Mathematician</div>');
});

test('requires a name', function () {
    Livewire::test(Index::class)
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name' => 'required'])
        ->assertNotDispatched('show-message');

    expect($this->user->fresh()->name)->toBe('Ada Lovelace');
});

test('stores an uploaded photo and clears the pending upload', function () {
    Storage::fake('public');

    Livewire::test(Index::class)
        ->set('avatar', UploadedFile::fake()->image('me.jpg'))
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('avatar', null);

    $path = $this->user->fresh()->avatar_url;
    expect($path)->toStartWith('avatars/ada-lovelace-');
    Storage::disk('public')->assertExists($path);
});

test('rejects a photo that is not an image', function () {
    Storage::fake('public');

    Livewire::test(Index::class)
        ->set('avatar', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
        ->call('save')
        ->assertHasErrors(['avatar' => 'image']);

    expect($this->user->fresh()->avatar_url)->toBeNull();
});
