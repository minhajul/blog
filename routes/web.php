<?php

declare(strict_types=1);

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Dashboard\BlogController;
use App\Http\Controllers\ExperienceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UnsubscribeController;
use App\Livewire\ContactUs;
use App\Livewire\Dashboard\BlogList;
use App\Livewire\Dashboard\ContactList;
use App\Livewire\Dashboard\Dashboard;
use App\Livewire\Dashboard\ExperienceManager;
use App\Livewire\Dashboard\ProjectManager;
use App\Livewire\Dashboard\Settings;
use App\Livewire\Dashboard\Subscribers;
use App\Livewire\Home;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/details/{blog:slug}', [HomeController::class, 'show'])->name('blog.show');
Route::get('/about', AboutController::class)->name('about');
Route::get('/projects', ProjectController::class)->name('projects');
Route::get('/experiences', ExperienceController::class)->name('experiences');

Route::get('/contact', ContactUs::class)->name('contact');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/verify/subscription/{email}', [HomeController::class, 'verify'])
    ->middleware('signed')
    ->name('subscription.verify');

// Mail clients post one-click unsubscribes (RFC 8058) without a CSRF token; the signature protects the link instead.
Route::match(['get', 'post'], '/unsubscribe/{subscriber}', UnsubscribeController::class)
    ->middleware('signed')
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('subscription.unsubscribe');

Route::group(['middleware' => 'auth', 'prefix' => 'dashboard'], function () {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/contacts', ContactList::class)->name('contacts.index');

    Route::get('/projects', ProjectManager::class)->name('dashboard.projects.index');
    Route::get('/experiences', ExperienceManager::class)->name('dashboard.experiences.index');

    Route::get('/blogs', BlogList::class)->name('dashboard.blogs.index');
    Route::get('/blogs/create', [BlogController::class, 'create'])->name('dashboard.blogs.create');
    Route::post('/blogs/create', [BlogController::class, 'store'])->name('dashboard.blogs.store');
    Route::get('/blogs/{blog}/edit', [BlogController::class, 'edit'])->name('dashboard.blogs.edit');
    Route::put('/blogs/{blog}/edit', [BlogController::class, 'update'])->name('dashboard.blogs.update');
    Route::post('/upload/file', [BlogController::class, 'upload'])->name('dashboard.blogs.upload.file');

    Route::get('/subscribers', Subscribers::class)->name('subscribers.index');
    Route::get('/settings', Settings::class)->name('dashboard.settings');
});

require __DIR__.'/auth.php';
