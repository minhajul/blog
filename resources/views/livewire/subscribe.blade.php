<section aria-labelledby="subscribe-heading" class="grid gap-6 md:grid-cols-2 md:items-center md:gap-10">
    <div>
        <p class="eyebrow">Newsletter</p>
        <h2 id="subscribe-heading" class="mt-3 text-xl font-semibold tracking-tight text-balance text-ink">
            New posts, straight to your <span class="font-serif font-normal italic tracking-normal text-primary">inbox</span>
        </h2>
        <p class="mt-1.5 text-sm text-ink-muted">
            Get an email when something new goes live. No spam, ever.
        </p>
    </div>

    <form wire:submit="subscribe" class="relative w-full md:justify-self-end md:max-w-md" novalidate>
        {{-- Honeypot: hidden from people and assistive tech; bots that fill it are silently ignored. --}}
        <div class="absolute -left-[9999px] size-px overflow-hidden" aria-hidden="true">
            <label for="subscribe-website">Website</label>
            <input type="text" id="subscribe-website" name="website" wire:model="website" tabindex="-1" autocomplete="off">
        </div>

        <flux:field>
            <flux:label class="sr-only">Email address</flux:label>

            <div class="flex flex-col gap-2 sm:flex-row">
                <flux:input
                    type="email"
                    wire:model="email"
                    autocomplete="email"
                    required
                    placeholder="you@example.com"
                    class="grow"
                />

                <flux:button type="submit" variant="primary" class="shrink-0">
                    Subscribe
                </flux:button>
            </div>

            <flux:error name="email" />
        </flux:field>

        <div role="status" aria-live="polite">
            @if ($isSubscribed)
                <p class="mt-3 flex items-center gap-2 text-sm font-medium text-emerald-600 dark:text-emerald-400">
                    <flux:icon.check-circle variant="mini" class="shrink-0" />
                    {{ $successMessage }}
                </p>
            @endif
        </div>
    </form>
</section>
