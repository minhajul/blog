<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class HomeController extends Controller
{
    /**
     * Show a post. Only published posts are public; signed-in users may preview
     * unpublished ones. Only published views are counted, and counting a view
     * leaves the post's updated_at alone.
     */
    public function show(Request $request, Blog $blog): View
    {
        abort_unless($blog->isPublished() || $request->user() !== null, 404);

        if ($blog->isPublished()) {
            Blog::withoutTimestamps(fn (): int => $blog->increment('hit_count'));
        }

        return view('frontend.show', compact('blog'));
    }

    public function verify($email): RedirectResponse
    {
        $subscriber = Subscriber::whereEmail($email)->firstOrFail();

        if (! $subscriber->isVerified()) {
            $subscriber->markAsVerified();
        }

        return redirect()->route('home');
    }
}
