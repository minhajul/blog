<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\BlogStatus;
use App\Models\Blog;
use App\Models\Contact;
use App\Models\Subscriber;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.dashboard')]
#[Title('Overview')]
final class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $postsByStatus = $this->postsByStatus();
        $totalReads = $postsByStatus->sum('total_reads');

        return view('livewire.dashboard.index', [
            'greeting' => $this->greeting(),
            'firstName' => str($user->name)->before(' ')->toString(),
            'stats' => $this->stats($postsByStatus, $totalReads),
            'totalReads' => $totalReads,
            'topPosts' => Blog::published()
                ->select(['id', 'title', 'slug', 'banner_path', 'hit_count', 'reading_time', 'created_at', 'published_at'])
                ->orderByDesc('hit_count')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * A time-of-day greeting for the overview headline.
     */
    protected function greeting(): string
    {
        return match (true) {
            now()->hour < 12 => 'Good morning',
            now()->hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };
    }

    /**
     * Post count and total reads for each blog status, keyed by status, in a single query.
     *
     * @return Collection<string, array{posts: int, total_reads: int}>
     */
    protected function postsByStatus(): Collection
    {
        return Blog::toBase()
            ->selectRaw('status, COUNT(*) as posts, SUM(hit_count) as total_reads')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                (string) $row->status => ['posts' => (int) $row->posts, 'total_reads' => (int) $row->total_reads],
            ]);
    }

    /**
     * The headline numbers shown in the overview stat cards.
     *
     * @param  Collection<string, array{posts: int, total_reads: int}>  $postsByStatus
     * @return list<array{label: string, value: int, hint: string, icon: string, url: string}>
     */
    protected function stats(Collection $postsByStatus, int $totalReads): array
    {
        $postCount = fn (BlogStatus $status): int => $postsByStatus->get($status->value)['posts'] ?? 0;
        $drafts = $postCount(BlogStatus::DRAFTED);

        $recentSince = now()->subDays(30);
        $subscribers = Subscriber::toBase()
            ->selectRaw('COUNT(verified_at) as verified, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as recent', [$recentSince])
            ->first();
        $messages = Contact::toBase()
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as recent', [$recentSince])
            ->first();

        return [
            [
                'label' => 'Total reads',
                'value' => $totalReads,
                'hint' => 'Across every post',
                'icon' => 'eye',
                'url' => route('dashboard.blogs.index'),
            ],
            [
                'label' => 'Published',
                'value' => $postCount(BlogStatus::PUBLISHED),
                'hint' => sprintf('%d %s · %d archived', $drafts, Str::plural('draft', $drafts), $postCount(BlogStatus::ARCHIVED)),
                'icon' => 'newspaper',
                'url' => route('dashboard.blogs.index'),
            ],
            [
                'label' => 'Subscribers',
                'value' => (int) $subscribers->verified,
                'hint' => sprintf('+%d in 30 days', (int) $subscribers->recent),
                'icon' => 'envelope',
                'url' => route('subscribers.index'),
            ],
            [
                'label' => 'Messages',
                'value' => (int) $messages->total,
                'hint' => sprintf('+%d in 30 days', (int) $messages->recent),
                'icon' => 'chat-bubble-left-right',
                'url' => route('contacts.index'),
            ],
        ];
    }
}
