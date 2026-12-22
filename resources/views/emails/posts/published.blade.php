<x-mail::message>
@if ($bannerUrl)
![]({{ $bannerUrl }})

@endif
# {{ $blog->title }}

*{{ $blog->reading_time }} min read*

{{ $blog->excerpt }}

<x-mail::button :url="$postUrl">
Read the post
</x-mail::button>

Thanks for reading,<br>
{{ config('app.name') }}

<x-slot:subcopy>
You’re receiving this because you subscribed to new posts on {{ config('app.name') }}. [Unsubscribe]({{ $unsubscribeUrl }})
</x-slot:subcopy>
</x-mail::message>
