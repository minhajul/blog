@props([
    'title',
    'href' => null,
    'linkLabel' => 'View all',
])

<section {{ $attributes->class('card flex flex-col overflow-hidden') }}>
    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
        <h2 class="text-sm font-semibold text-ink">{{ $title }}</h2>

        @if($href)
            <a href="{{ $href }}" wire:navigate class="inline-flex items-center gap-1 text-xs font-medium text-ink-muted transition hover:text-ink">
                {{ $linkLabel }}
                <flux:icon.arrow-right variant="micro" />
            </a>
        @endif
    </header>

    <div class="flex grow flex-col">
        {{ $slot }}
    </div>
</section>
