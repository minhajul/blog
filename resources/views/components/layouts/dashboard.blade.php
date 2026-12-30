@props([
    'title' => null,
    'bare' => false,
    'bar' => null,
    'actions' => null,
])

@php
    use App\Enums\SiteSection;

    /*
     * Sidebar items are marked current by request path rather than Flux's exact href match, so a
     * section stays active on its sub-pages (e.g. blogs/create) and the breadcrumbs can be built
     * server-side. originalPath() also returns the page path during Livewire update requests.
     */
    $currentPath = \Livewire\Livewire::originalPath();

    $navigation = collect([
        ['label' => __('Overview'), 'route' => 'dashboard', 'icon' => 'home', 'group' => null, 'exact' => true],
        ['label' => __('Blogs'), 'route' => 'dashboard.blogs.index', 'icon' => 'pencil-square', 'group' => __('Content')],
        ['label' => __('Projects'), 'route' => 'dashboard.projects.index', 'icon' => 'clipboard-document-list', 'group' => __('Content'), 'section' => SiteSection::PROJECTS],
        ['label' => __('Experiences'), 'route' => 'dashboard.experiences.index', 'icon' => 'briefcase', 'group' => __('Content'), 'section' => SiteSection::EXPERIENCES],
        ['label' => __('Subscribers'), 'route' => 'subscribers.index', 'icon' => 'chart-bar-square', 'group' => __('Audience')],
        ['label' => __('Contacts'), 'route' => 'contacts.index', 'icon' => 'users', 'group' => __('Audience')],
        ['label' => __('Settings'), 'route' => 'dashboard.settings', 'icon' => 'cog-6-tooth', 'group' => null, 'footer' => true],
    ])->map(function (array $item) use ($currentPath, $sectionVisibility): array {
        $path = trim(route($item['route'], absolute: false), '/');

        return $item + [
            'url' => route($item['route']),
            'path' => $path,
            'isVisible' => ! isset($item['section']) || $sectionVisibility[$item['section']->value],
            'isCurrent' => ($item['exact'] ?? false) ? $currentPath === $path : str($currentPath)->is([$path, $path.'/*']),
        ];
    });

    [$footerItems, $mainItems] = $navigation->partition(fn (array $item): bool => $item['footer'] ?? false);

    $currentSection = $navigation->firstWhere('isCurrent', true);

    $user = auth()->user();
@endphp

{{-- The rich text editor is only used in the dashboard, so visitors never download it. --}}
@push('styles')
    @vite(['resources/css/editor.css', 'resources/js/editor.js'])
@endpush

<x-layouts.document :title="$title ? $title.' · Dashboard' : 'Dashboard'" class="min-h-dvh bg-canvas">
    <flux:sidebar
        sticky
        collapsible="mobile"
        class="border-e border-line max-lg:bg-surface"
    >
        <flux:sidebar.header>
            <a href="{{ route('dashboard') }}" wire:navigate class="rounded-lg px-1">
                <x-application-logo />
            </a>

            <flux:sidebar.collapse class="lg:hidden" />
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

    <flux:main class="min-h-dvh bg-surface p-0!">
        <header class="sticky top-0 z-10 flex h-14 items-center gap-2 border-b border-line bg-surface/85 px-3 backdrop-blur-md sm:gap-3 sm:px-5">
            <flux:sidebar.toggle icon="bars-2" class="lg:hidden" />

            <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                @if($currentSection && $currentPath !== $currentSection['path'])
                    <a href="{{ $currentSection['url'] }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-1.5 py-1 text-sm font-medium text-ink-muted transition hover:text-ink">
                        <flux:icon.arrow-left variant="micro" />
                        {{ $currentSection['label'] }}
                    </a>

                    <span class="h-4 w-px shrink-0 bg-line max-sm:hidden"></span>

                    {{-- Pages can replace the trailing page label with their own context (e.g. a post's status). --}}
                    @isset($bar)
                        {{ $bar }}
                    @elseif($title)
                        <span class="chip truncate max-sm:hidden">{{ $title }}</span>
                    @endisset
                @elseif($currentSection)
                    <span class="inline-flex items-center gap-2 px-1.5 text-sm font-medium text-ink">
                        <flux:icon :icon="$currentSection['icon']" variant="micro" class="text-ink-subtle" />
                        {{ $currentSection['label'] }}
                    </span>
                @endif
            </div>

            <flux:spacer />

            <x-theme-toggle :class="$actions ? 'max-md:hidden' : null" />

            {{ $actions }}
        </header>

        @if($bare)
            {{-- Bare pages (the post editor) lay out their own content. --}}
            {{ $slot }}
        @else
            <div class="relative isolate">
                <x-backdrop-glow height="h-72" class="opacity-70" />

                <div class="mx-auto w-full max-w-6xl px-5 pt-5 pb-10 sm:px-8 sm:pt-6">
                    {{ $slot }}
                </div>
            </div>
        @endif
    </flux:main>
</x-layouts.document>
