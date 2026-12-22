<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlogRequest;
use App\Http\Requests\EditorImageUploadRequest;
use App\Models\Blog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class BlogController extends Controller
{
    public function create(): View
    {
        return view('dashboard.blogs.create');
    }

    public function store(BlogRequest $request): RedirectResponse
    {
        $blog = Blog::create([
            ...$request->only(['title', 'details', 'status']),
            'banner_path' => $request->hasFile('banner') ? $this->storeImage($request->file('banner')) : null,
        ]);

        session()->flash('toast', $blog->isPublished() ? $this->publishedMessage($blog->notifySubscribers()) : 'Draft saved.');

        return redirect()->route('dashboard.blogs.edit', $blog);
    }

    public function edit(Blog $blog): View
    {
        return view('dashboard.blogs.edit', compact('blog'));
    }

    public function update(BlogRequest $request, Blog $blog): RedirectResponse
    {
        $wasPublished = $blog->isPublished();

        $blog->update([
            ...$request->only(['title', 'details', 'status']),
            ...($request->hasFile('banner') ? ['banner_path' => $this->storeImage($request->file('banner'))] : []),
        ]);

        session()->flash('toast', match (true) {
            ! $blog->isPublished() => 'Draft saved.',
            $wasPublished => 'Changes saved.',
            default => $this->publishedMessage($blog->notifySubscribers()),
        });

        return redirect()->back();
    }

    /**
     * Store an image attached in the post editor under a generated name and return its public URL.
     */
    public function upload(EditorImageUploadRequest $request): JsonResponse
    {
        $path = $this->storeImage($request->file('file'));

        return response()->json([
            'url' => Storage::disk('public')->url($path),
        ], 201);
    }

    /**
     * The confirmation shown after publishing, mentioning how many subscribers were emailed.
     */
    private function publishedMessage(int $emailedSubscribers): string
    {
        return $emailedSubscribers > 0
            ? 'Post published and emailed to '.Str::plural('subscriber', $emailedSubscribers, prependCount: true).'.'
            : 'Post published.';
    }

    /**
     * Store a banner or editor image on the public disk under a generated name and return its path.
     */
    private function storeImage(UploadedFile $image): string
    {
        return $image->store('blog', 'public');
    }
}
