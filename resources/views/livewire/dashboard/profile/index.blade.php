@php
    $user = auth()->user();
    $photoUrl = $avatar && ! $errors->has('avatar') ? $avatar->temporaryUrl() : ($user->hasAvatar() ? $user->avatarUrl() : null);
@endphp

<form wire:submit="save" class="card">
    <div class="space-y-6 p-5 sm:p-6">
        <div class="flex items-center gap-5">
            <div class="relative shrink-0">
                <flux:avatar size="xl" :src="$photoUrl" :name="$name" class="size-20 text-2xl [--avatar-radius:var(--radius-2xl)]" />

                <div wire:loading.flex wire:target="avatar" class="absolute inset-0 items-center justify-center rounded-2xl bg-surface/70">
                    <flux:icon.loading variant="mini" class="text-ink-muted" />
                </div>
            </div>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <label for="avatar-upload" class="btn-secondary cursor-pointer px-3 py-1.5">
                        <flux:icon.photo variant="micro" />
                        {{ $photoUrl ? 'Change photo' : 'Upload photo' }}
                    </label>

                    @if($avatar)
                        <button type="button" wire:click="$set('avatar', null)" class="cursor-pointer px-2 py-1.5 text-sm font-medium text-ink-muted transition hover:text-ink">Cancel</button>
                    @endif
                </div>

                <p class="mt-2 text-xs text-ink-subtle">JPG, PNG or WebP, up to 2 MB.</p>
                <input id="avatar-upload" type="file" wire:model="avatar" accept="image/*" class="sr-only">

                <flux:error name="avatar" class="mt-1" />
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input label="Name" wire:model="name" />
            <flux:input label="Email" :value="$user->email" readonly icon:trailing="lock-closed" />
        </div>

        <x-trix-editor label="Bio" description="Shown on the About page." wire:model="bio" />
    </div>

    <div class="flex items-center justify-end gap-3 rounded-b-2xl border-t border-line bg-surface-raised/40 px-5 py-3 sm:px-6">
        {{-- wire:dirty can't see a pending photo upload, so show the hint outright while one is selected. --}}
        <span wire:key="unsaved-{{ $avatar ? 'avatar' : 'fields' }}" @unless($avatar) wire:dirty @endunless class="text-xs text-ink-subtle">Unsaved changes</span>
        <flux:button type="submit" variant="primary" size="sm">Save profile</flux:button>
    </div>
</form>
