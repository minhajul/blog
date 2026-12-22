<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Mail\NewPostPublished;
use App\Models\Blog;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('links to the post and to the subscriber’s own unsubscribe page', function () {
    $blog = Blog::factory()->create([
        'title' => 'Shipping calm software',
        'status' => BlogStatus::PUBLISHED->value,
        'details' => '<p>Calm software respects attention.</p>',
    ]);
    $subscriber = Subscriber::factory()->create();

    $mail = new NewPostPublished($blog, $subscriber);

    $mail->assertHasSubject('New post: Shipping calm software')
        ->assertSeeInText('Calm software respects attention.')
        ->assertSeeInHtml(route('blog.show', $blog), false)
        ->assertSeeInHtml(e($subscriber->unsubscribeUrl()), false);
});

it('offers one-click unsubscribe through the List-Unsubscribe headers', function () {
    $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value]);
    $subscriber = Subscriber::factory()->create();

    $headers = (new NewPostPublished($blog, $subscriber))->headers()->text;

    expect($headers)->toBe([
        'List-Unsubscribe' => '<'.$subscriber->unsubscribeUrl().'>',
        'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
    ]);
});
