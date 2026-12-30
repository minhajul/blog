<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Models\Blog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('Blog Model', function () {
    it('generates slug automatically from title', function () {
        $blog = Blog::factory()->create([
            'title' => 'My First Blog Post',
        ]);

        expect($blog->slug)->toBe('my-first-blog-post');
    });

    it('falls back to a generic slug for titles without letters or digits', function () {
        $blogs = Blog::factory()->count(2)->create(['title' => '👋🎉', 'status' => 'published']);

        expect($blogs->pluck('slug')->all())->toBe(['post', 'post-2']);
        $this->get(route('home'))->assertOk()->assertSee(route('blog.show', $blogs->first()));
    });

    it('appends numeric suffix when slug already exists', function () {
        Blog::factory()->create([
            'title' => 'Duplicate Blog',
        ]);

        $blog = Blog::factory()->create([
            'title' => 'Duplicate Blog',
        ]);

        expect($blog->slug)->toBe('duplicate-blog-2');
    });

    it('keeps slugs within their 255-character column, suffix included', function () {
        // Each "ß" becomes "ss", so this 200-character title would make a 400-character slug.
        $blogs = Blog::factory()->count(2)->create(['title' => str_repeat('ß', 200)]);

        expect($blogs->pluck('slug')->all())->toBe([
            str_repeat('s', 255),
            str_repeat('s', 253).'-2',
        ]);
    });

    it('determines blog status correctly', function () {
        $published = Blog::factory()->make(['status' => 'published']);
        $drafted = Blog::factory()->make(['status' => 'drafted']);
        $archived = Blog::factory()->make(['status' => 'archived']);

        expect($published->isPublished())->toBeTrue()
            ->and($published->isDrafted())->toBeFalse()
            ->and($drafted->isDrafted())->toBeTrue()
            ->and($archived->isArchived())->toBeTrue();
    });

    it('estimates reading time from the words in the details', function () {
        $blog = Blog::factory()->create([
            'details' => '<p>'.str_repeat('word ', 401).'</p>',
        ]);

        expect($blog->fresh()->reading_time)->toBe(3);
    });

    it('reports at least one minute of reading time for short posts', function () {
        $blog = Blog::factory()->create(['details' => '<p>Hello</p>']);

        expect($blog->fresh()->reading_time)->toBe(1);
    });

    it('stores a plain-text excerpt of the details on create', function () {
        $blog = Blog::factory()->create([
            'details' => "<h1>Intro</h1><div>Fish &amp; chips&nbsp;and   <strong>more</strong><br>text</div>\n\n<p>End</p>",
        ]);

        expect($blog->fresh()->excerpt)->toBe('Intro Fish & chips and more text End');
    });

    it('leaves the file name and size of editor images out of the excerpt', function () {
        $blog = Blog::factory()->create([
            'details' => '<div><figure><img src="/1.png"><figcaption class="attachment__caption"><span class="attachment__name">Screenshot 1.png</span> <span class="attachment__size">45.3 KB</span></figcaption></figure>Hello</div>',
        ]);

        expect($blog->fresh()->excerpt)->toBe('Hello');
    });

    it('limits the excerpt to 200 characters', function () {
        $blog = Blog::factory()->create(['details' => '<p>'.str_repeat('a', 300).'</p>']);

        expect($blog->fresh()->excerpt)->toBe(str_repeat('a', 200).'...');
    });

    it('recomputes the reading time and excerpt when the details change', function () {
        $blog = Blog::factory()->create(['details' => '<p>Hello</p>']);

        $blog->update(['details' => '<p>Goodbye</p>'.str_repeat('<p>word</p>', 200)]);

        expect($blog->fresh())
            ->reading_time->toBe(2)
            ->excerpt->toStartWith('Goodbye word word');
    });

    it('keeps the stored reading time and excerpt when the details are unchanged', function () {
        $blog = Blog::factory()->create(['details' => '<p>Hello</p>']);
        Blog::query()->whereKey($blog->id)->update(['reading_time' => 7, 'excerpt' => 'Stored excerpt']);

        $blog->fresh()->update(['title' => 'A new title']);

        expect($blog->fresh())
            ->reading_time->toBe(7)
            ->excerpt->toBe('Stored excerpt');
    });

    it('returns the public storage URL of a stored banner', function () {
        Storage::fake('public');
        $blog = Blog::factory()->make(['banner_path' => 'blog/abc12.jpg']);

        expect($blog->bannerUrl())->toBe(Storage::disk('public')->url('blog/abc12.jpg'));
    });

    it('falls back to a placeholder banner when the post has none', function () {
        $blog = Blog::factory()->make(['banner_path' => null]);

        expect($blog->bannerUrl())->toBe('https://picsum.photos/seed/picsum/450/250');
    });

    it('has no publish date until it is published', function (string $status) {
        $blog = Blog::factory()->create(['status' => $status]);

        expect($blog->fresh()->published_at)->toBeNull();
    })->with(['drafted', 'archived']);

    it('is dated when a draft is published, not when it was created', function () {
        $this->travelTo('2026-01-05 10:00:00');
        $blog = Blog::factory()->create(['status' => 'drafted']);

        $this->travelTo('2026-03-20 10:00:00');
        $blog->update(['status' => 'published']);

        expect($blog->fresh()->published_at->toDateTimeString())->toBe('2026-03-20 10:00:00');
    });

    it('keeps its first publish date when edited or published again', function () {
        $this->travelTo('2026-01-05 10:00:00');
        $blog = Blog::factory()->create(['status' => 'published']);

        $this->travelTo('2026-03-20 10:00:00');
        $blog->update(['title' => 'Edited']);
        $blog->update(['status' => 'drafted']);
        $blog->update(['status' => 'published']);

        expect($blog->fresh()->published_at->toDateTimeString())->toBe('2026-01-05 10:00:00');
    });

    it('marks blog as archived', function () {
        $blog = Blog::factory()->create([
            'status' => 'published',
        ]);

        $blog->markAsArchived();

        expect($blog->fresh()->status)->toBe(BlogStatus::ARCHIVED);
    });

    it('returns only published blogs using published scope', function () {
        Blog::factory()->count(2)->create(['status' => 'published']);

        expect(Blog::published()->count())->toBe(2);

        $blogs = Blog::published()->get();

        expect($blogs)->toHaveCount(2)
            ->and($blogs->every(fn ($blog) => $blog->status === BlogStatus::PUBLISHED))
            ->toBeTrue();
    });

    it('returns only drafted blogs using drafted scope', function () {
        Blog::factory()->count(2)->create(['status' => 'drafted']);

        expect(Blog::drafted()->count())->toBe(2);

        $blogs = Blog::drafted()->get();

        expect($blogs)->toHaveCount(2)
            ->and($blogs->every(fn ($blog) => $blog->status === BlogStatus::DRAFTED))
            ->toBeTrue();
    });

    it('returns only archived blogs using archived scope', function () {
        Blog::factory()->count(2)->create(['status' => 'archived']);

        expect(Blog::archived()->count())->toBe(2);

        $blogs = Blog::archived()->get();

        expect($blogs)->toHaveCount(2)
            ->and($blogs->every(fn ($blog) => $blog->status === BlogStatus::ARCHIVED))
            ->toBeTrue();
    });
});
