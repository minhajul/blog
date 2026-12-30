<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Contact Email
    |--------------------------------------------------------------------------
    |
    | Messages from the contact form are emailed to this address. When it is
    | not set, they go to the email address of the site owner's account.
    |
    */

    'contact_email' => env('CONTACT_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Public Links
    |--------------------------------------------------------------------------
    |
    | The "Download CV" button on the About page and the profile links in the
    | footer. A link without a URL is hidden, and appears once it has one.
    |
    */

    'cv_url' => env('CV_URL'),

    'social_links' => [
        'LinkedIn' => env('LINKEDIN_URL'),
        'GitHub' => env('GITHUB_URL'),
        'Twitter' => env('TWITTER_URL'),
    ],

];
