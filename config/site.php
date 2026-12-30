<?php

declare(strict_types=1);

return [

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
