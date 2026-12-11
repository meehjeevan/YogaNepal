<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Page;
use Illuminate\View\View;

class DestinationController extends Controller
{
    public function index(): View
    {
        $page = Page::where('slug', 'listing-destinations')->where('status', 'published')->firstOrFail();

        return view('destinations.index', [
            'listingIntro' => $page->body,
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description,
            'destinations' => Destination::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }
}
