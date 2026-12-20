<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\BlogStatus;
use App\Models\Blog;
use App\Models\Contact;
use App\Models\Subscriber;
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

        return view('livewire.dashboard.index', [
            'greeting' => $this->greeting(),
            'firstName' => str($user->name)->before(' ')->toString(),
            'stats' => $this->stats(),
            'topPosts' => Blog::published()->orderByDesc('hit_count')->limit(5)->get(),
            'drafts' => Blog::drafted()->latest('updated_at')->limit(4)->get(),
            'recentContacts' => Contact::latest()->limit(4)->get(),
            'recentSubscribers' => Subscriber::latest()->limit(5)->get(),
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
     * The headline numbers shown in the overview stat cards.
     *
     * @return list<array{label: string, value: int, hint: string, icon: string, url: string}>
     */
    protected function stats(): array
    {
        /**
         * @var object{published: int|string|null, drafted: int|string|null, archived: int|string|null, total_reads: int|string|null} $blogs
         */
        $blogs = Blog::query()
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published', [BlogStatus::PUBLISHED->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as drafted', [BlogStatus::DRAFTED->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as archived', [BlogStatus::ARCHIVED->value])
            ->selectRaw('SUM(hit_count) as total_reads')
            ->toBase()
            ->first();

        $monthAgo = now()->subDays(30);

        return [
            [
                'label' => 'Total reads',
                'value' => (int) $blogs->total_reads,
                'hint' => 'Across every post',
                'icon' => 'eye',
                'url' => route('dashboard.blogs.index'),
            ],
            [
                'label' => 'Published',
                'value' => (int) $blogs->published,
                'hint' => sprintf('%d %s · %d archived', (int) $blogs->drafted, Str::plural('draft', (int) $blogs->drafted), (int) $blogs->archived),
                'icon' => 'newspaper',
                'url' => route('dashboard.blogs.index'),
            ],
            [
                'label' => 'Subscribers',
                'value' => Subscriber::verified()->count(),
                'hint' => sprintf('+%d in 30 days', Subscriber::where('created_at', '>=', $monthAgo)->count()),
                'icon' => 'envelope',
                'url' => route('subscribers.index'),
            ],
            [
                'label' => 'Messages',
                'value' => Contact::count(),
                'hint' => sprintf('+%d in 30 days', Contact::where('created_at', '>=', $monthAgo)->count()),
                'icon' => 'chat-bubble-left-right',
                'url' => route('contacts.index'),
            ],
        ];
    }
}
