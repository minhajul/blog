<div>
    <x-dashboard.heading title="Experiences" description="Roles and companies shown on your career timeline.">
        <x-slot:actions>
            <flux:button wire:click="create" variant="primary" icon="plus">New experience</flux:button>
        </x-slot:actions>
    </x-dashboard.heading>

    @if($experiences->isEmpty())
        <x-empty-state class="mt-6" icon="briefcase" title="No experience yet" description="Add the roles you've held — they'll appear on your public career timeline.">
            <x-slot:actions>
                <flux:button wire:click="create" variant="primary" icon="plus">Add your first role</flux:button>
            </x-slot:actions>
        </x-empty-state>
    @else
        <ol class="mt-6 max-w-3xl">
            @foreach($experiences as $experience)
                @php
                    $isCurrent = $experience->isCurrent();
                    $period = $experience->start_date->format('M Y').' — '.($isCurrent ? 'Present' : $experience->end_date->format('M Y'));
                    $excerpt = str($experience->description)->stripTags()->squish()->limit(180)->toString();
                @endphp

                <li wire:key="experience-{{ $experience->id }}" class="grid grid-cols-[0.75rem_minmax(0,1fr)] gap-x-4 pb-4 last:pb-0 sm:gap-x-5">
                    <div class="relative flex justify-center" aria-hidden="true">
                        @unless($loop->first)
                            <span class="absolute top-0 h-7 w-px bg-line-strong"></span>
                        @endunless
                        @unless($loop->last)
                            <span class="absolute top-7 -bottom-4 w-px bg-line-strong"></span>
                        @endunless
                        <span class="relative mt-6 size-2.75 rounded-full ring-4 ring-canvas {{ $isCurrent ? 'bg-primary' : 'bg-line-strong' }}"></span>
                    </div>

                    <article class="card p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <button type="button" wire:click="edit({{ $experience->id }})" class="cursor-pointer text-start font-semibold tracking-tight text-ink transition hover:text-primary">
                                        {{ $experience->title }}
                                    </button>

                                    @if($isCurrent)
                                        <flux:badge size="sm" color="green">Current</flux:badge>
                                    @endif
                                </div>

                                <p class="mt-1 inline-flex max-w-full items-center gap-1.5 text-sm font-medium text-primary">
                                    <flux:icon.building-office-2 variant="micro" class="shrink-0" />
                                    @if($experience->company_website)
                                        <a href="{{ $experience->company_website }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-w-0 items-center gap-1 underline-offset-4 hover:underline">
                                            <span class="truncate">{{ $experience->company_name }}</span>
                                            <flux:icon.arrow-up-right variant="micro" class="size-3.5 shrink-0" />
                                        </a>
                                    @else
                                        <span class="truncate">{{ $experience->company_name }}</span>
                                    @endif
                                </p>
                            </div>

                            <flux:dropdown position="bottom" align="end" class="-me-2 -mt-1.5 shrink-0">
                                <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" aria-label="Actions for {{ $experience->title }} at {{ $experience->company_name }}" />

                                <flux:menu>
                                    <flux:menu.item icon="pencil-square" icon:variant="outline" wire:click="edit({{ $experience->id }})">Edit</flux:menu.item>

                                    @if($experience->company_website)
                                        <flux:menu.item icon="arrow-top-right-on-square" icon:variant="outline" :href="$experience->company_website" target="_blank" rel="noopener noreferrer">Company website</flux:menu.item>
                                    @endif

                                    <flux:menu.separator />
                                    <flux:menu.item icon="trash" icon:variant="outline" variant="danger" wire:click="confirmDelete({{ $experience->id }})">Delete</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </div>

                        <p class="mt-3 font-mono text-xs text-ink-subtle">{{ $period }} <span class="text-line-strong" aria-hidden="true">·</span> {{ $experience->tenure() }}</p>

                        @if($excerpt !== '')
                            <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-ink-muted">{{ $excerpt }}</p>
                        @endif
                    </article>
                </li>
            @endforeach
        </ol>
    @endif

    <flux:modal name="experience-modal" class="w-full md:w-2xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $form->experience ? 'Edit experience' : 'New experience' }}</flux:heading>
                <flux:text class="mt-2">{{ $form->experience ? 'Update how this role appears on your timeline.' : 'Add a role to your career timeline.' }}</flux:text>
            </div>

            <flux:input label="Role" wire:model="form.title" placeholder="e.g. Senior Software Engineer" />

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <flux:input label="Company" wire:model="form.company_name" placeholder="e.g. Acme Inc." />

                <flux:input type="url" label="Company website" badge="Optional" wire:model="form.company_website" placeholder="https://example.com" />
            </div>

            <div class="space-y-3">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <flux:input type="date" label="Start date" wire:model="form.start_date" />

                    <flux:input type="date" label="End date" wire:model="form.end_date" :disabled="$form->current" />
                </div>

                <flux:checkbox label="I currently work here" wire:model.live="form.current" />
            </div>

            <x-trix-editor label="Description" wire:model="form.description" />

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary">
                    {{ $form->experience ? 'Save changes' : 'Create experience' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-experience" class="md:w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Delete this experience?</flux:heading>
                <flux:text class="mt-2">
                    “{{ $deletingExperienceLabel }}” will be removed from your career timeline.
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
