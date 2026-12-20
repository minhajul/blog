@php
    $columns = 'md:grid-cols-[minmax(0,1fr)_7rem_9rem_2.5rem]';
    $total = $filterCounts['all'];

    [$emptyIcon, $emptyTitle, $emptyDescription] = match (true) {
        $total === 0 => ['envelope', 'No subscribers yet', 'People who sign up to hear about new posts will show up here.'],
        $keywords !== '' => ['magnifying-glass', 'No subscribers match “'.$keywords.'”', 'Try a different search or another filter.'],
        $currentFilter === 'verified' => ['check-badge', 'No verified subscribers', 'Subscribers show up here once they confirm their email.'],
        default => ['envelope-open', 'No unverified subscribers', 'Everyone who signed up has confirmed their email.'],
    };
@endphp

<div>
    <x-dashboard.heading
        title="Subscribers"
        :description="number_format($total).' '.Str::plural('person', $total).' signed up to hear about new posts.'"
    />

    <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex rounded-full border border-line bg-surface p-1 shadow-card sm:inline-flex sm:self-start">
            @foreach($filters as $value => $label)
                <button
                    type="button"
                    wire:click="filterBy('{{ $value }}')"
                    @class([
                        'inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium transition sm:flex-none sm:gap-2 sm:px-3.5',
                        'bg-ink text-canvas' => $currentFilter === $value,
                        'text-ink-muted hover:text-ink' => $currentFilter !== $value,
                    ])
                    @if($currentFilter === $value) aria-current="true" @endif
                >
                    {{ $label }}
                    <span @class([
                        'rounded-full px-1.5 font-mono text-[11px] tabular-nums',
                        'bg-canvas/15' => $currentFilter === $value,
                        'bg-surface-raised text-ink-subtle' => $currentFilter !== $value,
                    ])>{{ number_format($filterCounts[$value]) }}</span>
                </button>
            @endforeach
        </div>

        <div class="sm:w-72">
            <flux:input type="search" icon="magnifying-glass" wire:model.live.debounce.300ms="keywords" placeholder="Search by email" />
        </div>
    </div>

    <div class="relative mt-6">
        @if($subscribers->isEmpty())
            <x-empty-state :icon="$emptyIcon" :title="$emptyTitle" :description="$emptyDescription" />
        @else
            <div class="card overflow-hidden" wire:loading.class="opacity-60" wire:target="keywords, filterBy, gotoPage, nextPage, previousPage">
                <div class="hidden items-center gap-4 border-b border-line bg-surface-raised/60 px-5 py-2.5 md:grid {{ $columns }}">
                    <span class="label-mono">Email</span>
                    <span class="label-mono">Status</span>
                    <span class="label-mono">Subscribed</span>
                    <span class="sr-only">Actions</span>
                </div>

                <ul class="divide-y divide-line">
                    @foreach($subscribers as $subscriber)
                        @php
                            $isVerified = $subscriber->isVerified();
                            $subscribedAt = $subscriber->created_at;
                        @endphp

                        <li
                            wire:key="subscriber-{{ $subscriber->id }}"
                            x-data="{ email: @js($subscriber->email) }"
                            class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-5 py-3 transition hover:bg-surface-raised/50 {{ $columns }}"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-medium text-ink" title="{{ $subscriber->email }}">{{ $subscriber->email }}</p>

                                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted md:hidden">
                                    <flux:badge size="sm" :color="$isVerified ? 'green' : 'zinc'">{{ $isVerified ? 'Verified' : 'Unverified' }}</flux:badge>
                                    @if($subscribedAt)
                                        <time datetime="{{ $subscribedAt->toIso8601String() }}" title="{{ $subscribedAt->format('M d, Y g:i A') }}">
                                            Subscribed {{ $subscribedAt->diffForHumans() }}
                                        </time>
                                    @endif
                                </div>
                            </div>

                            <div class="max-md:hidden">
                                <flux:badge size="sm" :color="$isVerified ? 'green' : 'zinc'">{{ $isVerified ? 'Verified' : 'Unverified' }}</flux:badge>
                            </div>

                            <div class="text-sm text-ink-muted max-md:hidden">
                                @if($subscribedAt)
                                    <time datetime="{{ $subscribedAt->toIso8601String() }}" title="{{ $subscribedAt->format('M d, Y g:i A') }}">
                                        {{ $subscribedAt->diffForHumans() }}
                                    </time>
                                @else
                                    <span class="text-ink-subtle">—</span>
                                @endif
                            </div>

                            <flux:dropdown position="bottom" align="end" class="justify-self-end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" aria-label="Actions for {{ $subscriber->email }}" />

                                <flux:menu>
                                    <flux:menu.item
                                        icon="clipboard-document"
                                        x-on:click="navigator.clipboard.writeText(email).then(() => $dispatch('show-message', { message: 'Email copied.', type: 'success' }), () => $dispatch('show-message', { message: 'Could not copy the email.', type: 'error' }))"
                                    >
                                        Copy email
                                    </flux:menu.item>

                                    <flux:menu.separator />

                                    <flux:menu.item icon="trash" variant="danger" wire:click="confirmDelete({{ $subscriber->id }})">Delete</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if($subscribers->hasPages())
                <div class="mt-6">
                    <flux:pagination :paginator="$subscribers" />
                </div>
            @endif
        @endif
    </div>

    <flux:modal name="delete-subscriber" class="md:w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Delete this subscriber?</flux:heading>
                <flux:text class="mt-2">
                    <span class="font-medium text-ink">{{ $deletingSubscriberEmail }}</span> will stop getting emails about new posts. This can’t be undone.
                </flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" icon="trash" wire:click="delete">Delete</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
