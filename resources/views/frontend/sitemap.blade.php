{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($pages as $page)
    <url>
        <loc>{{ route($page) }}</loc>
    </url>
@endforeach
@foreach($blogs as $blog)
    <url>
        <loc>{{ route('blog.show', $blog) }}</loc>
        @if($blog->updated_at)
            <lastmod>{{ $blog->updated_at->toAtomString() }}</lastmod>
        @endif
    </url>
@endforeach
</urlset>
