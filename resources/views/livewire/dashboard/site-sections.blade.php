<form wire:submit="save" class="card">
    <div class="space-y-5 p-5 sm:p-6">
        @foreach($sections as $section)
            <flux:switch wire:key="section-{{ $section->value }}" wire:model="visibility.{{ $section->value }}" :label="$section->label()" :description="$section->description()" />
        @endforeach
    </div>

    <div class="flex items-center justify-end gap-3 rounded-b-2xl border-t border-line bg-surface-raised/40 px-5 py-3 sm:px-6">
        <span wire:dirty class="text-xs text-ink-subtle">Unsaved changes</span>
        <flux:button type="submit" variant="primary" size="sm">Save sections</flux:button>
    </div>
</form>
