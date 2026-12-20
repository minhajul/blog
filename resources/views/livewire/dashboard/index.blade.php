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

    <div class="mt-6 grid gap-4 lg:grid-cols-5">
        <x-dashboard.panel title="Top posts" :href="route('dashboard.blogs.index')" link-label="All posts" class="lg:col-span-3">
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
                        <span class="inline-flex shrink-0 items-center gap-1 font-mono text-xs text-ink-muted tabular-nums">
                            <flux:icon.eye variant="micro" class="text-ink-subtle" />
                            {{ number_format($post->hit_count) }}
                        </span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-ink-muted">No published posts yet.</li>
                @endforelse
            </ol>
        </x-dashboard.panel>

        <x-dashboard.panel title="Drafts to finish" :href="route('dashboard.blogs.index')" link-label="All drafts" class="lg:col-span-2">
            <ul class="divide-y divide-line">
                @forelse($drafts as $draft)
                    <li wire:key="draft-{{ $draft->id }}">
                        <a href="{{ route('dashboard.blogs.edit', $draft) }}" class="group flex items-center gap-3 px-5 py-3.5 transition hover:bg-surface-raised/60">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
                                <flux:icon.pencil variant="micro" />
                            </span>
                            <span class="min-w-0 grow">
                                <span class="block truncate text-sm font-medium text-ink group-hover:text-primary">{{ $draft->title }}</span>
                                <span class="block text-xs text-ink-subtle">Edited {{ $draft->updated_at->diffForHumans() }}</span>
                            </span>
                            <flux:icon.chevron-right variant="micro" class="shrink-0 text-ink-subtle" />
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-ink-muted">No drafts. Everything's published.</li>
                @endforelse
            </ul>
        </x-dashboard.panel>

        <x-dashboard.panel title="Recent messages" :href="route('contacts.index')" link-label="All messages" class="lg:col-span-3">
            <ul class="divide-y divide-line">
                @forelse($recentContacts as $contact)
                    <li wire:key="contact-{{ $contact->id }}" class="flex gap-3 px-5 py-3.5">
                        <flux:avatar size="sm" :name="$contact->name" class="shrink-0" />
                        <div class="min-w-0 grow">
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="truncate text-sm font-medium text-ink">{{ $contact->name }}</p>
                                <time datetime="{{ $contact->created_at }}" class="shrink-0 font-mono text-xs text-ink-subtle">{{ $contact->created_at->diffForHumans(short: true) }}</time>
                            </div>
                            <p class="mt-0.5 line-clamp-1 text-sm text-ink-muted">{{ $contact->message }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-ink-muted">No messages yet.</li>
                @endforelse
            </ul>
        </x-dashboard.panel>

        <x-dashboard.panel title="New subscribers" :href="route('subscribers.index')" link-label="All subscribers" class="lg:col-span-2">
            <ul class="divide-y divide-line">
                @forelse($recentSubscribers as $subscriber)
                    <li wire:key="subscriber-{{ $subscriber->id }}" class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-ink">{{ $subscriber->email }}</p>
                            <p class="text-xs text-ink-subtle">{{ $subscriber->created_at->diffForHumans() }}</p>
                        </div>
                        <flux:badge size="sm" :color="$subscriber->isVerified() ? 'green' : 'zinc'" class="shrink-0">{{ $subscriber->status() }}</flux:badge>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-ink-muted">No subscribers yet.</li>
                @endforelse
            </ul>
        </x-dashboard.panel>
    </div>
</div>
