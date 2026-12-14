<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Support\SiteContent;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        $page = Page::where('slug', 'listing-blog')->where('status', 'published')->firstOrFail();

        return view('blog.index', [
            'listingIntro' => $page->body,
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description,
            'posts' => Post::where('status', 'published')->orderByDesc('published_at')->orderByDesc('id')->get(),
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('blog.show', [
            'post' => $post,
            'title' => $post->seo_title ?: $post->title.' | Nepal Yoga',
            'description' => $post->seo_description ?: ($post->excerpt),
            'shareImage' => SiteContent::image($post->image),
        ]);
    }
}
