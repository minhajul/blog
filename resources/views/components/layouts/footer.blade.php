@php($socialLinks = array_filter(config('site.social_links')))

<footer class="border-t border-line">
    <div class="border-b border-line">
        <div class="container-page py-10 sm:py-12">
            <livewire:subscribe />
        </div>
    </div>

    <div class="container-page flex flex-col gap-6 py-8 md:flex-row md:items-center md:justify-between">
        <div class="space-y-2">
            <x-application-logo />
            <p class="text-sm text-ink-subtle">
                Notes on software, systems and the craft of building things.
            </p>
        </div>

        <div class="flex flex-col gap-4 md:items-end">
            @if($socialLinks !== [])
                <ul class="flex items-center gap-1">
                    @foreach($socialLinks as $name => $url)
                        <li>
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-full px-3 py-1.5 text-sm text-ink-muted transition hover:bg-surface-raised hover:text-ink">
                                {{ $name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="font-mono text-xs text-ink-subtle md:px-3">
                © {{ date('Y') }} {{ config('app.name') }}
            </p>
        </div>
    </div>
</footer>
