@props([
    'options',
    'counts',
    'current',
    'action',
])

{{-- Pill tabs with counts; each tab calls the Livewire `action` with its value. --}}
<div {{ $attributes->class('flex rounded-full border border-line bg-surface p-1 shadow-card sm:inline-flex sm:self-start') }}>
    @foreach($options as $value => $label)
        <button
            type="button"
            wire:click="{{ $action }}('{{ $value }}')"
            @class([
                'inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium transition sm:flex-none sm:gap-2 sm:px-3.5',
                'bg-ink text-canvas' => $current === $value,
                'text-ink-muted hover:text-ink' => $current !== $value,
            ])
            @if($current === $value) aria-current="true" @endif
        >
            {{ $label }}
            <span @class([
                'rounded-full px-1.5 font-mono text-[11px] tabular-nums',
                'bg-canvas/15' => $current === $value,
                'bg-surface-raised text-ink-subtle' => $current !== $value,
            ])>{{ number_format($counts[$value] ?? 0) }}</span>
        </button>
    @endforeach
</div>
