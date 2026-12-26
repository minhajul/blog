<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\Response;

final class SitemapController extends Controller
{
    /**
     * List the public pages and every published post for search engines. Posts without a slug (titles made only
     * of emoji, for example) have no URL to list.
     */
    public function __invoke(): Response
    {
        $pages = ['home', 'about', 'experiences', 'projects', 'contact'];
        $blogs = Blog::published()->where('slug', '!=', '')->select(['slug', 'updated_at'])->orderBy('id')->get();

        return response()
            ->view('frontend.sitemap', compact('pages', 'blogs'))
            ->header('Content-Type', 'application/xml');
    }
}
