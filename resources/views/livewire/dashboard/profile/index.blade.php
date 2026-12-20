<form wire:submit="save" class="card min-w-0">
    <div class="space-y-6 p-5 sm:p-6">
        <div class="flex items-center gap-5">
            <div class="relative size-20 shrink-0">
                @if($avatar && ! $errors->has('avatar'))
                    <img src="{{ $avatar->temporaryUrl() }}" alt="" class="size-20 rounded-2xl border border-line object-cover">
                @elseif(auth()->user()->hasAvatar())
                    <img src="{{ auth()->user()->avatarUrl() }}" alt="" class="size-20 rounded-2xl border border-line object-cover">
                @else
                    <div class="grid size-20 place-items-center rounded-2xl bg-primary-soft text-2xl font-semibold text-primary">
                        {{ str($name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('') ?: '?' }}
                    </div>
                @endif

                <div wire:loading.flex wire:target="avatar" class="absolute inset-0 items-center justify-center rounded-2xl bg-surface/70">
                    <flux:icon.loading variant="mini" class="text-ink-muted" />
                </div>
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <label for="avatar-upload" class="btn-secondary cursor-pointer px-3 py-1.5">
                        <flux:icon.photo variant="micro" />
                        {{ auth()->user()->hasAvatar() || $avatar ? 'Change photo' : 'Upload photo' }}
                    </label>

                    @if($avatar)
                        <button type="button" wire:click="$set('avatar', null)" class="cursor-pointer px-2 py-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">Cancel</button>
                    @endif
                </div>

                <p class="mt-2 text-xs text-ink-subtle">JPG, PNG or WebP, up to 2 MB.</p>
                <input id="avatar-upload" type="file" wire:model="avatar" accept="image/*" class="sr-only">

                @error('avatar')
                    <p class="mt-1 text-sm font-medium text-red-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input label="Name" wire:model="name" />
            <flux:input label="Email" wire:model="email" readonly icon:trailing="lock-closed" />
        </div>

        <x-trix-editor label="Bio" description="Shown on the About page." wire:model="bio" />
    </div>

    <div class="flex items-center justify-end gap-3 rounded-b-2xl border-t border-line bg-surface-raised/40 px-5 py-3 sm:px-6">
        <span wire:dirty class="text-xs text-ink-subtle">Unsaved changes</span>
        <flux:button type="submit" variant="primary" size="sm">Save profile</flux:button>
    </div>
</form>
