<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\BlogRequest;
use App\Models\Blog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'banner_path' => $request->hasFile('banner') ? $this->storeBanner($request) : null,
        ]);

        session()->flash('toast', $blog->isPublished() ? 'Post published.' : 'Draft saved.');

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
            ...($request->hasFile('banner') ? ['banner_path' => $this->storeBanner($request)] : []),
        ]);

        session()->flash('toast', match (true) {
            ! $blog->isPublished() => 'Draft saved.',
            $wasPublished => 'Changes saved.',
            default => 'Post published.',
        });

        return redirect()->back();
    }

    public function upload(Request $request)
    {
        if (! $request->hasFile('file')) {
            return null;
        }

        $fileNameWithExtension = $request->file('file')->getClientOriginalName();

        $fileName = pathinfo($fileNameWithExtension, PATHINFO_FILENAME);

        $extension = $request->file('file')->getClientOriginalExtension();

        $fileNameToStore = $fileName.'_'.time().'.'.$extension;

        $request->file('file')->storeAs('blog/', $fileNameToStore);

        $path = asset('blog/'.$fileNameToStore);

        echo $path;

        exit;
    }

    /**
     * Store an uploaded banner under a random file name and return its path.
     */
    private function storeBanner(BlogRequest $request): string
    {
        $banner = $request->file('banner');

        return $banner->storeAs('blog', Str::random(5).'.'.$banner->extension());
    }
}
