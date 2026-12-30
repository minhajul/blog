<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Models\Blog;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('home page is visible', function () {
    $this->get(route('home'))
        ->assertOk();
});

it('guest can read a published blog and its read count goes up', function () {
    $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 3]);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee($blog->title);

    expect($blog->fresh()->hit_count)->toBe(4);
});

it('authenticated user can read a published blog without counting a read', function () {
    $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 3]);

    $this->actingAs(User::factory()->create())
        ->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee($blog->title);

    expect($blog->fresh()->hit_count)->toBe(3);
});

it('reading a published blog does not change its updated_at', function () {
    $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value]);
    $blog->forceFill(['updated_at' => now()->subWeek()])->saveQuietly();
    $originalUpdatedAt = $blog->fresh()->updated_at;

    $this->get(route('blog.show', $blog))
        ->assertOk();

    expect($blog->fresh()->updated_at->equalTo($originalUpdatedAt))->toBeTrue();
});

it('describes a post in its sharing tags', function () {
    $blog = Blog::factory()->create([
        'title' => 'Queues & "workers"',
        'details' => '<p>How queues work.</p>',
        'banner_path' => 'blog/queues.png',
        'status' => BlogStatus::PUBLISHED->value,
    ]);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('<meta name="description" content="How queues work.">', false)
        ->assertSee('<meta property="og:url" content="'.url('/details/queues-workers').'">', false)
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta property="og:title" content="Queues &amp; &quot;workers&quot;">', false)
        ->assertSee('<meta property="og:description" content="How queues work.">', false)
        ->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url('blog/queues.png').'">', false);
});

it('falls back to the default description and image for a post without text or a banner', function () {
    $blog = Blog::factory()->create(['details' => '<img src="/diagram.png">', 'status' => BlogStatus::PUBLISHED->value]);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('<meta property="og:description" content="Notes on full-stack engineering', false)
        ->assertSee('<meta property="og:image" content="'.asset('images/social-preview.jpg').'">', false);
});

it('guest cannot read an unpublished blog', function (BlogStatus $status) {
    $blog = Blog::factory()->create(['status' => $status->value, 'hit_count' => 0]);

    $this->get(route('blog.show', $blog))
        ->assertNotFound();

    expect($blog->fresh()->hit_count)->toBe(0);
})->with('unpublished statuses');

it('authenticated user can preview an unpublished blog without counting a read', function (BlogStatus $status) {
    $blog = Blog::factory()->create(['status' => $status->value, 'hit_count' => 0]);

    $this->actingAs(User::factory()->create())
        ->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee($blog->title);

    expect($blog->fresh()->hit_count)->toBe(0);
})->with('unpublished statuses');

dataset('unpublished statuses', [
    'drafted' => BlogStatus::DRAFTED,
    'archived' => BlogStatus::ARCHIVED,
]);

it('verifies a subscriber from a signed link', function () {
    $subscriber = Subscriber::factory()->create(['verified_at' => null]);
    $url = URL::temporarySignedRoute('subscription.verify', now()->addDays(7), ['email' => $subscriber->email]);

    $this->get($url)
        ->assertRedirect(route('home'))
        ->assertSessionHas('toast', 'Thanks — your subscription is confirmed.');

    expect($subscriber->fresh()->isVerified())->toBeTrue();
});

it('rejects a subscription link that is unsigned, tampered with or expired', function (Closure $url) {
    $subscriber = Subscriber::factory()->create(['verified_at' => null, 'email' => 'reader@example.com']);

    $this->get($url())->assertForbidden();

    expect($subscriber->fresh()->isVerified())->toBeFalse();
})->with([
    'unsigned' => fn () => route('subscription.verify', ['email' => 'reader@example.com']),
    'signed for another email' => fn () => str_replace(
        'someone-else@example.com',
        'reader@example.com',
        URL::temporarySignedRoute('subscription.verify', now()->addDays(7), ['email' => 'someone-else@example.com']),
    ),
    'expired' => function () {
        $url = URL::temporarySignedRoute('subscription.verify', now()->addDays(7), ['email' => 'reader@example.com']);
        test()->travel(8)->days();

        return $url;
    },
]);

it('shows the publish date of a post rather than its creation date', function () {
    $blog = Blog::factory()->create([
        'status' => 'published',
        'created_at' => '2026-01-05 10:00:00',
        'published_at' => '2026-03-20 10:00:00',
    ]);

    $this->get(route('blog.show', $blog))
        ->assertOk()
        ->assertSee('Mar 20, 2026')
        ->assertDontSee('Jan 05, 2026');
});
