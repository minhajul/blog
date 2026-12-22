<?php

declare(strict_types=1);

use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('asks the subscriber to confirm from the signed link', function () {
    $subscriber = Subscriber::factory()->create(['email' => 'reader@example.com']);

    $this->get($subscriber->unsubscribeUrl())
        ->assertOk()
        ->assertSee('Unsubscribe?')
        ->assertSee('reader@example.com');

    expect($subscriber->fresh())->not->toBeNull();
});

it('unsubscribes when the signed link is confirmed', function () {
    $subscriber = Subscriber::factory()->create();
    $other = Subscriber::factory()->create();

    $this->post($subscriber->unsubscribeUrl())
        ->assertOk()
        ->assertSee('You’re unsubscribed');

    expect($subscriber->fresh())->toBeNull()
        ->and($other->fresh())->not->toBeNull();
});

it('shows the unsubscribed page when the link is used again', function (string $method) {
    $subscriber = Subscriber::factory()->create();
    $url = $subscriber->unsubscribeUrl();
    $subscriber->delete();

    $this->call($method, $url)
        ->assertOk()
        ->assertSee('You’re unsubscribed');
})->with(['GET', 'POST']);

it('rejects an unsigned or tampered unsubscribe link', function (string $method) {
    $subscriber = Subscriber::factory()->create();
    $victim = Subscriber::factory()->create();

    $this->call($method, route('subscription.unsubscribe', ['subscriber' => $subscriber->id]))->assertForbidden();
    $this->call($method, str_replace('/unsubscribe/'.$subscriber->id.'?', '/unsubscribe/'.$victim->id.'?', $subscriber->unsubscribeUrl()))->assertForbidden();

    expect($subscriber->fresh())->not->toBeNull()
        ->and($victim->fresh())->not->toBeNull();
})->with(['GET', 'POST']);

it('builds a signed link that does not expire', function () {
    $subscriber = Subscriber::factory()->create();

    expect($subscriber->unsubscribeUrl())
        ->toStartWith(route('subscription.unsubscribe', ['subscriber' => $subscriber->id]).'?signature=')
        ->not->toContain('expires=')
        ->and(URL::hasValidSignature(request()->create($subscriber->unsubscribeUrl())))->toBeTrue();
});
