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
        :description="Str::plural('person', $total, prependCount: true).' signed up to hear about new posts.'"
    />

    <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-dashboard.filter-tabs :options="$filters" :counts="$filterCounts" :current="$currentFilter" action="filterBy" />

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
                        <li
                            wire:key="subscriber-{{ $subscriber->id }}"
                            class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-5 py-3 transition hover:bg-surface-raised/50 {{ $columns }}"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-medium text-ink" title="{{ $subscriber->email }}">{{ $subscriber->email }}</p>

                                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted md:hidden">
                                    <flux:badge size="sm" :color="$subscriber->badgeColor()">{{ $subscriber->status() }}</flux:badge>
                                    <x-relative-time :at="$subscriber->created_at" prefix="Subscribed" />
                                </div>
                            </div>

                            <div class="max-md:hidden">
                                <flux:badge size="sm" :color="$subscriber->badgeColor()">{{ $subscriber->status() }}</flux:badge>
                            </div>

                            <x-relative-time :at="$subscriber->created_at" class="text-sm text-ink-muted max-md:hidden" />

                            <flux:dropdown position="bottom" align="end" class="justify-self-end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" aria-label="Actions for {{ $subscriber->email }}" />

                                <flux:menu>
                                    <flux:menu.item
                                        icon="clipboard-document"
                                        x-on:click="$copy({{ \Illuminate\Support\Js::from($subscriber->email) }})"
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

    <x-dashboard.confirm-modal name="delete-subscriber" heading="Delete this subscriber?" action="delete">
        <span class="font-medium text-ink">{{ $deletingSubscriberEmail }}</span> will stop getting emails about new posts. This can’t be undone.
    </x-dashboard.confirm-modal>
</div>
