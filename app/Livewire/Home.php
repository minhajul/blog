<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Blog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
final class Home extends Component
{
    use WithPagination;

    public string $keywords = '';

    public function updatedKeywords(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $blogs = $this->getFilteredBlogs();

        return view('livewire.home')->with([
            'blogs' => $blogs,
        ]);
    }

    /**
     * Shows the last page when the requested one is past the end, which the browser's Back button can cause after a search.
     *
     * @return LengthAwarePaginator<int, Blog>
     */
    private function getFilteredBlogs(): LengthAwarePaginator
    {
        $keywords = $this->keywords;

        $query = Blog::query()
            ->select(['id', 'title', 'slug', 'banner_path', 'excerpt', 'reading_time', 'created_at', 'published_at'])
            ->when($keywords, fn (Builder $query): Builder => $query->whereLikes(['title', 'details'], $keywords))
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        $blogs = $query->paginate(12);

        return $blogs->currentPage() > $blogs->lastPage()
            ? $query->paginate(12, page: $blogs->lastPage(), total: $blogs->total())
            : $blogs;
    }
}
