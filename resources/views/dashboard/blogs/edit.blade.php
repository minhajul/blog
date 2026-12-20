<x-layouts.dashboard title="Edit post">
    <x-dashboard.heading title="Edit post" description="Update the content, banner or status of this article.">
        <x-slot:actions>
            <flux:button :href="route('dashboard.blogs.index')" variant="ghost" icon="arrow-left">All blogs</flux:button>

            @if($blog->isPublished())
                <flux:button :href="route('blog.show', $blog)" target="_blank" icon="arrow-up-right">View post</flux:button>
            @endif
        </x-slot:actions>
    </x-dashboard.heading>

    <x-dashboard.blog-form :blog="$blog" />
</x-layouts.dashboard>
