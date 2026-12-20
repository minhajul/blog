<div>
    <x-dashboard.heading title="Projects" description="Showcase the things you've built.">
        <x-slot:actions>
            <flux:button wire:click="create" variant="primary" icon="plus">New project</flux:button>
        </x-slot:actions>
    </x-dashboard.heading>

    @if($projects->isEmpty())
        <x-empty-state class="mt-6" icon="folder-open" title="No projects yet" description="Add the things you've built — they'll be listed on your public projects page.">
            <x-slot:actions>
                <flux:button wire:click="create" variant="primary" icon="plus">Add your first project</flux:button>
            </x-slot:actions>
        </x-empty-state>
    @else
        <ul class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($projects as $project)
                @php
                    $host = str((string) parse_url((string) $project->url, PHP_URL_HOST))->after('www.')->toString();
                @endphp

                <li wire:key="project-{{ $project->id }}" class="card-interactive flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <button type="button" wire:click="edit({{ $project->id }})" class="block max-w-full cursor-pointer truncate text-start font-semibold tracking-tight text-ink transition hover:text-primary">
                                {{ $project->title }}
                            </button>

                            @if($host !== '')
                                <a href="{{ $project->url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex max-w-full items-center gap-1 font-mono text-xs text-ink-subtle transition hover:text-primary">
                                    <span class="truncate">{{ $host }}</span>
                                    <flux:icon.arrow-top-right-on-square variant="micro" class="size-3.5 shrink-0" />
                                </a>
                            @endif
                        </div>

                        <flux:dropdown position="bottom" align="end" class="-me-2 -mt-1.5 shrink-0">
                            <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" aria-label="Actions for {{ $project->title }}" />

                            <flux:menu>
                                <flux:menu.item icon="pencil-square" icon:variant="outline" wire:click="edit({{ $project->id }})">Edit</flux:menu.item>

                                @if($host !== '')
                                    <flux:menu.item icon="arrow-top-right-on-square" icon:variant="outline" :href="$project->url" target="_blank" rel="noopener noreferrer">Open link</flux:menu.item>
                                @endif

                                <flux:menu.separator />
                                <flux:menu.item icon="trash" icon:variant="outline" variant="danger" wire:click="confirmDelete({{ $project->id }})">Delete</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </div>

                    <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-ink-muted">{{ $project->short_description }}</p>

                    @if(filled($project->technologies))
                        <ul class="mt-auto flex flex-wrap gap-1.5 pt-5" aria-label="Technologies">
                            @foreach($project->technologies as $technology)
                                <li class="chip">{{ $technology }}</li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <flux:modal name="project-modal" class="w-full md:w-xl">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ $form->project ? 'Edit project' : 'New project' }}</flux:heading>
                <flux:text class="mt-2">{{ $form->project ? 'Update how this project appears on your site.' : 'Add something you\'ve built to your public projects page.' }}</flux:text>
            </div>

            <flux:input label="Title" wire:model="form.title" placeholder="e.g. Invoice tracker" />

            <flux:input type="url" label="Link" wire:model="form.url" placeholder="https://example.com" icon="link" />

            <flux:input
                label="Technologies"
                wire:model="form.technologies"
                placeholder="Laravel, Livewire, Tailwind CSS"
                description:trailing="Separate each technology with a comma."
            />

            <flux:textarea label="Description" wire:model="form.description" rows="5" placeholder="What does it do, and what was interesting about building it?" />

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary">
                    {{ $form->project ? 'Save changes' : 'Create project' }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="delete-project" class="md:w-md">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Delete this project?</flux:heading>
                <flux:text class="mt-2">
                    “{{ $deletingProjectTitle }}” will be removed from your site.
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
