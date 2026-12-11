<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\Page;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(): View
    {
        $page = Page::where('slug', 'listing-gallery')->where('status', 'published')->firstOrFail();

        return view('gallery.index', [
            'listingIntro' => $page->body,
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description,
            'items' => GalleryItem::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }
}
