@php
    /*
     * Flux's automatic "current" detection compares hrefs against APP_URL, so it breaks when the
     * site is opened on another host (e.g. `php artisan serve`) and never matches sub-pages.
     * Match on the request path instead; originalPath() also survives Livewire update requests.
     */
    $currentPath = \Livewire\Livewire::originalPath();

    $navigation = [
        ['label' => __('Overview'), 'route' => 'dashboard', 'icon' => 'home', 'pattern' => 'dashboard'],
        ['label' => __('Blogs'), 'route' => 'dashboard.blogs.index', 'icon' => 'pencil-square', 'pattern' => 'dashboard/blogs*'],
        ['label' => __('Projects'), 'route' => 'dashboard.projects.index', 'icon' => 'clipboard-document-list', 'pattern' => 'dashboard/projects*'],
        ['label' => __('Experiences'), 'route' => 'dashboard.experiences.index', 'icon' => 'briefcase', 'pattern' => 'dashboard/experiences*'],
        ['label' => __('Subscribers'), 'route' => 'subscribers.index', 'icon' => 'chart-bar-square', 'pattern' => 'dashboard/subscribers*'],
        ['label' => __('Contacts'), 'route' => 'contacts.index', 'icon' => 'users', 'pattern' => 'dashboard/contacts*'],
        ['label' => __('Settings'), 'route' => 'dashboard.settings', 'icon' => 'cog-6-tooth', 'pattern' => 'dashboard/settings*'],
    ];
@endphp

<div class="flex items-start gap-8 pt-8 max-md:flex-col max-md:gap-5">
    <aside class="w-full shrink-0 md:sticky md:top-22 md:w-52">
        <p class="label-mono mb-3 px-3">Dashboard</p>
        <flux:navlist>
            @foreach($navigation as $item)
                <flux:navlist.item :href="route($item['route'])" :current="str($currentPath)->is($item['pattern'])" :icon="$item['icon']" wire:navigate>{{ $item['label'] }}</flux:navlist.item>
            @endforeach
        </flux:navlist>

        <form method="POST" action="{{ route('logout') }}" class="mt-3 border-t border-line pt-3">
            @csrf
            <flux:navlist>
                <flux:navlist.item as="button" type="submit" icon="arrow-right-start-on-rectangle">{{ __('Log out') }}</flux:navlist.item>
            </flux:navlist>
        </form>
    </aside>

    <flux:separator class="md:hidden" />

    <div class="w-full min-w-0 flex-1">
        {{ $slot }}
    </div>
</div>
