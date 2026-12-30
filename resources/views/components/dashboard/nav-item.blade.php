@props([
    'item',
])

@php($section = $item['section'] ?? null)

@if($section)
    {{-- The sidebar sits outside the settings form, so menuSection follows the form's saves. --}}
    <div
        x-data="menuSection(@js($section->value), @js($item['isVisible']), @js(microtime(true)))"
        x-show="isVisible"
        data-section="{{ $section->value }}" @style(['display: none' => ! $item['isVisible']])
    >
@endif

<flux:sidebar.item :href="$item['url']" :current="$item['isCurrent']" :icon="$item['icon']" wire:navigate>
    {{ $item['label'] }}
</flux:sidebar.item>

@if($section)
    </div>
@endif
