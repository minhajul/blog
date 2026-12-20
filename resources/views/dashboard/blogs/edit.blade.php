<x-layouts.dashboard title="Edit post" bare>
    <x-slot:bar>
        <flux:badge size="sm" :color="$blog->status->badgeColor()" class="max-sm:hidden">{{ $blog->status->label() }}</flux:badge>
        <span class="truncate text-sm text-ink-subtle max-sm:hidden">Saved <time datetime="{{ $blog->updated_at->toIso8601String() }}">{{ $blog->updated_at->diffForHumans() }}</time></span>
    </x-slot:bar>

    <x-slot:actions>
        <x-dashboard.blog-actions :blog="$blog" />
    </x-slot:actions>

    <x-dashboard.blog-form :blog="$blog" />
</x-layouts.dashboard>
