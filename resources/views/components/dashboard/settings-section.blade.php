@props([
    'title',
    'description',
])

<section {{ $attributes->class('grid grid-cols-1 gap-5 py-8 lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-10') }}>
    <div>
        <h2 class="font-semibold text-ink">{{ $title }}</h2>
        <p class="mt-1 text-sm text-ink-muted">{{ $description }}</p>
    </div>

    {{ $slot }}
</section>
