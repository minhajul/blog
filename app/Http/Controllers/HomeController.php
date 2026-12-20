<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class HomeController extends Controller
{
    /**
     * Show a post. Only published posts are public; signed-in users may preview
     * unpublished ones. Only published views are counted, and counting a view
     * leaves the post's updated_at alone.
     */
    public function show(Blog $blog): View
    {
        if ($blog->isPublished()) {
            Blog::withoutTimestamps(fn (): int => $blog->increment('hit_count'));
        } else {
            abort_unless(auth()->check(), 404);
        }

        return view('frontend.show', compact('blog'));
    }

    /**
     * Confirm a subscription from the signed link in the confirmation email.
     */
    public function verify(string $email): RedirectResponse
    {
        $subscriber = Subscriber::whereEmail($email)->firstOrFail();

        if (! $subscriber->isVerified()) {
            $subscriber->markAsVerified();
        }

        session()->flash('toast', 'Thanks — your subscription is confirmed.');

        return redirect()->route('home');
    }
}
