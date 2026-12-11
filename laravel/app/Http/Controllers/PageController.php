<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        abort_if($slug === 'home' || str_starts_with($slug, 'home-') || str_starts_with($slug, 'listing-'), 404);
        $page = Page::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('page', [
            'page' => $page,
            'title' => $page->seo_title ?: $page->title.' | Nepal Yoga',
            'description' => $page->seo_description,
        ]);
    }
}
