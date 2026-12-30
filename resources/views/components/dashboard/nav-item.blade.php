@props([
    'item',
])

@php($section = $item['section'] ?? null)

@if($section)
    {{-- The sidebar sits outside the settings form, so saving the form tells it which sections to show. --}}
    <div
        x-data="{ isVisible: @js($item['isVisible']) }"
        x-show="isVisible"
        x-on:site-sections-updated.window="isVisible = $event.detail.visibility['{{ $section->value }}']"
        data-section="{{ $section->value }}" @style(['display: none' => ! $item['isVisible']])
    >
@endif

<flux:sidebar.item :href="$item['url']" :current="$item['isCurrent']" :icon="$item['icon']" wire:navigate>
    {{ $item['label'] }}
</flux:sidebar.item>

@if($section)
    </div>
@endif
