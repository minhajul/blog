<x-layouts.dashboard title="Edit post" bare>
    <x-slot:bar>
        <flux:badge size="sm" :color="$blog->status->badgeColor()" class="max-sm:hidden">{{ $blog->status->label() }}</flux:badge>
        <span class="truncate text-sm text-ink-subtle max-sm:hidden"><x-relative-time :at="$blog->updated_at" prefix="Saved" /></span>
    </x-slot:bar>

    <x-slot:actions>
        <x-dashboard.blog-actions :blog="$blog" />
    </x-slot:actions>

    <x-dashboard.blog-form :blog="$blog" />
</x-layouts.dashboard>
