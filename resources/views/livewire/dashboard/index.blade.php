@php($maxReads = max(1, (int) $topPosts->max('hit_count')))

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
            <a href="{{ $stat['url'] }}" wire:navigate class="card group p-4 transition hover:border-line-strong hover:shadow-card-hover sm:p-5">
                <div class="flex items-center justify-between gap-3">
                    <span class="label-mono">{{ $stat['label'] }}</span>
                    <span class="grid size-8 place-items-center rounded-lg bg-primary-soft text-primary">
                        <flux:icon :icon="$stat['icon']" variant="micro" />
                    </span>
                </div>
                <p class="mt-4 text-2xl font-semibold tracking-tight text-ink tabular-nums sm:text-3xl">{{ number_format($stat['value']) }}</p>
                <p class="mt-1 text-sm text-ink-muted">{{ $stat['hint'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6">
        <x-dashboard.panel title="Top posts" :href="route('dashboard.blogs.index')" link-label="All posts">
            <ol class="divide-y divide-line">
                @forelse($topPosts as $post)
                    <li wire:key="top-post-{{ $post->id }}" class="flex items-center gap-4 px-5 py-3.5">
                        <span class="w-5 shrink-0 font-mono text-xs text-ink-subtle tabular-nums">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="min-w-0 grow">
                            <a href="{{ route('blog.show', $post) }}" target="_blank" class="block truncate text-sm font-medium text-ink transition hover:text-primary">{{ $post->title }}</a>
                            <div class="mt-2 h-1 overflow-hidden rounded-full bg-surface-raised">
                                <div class="h-full rounded-full bg-primary/70" style="width: {{ round($post->hit_count / $maxReads * 100) }}%"></div>
                            </div>
                        </div>
                        <span class="inline-flex w-16 shrink-0 items-center justify-end gap-1 font-mono text-xs text-ink-muted tabular-nums">
                            <flux:icon.eye variant="micro" class="text-ink-subtle" />
                            {{ number_format($post->hit_count) }}
                        </span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-ink-muted">No published posts yet.</li>
                @endforelse
            </ol>
        </x-dashboard.panel>
    </div>
</div>
