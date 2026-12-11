<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\SiteContent;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $paths = Page::where('status', 'published')->pluck('slug')->reject(fn (string $slug) => str_starts_with($slug, 'home-'))
            ->map(function (string $slug): string {
                if ($slug === 'home') {
                    return '/';
                }

                return str_replace('listing-', '', $slug).'.html';
            });

        foreach (SiteContent::DETAIL_MODELS as $path => $model) {
            $paths = $paths->concat($model::where('status', 'published')->pluck('slug')->map(fn (string $slug) => "$path/$slug.html"));
        }

        $urls = $paths->unique()->map(fn (string $path) => ['loc' => SiteContent::canonical($path)]);

        return response()->view('sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml']);
    }
}
