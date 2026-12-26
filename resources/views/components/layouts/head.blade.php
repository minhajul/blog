@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
    'url' => url()->current(),
])

@php
    $tagline = 'Thoughts, projects & ideas';
    $description = $description ?: 'Notes on full-stack engineering, system design and the quiet craft of building software that lasts.';
@endphp

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@minahjcse">
<meta name="description" content="{{ $description }}">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:url" content="{{ $url }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $title ?: $tagline }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:image" content="{{ $image ?: asset('images/social-preview.jpg') }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' · '.config('app.name') : config('app.name').' · '.$tagline }}</title>

<link rel="preconnect" href="https://fonts.bunny.net">
<link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
<link href="https://fonts.bunny.net/css?family=geist:400,500,600|geist-mono:400,500|instrument-serif:400i&display=swap" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
