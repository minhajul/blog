@php($stats = [
    ['label' => 'Blogs posted', 'value' => $analytics['posted_blog'], 'icon' => 'pencil-square'],
    ['label' => 'Published blogs', 'value' => $analytics['total_published_blog'], 'icon' => 'newspaper'],
    ['label' => 'Total reads', 'value' => $analytics['total_hit_count'], 'icon' => 'eye'],
])

<x-layouts.dashboard>
    <div class="card flex flex-col gap-5 p-5 sm:flex-row sm:items-center">
        <img src="{{ $user->avatarUrl() }}" alt="" class="size-16 shrink-0 rounded-xl border border-line object-cover">
        <div>
            <p class="label-mono">Welcome back</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink">{{ $user->name }}</h1>
            <p class="mt-0.5 text-sm text-ink-muted">Logged in as {{ $user->email }}</p>
        </div>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        @foreach($stats as $stat)
            <div class="card p-4">
                <div class="flex items-center justify-between text-ink-subtle">
                    <span class="text-sm font-medium text-ink-muted">{{ $stat['label'] }}</span>
                    <flux:icon :icon="$stat['icon']" variant="mini" />
                </div>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ number_format($stat['value']) }}</p>
            </div>
        @endforeach
    </div>
</x-layouts.dashboard>
