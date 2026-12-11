<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Retreat;
use App\Models\Teacher;
use App\Models\Testimonial;
use App\Models\TrainingProgram;
use App\Support\SiteContent;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $page = Page::where('slug', 'home')->where('status', 'published')->firstOrFail();
        $slides = HeroSlide::where('active', true)->orderBy('display_order')->orderBy('id')->get();

        return view('home', [
            'title' => $page->seo_title ?: $page->title,
            'description' => $page->seo_description,
            'bodyClass' => 'home-page',
            'shareImage' => SiteContent::image($slides->first()?->image),
            'homeSections' => Page::where('slug', 'like', 'home-%')->where('status', 'published')->get()->keyBy('slug'),
            'heroSlides' => $slides,
            'programs' => Program::where('status', 'published')->where('featured', true)->orderBy('display_order')->orderBy('id')->get(),
            'retreats' => Retreat::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
            'training' => TrainingProgram::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
            'teachers' => Teacher::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
            'destinations' => Destination::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
            'gallery' => GalleryItem::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
            'testimonials' => Testimonial::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
            'faqs' => Faq::where('status', 'published')->orderBy('display_order')->orderBy('id')->get(),
            'posts' => Post::where('status', 'published')->orderByDesc('published_at')->orderBy('id')->take(3)->get(),
        ]);
    }
}
