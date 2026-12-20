<form wire:submit="update" class="card min-w-0">
    <div class="space-y-5 p-5 sm:p-6">
        <flux:input type="password" label="Current password" wire:model="current_password" autocomplete="current-password" viewable />

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input type="password" label="New password" wire:model="password" autocomplete="new-password" viewable />
            <flux:input type="password" label="Confirm new password" wire:model="password_confirmation" autocomplete="new-password" viewable />
        </div>

        <p class="text-xs text-ink-subtle">At least 6 characters.</p>
    </div>

    <div class="flex items-center justify-end gap-3 rounded-b-2xl border-t border-line bg-surface-raised/40 px-5 py-3 sm:px-6">
        <flux:button type="submit" variant="primary" size="sm">Update password</flux:button>
    </div>
</form>
