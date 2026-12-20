<div>
    <x-dashboard.heading
        title="Contacts"
        :description="number_format($totalContacts).' '.Str::plural('message', $totalContacts).' sent through the contact form.'"
    />

    @if($totalContacts === 0)
        <x-empty-state
            class="mt-6"
            icon="inbox"
            title="No messages yet"
            description="Messages sent through the contact form will show up here."
        />
    @else
        <div class="card mt-6 overflow-hidden lg:grid lg:h-[calc(100dvh-14rem)] lg:min-h-[30rem] lg:grid-cols-[20rem_minmax(0,1fr)] xl:grid-cols-[23rem_minmax(0,1fr)]">
            {{-- Message list: always visible on desktop; on mobile it gives way to the message being read. --}}
            <section aria-label="Messages" @class([
                'flex min-h-0 flex-col lg:border-r lg:border-line',
                'max-lg:hidden' => $isShowingSelection,
            ])>
                <div class="border-b border-line p-3">
                    <flux:input type="search" icon="magnifying-glass" wire:model.live.debounce.300ms="keywords" placeholder="Search messages" aria-label="Search messages" />
                </div>

                @if($contacts->isEmpty())
                    <div class="flex flex-1 flex-col items-center justify-center px-6 py-14 text-center">
                        <div class="grid size-10 place-items-center rounded-full bg-surface-raised text-ink-subtle">
                            <flux:icon.magnifying-glass variant="mini" />
                        </div>
                        <p class="mt-3 text-sm font-medium text-ink">No messages match “{{ $keywords }}”</p>
                        <p class="mt-1 text-sm text-ink-muted">Try a different name, email or phrase.</p>
                        <flux:button size="sm" variant="ghost" class="mt-3" wire:click="$set('keywords', '')">Clear search</flux:button>
                    </div>
                @else
                    <ul class="min-h-0 flex-1 divide-y divide-line overflow-y-auto" wire:loading.class="opacity-60" wire:target="keywords, gotoPage, nextPage, previousPage">
                        @foreach($contacts as $contact)
                            @php $isActive = $activeContact?->is($contact) ?? false; @endphp

                            <li wire:key="contact-{{ $contact->id }}">
                                <button
                                    type="button"
                                    wire:click="select({{ $contact->id }})"
                                    @class([
                                        'relative flex w-full cursor-pointer items-start gap-3 px-4 py-3.5 text-left transition',
                                        'bg-primary-soft before:absolute before:inset-y-0 before:left-0 before:w-0.5 before:bg-primary' => $isActive,
                                        'hover:bg-surface-raised/60' => ! $isActive,
                                    ])
                                    @if($isActive) aria-current="true" @endif
                                >
                                    <flux:avatar size="sm" circle color="auto" :name="$contact->name" />

                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-baseline justify-between gap-3">
                                            <span class="truncate text-sm font-medium text-ink">{{ $contact->name }}</span>
                                            <time datetime="{{ $contact->created_at->toIso8601String() }}" title="{{ $contact->created_at->format('M j, Y g:i A') }}" class="shrink-0 font-mono text-[11px] text-ink-subtle tabular-nums">
                                                {{ $contact->created_at->shortRelativeDiffForHumans() }}
                                            </time>
                                        </span>
                                        <span class="mt-0.5 block truncate text-sm text-ink-muted">{{ Str::squish($contact->message) }}</span>
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>

                    @if($contacts->hasPages())
                        <div class="flex items-center justify-between gap-2 border-t border-line px-4 py-2">
                            <span class="font-mono text-xs text-ink-subtle tabular-nums">
                                {{ number_format($contacts->firstItem()) }}–{{ number_format($contacts->lastItem()) }} of {{ number_format($contacts->total()) }}
                            </span>

                            <div class="flex items-center gap-1">
                                <flux:button size="sm" variant="ghost" icon="chevron-left" wire:click="previousPage" :disabled="$contacts->onFirstPage()" aria-label="Newer messages" />
                                <flux:button size="sm" variant="ghost" icon="chevron-right" wire:click="nextPage" :disabled="! $contacts->hasMorePages()" aria-label="Older messages" />
                            </div>
                        </div>
                    @endif
                @endif
            </section>

            {{-- Reading pane: the chosen message, or the newest one on desktop when nothing is chosen. --}}
            <section aria-label="Message" @class([
                'min-h-0 lg:overflow-y-auto',
                'max-lg:hidden' => ! $isShowingSelection,
            ])>
                @if($activeContact)
                    <article
                        wire:key="message-{{ $activeContact->id }}"
                        class="scroll-mt-20"
                        x-init="if ({{ $isShowingSelection ? 'true' : 'false' }} && ! window.matchMedia('(min-width: 64rem)').matches) $el.scrollIntoView({ block: 'start' })"
                        wire:loading.class="opacity-60"
                        wire:target="select, deselect"
                    >
                        <header class="border-b border-line px-5 py-5 sm:px-6">
                            <button type="button" wire:click="deselect" class="mb-4 inline-flex cursor-pointer items-center gap-1.5 text-sm font-medium text-ink-muted transition hover:text-ink lg:hidden">
                                <flux:icon.arrow-left variant="micro" />
                                All messages
                            </button>

                            <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
                                <div class="flex min-w-0 items-center gap-3">
                                    <flux:avatar circle color="auto" :name="$activeContact->name" />

                                    <div class="min-w-0">
                                        <h2 class="truncate font-semibold text-ink">{{ $activeContact->name }}</h2>
                                        <p class="truncate text-sm text-ink-muted">{{ $activeContact->email }}</p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <flux:button
                                        size="sm"
                                        variant="primary"
                                        icon="arrow-uturn-left"
                                        :href="'mailto:'.$activeContact->email.'?subject='.rawurlencode('Re: your message')"
                                    >Reply</flux:button>

                                    <flux:button
                                        size="sm"
                                        icon="clipboard-document"
                                        data-email="{{ $activeContact->email }}"
                                        x-on:click="navigator.clipboard.writeText($el.dataset.email).then(() => $dispatch('show-message', { message: 'Email copied.', type: 'success' }), () => $dispatch('show-message', { message: 'Could not copy the email.', type: 'error' }))"
                                    >Copy email</flux:button>

                                    <flux:button
                                        size="sm"
                                        variant="ghost"
                                        icon="trash"
                                        class="text-red-600! dark:text-red-400!"
                                        wire:click="confirmDelete({{ $activeContact->id }})"
                                    >Delete</flux:button>
                                </div>
                            </div>

                            <p class="mt-4 font-mono text-xs text-ink-subtle">
                                <time datetime="{{ $activeContact->created_at->toIso8601String() }}">{{ $activeContact->created_at->format('l, F j, Y \a\t g:i A') }}</time>
                                <span aria-hidden="true">·</span>
                                {{ $activeContact->created_at->diffForHumans() }}
                            </p>
                        </header>

                        <div class="px-5 py-6 sm:px-6">
                            <p class="max-w-prose text-[15px] leading-relaxed break-words whitespace-pre-line text-ink">{{ $activeContact->message }}</p>
                        </div>
                    </article>
                @else
                    <div class="flex h-full flex-col items-center justify-center px-6 py-16 text-center">
                        <div class="grid size-12 place-items-center rounded-full bg-surface-raised text-ink-subtle">
                            <flux:icon.envelope />
                        </div>
                        <p class="mt-4 font-medium text-ink">No message selected</p>
                        <p class="mt-1 text-sm text-ink-muted">Pick a message from the list to read it here.</p>
                    </div>
                @endif
            </section>
        </div>
    @endif

    <flux:modal name="delete-contact" class="md:w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Delete this message?</flux:heading>
                <flux:text class="mt-2">
                    The message from {{ $deletingContactName }} will be permanently deleted. This can’t be undone.
                </flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" icon="trash" wire:click="delete">Delete</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
