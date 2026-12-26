@props([
    'blog',
])

<time datetime="{{ $blog->displayDate()->toDateString() }}">{{ $blog->displayDate()->format('M d, Y') }}</time>
