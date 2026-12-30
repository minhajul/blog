@props([
    'item',
])

@php($section = $item['section'] ?? null)

@if($section)
    {{-- The sidebar sits outside the settings form, so saving the form tells it which sections to show. --}}
    <div
        x-data="menuSection(@js($section->value), @js($item['isVisible']), @js(microtime(true)))"
        x-show="isVisible"
        x-on:site-sections-updated.window="update($event.detail)"
        data-section="{{ $section->value }}" @style(['display: none' => ! $item['isVisible']])
    >
@endif

<flux:sidebar.item :href="$item['url']" :current="$item['isCurrent']" :icon="$item['icon']" wire:navigate>
    {{ $item['label'] }}
</flux:sidebar.item>

@if($section)
    </div>
@endif
