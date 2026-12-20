<?php

declare(strict_types=1);

use App\Mail\SubscriberConfirmation;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('links to a signed, expiring verification URL', function () {
    $subscriber = Subscriber::factory()->create(['email' => 'reader@example.com', 'verified_at' => null]);

    $mail = new SubscriberConfirmation($subscriber);

    $mail->assertSeeInHtml('verify/subscription/reader@example.com?expires=', false)
        ->assertSeeInHtml('signature=', false);
});
