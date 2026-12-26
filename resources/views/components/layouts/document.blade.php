@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-layouts.head :title="$title" :description="$description" :image="$image" :type="$type" />

    @livewireStyles
    @fluxAppearance

    @stack('styles')
</head>
<body {{ $attributes->class('antialiased') }}>
    {{ $slot }}

    <x-toast-message />

    @livewireScripts
    @fluxScripts

    @stack('scripts')
</body>
</html>
