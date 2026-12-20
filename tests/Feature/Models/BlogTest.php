<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Models\Blog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Blog Model', function () {
    it('generates slug automatically from title', function () {
        $blog = Blog::factory()->create([
            'title' => 'My First Blog Post',
        ]);

        expect($blog->slug)->toBe('my-first-blog-post');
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

        expect($blog->readingTimeInMinutes())->toBe(3)
            ->and($blog->fresh()->reading_time)->toBe(3);
    });

    it('reports at least one minute of reading time for short posts', function () {
        $blog = Blog::factory()->create(['details' => '<p>Hello</p>']);

        expect($blog->readingTimeInMinutes())->toBe(1);
    });

    it('recomputes reading time when the details change', function () {
        $blog = Blog::factory()->create(['details' => '<p>Hello</p>']);

        $blog->update(['details' => str_repeat('word ', 201)]);

        expect($blog->fresh()->reading_time)->toBe(2);
    });

    it('keeps the stored reading time when the details are unchanged', function () {
        $blog = Blog::factory()->create(['details' => '<p>Hello</p>']);
        Blog::query()->whereKey($blog->id)->update(['reading_time' => 7]);

        $blog->fresh()->update(['title' => 'A new title']);

        expect($blog->fresh()->reading_time)->toBe(7);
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
