@props([
    'blog' => null,
])

@php
    $isPublished = $blog?->isPublished() ?? false;
@endphp

{{-- Rendered in the layout's top bar, outside the form, so each button targets it by id. --}}
@if($isPublished)
    <flux:button :href="route('blog.show', $blog)" target="_blank" variant="ghost" size="sm" icon="arrow-up-right" class="max-md:hidden">View</flux:button>
@elseif($blog)
    {{-- The form cancels the click while it has unsaved changes, because the preview shows the saved post. --}}
    <flux:button x-data :href="route('blog.show', $blog)" target="_blank" variant="ghost" size="sm" icon="eye" class="max-md:hidden" x-on:click="$dispatch('open-preview', { click: $event })">Preview</flux:button>
@endif

@if($blog)
    <flux:modal.trigger name="post-details">
        <flux:button variant="ghost" size="sm" icon="information-circle" icon:variant="outline" aria-label="Post details" />
    </flux:modal.trigger>
@endif

<flux:button type="submit" form="blog-form" name="status" :value="\App\Enums\BlogStatus::DRAFTED->value" variant="ghost" size="sm" :class="$isPublished ? 'max-sm:hidden' : null">
    {{ $isPublished ? 'Unpublish' : 'Save draft' }}
</flux:button>
<flux:button type="submit" form="blog-form" name="status" :value="\App\Enums\BlogStatus::PUBLISHED->value" variant="primary" size="sm">
    {{ $isPublished ? 'Update' : 'Publish' }}
</flux:button>
