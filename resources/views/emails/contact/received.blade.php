<x-mail::message>
# New contact message

{{-- Inside an HTML block without blank lines, so nothing the sender typed is read as Markdown. --}}
<div>
<p><strong>From:</strong> {{ Str::squish($senderName) }} ({{ $senderEmail }})</p>
<p>{!! preg_replace('/\R/u', "<br>\n", e(Str::trim($body))) !!}</p>
</div>

<x-mail::button :url="$dashboardUrl">
Open in dashboard
</x-mail::button>

Reply to this email to write back to the sender.
</x-mail::message>
