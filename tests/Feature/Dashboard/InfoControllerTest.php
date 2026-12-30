<?php

declare(strict_types=1);

use App\Enums\BlogStatus;
use App\Enums\SiteSection;
use App\Livewire\Dashboard\Dashboard;
use App\Livewire\Dashboard\Profile\Index as ProfileForm;
use App\Livewire\Dashboard\Profile\Password as PasswordForm;
use App\Livewire\Dashboard\SiteSections;
use App\Models\Blog;
use App\Models\Contact;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Livewire\Livewire;

uses(RefreshDatabase::class)->group('dashboard', 'info');

it('redirects unauthenticated users when accessing the dashboard', function () {
    $this->get(route('dashboard'))
        ->assertRedirect();
});

it('authenticated user can view the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

it('authenticated user can view the contact page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('contacts.index'))
        ->assertOk();
});

it('shows the profile, site sections and password forms on the settings page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard.settings'));

    $response->assertOk()
        ->assertSeeLivewire(ProfileForm::class)
        ->assertSeeLivewire(SiteSections::class)
        ->assertSeeLivewire(PasswordForm::class);
});

it('redirects guests away from the settings page', function () {
    $this->get(route('dashboard.settings'))
        ->assertRedirect(route('login'));
});

it('shows blog, subscriber and message totals on the overview', function () {
    $user = User::factory()->create();
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 40]);
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 2]);
    Blog::factory()->create(['status' => BlogStatus::DRAFTED->value, 'hit_count' => 0]);
    Blog::factory()->create(['status' => BlogStatus::ARCHIVED->value, 'hit_count' => 7]);
    Subscriber::factory()->count(2)->create();
    Subscriber::factory()->create(['verified_at' => null]);
    Contact::factory()->create();
    Contact::factory()->create(['created_at' => now()->subDays(45)]);

    $component = Livewire::actingAs($user)->test(Dashboard::class);

    $component->assertViewHas('stats', fn (array $stats) => collect($stats)->map(fn (array $stat) => Arr::only($stat, ['label', 'value', 'hint']))->all() === [
        ['label' => 'Total reads', 'value' => 49, 'hint' => 'Across every post'],
        ['label' => 'Published', 'value' => 2, 'hint' => '1 draft · 1 archived'],
        ['label' => 'Subscribers', 'value' => 2, 'hint' => '+3 in 30 days'],
        ['label' => 'Messages', 'value' => 2, 'hint' => '+1 in 30 days'],
    ]);
});

it('lists only published posts as top posts, most read first', function () {
    $user = User::factory()->create();
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 5]);
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 50]);
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 20]);
    Blog::factory()->create(['status' => BlogStatus::DRAFTED->value, 'hit_count' => 999]);

    $component = Livewire::actingAs($user)->test(Dashboard::class);

    $component->assertViewHas('topPosts', fn ($posts) => $posts->pluck('hit_count')->all() === [50, 20, 5]);
});

it('loads top posts without their details but still shows reading time', function () {
    $user = User::factory()->create();
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'details' => str_repeat('word ', 401)]);

    $component = Livewire::actingAs($user)->test(Dashboard::class);

    $component->assertViewHas('topPosts', fn ($posts) => ! array_key_exists('details', $posts->first()->getAttributes()))
        ->assertSee('3 min read');
});

it('shows each top post\'s share of all reads', function () {
    $user = User::factory()->create();
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 30, 'title' => 'Leading post']);
    Blog::factory()->create(['status' => BlogStatus::PUBLISHED->value, 'hit_count' => 6, 'title' => 'Runner up']);
    Blog::factory()->create(['status' => BlogStatus::ARCHIVED->value, 'hit_count' => 4]);

    $component = Livewire::actingAs($user)->test(Dashboard::class);

    $component->assertSeeInOrder(['Leading post', '75%', 'of all reads', 'Runner up', '15%']);
});

it('shows an empty state when no posts are published', function () {
    $user = User::factory()->create();
    Blog::factory()->create(['status' => BlogStatus::DRAFTED->value]);

    $component = Livewire::actingAs($user)->test(Dashboard::class);

    $component->assertSee('No published posts yet');
});

it('greets the user according to the time of day', function (string $time, string $greeting) {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);
    $this->travelTo(now()->setTimeFromTimeString($time));

    $component = Livewire::actingAs($user)->test(Dashboard::class);

    $component->assertSeeHtml($greeting.', <span class="font-serif font-normal text-primary italic">Ada</span>');
})->with([
    'morning' => ['09:00', 'Good morning'],
    'afternoon' => ['14:00', 'Good afternoon'],
    'evening' => ['20:00', 'Good evening'],
]);

it('hides only the switched-off section in the dashboard menu', function (SiteSection $hidden, SiteSection $visible) {
    Setting::factory()->hiddenSection($hidden)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeHtml('data-section="'.$hidden->value.'" style="display: none;"')
        ->assertSeeHtml('data-section="'.$visible->value.'"')
        ->assertDontSeeHtml('data-section="'.$visible->value.'" style="display: none;"');
})->with([
    'experiences' => [SiteSection::EXPERIENCES, SiteSection::PROJECTS],
    'projects' => [SiteSection::PROJECTS, SiteSection::EXPERIENCES],
]);
