@props([
    'name',
    'heading',
    'action',
    'confirmLabel' => 'Delete',
    'icon' => 'trash',
])

{{-- A destructive-action confirmation: the slot explains what will happen, the button calls the Livewire action. --}}
<flux:modal :name="$name" class="md:w-md">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ $heading }}</flux:heading>
            <flux:text class="mt-2">{{ $slot }}</flux:text>
        </div>

        <div class="flex gap-2">
            <flux:spacer />

            <flux:modal.close>
                <flux:button variant="ghost">Cancel</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" :icon="$icon" wire:click="{{ $action }}">{{ $confirmLabel }}</flux:button>
        </div>
    </div>
</flux:modal>
