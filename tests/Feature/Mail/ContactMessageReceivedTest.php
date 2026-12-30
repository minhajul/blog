<?php

declare(strict_types=1);

use App\Mail\ContactMessageReceived;

function contactMessageReceived(string $senderName = 'Jane Doe', string $body = 'Hello there'): ContactMessageReceived
{
    return new ContactMessageReceived(
        senderName: $senderName,
        senderEmail: 'jane@example.com',
        body: $body,
        dashboardUrl: 'https://blog.test/dashboard/contacts?selected=7',
    );
}

it('shows the message and replies to its sender', function () {
    contactMessageReceived(body: "First line\r\n\r\nSecond line")
        ->assertHasSubject('New message from Jane Doe')
        ->assertHasReplyTo('jane@example.com', 'Jane Doe')
        ->assertSeeInOrderInHtml(['Jane Doe', 'jane@example.com', 'First line', 'Second line'])
        ->assertSeeInHtml('https://blog.test/dashboard/contacts?selected=7', false)
        ->assertSeeInOrderInText(['Jane Doe', 'First line', 'Second line']);
});

it('shows HTML and Markdown from the sender as plain text', function () {
    $mail = contactMessageReceived(
        senderName: '[Jane](https://name.example)',
        body: "Hi\n\n[Click me](https://spam.example)\n \n# Heading\n<script>alert(1)</script>",
    );

    $mail->assertSeeInHtml('[Click me](https://spam.example)', false)
        ->assertSeeInHtml('# Heading', false)
        ->assertDontSeeInHtml('href="https://spam.example"', false)
        ->assertDontSeeInHtml('href="https://name.example"', false)
        ->assertDontSeeInHtml('<script>', false)
        ->assertSeeInText('<script>alert(1)</script>');
});
