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

    public function render(): View
    {
        $blogs = $this->getFilteredBlogs();

        return view('livewire.home')->with([
            'blogs' => $blogs,
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, Blog>
     */
    private function getFilteredBlogs(): LengthAwarePaginator
    {
        $keywords = $this->keywords;

        return Blog::query()
            ->select(['id', 'title', 'slug', 'banner_path', 'excerpt', 'reading_time', 'created_at', 'published_at'])
            ->when($keywords, fn (Builder $query): Builder => $query->whereLikes(['title', 'details'], $keywords))
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);
    }
}
