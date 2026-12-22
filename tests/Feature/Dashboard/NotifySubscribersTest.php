<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Mail\NewPostPublished;
use App\Models\Blog;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    $this->actingAs(User::factory()->create());

    $this->verified = Subscriber::factory()->count(2)->create();
    Subscriber::factory()->create(['verified_at' => null]);
});

/**
 * @return array<string, string>
 */
function postPayload(BlogStatus $status): array
{
    return ['title' => 'A brand new post', 'details' => '<p>Hello readers</p>', 'status' => $status->value];
}

it('emails every verified subscriber when a new post is published', function () {
    $response = $this->post(route('dashboard.blogs.store'), postPayload(BlogStatus::PUBLISHED));

    $response->assertSessionHas('toast', 'Post published and emailed to 2 subscribers.');
    Mail::assertQueuedCount(2);
    foreach ($this->verified as $subscriber) {
        Mail::assertQueued(NewPostPublished::class, fn (NewPostPublished $mail) => $mail->hasTo($subscriber->email)
            && $mail->unsubscribeUrl === $subscriber->unsubscribeUrl()
            && $mail->title === 'A brand new post'
            && $mail->postUrl === route('blog.show', Blog::sole()));
    }
    expect(Blog::sole()->subscribers_notified_at)->not->toBeNull();
});

it('does not email anyone about a draft', function () {
    $this->post(route('dashboard.blogs.store'), postPayload(BlogStatus::DRAFTED))
        ->assertSessionHas('toast', 'Draft saved.');

    Mail::assertNothingQueued();
    expect(Blog::sole()->subscribers_notified_at)->toBeNull();
});

it('emails subscribers when a draft is published', function () {
    $blog = Blog::factory()->create(['status' => BlogStatus::DRAFTED->value]);

    $this->from(route('dashboard.blogs.edit', $blog))
        ->put(route('dashboard.blogs.update', $blog), postPayload(BlogStatus::PUBLISHED))
        ->assertSessionHas('toast', 'Post published and emailed to 2 subscribers.');

    Mail::assertQueuedCount(2);
});

it('emails subscribers about a post only once, even if it is unpublished and published again', function () {
    $this->post(route('dashboard.blogs.store'), postPayload(BlogStatus::PUBLISHED));
    $blog = Blog::sole();

    $this->put(route('dashboard.blogs.update', $blog), postPayload(BlogStatus::PUBLISHED));
    $this->put(route('dashboard.blogs.update', $blog), postPayload(BlogStatus::DRAFTED));
    $this->put(route('dashboard.blogs.update', $blog), postPayload(BlogStatus::PUBLISHED))
        ->assertSessionHas('toast', 'Post published.');

    Mail::assertQueuedCount(2);
});

it('just publishes when there are no verified subscribers', function () {
    Subscriber::query()->delete();

    $this->post(route('dashboard.blogs.store'), postPayload(BlogStatus::PUBLISHED))
        ->assertSessionHas('toast', 'Post published.');

    Mail::assertNothingQueued();
});

it('emails subscribers only once when two publishes of the same post overlap', function () {
    $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value]);
    $firstRequest = Blog::findOrFail($blog->id);
    $secondRequest = Blog::findOrFail($blog->id);

    expect($firstRequest->notifySubscribers())->toBe(2)
        ->and($secondRequest->notifySubscribers())->toBe(0);

    Mail::assertQueuedCount(2);
});

it('queues subscribers in batches of 100, each as its own job', function () {
    Subscriber::factory()->count(248)->sequence(fn ($sequence) => ['email' => "reader{$sequence->index}@example.com"])->create();
    Queue::fake();

    $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value]);

    expect($blog->notifySubscribers())->toBe(250);
    Queue::assertPushed(CallQueuedClosure::class, 3);
});
