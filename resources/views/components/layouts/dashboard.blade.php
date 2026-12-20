@props([
    'title' => null,
])

@php
    /*
     * Flux's automatic "current" detection compares hrefs against APP_URL, so it breaks when the
     * site is opened on another host (e.g. `php artisan serve`) and never matches sub-pages.
     * Match on the request path instead; originalPath() also survives Livewire update requests.
     */
    $currentPath = \Livewire\Livewire::originalPath();

    $navigation = [
        null => [
            ['label' => __('Overview'), 'route' => 'dashboard', 'icon' => 'home', 'pattern' => 'dashboard'],
        ],
        __('Content') => [
            ['label' => __('Blogs'), 'route' => 'dashboard.blogs.index', 'icon' => 'pencil-square', 'pattern' => 'dashboard/blogs*'],
            ['label' => __('Projects'), 'route' => 'dashboard.projects.index', 'icon' => 'clipboard-document-list', 'pattern' => 'dashboard/projects*'],
            ['label' => __('Experiences'), 'route' => 'dashboard.experiences.index', 'icon' => 'briefcase', 'pattern' => 'dashboard/experiences*'],
        ],
        __('Audience') => [
            ['label' => __('Subscribers'), 'route' => 'subscribers.index', 'icon' => 'chart-bar-square', 'pattern' => 'dashboard/subscribers*'],
            ['label' => __('Contacts'), 'route' => 'contacts.index', 'icon' => 'users', 'pattern' => 'dashboard/contacts*'],
        ],
    ];

    $settingsItem = ['label' => __('Settings'), 'route' => 'dashboard.settings', 'icon' => 'cog-6-tooth', 'pattern' => 'dashboard/settings*'];

    $isCurrent = fn (array $item): bool => str($currentPath)->is($item['pattern']);

    $currentSection = collect($navigation)->flatten(1)->push($settingsItem)->first($isCurrent);

    $user = auth()->user();
    $avatar = $user->avatar_url ? $user->avatarUrl() : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-layouts.head :title="$title ? $title.' · Dashboard' : 'Dashboard'" />

    @livewireStyles
    @fluxAppearance

    @stack('styles')
</head>
<body class="min-h-dvh bg-canvas antialiased">
    <flux:sidebar sticky collapsible="mobile" class="max-lg:border-e max-lg:border-line max-lg:bg-surface">
        <flux:sidebar.header>
            <a href="{{ route('dashboard') }}" wire:navigate class="rounded-lg px-1">
                <x-application-logo />
            </a>

            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        @foreach($navigation as $heading => $items)
            <flux:sidebar.nav>
                @if($heading)
                    <p class="label-mono mt-3 mb-1 px-3">{{ $heading }}</p>
                @endif

                @foreach($items as $item)
                    <flux:sidebar.item :href="route($item['route'])" :current="$isCurrent($item)" :icon="$item['icon']" wire:navigate>
                        {{ $item['label'] }}
                    </flux:sidebar.item>
                @endforeach
            </flux:sidebar.nav>
        @endforeach

        <flux:sidebar.spacer />

        <flux:sidebar.nav>
            <flux:sidebar.item :href="route('home')" icon="arrow-up-right">{{ __('View site') }}</flux:sidebar.item>
            <flux:sidebar.item :href="route($settingsItem['route'])" :current="$isCurrent($settingsItem)" :icon="$settingsItem['icon']" wire:navigate>
                {{ $settingsItem['label'] }}
            </flux:sidebar.item>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:sidebar.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">{{ __('Log out') }}</flux:sidebar.item>
            </form>
        </flux:sidebar.nav>

        <a href="{{ route('dashboard.settings') }}" wire:navigate class="flex items-center gap-3 rounded-xl border border-line bg-surface p-2.5 shadow-card transition hover:border-line-strong">
            <flux:avatar size="sm" :src="$avatar" :name="$user->name" />
            <span class="min-w-0">
                <span class="block truncate text-sm font-medium text-ink">{{ $user->name }}</span>
                <span class="block truncate text-xs text-ink-subtle">{{ $user->email }}</span>
            </span>
        </a>
    </flux:sidebar>

    <flux:header class="border-b border-line bg-canvas/80 backdrop-blur-md lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <a href="{{ route('dashboard') }}" wire:navigate class="ms-2">
            <x-application-logo />
        </a>

        <flux:spacer />

        <x-theme-toggle />
    </flux:header>

    <flux:main inset class="relative isolate overflow-hidden bg-surface lg:ms-0 lg:border-line lg:shadow-card">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-72 backdrop-glow opacity-70"></div>

        <div class="mx-auto w-full max-w-6xl">
            <div class="mb-8 flex items-center justify-between gap-4">
                <flux:breadcrumbs>
                    <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('Dashboard') }}</flux:breadcrumbs.item>

                    @if($currentSection && $currentSection['route'] !== 'dashboard')
                        <flux:breadcrumbs.item :href="route($currentSection['route'])" wire:navigate>{{ $currentSection['label'] }}</flux:breadcrumbs.item>
                    @endif

                    @if($title && $title !== ($currentSection['label'] ?? null) && $title !== __('Overview'))
                        <flux:breadcrumbs.item>{{ $title }}</flux:breadcrumbs.item>
                    @endif
                </flux:breadcrumbs>

                <x-theme-toggle class="max-lg:hidden" />
            </div>

            {{ $slot }}
        </div>
    </flux:main>

    <x-toast-message />

    @livewireScripts
    @fluxScripts

    @stack('scripts')
</body>
</html>
