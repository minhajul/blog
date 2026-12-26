@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
    'centered' => false,
])

<x-layouts.document :title="$title" :description="$description" :image="$image" :type="$type" class="relative isolate flex min-h-screen flex-col">
    <a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-60 focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:shadow-card-hover">
        Skip to content
    </a>

    <x-backdrop-glow />

    <x-layouts.header/>

    <main id="content" @class([
        'flex grow flex-col container-page',
        'justify-center py-12 sm:py-20' => $centered,
        'pb-20' => ! $centered,
    ])>
        {{ $slot }}
    </main>

    <x-layouts.footer/>
</x-layouts.document>
