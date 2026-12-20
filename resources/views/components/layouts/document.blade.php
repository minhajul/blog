@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-layouts.head :title="$title" />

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
