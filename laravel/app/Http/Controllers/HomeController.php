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
use App\Models\Setting;
use App\Models\Teacher;
use App\Models\Testimonial;
use App\Models\TrainingProgram;
use App\Support\SiteContent;
use Illuminate\Support\Collection;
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
            'posts' => $this->homepagePosts(),
        ]);
    }

    /**
     * @return Collection<int, Post>
     */
    private function homepagePosts(): Collection
    {
        $setting = Setting::where('key', 'home_journal_post_ids')->first();
        $ids = $setting ? json_decode($setting->value ?? '', true) : null;

        if (is_array($ids) && $ids !== []) {
            $ids = collect($ids)->map(fn (mixed $id): int => (int) $id)
                ->filter(fn (int $id): bool => $id > 0)->unique()->all();
            $posts = Post::where('status', 'published')->whereIn('id', $ids)->get()->keyBy('id');
            $selected = collect($ids)->map(fn (int $id): ?Post => $posts->get($id))
                ->filter()->take(3)->values();

            if ($selected->isNotEmpty()) {
                return $selected;
            }
        }

        return Post::where('status', 'published')->orderByDesc('published_at')->orderBy('id')->take(3)->get();
    }
}
