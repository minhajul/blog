<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Livewire\Dashboard\BlogList;
use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

describe('filtering', function () {
    test('lists published posts by default', function () {
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'A published post']);
        Blog::factory()->create(['status' => BlogStatus::DRAFTED->value, 'title' => 'A drafted post']);

        Livewire::test(BlogList::class)
            ->assertSee('A published post')
            ->assertDontSee('A drafted post');
    });

    test('lists posts of the chosen status', function () {
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'A published post']);
        Blog::factory()->create(['status' => BlogStatus::DRAFTED->value, 'title' => 'A drafted post']);

        Livewire::test(BlogList::class)
            ->call('filterByStatus', BlogStatus::DRAFTED->value)
            ->assertSet('status', BlogStatus::DRAFTED->value)
            ->assertSee('A drafted post')
            ->assertDontSee('A published post');
    });

    test('falls back to published for an unknown status', function () {
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'A published post']);
        Blog::factory()->create(['status' => BlogStatus::DRAFTED->value, 'title' => 'A drafted post']);

        Livewire::test(BlogList::class)
            ->call('filterByStatus', 'deleted')
            ->assertSee('A published post')
            ->assertDontSee('A drafted post');
    });

    test('shows the number of posts in each status', function () {
        Blog::factory()->count(3)->create(['status' => BlogStatus::PUBLISHED->value]);
        Blog::factory()->count(2)->create(['status' => BlogStatus::DRAFTED->value]);

        Livewire::test(BlogList::class)
            ->assertViewHas('statusCounts', fn ($counts) => (int) $counts[BlogStatus::PUBLISHED->value] === 3
                && (int) $counts[BlogStatus::DRAFTED->value] === 2
                && ! isset($counts[BlogStatus::ARCHIVED->value]));
    });

    test('searches post titles within the chosen status', function () {
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'Laravel queues in depth']);
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'Gardening notes']);
        Blog::factory()->create(['status' => BlogStatus::DRAFTED->value, 'title' => 'Laravel draft']);

        Livewire::test(BlogList::class)
            ->set('keywords', 'Laravel')
            ->assertSee('Laravel queues in depth')
            ->assertDontSee('Gardening notes')
            ->assertDontSee('Laravel draft');
    });

    test('returns to the first page when the search changes', function () {
        Blog::factory()->count(15)->create(['status' => BlogStatus::PUBLISHED->value]);

        Livewire::test(BlogList::class)
            ->call('gotoPage', 2)
            ->set('keywords', 'anything')
            ->assertSet('paginators.page', 1);
    });
});

describe('sorting', function () {
    test('sorts by reads, most read first', function () {
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 5]);
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 50]);
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 20]);

        Livewire::test(BlogList::class)
            ->call('sort', 'hit_count')
            ->assertViewHas('blogs', fn ($blogs) => $blogs->pluck('hit_count')->all() === [50, 20, 5]);
    });

    test('reverses the direction when the same column is sorted again', function () {
        Livewire::test(BlogList::class)
            ->call('sort', 'hit_count')
            ->call('sort', 'hit_count')
            ->assertSet('sortBy', 'hit_count')
            ->assertSet('sortDirection', 'asc');
    });

    test('ignores columns that are not sortable', function () {
        Livewire::test(BlogList::class)
            ->call('sort', 'details')
            ->assertSet('sortBy', 'updated_at')
            ->assertSet('sortDirection', 'desc');
    });

    test('falls back to the default order for a tampered sort column', function () {
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'Older post', 'updated_at' => now()->subDay()]);
        Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'Newer post', 'updated_at' => now()]);

        Livewire::withQueryParams(['sort' => 'details; drop table blogs'])
            ->test(BlogList::class)
            ->assertOk()
            ->assertSeeInOrder(['Newer post', 'Older post']);
    });
});

describe('archiving', function () {
    test('archives a post after confirmation', function () {
        $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'title' => 'Old news']);

        Livewire::test(BlogList::class)
            ->call('confirmArchive', $blog->id)
            ->assertSet('archivingBlogId', $blog->id)
            ->assertSet('archivingBlogTitle', 'Old news')
            ->assertSee('“Old news” will no longer be listed on the blog.', false)
            ->call('archive')
            ->assertSet('archivingBlogId', null)
            ->assertSet('archivingBlogTitle', '')
            ->assertDispatched('show-message', message: 'Post archived.', type: 'success');

        expect($blog->fresh()->status)->toBe(BlogStatus::ARCHIVED);
    });

    test('does not archive anything before confirmation', function () {
        $blog = Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value]);

        Livewire::test(BlogList::class)
            ->call('confirmArchive', $blog->id);

        expect($blog->fresh()->status)->toBe(BlogStatus::PUBLISHED);
    });
});
