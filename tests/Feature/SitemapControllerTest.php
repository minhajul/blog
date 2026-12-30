<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Enums\SiteSection;
use App\Models\Blog;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists the public pages and published posts as valid XML', function () {
    $this->travelTo('2026-03-20 10:00:00');
    Blog::factory()->create(['title' => 'Published post', 'status' => BlogStatus::PUBLISHED->value]);

    $response = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml');

    $lastModifiedByUrl = [];
    foreach (simplexml_load_string($response->getContent())->url as $url) {
        $lastModifiedByUrl[(string) $url->loc] = (string) $url->lastmod;
    }

    expect($lastModifiedByUrl)->toBe([
        url('/') => '',
        url('/about') => '',
        url('/experiences') => '',
        url('/projects') => '',
        url('/contact') => '',
        url('/details/published-post') => '2026-03-20T10:00:00+00:00',
    ]);
});

it('leaves unpublished posts out', function (BlogStatus $status) {
    Blog::factory()->create(['title' => 'Hidden post', 'status' => $status->value]);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertDontSee('hidden-post');
})->with([
    'drafted' => BlogStatus::DRAFTED,
    'archived' => BlogStatus::ARCHIVED,
]);

it('leaves hidden sections out', function () {
    Setting::factory()->hiddenSection(SiteSection::PROJECTS)->create();

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertDontSee(route('projects'))
        ->assertSee(route('experiences'));
});
