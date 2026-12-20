@props([
    'title' => null,
    'focus' => false,
])

@php
    /*
     * Sidebar items are marked current by request path rather than Flux's exact href match, so a
     * section stays active on its sub-pages (e.g. blogs/create) and the breadcrumbs can be built
     * server-side. originalPath() also returns the page path during Livewire update requests.
     */
    $currentPath = \Livewire\Livewire::originalPath();

    $navigation = collect([
        ['label' => __('Overview'), 'route' => 'dashboard', 'icon' => 'home', 'group' => null, 'exact' => true],
        ['label' => __('Blogs'), 'route' => 'dashboard.blogs.index', 'icon' => 'pencil-square', 'group' => __('Content')],
        ['label' => __('Projects'), 'route' => 'dashboard.projects.index', 'icon' => 'clipboard-document-list', 'group' => __('Content')],
        ['label' => __('Experiences'), 'route' => 'dashboard.experiences.index', 'icon' => 'briefcase', 'group' => __('Content')],
        ['label' => __('Subscribers'), 'route' => 'subscribers.index', 'icon' => 'chart-bar-square', 'group' => __('Audience')],
        ['label' => __('Contacts'), 'route' => 'contacts.index', 'icon' => 'users', 'group' => __('Audience')],
        ['label' => __('Settings'), 'route' => 'dashboard.settings', 'icon' => 'cog-6-tooth', 'group' => null, 'footer' => true],
    ])->map(function (array $item) use ($currentPath): array {
        $path = trim(route($item['route'], absolute: false), '/');

        return $item + [
            'url' => route($item['route']),
            'path' => $path,
            'isCurrent' => ($item['exact'] ?? false) ? $currentPath === $path : str($currentPath)->is([$path, $path.'/*']),
        ];
    });

    [$footerItems, $mainItems] = $navigation->partition(fn (array $item): bool => $item['footer'] ?? false);

    $overview = $navigation->first();
    $currentSection = $navigation->firstWhere('isCurrent', true);

    $user = auth()->user();
@endphp

<x-layouts.document :title="$title ? $title.' · Dashboard' : 'Dashboard'" class="min-h-dvh bg-canvas">
    {{-- In focus mode (the post editor) the sidebar becomes a drawer at every width, opened from the page's own toolbar. --}}
    <flux:sidebar
        sticky
        collapsible="mobile"
        :breakpoint="$focus ? '100000px' : null"
        :class="$focus
            ? 'border-e border-line bg-surface data-flux-sidebar-cloak:hidden'
            : 'max-lg:border-e max-lg:border-line max-lg:bg-surface'"
    >
        <flux:sidebar.header>
            <a href="{{ route('dashboard') }}" wire:navigate class="rounded-lg px-1">
                <x-application-logo />
            </a>

            <flux:sidebar.collapse :class="$focus ? '' : 'lg:hidden'" />
        </flux:sidebar.header>

        @foreach($mainItems->groupBy('group') as $heading => $items)
            <flux:sidebar.nav>
                @if($heading)
                    <p class="label-mono mt-3 mb-1 px-3">{{ $heading }}</p>
                @endif

                @foreach($items as $item)
                    <x-dashboard.nav-item :item="$item" />
                @endforeach
            </flux:sidebar.nav>
        @endforeach

        <flux:sidebar.spacer />

        <flux:sidebar.nav>
            <flux:sidebar.item :href="route('home')" icon="arrow-up-right">{{ __('View site') }}</flux:sidebar.item>
            @foreach($footerItems as $item)
                <x-dashboard.nav-item :item="$item" />
            @endforeach

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:sidebar.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">{{ __('Log out') }}</flux:sidebar.item>
            </form>
        </flux:sidebar.nav>

        <a href="{{ route('dashboard.settings') }}" wire:navigate class="flex items-center gap-3 rounded-xl border border-line bg-surface p-2.5 shadow-card transition hover:border-line-strong">
            <flux:avatar size="sm" :src="$user->hasAvatar() ? $user->avatarUrl() : null" :name="$user->name" />
            <span class="min-w-0">
                <span class="block truncate text-sm font-medium text-ink">{{ $user->name }}</span>
                <span class="block truncate text-xs text-ink-subtle">{{ $user->email }}</span>
            </span>
        </a>
    </flux:sidebar>

    @if($focus)
        <flux:main class="min-h-dvh bg-surface p-0!">
            {{ $slot }}
        </flux:main>
    @else
        <flux:header class="border-b border-line bg-canvas/80 backdrop-blur-md lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <a href="{{ route('dashboard') }}" wire:navigate class="ms-2">
                <x-application-logo />
            </a>

            <flux:spacer />

            <x-theme-toggle />
        </flux:header>

        <flux:main inset class="relative isolate overflow-hidden bg-surface lg:ms-0 lg:border-line lg:shadow-card">
            <x-backdrop-glow height="h-72" class="opacity-70" />

            <div class="mx-auto w-full max-w-6xl">
                <div class="mb-8 flex items-center justify-between gap-4">
                    <flux:breadcrumbs>
                        <flux:breadcrumbs.item :href="$overview['url']" wire:navigate>{{ __('Dashboard') }}</flux:breadcrumbs.item>

                        @if($currentSection && $currentSection !== $overview)
                            <flux:breadcrumbs.item :href="$currentSection['url']" wire:navigate>{{ $currentSection['label'] }}</flux:breadcrumbs.item>

                            @if($title && $currentPath !== $currentSection['path'])
                                <flux:breadcrumbs.item>{{ $title }}</flux:breadcrumbs.item>
                            @endif
                        @endif
                    </flux:breadcrumbs>

                    <x-theme-toggle class="max-lg:hidden" />
                </div>

                {{ $slot }}
            </div>
        </flux:main>
    @endif
</x-layouts.document>
