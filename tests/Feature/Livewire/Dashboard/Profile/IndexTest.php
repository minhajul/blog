<?php

declare(strict_types=1);

use App\Livewire\Dashboard\Profile\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Exceptions\PublicPropertyNotFoundException;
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

test('saves a formatted bio whose visible text is within the limit', function () {
    $bio = str_repeat('<div><strong class="font-bold">Mathematician</strong> &amp; <em>writer</em></div>', 20);

    expect(mb_strlen($bio))->toBeGreaterThan(1000)
        ->and(mb_strlen(html_entity_decode(strip_tags($bio))))->toBeLessThanOrEqual(1000);

    Livewire::test(Index::class)
        ->set('bio', $bio)
        ->call('save')
        ->assertHasNoErrors();

    expect($this->user->fresh()->bio)->toBe($bio);
});

test('rejects a bio whose visible text is over the limit', function () {
    Livewire::test(Index::class)
        ->set('bio', '<div>'.str_repeat('a', 1001).'</div>')
        ->call('save')
        ->assertHasErrors('bio')
        ->assertNotDispatched('show-message');

    expect($this->user->fresh()->bio)->toBeNull();
});

test('never changes the email on save', function () {
    $email = $this->user->email;

    $component = Livewire::test(Index::class);

    expect(fn () => $component->set('email', 'attacker@example.com'))->toThrow(PublicPropertyNotFoundException::class);

    $component->call('save')->assertHasNoErrors();

    expect($this->user->fresh()->email)->toBe($email);
});

test('shows the current email without binding it', function () {
    Livewire::test(Index::class)
        ->assertSee($this->user->email)
        ->assertDontSeeHtml('wire:model="email"');
});

test('shows the unsaved hint while a new photo is pending', function () {
    Storage::fake('public');

    Livewire::test(Index::class)
        ->assertDontSeeHtml('wire:key="unsaved-avatar"')
        ->set('avatar', UploadedFile::fake()->image('me.jpg'))
        ->assertSeeHtml('wire:key="unsaved-avatar"')
        ->assertSee('Unsaved changes');
});
