@props([
    'at',
    'short' => false,
    'prefix' => null,
])

{{-- A relative time ("3 days ago") with the exact date and time on hover. --}}
<time datetime="{{ $at->toIso8601String() }}" title="{{ $at->format('M j, Y g:i A') }}" {{ $attributes }}>{{ $prefix ? $prefix.' ' : '' }}{{ $short ? $at->shortRelativeDiffForHumans() : $at->diffForHumans() }}</time>
