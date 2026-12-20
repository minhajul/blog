@component('mail::message')
# Confirm your subscription

Thanks for subscribing to {{ config('app.name') }}! Please confirm your email address so we can let you know when a new post is published.

@component('mail::button', ['url' => $url])
Confirm subscription
@endcomponent

This link will expire in {{ $expiresInDays }} days.

If you didn’t sign up for this newsletter, you can safely ignore this email — you won’t be subscribed.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
