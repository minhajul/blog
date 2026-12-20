<?php

declare(strict_types=1);

use App\Livewire\Dashboard\Subscribers;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

describe('filtering', function () {
    test('lists every subscriber by default, newest first', function () {
        Subscriber::factory()->create(['email' => 'older@example.com', 'created_at' => now()->subWeek()]);
        Subscriber::factory()->create(['email' => 'newest@example.com', 'verified_at' => null, 'created_at' => now()]);
        Subscriber::factory()->create(['email' => 'middle@example.com', 'created_at' => now()->subDay()]);

        Livewire::test(Subscribers::class)
            ->assertViewHas('subscribers', fn ($subscribers) => $subscribers->pluck('email')->all() === [
                'newest@example.com',
                'middle@example.com',
                'older@example.com',
            ]);
    });

    test('lists only verified subscribers', function () {
        Subscriber::factory()->create(['email' => 'verified@example.com']);
        Subscriber::factory()->create(['email' => 'pending@example.com', 'verified_at' => null]);

        Livewire::test(Subscribers::class)
            ->call('filterBy', 'verified')
            ->assertSet('filter', 'verified')
            ->assertSee('verified@example.com')
            ->assertDontSee('pending@example.com');
    });

    test('lists only unverified subscribers', function () {
        Subscriber::factory()->create(['email' => 'verified@example.com']);
        Subscriber::factory()->create(['email' => 'pending@example.com', 'verified_at' => null]);

        Livewire::test(Subscribers::class)
            ->call('filterBy', 'unverified')
            ->assertSee('pending@example.com')
            ->assertDontSee('verified@example.com');
    });

    test('falls back to all subscribers for an unknown filter in the URL', function () {
        Subscriber::factory()->create(['email' => 'verified@example.com']);
        Subscriber::factory()->create(['email' => 'pending@example.com', 'verified_at' => null]);

        Livewire::withQueryParams(['filter' => 'deleted'])
            ->test(Subscribers::class)
            ->assertOk()
            ->assertViewHas('currentFilter', 'all')
            ->assertSee('verified@example.com')
            ->assertSee('pending@example.com');
    });

    test('shows the number of subscribers for each filter', function () {
        Subscriber::factory()->count(3)->create();
        Subscriber::factory()->count(2)->create(['verified_at' => null]);

        Livewire::test(Subscribers::class)
            ->assertViewHas('filterCounts', ['all' => 5, 'verified' => 3, 'unverified' => 2])
            ->assertSee('5 people signed up to hear about new posts.');
    });

    test('searches by email within the chosen filter', function () {
        Subscriber::factory()->create(['email' => 'jane@acme.test']);
        Subscriber::factory()->create(['email' => 'john@other.test']);
        Subscriber::factory()->create(['email' => 'pending@acme.test', 'verified_at' => null]);

        Livewire::test(Subscribers::class)
            ->call('filterBy', 'verified')
            ->set('keywords', 'acme')
            ->assertSee('jane@acme.test')
            ->assertDontSee('john@other.test')
            ->assertDontSee('pending@acme.test');
    });

    test('returns to the first page when the search changes', function () {
        Subscriber::factory()->count(35)->create();

        Livewire::test(Subscribers::class)
            ->call('gotoPage', 2)
            ->set('keywords', 'anything')
            ->assertSet('paginators.page', 1);
    });

    test('explains when no subscribers match the search', function () {
        Subscriber::factory()->create();

        Livewire::test(Subscribers::class)
            ->set('keywords', 'nobody')
            ->assertSee('No subscribers match “nobody”', false);
    });
});

describe('deleting', function () {
    test('deletes a subscriber after confirmation', function () {
        $subscriber = Subscriber::factory()->create(['email' => 'leaving@example.com']);

        Livewire::test(Subscribers::class)
            ->call('confirmDelete', $subscriber->id)
            ->assertSet('deletingSubscriberId', $subscriber->id)
            ->assertSet('deletingSubscriberEmail', 'leaving@example.com')
            ->call('delete')
            ->assertSet('deletingSubscriberId', null)
            ->assertSet('deletingSubscriberEmail', '')
            ->assertDispatched('show-message', message: 'Subscriber deleted.', type: 'success')
            ->assertDontSee('leaving@example.com');

        expect($subscriber->fresh())->toBeNull();
    });

    test('does not delete anything before confirmation', function () {
        $subscriber = Subscriber::factory()->create();

        Livewire::test(Subscribers::class)
            ->call('confirmDelete', $subscriber->id);

        expect($subscriber->fresh())->not->toBeNull();
    });
});
