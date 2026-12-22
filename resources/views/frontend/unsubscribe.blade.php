<x-layouts.app title="Unsubscribe" centered>
    <div class="mx-auto w-full max-w-md fadeInUp">
        <div class="card px-6 py-8 text-center sm:px-8">
            @if($subscriber)
                <span class="icon-tile mx-auto">
                    <flux:icon.envelope variant="mini" />
                </span>

                <h1 class="mt-5 text-2xl font-semibold tracking-tight text-ink">Unsubscribe?</h1>
                <p class="mt-2 text-ink-muted">
                    <span class="font-medium text-ink">{{ $subscriber->email }}</span> will stop getting emails about new posts.
                </p>

                <form method="POST" action="{{ request()->fullUrl() }}" class="mt-6">
                    <flux:button type="submit" variant="primary" class="w-full">Unsubscribe</flux:button>
                </form>

                <a href="{{ route('home') }}" class="mt-4 inline-flex text-sm font-medium text-ink-muted transition hover:text-ink">Keep me subscribed</a>
            @else
                <span class="icon-tile mx-auto">
                    <flux:icon.check variant="mini" />
                </span>

                <h1 class="mt-5 text-2xl font-semibold tracking-tight text-ink">You’re unsubscribed</h1>
                <p class="mt-2 text-ink-muted">You won’t get any more emails about new posts. Changed your mind? You can subscribe again at the bottom of any page.</p>

                <a href="{{ route('home') }}" class="btn-primary mt-6">
                    <flux:icon.arrow-left variant="micro" />
                    Back to the blog
                </a>
            @endif
        </div>
    </div>
</x-layouts.app>
