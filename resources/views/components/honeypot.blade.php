@props([
    'id',
])

{{-- Hidden from people and assistive tech; submissions that fill it in are silently ignored (see ProtectsAgainstSpam). --}}
<div class="absolute -left-[9999px] size-px overflow-hidden" aria-hidden="true">
    <label for="{{ $id }}">Leave this field empty</label>
    <input type="text" id="{{ $id }}" name="leave_empty" wire:model="leaveEmpty" tabindex="-1" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore>
</div>
