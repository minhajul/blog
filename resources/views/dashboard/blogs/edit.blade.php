@php($status = \App\Enums\BlogStatus::from($blog->status))

<x-layouts.dashboard title="Edit post" focus>
    <x-slot:bar>
        <a href="{{ route('dashboard.blogs.index') }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-1 text-sm font-medium text-ink-muted transition hover:text-ink">
            <flux:icon.arrow-left variant="micro" />
            Blogs
        </a>

        <span class="h-4 w-px shrink-0 bg-line max-sm:hidden"></span>

        <flux:badge size="sm" :color="$status->badgeColor()" class="max-sm:hidden">{{ $status->label() }}</flux:badge>
        <span class="truncate text-sm text-ink-subtle max-sm:hidden">Saved <time datetime="{{ $blog->updated_at->toIso8601String() }}">{{ $blog->updated_at->diffForHumans() }}</time></span>
    </x-slot:bar>

    <x-slot:actions>
        <x-dashboard.blog-actions :blog="$blog" />
    </x-slot:actions>

    <x-dashboard.blog-form :blog="$blog" />
</x-layouts.dashboard>
