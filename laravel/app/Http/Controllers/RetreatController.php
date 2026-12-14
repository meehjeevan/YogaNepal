<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Retreat;
use App\Support\SiteContent;
use Illuminate\View\View;

class RetreatController extends Controller
{
    public function index(): View
    {
        $page = Page::where('slug', 'listing-retreats')->where('status', 'published')->firstOrFail();

        return view('retreats.index', [
            'listingIntro' => $page->body,
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description,
            'retreats' => Retreat::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }

    public function show(string $slug): View
    {
        $retreat = Retreat::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('retreats.show', [
            'retreat' => $retreat,
            'title' => $retreat->seo_title ?: $retreat->title.' | Nepal Yoga',
            'description' => $retreat->seo_description ?: ($retreat->short_description ?? $retreat->description),
            'shareImage' => SiteContent::image($retreat->image),
        ]);
    }
}
