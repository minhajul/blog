<?php

declare(strict_types=1);

use App\Livewire\Subscribe;
use App\Mail\SubscriberConfirmation;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
});

it('is shown in the public footer', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeLivewire(Subscribe::class);
});

it('subscribes a new email and queues a signed confirmation link to it', function () {
    Livewire::test(Subscribe::class)
        ->set('email', '  Reader@Example.COM ')
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSet('isSubscribed', true)
        ->assertSet('email', '')
        ->assertSee(Subscribe::SUCCESS_MESSAGE);

    $subscriber = Subscriber::sole();

    expect($subscriber->email)->toBe('reader@example.com')
        ->and($subscriber->isVerified())->toBeFalse();

    Mail::assertQueued(SubscriberConfirmation::class, function (SubscriberConfirmation $mail) use ($subscriber): bool {
        $mail->assertSeeInHtml('verify/subscription/reader@example.com?expires=', false)
            ->assertSeeInHtml('signature=', false);

        return $mail->hasTo('reader@example.com') && $mail->subscriber->is($subscriber);
    });
});

it('re-sends the confirmation to an unverified subscriber without duplicating them', function () {
    Subscriber::factory()->create(['email' => 'reader@example.com', 'verified_at' => null]);

    Livewire::test(Subscribe::class)
        ->set('email', 'reader@example.com')
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSee(Subscribe::SUCCESS_MESSAGE);

    expect(Subscriber::count())->toBe(1);

    Mail::assertQueued(SubscriberConfirmation::class, 1);
});

it('shows the same success message to a verified subscriber without sending anything', function () {
    Subscriber::factory()->create(['email' => 'reader@example.com', 'verified_at' => now()]);

    Livewire::test(Subscribe::class)
        ->set('email', 'reader@example.com')
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSee(Subscribe::SUCCESS_MESSAGE);

    expect(Subscriber::count())->toBe(1);

    Mail::assertNothingOutgoing();
});

it('rejects an invalid email', function (string $email, string $rule) {
    Livewire::test(Subscribe::class)
        ->set('email', $email)
        ->call('subscribe')
        ->assertHasErrors(['email' => $rule])
        ->assertSet('isSubscribed', false);

    expect(Subscriber::count())->toBe(0);

    Mail::assertNothingOutgoing();
})->with([
    'missing' => ['', 'required'],
    'malformed' => ['not-an-email', 'email'],
    'too long' => [str_repeat('a', 250).'@example.com', 'max'],
]);

it('silently drops submissions that fill in the honeypot', function () {
    Livewire::test(Subscribe::class)
        ->set('email', 'bot@example.com')
        ->set('website', 'https://spam.example')
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSee(Subscribe::SUCCESS_MESSAGE);

    expect(Subscriber::count())->toBe(0);

    Mail::assertNothingOutgoing();
});

it('rate limits subscription attempts per IP address', function () {
    foreach (range(1, Subscribe::MAX_ATTEMPTS_PER_IP) as $attempt) {
        Livewire::test(Subscribe::class)
            ->set('email', "reader{$attempt}@example.com")
            ->call('subscribe')
            ->assertHasNoErrors();
    }

    Livewire::test(Subscribe::class)
        ->set('email', 'one-too-many@example.com')
        ->call('subscribe')
        ->assertHasErrors('email')
        ->assertSee('Too many attempts.')
        ->assertSet('isSubscribed', false);

    expect(Subscriber::whereEmail('one-too-many@example.com')->exists())->toBeFalse();

    Mail::assertQueued(SubscriberConfirmation::class, Subscribe::MAX_ATTEMPTS_PER_IP);
});

it('shows a friendly error instead of crashing when the confirmation cannot be sent', function () {
    Mail::shouldReceive('to->queue')->andThrow(new RuntimeException('Mail transport unavailable.'));

    Livewire::test(Subscribe::class)
        ->set('email', 'reader@example.com')
        ->call('subscribe')
        ->assertHasErrors('email')
        ->assertSee('We couldn’t send the confirmation email right now.')
        ->assertSet('isSubscribed', false);
});

it('confirms the subscription and shows a toast after the verification redirect', function () {
    $subscriber = Subscriber::factory()->create(['email' => 'reader@example.com', 'verified_at' => null]);
    $url = URL::temporarySignedRoute('subscription.verify', now()->addDays(7), ['email' => $subscriber->email]);

    $this->followingRedirects()
        ->get($url)
        ->assertOk()
        ->assertSee('Thanks — your subscription is confirmed.');

    expect($subscriber->fresh()->isVerified())->toBeTrue();
});
