<?php

declare(strict_types=1);

use App\Livewire\ContactUs;
use App\Mail\ContactMessageReceived;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

describe('ContactUs Component', function () {
    test('contact page can be rendered', function () {
        $this->get(route('contact'))
            ->assertOk();
    });

    test('component renders successfully', function () {
        Livewire::test(ContactUs::class)
            ->assertOk();
    });

    test('can set name property', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->assertSet('name', 'John Doe');
    });

    test('can set email property', function () {
        Livewire::test(ContactUs::class)
            ->set('email', 'john@example.com')
            ->assertSet('email', 'john@example.com');
    });

    test('can set message property', function () {
        Livewire::test(ContactUs::class)
            ->set('message', 'Hello, this is a test message.')
            ->assertSet('message', 'Hello, this is a test message.');
    });

    test('validates name is required', function () {
        Livewire::test(ContactUs::class)
            ->set('name', '')
            ->set('email', 'john@example.com')
            ->set('message', 'Test message')
            ->call('submit')
            ->assertHasErrors('name');
    });

    test('validates email is required', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', '')
            ->set('message', 'Test message')
            ->call('submit')
            ->assertHasErrors('email');
    });

    test('validates email must be valid format', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'invalid-email')
            ->set('message', 'Test message')
            ->call('submit')
            ->assertHasErrors('email');
    });

    test('validates message is required', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', '')
            ->call('submit')
            ->assertHasErrors('message');
    });

    test('can submit with valid data', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Hello, this is a test message.')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('contacts', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'message' => 'Hello, this is a test message.',
        ]);
    });

    test('creates contact record on submit', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'Jane Doe')
            ->set('email', 'jane@example.com')
            ->set('message', 'Test message content')
            ->call('submit');

        expect(Contact::where('email', 'jane@example.com')->exists())->toBeTrue();
    });

    test('redirects to contact page after submission', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Test message')
            ->call('submit')
            ->assertRedirect(route('contact'));
    });

    test('sets success flash message after submission', function () {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Test message')
            ->call('submit')
            ->assertSessionHas('success');
    });

    test('rejects text that is too long', function (string $field, string $value, string $error) {
        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Test message')
            ->set($field, $value)
            ->call('submit')
            ->assertHasErrors([$field => 'max'])
            ->assertSee($error);

        expect(Contact::count())->toBe(0);
    })->with([
        'name' => ['name', str_repeat('a', 256), 'The name field must not be greater than 255 characters.'],
        'email' => ['email', 'jane@'.str_repeat(str_repeat('a', 60).'.', 5).'com', 'The email field must not be greater than 255 characters.'],
        'message' => ['message', str_repeat('a', 5001), 'The message field must not be greater than 5000 characters.'],
    ]);

    test('emails the message to the site owner', function () {
        Mail::fake();
        config(['site.contact_email' => null]);
        User::factory()->create(['email' => 'owner@example.com']);
        User::factory()->create(['email' => 'second@example.com']);

        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Hello there')
            ->call('submit');

        $dashboardUrl = route('contacts.index', ['selected' => Contact::sole()->id]);

        Mail::assertQueued(ContactMessageReceived::class, fn (ContactMessageReceived $mail): bool => $mail->hasTo('owner@example.com')
            && ! $mail->hasTo('second@example.com')
            && $mail->senderName === 'John Doe'
            && $mail->senderEmail === 'john@example.com'
            && $mail->body === 'Hello there'
            && $mail->dashboardUrl === $dashboardUrl);
    });

    test('emails the configured contact address instead when there is one', function () {
        Mail::fake();
        config(['site.contact_email' => 'inbox@example.com']);
        User::factory()->create(['email' => 'owner@example.com']);

        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Hello there')
            ->call('submit');

        Mail::assertQueued(ContactMessageReceived::class, fn (ContactMessageReceived $mail): bool => $mail->hasTo('inbox@example.com')
            && ! $mail->hasTo('owner@example.com'));
    });

    test('still accepts the message when the email cannot be queued', function () {
        Exceptions::fake();
        Mail::shouldReceive('to->queue')->andThrow(new RuntimeException('Mail transport unavailable.'));
        User::factory()->create();

        Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Hello there')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('contact'));

        expect(Contact::count())->toBe(1);

        Exceptions::assertReported(RuntimeException::class);
    });

    test('silently drops submissions that fill in the honeypot', function () {
        Mail::fake();
        User::factory()->create();

        Livewire::test(ContactUs::class)
            ->set('name', 'Bot')
            ->set('email', 'bot@example.com')
            ->set('message', 'Buy now')
            ->set('website', 'https://spam.example')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('contact'));

        expect(Contact::count())->toBe(0);

        Mail::assertNothingOutgoing();
    });

    test('limits messages per IP address and allows them again after an hour', function () {
        $this->freezeTime();

        $submit = fn () => Livewire::test(ContactUs::class)
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('message', 'Hello there')
            ->call('submit');

        foreach (range(1, 5) as $attempt) {
            $submit()->assertHasNoErrors();
        }

        $submit()
            ->assertHasErrors('message')
            ->assertSee('Too many messages. Please try again in 60 minutes.')
            ->assertSet('message', 'Hello there')
            ->assertNoRedirect();

        expect(Contact::count())->toBe(5);

        $this->travel(61)->minutes();

        $submit()->assertHasNoErrors();

        expect(Contact::count())->toBe(6);
    });
});
