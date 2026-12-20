@props([
    'height' => 'h-[36rem]',
])

<div aria-hidden="true" {{ $attributes->class(['pointer-events-none absolute inset-x-0 top-0 -z-10 backdrop-glow', $height]) }}></div>
