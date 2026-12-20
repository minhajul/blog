@php
    $columns = 'md:grid-cols-[minmax(0,1fr)_7rem_5.5rem_8.5rem_2.5rem]';
    /* Every row shares the tab's status, so derive its display once. */
    $isPublishedTab = $currentStatus === \App\Enums\BlogStatus::PUBLISHED;
    $isArchivedTab = $currentStatus === \App\Enums\BlogStatus::ARCHIVED;
@endphp

<div>
    <x-dashboard.heading title="Blogs" description="Write, publish and manage your articles.">
        <x-slot:actions>
            <flux:button :href="route('dashboard.blogs.create')" variant="primary" icon="plus">New post</flux:button>
        </x-slot:actions>
    </x-dashboard.heading>

    <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex rounded-full border border-line bg-surface p-1 shadow-card sm:inline-flex sm:self-start">
            @foreach($statuses as $item)
                <button
                    type="button"
                    wire:click="filterByStatus('{{ $item->value }}')"
                    @class([
                        'inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium transition sm:flex-none sm:gap-2 sm:px-3.5',
                        'bg-ink text-canvas' => $currentStatus === $item,
                        'text-ink-muted hover:text-ink' => $currentStatus !== $item,
                    ])
                    @if($currentStatus === $item) aria-current="true" @endif
                >
                    {{ $item->label() }}
                    <span @class([
                        'rounded-full px-1.5 font-mono text-[11px] tabular-nums',
                        'bg-canvas/15' => $currentStatus === $item,
                        'bg-surface-raised text-ink-subtle' => $currentStatus !== $item,
                    ])>{{ number_format($statusCounts[$item->value] ?? 0) }}</span>
                </button>
            @endforeach
        </div>

        <div class="sm:w-72">
            <flux:input type="search" icon="magnifying-glass" wire:model.live.debounce.300ms="keywords" placeholder="Search posts" />
        </div>
    </div>

    <div class="relative mt-6">
        @if($blogs->isEmpty())
            <x-empty-state
                icon="document-text"
                :title="$keywords !== '' ? 'No posts match “'.$keywords.'”' : 'No '.strtolower($currentStatus->label()).' posts'"
                :description="$keywords !== '' ? 'Try a different search or another status.' : 'Posts will show up here once they are '.strtolower($currentStatus->label()).'.'"
            />
        @else
            <div class="card overflow-hidden" wire:loading.class="opacity-60" wire:target="keywords, filterByStatus, sort, gotoPage, nextPage, previousPage">
                <div class="hidden items-center gap-4 border-b border-line bg-surface-raised/60 px-5 py-2.5 md:grid {{ $columns }}">
                    @foreach([['title', 'Post'], [null, 'Status'], ['hit_count', 'Reads'], ['updated_at', 'Updated']] as [$column, $label])
                        @if($column)
                            <button type="button" wire:click="sort('{{ $column }}')" @class([
                                'group inline-flex cursor-pointer items-center gap-1 justify-self-start label-mono transition hover:text-ink',
                                'text-ink' => $activeSort === $column,
                            ])>
                                {{ $label }}
                                <flux:icon
                                    :icon="$activeSort === $column && $activeDirection === 'asc' ? 'chevron-up' : 'chevron-down'"
                                    variant="micro"
                                    :class="$activeSort === $column ? 'size-3.5' : 'size-3.5 opacity-0 group-hover:opacity-60'"
                                />
                            </button>
                        @else
                            <span class="label-mono">{{ $label }}</span>
                        @endif
                    @endforeach
                    <span class="sr-only">Actions</span>
                </div>

                <ul class="divide-y divide-line">
                    @foreach($blogs as $blog)
                        <li wire:key="blog-{{ $blog->id }}" class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-4 px-5 py-3.5 transition hover:bg-surface-raised/50 {{ $columns }}">
                            <div class="flex min-w-0 items-center gap-4">
                                <img src="{{ $blog->bannerUrl() }}" alt="" loading="lazy" class="h-12 w-20 shrink-0 rounded-lg border border-line object-cover max-sm:hidden">

                                <div class="min-w-0">
                                    <a href="{{ route('dashboard.blogs.edit', $blog) }}" class="block truncate font-medium text-ink transition hover:text-primary">{{ $blog->title }}</a>
                                    <p class="mt-0.5 truncate font-mono text-xs text-ink-subtle">{{ route('blog.show', $blog, absolute: false) }}</p>

                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted md:hidden">
                                        <flux:badge size="sm" :color="$currentStatus->badgeColor()">{{ $currentStatus->label() }}</flux:badge>
                                        <span class="inline-flex items-center gap-1 font-mono tabular-nums"><flux:icon.eye variant="micro" class="text-ink-subtle" />{{ number_format($blog->hit_count) }}</span>
                                        <span>Updated {{ $blog->updated_at->diffForHumans() }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="max-md:hidden">
                                <flux:badge size="sm" :color="$currentStatus->badgeColor()">{{ $currentStatus->label() }}</flux:badge>
                            </div>

                            <div class="inline-flex items-center gap-1.5 font-mono text-sm text-ink tabular-nums max-md:hidden">
                                <flux:icon.eye variant="micro" class="text-ink-subtle" />
                                {{ number_format($blog->hit_count) }}
                            </div>

                            <time datetime="{{ $blog->updated_at->toIso8601String() }}" title="{{ $blog->updated_at->format('M d, Y g:i A') }}" class="text-sm text-ink-muted max-md:hidden">
                                {{ $blog->updated_at->diffForHumans() }}
                            </time>

                            <flux:dropdown position="bottom" align="end" class="justify-self-end">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" aria-label="Actions for {{ $blog->title }}" />

                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" :href="route('dashboard.blogs.edit', $blog)">Edit</flux:menu.item>

                                    @if($isPublishedTab)
                                        <flux:menu.item icon="arrow-up-right" :href="route('blog.show', $blog)" target="_blank">View post</flux:menu.item>
                                    @endif

                                    @unless($isArchivedTab)
                                        <flux:menu.separator />
                                        <flux:menu.item icon="archive-box" variant="danger" wire:click="confirmArchive({{ $blog->id }})">Archive</flux:menu.item>
                                    @endunless
                                </flux:menu>
                            </flux:dropdown>
                        </li>
                    @endforeach
                </ul>
            </div>

            @if($blogs->hasPages())
                <div class="mt-6">
                    <flux:pagination :paginator="$blogs" />
                </div>
            @endif
        @endif
    </div>

    <flux:modal name="archive-blog" class="md:w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Archive this post?</flux:heading>
                <flux:text class="mt-2">
                    “{{ $archivingBlogTitle }}” will no longer be listed on the blog. You can still find it under Archived.
                </flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" icon="archive-box" wire:click="archive">Archive</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
