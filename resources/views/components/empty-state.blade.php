@props([
    'icon',
    'title',
    'description' => null,
    'boxed' => true,
])

<div {{ $attributes->class(['card' => $boxed, 'flex flex-col items-center justify-center px-6 py-16 text-center']) }}>
    <div class="grid size-12 place-items-center rounded-full bg-surface-raised text-ink-subtle">
        <flux:icon :icon="$icon" />
    </div>
    <p class="mt-4 font-medium text-ink">{{ $title }}</p>
    <p class="mt-1 max-w-sm text-sm text-ink-muted">{{ $description ?? $slot }}</p>

    @isset($actions)
        <div class="mt-6 flex items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
