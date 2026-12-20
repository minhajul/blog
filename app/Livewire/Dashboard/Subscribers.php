<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Models\Subscriber;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.dashboard')]
#[Title('Subscribers')]
final class Subscribers extends Component
{
    use WithPagination;

    /**
     * Filters the list can be narrowed by, mapped to their tab labels.
     */
    private const FILTERS = [
        'all' => 'All',
        'verified' => 'Verified',
        'unverified' => 'Unverified',
    ];

    #[Url(as: 'q', except: '')]
    public string $keywords = '';

    #[Url(except: 'all')]
    public string $filter = 'all';

    public ?int $deletingSubscriberId = null;

    public string $deletingSubscriberEmail = '';

    public function updatedKeywords(): void
    {
        $this->resetPage();
    }

    public function filterBy(string $filter): void
    {
        $this->filter = $filter;

        $this->resetPage();
    }

    public function confirmDelete(int $subscriberId): void
    {
        $this->deletingSubscriberId = $subscriberId;
        $this->deletingSubscriberEmail = (string) Subscriber::whereKey($subscriberId)->value('email');

        Flux::modal('delete-subscriber')->show();
    }

    public function delete(): void
    {
        Subscriber::findOrFail($this->deletingSubscriberId)->delete();

        $this->reset('deletingSubscriberId', 'deletingSubscriberEmail');

        Flux::modal('delete-subscriber')->close();

        $this->dispatch('show-message', message: 'Subscriber deleted.', type: 'success');
    }

    public function render(): View
    {
        $filter = array_key_exists($this->filter, self::FILTERS) ? $this->filter : 'all';

        $totals = Subscriber::toBase()
            ->selectRaw('COUNT(*) as total, COUNT(verified_at) as verified')
            ->first();

        $filterCounts = [
            'all' => (int) $totals->total,
            'verified' => (int) $totals->verified,
            'unverified' => (int) $totals->total - (int) $totals->verified,
        ];

        $subscribers = Subscriber::query()
            ->select(['id', 'email', 'verified_at', 'created_at'])
            ->when($filter === 'verified', fn ($query) => $query->verified())
            ->when($filter === 'unverified', fn ($query) => $query->unverified())
            ->when($this->keywords !== '', fn ($query) => $query->whereLikes('email', $this->keywords))
            ->latest()
            ->latest('id')
            ->paginate(30, total: $this->keywords === '' ? $filterCounts[$filter] : null);

        return view('livewire.dashboard.subscribers', [
            'subscribers' => $subscribers,
            'filters' => self::FILTERS,
            'currentFilter' => $filter,
            'filterCounts' => $filterCounts,
        ]);
    }
}
