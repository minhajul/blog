@props([
    'item',
])

<flux:sidebar.item :href="$item['url']" :current="$item['isCurrent']" :icon="$item['icon']" wire:navigate>
    {{ $item['label'] }}
</flux:sidebar.item>
