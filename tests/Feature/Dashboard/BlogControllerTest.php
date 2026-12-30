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
    Storage::fake('public');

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
    Storage::fake('public');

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

it('opens the new post for editing after it is created', function (string $status, string $message) {
    $response = $this->post(route('dashboard.blogs.store'), [
        'title' => 'A fresh post',
        'details' => '<div>Hello</div>',
        'status' => $status,
    ]);

    $blog = Blog::where('title', 'A fresh post')->sole();
    $response->assertRedirect(route('dashboard.blogs.edit', $blog))
        ->assertSessionHas('toast', $message);
    expect($blog->status)->toBe(BlogStatus::from($status));
})->with([
    'published' => [BlogStatus::PUBLISHED->value, 'Post published.'],
    'drafted' => [BlogStatus::DRAFTED->value, 'Draft saved.'],
]);

it('saves changes to a post with a message for its new status', function (string $from, string $to, string $message) {
    $blog = Blog::factory()->create(['status' => $from]);

    $response = $this->from(route('dashboard.blogs.edit', $blog))->put(route('dashboard.blogs.update', $blog), [
        'title' => 'Renamed post',
        'details' => '<div>Updated</div>',
        'status' => $to,
    ]);

    $response->assertRedirect(route('dashboard.blogs.edit', $blog))
        ->assertSessionHas('toast', $message);
    expect($blog->fresh())
        ->title->toBe('Renamed post')
        ->status->toBe(BlogStatus::from($to));
})->with([
    'publishing a draft' => [BlogStatus::DRAFTED->value, BlogStatus::PUBLISHED->value, 'Post published.'],
    'updating a published post' => [BlogStatus::PUBLISHED->value, BlogStatus::PUBLISHED->value, 'Changes saved.'],
    'moving a post to drafts' => [BlogStatus::PUBLISHED->value, BlogStatus::DRAFTED->value, 'Draft saved.'],
]);

it('rejects a banner that is not an image', function () {
    $response = $this->post(route('dashboard.blogs.store'), [
        'title' => 'A fresh post',
        'details' => '<div>Hello</div>',
        'status' => BlogStatus::PUBLISHED->value,
        'banner' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
    ]);

    $response->assertSessionHasErrors('banner');
    expect(Blog::count())->toBe(0);
});

it('offers status-appropriate actions on the edit page', function (string $status, string $secondary, string $primary) {
    $blog = Blog::factory()->create(['status' => $status]);

    $response = $this->get(route('dashboard.blogs.edit', $blog));

    $response->assertOk()->assertSeeInOrder([$secondary, $primary]);
})->with([
    'published post' => [BlogStatus::PUBLISHED->value, 'Unpublish', 'Update'],
    'drafted post' => [BlogStatus::DRAFTED->value, 'Save draft', 'Publish'],
    'archived post' => [BlogStatus::ARCHIVED->value, 'Save draft', 'Publish'],
]);

it('links to the post from the edit page, as a preview until it is published', function (string $status, string $link) {
    $blog = Blog::factory()->create(['status' => $status]);

    $response = $this->get(route('dashboard.blogs.edit', $blog));

    $response->assertOk()
        ->assertSeeHtmlInOrder(['href="'.route('blog.show', $blog).'"', $link.'</', 'Post details']);
})->with([
    'published post' => [BlogStatus::PUBLISHED->value, 'View'],
    'drafted post' => [BlogStatus::DRAFTED->value, 'Preview'],
    'archived post' => [BlogStatus::ARCHIVED->value, 'Preview'],
]);

it('does not offer a preview before a new post is saved', function () {
    $this->get(route('dashboard.blogs.create'))
        ->assertOk()
        ->assertDontSeeText('Preview');
});

it('shows the saved message as a toast after creating a post', function () {
    $response = $this->followingRedirects()->post(route('dashboard.blogs.store'), [
        'title' => 'A fresh post',
        'details' => '<div>Hello</div>',
        'status' => BlogStatus::DRAFTED->value,
    ]);

    $response->assertOk()->assertSee("notify('Draft saved.')", false);
});

it('uploads an editor image under a generated name and returns its URL', function () {
    Storage::fake('public');

    $response = $this->postJson(route('dashboard.blogs.upload.file'), [
        'file' => UploadedFile::fake()->image('../../evil name.png'),
    ]);

    $response->assertCreated();
    $files = Storage::disk('public')->files('blog');
    expect($files)->toHaveCount(1)
        ->and($files[0])->toMatch('/^blog\/[A-Za-z0-9]{40}\.png$/')
        ->and($response->json('url'))->toBe(Storage::disk('public')->url($files[0]));
});

it('rejects an editor upload that is not an image', function () {
    Storage::fake('public');

    $response = $this->postJson(route('dashboard.blogs.upload.file'), [
        'file' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('file');
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('does not let guests upload editor images', function () {
    Storage::fake('public');
    auth()->logout();

    $response = $this->post(route('dashboard.blogs.upload.file'), [
        'file' => UploadedFile::fake()->image('photo.png'),
    ]);

    $response->assertRedirect(route('login'));
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('rejects a title that is too long and keeps the written text', function () {
    $post = [
        'title' => str_repeat('a', 256),
        'details' => '<p>Unsaved writing</p>',
        'status' => BlogStatus::DRAFTED->value,
    ];

    $this->from(route('dashboard.blogs.create'))
        ->post(route('dashboard.blogs.store'), $post)
        ->assertRedirect(route('dashboard.blogs.create'))
        ->assertSessionHasErrors(['title' => 'The title field must not be greater than 255 characters.'])
        ->assertSessionHasInput('details', '<p>Unsaved writing</p>');

    expect(Blog::count())->toBe(0);
});

it('accepts a title of exactly 255 characters', function () {
    $this->post(route('dashboard.blogs.store'), [
        'title' => str_repeat('a', 255),
        'details' => '<p>Hello</p>',
        'status' => BlogStatus::DRAFTED->value,
    ])->assertSessionHasNoErrors();

    expect(Blog::sole()->title)->toBe(str_repeat('a', 255));
});
