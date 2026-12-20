<?php

declare(strict_types=1);

use App\Livewire\Dashboard\ContactList;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

describe('listing', function () {
    test('lists messages newest first', function () {
        Contact::factory()->create(['name' => 'Older sender', 'created_at' => now()->subDays(2)]);
        Contact::factory()->create(['name' => 'Newest sender', 'created_at' => now()]);
        Contact::factory()->create(['name' => 'Middle sender', 'created_at' => now()->subDay()]);

        Livewire::test(ContactList::class)
            ->assertViewHas('contacts', fn ($contacts) => $contacts->pluck('name')->all() === ['Newest sender', 'Middle sender', 'Older sender']);
    });

    test('shows the total number of messages', function () {
        Contact::factory()->count(3)->create();

        Livewire::test(ContactList::class)
            ->assertSee('3 messages sent through the contact form.');
    });

    test('shows an empty state when there are no messages', function () {
        Livewire::test(ContactList::class)
            ->assertSee('No messages yet');
    });
});

describe('searching', function () {
    test('searches by name, email and message', function (string $keywords) {
        Contact::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'message' => 'About the analytical engine']);
        Contact::factory()->create(['name' => 'Alan Turing', 'email' => 'alan@example.com', 'message' => 'About computable numbers']);

        Livewire::test(ContactList::class)
            ->set('keywords', $keywords)
            ->assertViewHas('contacts', fn ($contacts) => $contacts->pluck('name')->all() === ['Ada Lovelace']);
    })->with(['name' => 'Lovelace', 'email' => 'ada@', 'message' => 'analytical']);

    test('says when nothing matches the search', function () {
        Contact::factory()->create(['name' => 'Ada Lovelace']);

        Livewire::test(ContactList::class)
            ->set('keywords', 'nobody')
            ->assertSee('No messages match “nobody”', false)
            ->assertSee('No message selected');
    });

    test('returns to the first page and the newest match when the search changes', function () {
        $contacts = Contact::factory()->count(25)->create();

        Livewire::test(ContactList::class)
            ->call('gotoPage', 2)
            ->call('select', $contacts->first()->id)
            ->set('keywords', 'a')
            ->assertSet('paginators.page', 1)
            ->assertSet('selected', null);
    });
});

describe('reading', function () {
    test('shows the newest message by default', function () {
        Contact::factory()->create(['message' => 'An older message', 'created_at' => now()->subDay()]);
        $newest = Contact::factory()->create(['message' => 'The newest message']);

        Livewire::test(ContactList::class)
            ->assertViewHas('activeContact', fn (Contact $contact) => $contact->is($newest))
            ->assertViewHas('isShowingSelection', false);
    });

    test('shows the full selected message', function () {
        $contact = Contact::factory()->create([
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
            'message' => str_repeat('A long message. ', 20)."\nWith a second line.",
            'created_at' => now()->subDay(),
        ]);
        Contact::factory()->create();

        Livewire::test(ContactList::class)
            ->call('select', $contact->id)
            ->assertSet('selected', (string) $contact->id)
            ->assertViewHas('activeContact', fn (Contact $active) => $active->is($contact))
            ->assertViewHas('isShowingSelection', true)
            ->assertSee('grace@example.com')
            ->assertSee("A long message. \nWith a second line.")
            ->assertSee('mailto:grace@example.com?subject=Re%3A%20your%20message', false);
    });

    test('opens the message named in the URL', function () {
        $contact = Contact::factory()->create(['created_at' => now()->subDay()]);
        Contact::factory()->create();

        Livewire::withQueryParams(['selected' => $contact->id])
            ->test(ContactList::class)
            ->assertViewHas('activeContact', fn (Contact $active) => $active->is($contact));
    });

    test('falls back to the newest message for an unknown selection', function (string $selected) {
        Contact::factory()->create(['created_at' => now()->subDay()]);
        $newest = Contact::factory()->create();

        Livewire::withQueryParams(['selected' => $selected])
            ->test(ContactList::class)
            ->assertOk()
            ->assertViewHas('activeContact', fn (Contact $active) => $active->is($newest))
            ->assertViewHas('isShowingSelection', false);
    })->with(['missing id' => '999999', 'not a number' => 'abc', 'negative' => '-1']);

    test('does not open a selected message that falls outside the search', function () {
        $hidden = Contact::factory()->create(['name' => 'Alan Turing']);
        $match = Contact::factory()->create(['name' => 'Ada Lovelace', 'created_at' => now()->subDay()]);

        Livewire::withQueryParams(['selected' => $hidden->id, 'q' => 'Lovelace'])
            ->test(ContactList::class)
            ->assertViewHas('activeContact', fn (Contact $active) => $active->is($match))
            ->assertViewHas('isShowingSelection', false);
    });

    test('escapes message content', function () {
        Contact::factory()->create(['message' => '<script>alert("hi")</script>']);

        Livewire::test(ContactList::class)
            ->assertSee('<script>alert("hi")</script>')
            ->assertDontSee('<script>alert("hi")</script>', false);
    });
});

describe('deleting', function () {
    test('deletes a message after confirmation and moves on to the next one', function () {
        $newer = Contact::factory()->create(['created_at' => now()]);
        $selected = Contact::factory()->create(['name' => 'Grace Hopper', 'created_at' => now()->subDay()]);
        $older = Contact::factory()->create(['created_at' => now()->subDays(2)]);

        Livewire::test(ContactList::class)
            ->call('select', $selected->id)
            ->call('confirmDelete', $selected->id)
            ->assertSet('deletingContactId', $selected->id)
            ->assertSet('deletingContactName', 'Grace Hopper')
            ->assertSee('The message from Grace Hopper will be permanently deleted.')
            ->call('delete')
            ->assertSet('deletingContactId', null)
            ->assertSet('deletingContactName', '')
            ->assertSet('selected', (string) $older->id)
            ->assertDispatched('show-message', message: 'Message deleted.', type: 'success');

        expect(Contact::whereKey($selected->id)->exists())->toBeFalse()
            ->and(Contact::whereKey([$newer->id, $older->id])->count())->toBe(2);
    });

    test('moves to the newer message when the oldest one is deleted', function () {
        $newer = Contact::factory()->create(['created_at' => now()]);
        $oldest = Contact::factory()->create(['created_at' => now()->subDay()]);

        Livewire::test(ContactList::class)
            ->call('select', $oldest->id)
            ->call('confirmDelete', $oldest->id)
            ->call('delete')
            ->assertSet('selected', (string) $newer->id);
    });

    test('clears the selection when the last message is deleted', function () {
        $contact = Contact::factory()->create();

        Livewire::test(ContactList::class)
            ->call('select', $contact->id)
            ->call('confirmDelete', $contact->id)
            ->call('delete')
            ->assertSet('selected', null)
            ->assertSee('No messages yet');
    });

    test('does not delete anything before confirmation', function () {
        $contact = Contact::factory()->create();

        Livewire::test(ContactList::class)
            ->call('confirmDelete', $contact->id);

        expect(Contact::whereKey($contact->id)->exists())->toBeTrue();
    });
});
