<?php

declare(strict_types=1);

use App\Mail\NewPostPublished;

function newPostMail(?string $bannerUrl = null): NewPostPublished
{
    return new NewPostPublished(
        title: 'Shipping calm software',
        excerpt: 'Calm software respects attention.',
        readingTime: 4,
        postUrl: 'https://blog.test/details/shipping-calm-software',
        bannerUrl: $bannerUrl,
        unsubscribeUrl: 'https://blog.test/unsubscribe/7?signature=abc',
    );
}

it('links to the post and to the subscriber’s own unsubscribe page', function () {
    newPostMail()
        ->assertHasSubject('New post: Shipping calm software')
        ->assertSeeInText('Calm software respects attention.')
        ->assertSeeInText('4 min read')
        ->assertSeeInHtml('https://blog.test/details/shipping-calm-software', false)
        ->assertSeeInHtml('https://blog.test/unsubscribe/7?signature=abc', false)
        ->assertDontSeeInHtml('<img', false);
});

it('shows the banner when the post has one', function () {
    newPostMail('https://blog.test/storage/blog/banner.png')
        ->assertSeeInHtml('src="https://blog.test/storage/blog/banner.png"', false);
});

it('offers one-click unsubscribe through the List-Unsubscribe headers', function () {
    expect(newPostMail()->headers()->text)->toBe([
        'List-Unsubscribe' => '<https://blog.test/unsubscribe/7?signature=abc>',
        'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
    ]);
});
