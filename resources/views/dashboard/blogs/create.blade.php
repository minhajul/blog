<x-layouts.dashboard title="New post">
    <x-dashboard.heading title="New post" description="Draft a new article or publish it straight away.">
        <x-slot:actions>
            <flux:button :href="route('dashboard.blogs.index')" variant="ghost" icon="arrow-left">All blogs</flux:button>
        </x-slot:actions>
    </x-dashboard.heading>

    <x-dashboard.blog-form />
</x-layouts.dashboard>
