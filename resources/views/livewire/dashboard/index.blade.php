@php
    $leader = $topPosts->first();
    $runnersUp = $topPosts->skip(1);
    $maxReads = max(1, (int) $leader?->hit_count);
    $shareOfReads = fn (int $reads): int => $totalReads > 0 ? (int) round($reads / $totalReads * 100) : 0;
@endphp

<div>
    <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">{{ now()->format('l, F j') }}</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">
                {{ $greeting }}, <span class="font-serif font-normal text-primary italic">{{ $firstName }}</span>
            </h1>
            <p class="mt-2 text-ink-muted">Here's how your writing and audience are doing.</p>
        </div>

        <flux:button :href="route('dashboard.blogs.create')" variant="primary" icon="plus" class="shrink-0">New post</flux:button>
    </div>

    <div class="mt-8 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach($stats as $stat)
            <a href="{{ $stat['url'] }}" wire:navigate class="card-interactive group p-4 sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="label-mono">{{ $stat['label'] }}</span>
                    <span class="icon-tile size-8 rounded-lg">
                        <flux:icon :icon="$stat['icon']" variant="micro" />
                    </span>
                </div>
                <p class="mt-4 text-2xl font-semibold tracking-tight text-ink tabular-nums sm:text-3xl">{{ number_format($stat['value']) }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ $stat['hint'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="mt-6 card overflow-hidden">
        <header class="flex items-end justify-between gap-3 px-5 pt-5 sm:px-6 sm:pt-6">
            <div>
                <p class="label-mono">All-time reads</p>
                <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink">Top posts</h2>
            </div>

            <a href="{{ route('dashboard.blogs.index') }}" wire:navigate class="inline-flex items-center gap-1 text-xs font-medium text-ink-muted transition hover:text-ink">
                All posts
                <flux:icon.arrow-right variant="micro" />
            </a>
        </header>

        @if($leader)
            <div class="grid grid-cols-1 gap-6 p-5 sm:p-6 lg:grid-cols-5">
                <article wire:key="top-post-{{ $leader->id }}" class="group relative isolate flex min-h-72 flex-col justify-end overflow-hidden rounded-xl border border-line lg:col-span-2">
                    <img src="{{ $leader->bannerUrl() }}" alt="" class="absolute inset-0 -z-10 size-full object-cover transition duration-500 group-hover:scale-[1.03]">
                    <div aria-hidden="true" class="absolute inset-0 -z-10 bg-linear-to-t from-zinc-950/90 via-zinc-950/45 to-zinc-950/5"></div>

                    <span class="absolute top-4 left-4 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 font-mono text-[11px] font-medium text-zinc-900 shadow-sm backdrop-blur">
                        <flux:icon.trophy variant="micro" class="size-3.5 text-amber-500" />
                        #1 most read
                    </span>

                    <a href="{{ route('blog.show', $leader) }}" target="_blank" class="absolute top-3 right-3 z-10 grid size-8 place-items-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/30" title="View post">
                        <span class="sr-only">View post</span>
                        <flux:icon.arrow-up-right variant="micro" />
                    </a>

                    <div class="p-5 text-white">
                        <h3 class="text-lg leading-snug font-semibold text-balance">
                            <a href="{{ route('dashboard.blogs.edit', $leader) }}" class="after:absolute after:inset-0">{{ $leader->title }}</a>
                        </h3>
                        <p class="mt-1.5 font-mono text-xs text-white/70"><time datetime="{{ $leader->created_at->toDateString() }}">{{ $leader->created_at->format('M d, Y') }}</time> · {{ $leader->readingTimeInMinutes() }} min read</p>

                        <div class="mt-5 flex items-end justify-between gap-4 border-t border-white/15 pt-4">
                            <div>
                                <p class="text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($leader->hit_count) }}</p>
                                <p class="text-xs text-white/70">reads</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xl font-semibold tracking-tight tabular-nums">{{ $shareOfReads($leader->hit_count) }}%</p>
                                <p class="text-xs text-white/70">of all reads</p>
                            </div>
                        </div>
                    </div>
                </article>

                <ol class="flex min-w-0 flex-col divide-y divide-line lg:col-span-3">
                    @forelse($runnersUp as $post)
                        <li wire:key="top-post-{{ $post->id }}" class="group flex items-center gap-4 py-3.5 first:pt-0 last:pb-0">
                            <span class="w-5 shrink-0 font-mono text-xs text-ink-subtle tabular-nums">{{ sprintf('%02d', $loop->iteration + 1) }}</span>

                            <img src="{{ $post->bannerUrl() }}" alt="" class="hidden size-12 shrink-0 rounded-lg border border-line object-cover sm:block">

                            <div class="min-w-0 grow">
                                <a href="{{ route('dashboard.blogs.edit', $post) }}" class="block truncate text-sm font-medium text-ink transition hover:text-primary">{{ $post->title }}</a>
                                <p class="mt-0.5 truncate font-mono text-xs text-ink-subtle"><time datetime="{{ $post->created_at->toDateString() }}">{{ $post->created_at->format('M d, Y') }}</time> · {{ $post->readingTimeInMinutes() }} min read</p>
                                <div class="mt-2 h-1 overflow-hidden rounded-full bg-surface-raised">
                                    <div class="h-full rounded-full bg-primary/70" style="width: {{ round($post->hit_count / $maxReads * 100) }}%"></div>
                                </div>
                            </div>

                            <div class="w-14 shrink-0 text-right">
                                <p class="text-sm font-semibold text-ink tabular-nums">{{ number_format($post->hit_count) }}</p>
                                <p class="font-mono text-[11px] text-ink-subtle tabular-nums">{{ $shareOfReads($post->hit_count) }}%</p>
                            </div>

                            <div class="flex shrink-0 items-center opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100 max-sm:hidden">
                                <flux:button size="xs" variant="ghost" icon="pencil-square" :href="route('dashboard.blogs.edit', $post)" aria-label="Edit post" />
                                <flux:button size="xs" variant="ghost" icon="arrow-up-right" :href="route('blog.show', $post)" target="_blank" aria-label="View post" />
                            </div>
                        </li>
                    @empty
                        <li class="grid grow place-items-center py-10 text-center text-sm text-ink-muted">Publish more posts to see how they rank.</li>
                    @endforelse
                </ol>
            </div>
        @else
            <x-empty-state icon="document-text" title="No published posts yet" description="Your most read posts will show up here." class="m-5 border-dashed shadow-none sm:m-6" />
        @endif
    </section>
</div>
