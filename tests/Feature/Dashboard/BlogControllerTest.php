<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $user = User::factory()->create();
    $this->actingAs($user);
});

it('authenticated user can view blogs', function () {
    $this->get(route('dashboard.blogs.index'))
        ->assertOk();
});

it('authenticated user can view the blog create page', function () {
    $this->get(route('dashboard.blogs.create'))
        ->assertOk();
});

it('authenticated user can create a blog', function () {
    Storage::fake('blog');

    $this->post(route('dashboard.blogs.store'), [
        'title' => fake()->title(),
        'banner' => UploadedFile::fake()->image('avatar.jpg'),
        'details' => fake()->sentence(),
        'status' => fake()->randomElement(BlogStatus::values()),
    ])->assertRedirect()->assertSessionHasNoErrors();
});

it('authenticated user can view a blog for editing', function () {
    $blog = Blog::factory()->create();

    $this->get(route('dashboard.blogs.edit', $blog))
        ->assertOk();
});

it('authenticated user can update a blog', function () {
    Storage::fake('blog');

    $blog = Blog::factory()->create();

    $this->post(route('dashboard.blogs.store', $blog), [
        'title' => fake()->title(),
        'banner' => UploadedFile::fake()->image('avatar.jpg'),
        'details' => fake()->sentence(),
        'status' => fake()->randomElement(BlogStatus::values()),
    ])->assertRedirect()->assertSessionHasNoErrors();
});

it('highlights the blogs sidebar item on blog sub-pages', function (string $url) {
    $response = $this->get($url);

    $response->assertOk();
    expect($response->getContent())->toMatch('/<a href="[^"]*\/dashboard\/blogs"[^>]*\sdata-current="data-current"/');
})->with([
    'create page' => fn () => route('dashboard.blogs.create'),
    'edit page' => fn () => route('dashboard.blogs.edit', Blog::factory()->create()),
]);

it('does not highlight the blogs sidebar item on other dashboard pages', function () {
    $response = $this->get(route('dashboard'));

    $response->assertOk();
    expect($response->getContent())->not->toMatch('/<a href="[^"]*\/dashboard\/blogs"[^>]*\sdata-current="data-current"/');
});

it('highlights the blogs sidebar item when served from a host other than APP_URL', function () {
    config(['app.url' => 'http://blog.test']);

    $response = $this->get('http://localhost:8000/dashboard/blogs');

    $response->assertOk();
    expect($response->getContent())->toMatch('/<a href="[^"]*\/dashboard\/blogs"[^>]*\sdata-current="data-current"/');
});

it('includes the editor attachment upload script on blog editor pages', function (string $url) {
    $response = $this->get($url);

    $response->assertOk()
        ->assertSee('let HOST = "'.route('dashboard.blogs.upload.file').'"', false);
})->with([
    'create page' => fn () => route('dashboard.blogs.create'),
    'edit page' => fn () => route('dashboard.blogs.edit', Blog::factory()->create()),
]);
