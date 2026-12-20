<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\BlogStatus;
use App\Models\Blog;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.dashboard')]
#[Title('Blogs')]
final class BlogList extends Component
{
    use WithPagination;

    /**
     * Columns the list can be sorted by, mapped to their default direction.
     */
    private const SORTABLE_COLUMNS = [
        'title' => 'asc',
        'hit_count' => 'desc',
        'updated_at' => 'desc',
    ];

    #[Url(as: 'q', except: '')]
    public string $keywords = '';

    #[Url(except: 'published')]
    public string $status = 'published';

    #[Url(as: 'sort', except: 'updated_at')]
    public string $sortBy = 'updated_at';

    #[Url(as: 'direction', except: 'desc')]
    public string $sortDirection = 'desc';

    public ?int $archivingBlogId = null;

    public function updatedKeywords(): void
    {
        $this->resetPage();
    }

    public function filterByStatus(string $status): void
    {
        $this->status = (BlogStatus::tryFrom($status) ?? BlogStatus::PUBLISHED)->value;

        $this->resetPage();
    }

    public function sort(string $column): void
    {
        if (! array_key_exists($column, self::SORTABLE_COLUMNS)) {
            return;
        }

        $this->sortDirection = $this->sortBy === $column
            ? ($this->sortDirection === 'asc' ? 'desc' : 'asc')
            : self::SORTABLE_COLUMNS[$column];
        $this->sortBy = $column;

        $this->resetPage();
    }

    public function confirmArchive(Blog $blog): void
    {
        $this->archivingBlogId = $blog->id;

        Flux::modal('archive-blog')->show();
    }

    public function archive(): void
    {
        Blog::findOrFail($this->archivingBlogId)->markAsArchived();

        $this->archivingBlogId = null;

        Flux::modal('archive-blog')->close();

        $this->dispatch('show-message', message: 'Post archived.', type: 'success');
    }

    #[Computed]
    public function archivingBlog(): ?Blog
    {
        return $this->archivingBlogId ? Blog::find($this->archivingBlogId) : null;
    }

    public function render(): View
    {
        $status = BlogStatus::tryFrom($this->status) ?? BlogStatus::PUBLISHED;
        $activeSort = array_key_exists($this->sortBy, self::SORTABLE_COLUMNS) ? $this->sortBy : 'updated_at';
        $activeDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $blogs = Blog::query()
            ->select(['id', 'title', 'slug', 'status', 'banner_path', 'hit_count', 'created_at', 'updated_at'])
            ->where('status', $status->value)
            ->when($this->keywords !== '', fn ($query) => $query->whereLikes(['title', 'details'], $this->keywords))
            ->orderBy($activeSort, $activeDirection)
            ->paginate(10);

        return view('livewire.dashboard.blog-list', [
            'blogs' => $blogs,
            'statuses' => BlogStatus::cases(),
            'currentStatus' => $status,
            'statusCounts' => Blog::toBase()->selectRaw('status, COUNT(*) as posts')->groupBy('status')->pluck('posts', 'status'),
            'activeSort' => $activeSort,
            'activeDirection' => $activeDirection,
        ]);
    }
}
