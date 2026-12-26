<?php

declare(strict_types=1);

use App\Livewire\Home;
use App\Models\Blog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

describe('Home Component', function () {
    test('home route responds successfully', function () {
        $this->get(route('home'))->assertOk();
    });

    test('component renders without errors', function () {
        Livewire::test(Home::class)->assertOk();
    });

    test('component renders empty state when no blogs exist', function () {
        Livewire::test(Home::class)
            ->assertOk()
            ->assertSee('No blog found');
    });

    test('can set keywords property', function () {
        Livewire::test(Home::class)
            ->set('keywords', 'Laravel')
            ->assertSet('keywords', 'Laravel');
    });
});

describe('Home Blog Filtering', function () {
    test('shows only published blogs', function () {
        Blog::factory()->count(3)->create(['status' => 'published']);
        Blog::factory()->count(2)->create(['status' => 'archived']);

        expect(Blog::published()->count())->toBe(3);
    });

    test('paginates published blogs at 12 per page', function () {
        Blog::factory()->count(15)->create(['status' => 'published']);

        Livewire::test(Home::class)
            ->assertViewHas('blogs', fn ($page) => $page->total() === 15 && $page->count() === 12);
    });

    test('returns no published blogs when database is empty', function () {
        expect(Blog::published()->count())->toBe(0);
    });

    test('lists published blogs newest first by creation date', function () {
        Blog::factory()->create([
            'title' => 'Older Post Edited Today',
            'status' => 'published',
            'created_at' => now()->subDays(7),
            'updated_at' => now(),
        ]);
        Blog::factory()->create([
            'title' => 'Newer Post',
            'status' => 'published',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        Livewire::test(Home::class)
            ->assertSeeInOrder(['Newer Post', 'Older Post Edited Today']);
    });

    test('breaks creation date ties by the newest id first', function () {
        $createdAt = now()->subDay();
        Blog::factory()->create(['title' => 'First Inserted', 'status' => 'published', 'created_at' => $createdAt]);
        Blog::factory()->create(['title' => 'Second Inserted', 'status' => 'published', 'created_at' => $createdAt]);

        Livewire::test(Home::class)
            ->assertSeeInOrder(['Second Inserted', 'First Inserted']);
    });

    test('loads posts without their details but still renders the excerpt and reading time', function () {
        Blog::factory()->create([
            'title' => 'Card Post',
            'status' => 'published',
            'details' => '<p>'.str_repeat('word ', 401).'</p><p>Card excerpt text</p>',
        ]);

        $component = Livewire::test(Home::class)
            ->assertSee('Card Post')
            ->assertSee('word word word')
            ->assertSee('3 min read');

        $loadedPost = $component->viewData('blogs')->first();

        expect($loadedPost->getAttributes())->not->toHaveKey('details')
            ->and($loadedPost->excerpt)->toStartWith('word word');
    });

    test('search matches text that only appears in the details', function () {
        Blog::factory()->create([
            'title' => 'Plain Title',
            'status' => 'published',
            'details' => '<p>Intro</p>'.str_repeat('<p>filler paragraph</p>', 30).'<p>zanzibar</p>',
        ]);
        Blog::factory()->create(['title' => 'Unrelated Title', 'status' => 'published', 'details' => '<p>Nothing</p>']);

        Livewire::test(Home::class)
            ->set('keywords', 'zanzibar')
            ->assertSee('Plain Title')
            ->assertDontSee('Unrelated Title');
    });

    test('finds a matching post when the search starts from a later page', function () {
        Blog::factory()->count(13)->create(['status' => 'published']);
        Blog::factory()->create(['title' => 'Zanzibar travel notes', 'status' => 'published']);

        Livewire::test(Home::class)
            ->call('gotoPage', 2)
            ->set('keywords', 'zanzibar')
            ->assertSet('paginators.page', 1)
            ->assertSee('Zanzibar travel notes');
    });

    test('shows the last page of results when the requested page is past the end', function () {
        Blog::factory()->create(['title' => 'Zanzibar travel notes', 'status' => 'published']);

        Livewire::test(Home::class)
            ->set('keywords', 'zanzibar')
            ->call('gotoPage', 2)
            ->assertSee('Zanzibar travel notes');
    });

    test('keywords filter matches against title and details', function () {
        Blog::factory()->create(['title' => 'Laravel tutorial', 'status' => 'published']);
        Blog::factory()->create([
            'title' => 'PHP Guide',
            'details' => '<p>Learn PHP programming</p>',
            'status' => 'published',
        ]);
        Blog::factory()->create(['title' => 'Unrelated', 'status' => 'published']);

        $titleHits = Blog::query()
            ->whereLikes(['title', 'details'], 'PHP')
            ->count();

        expect($titleHits)->toBe(1);
    });

    test('keywords filter handles special characters safely', function () {
        Blog::factory()->create(['title' => 'Test & More', 'status' => 'published']);
        Blog::factory()->create(['title' => 'Other', 'status' => 'published']);

        $hits = Blog::query()
            ->whereLikes(['title'], '&')
            ->count();

        expect($hits)->toBe(1);
    });
});
