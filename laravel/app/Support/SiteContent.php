<?php

namespace App\Support;

use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Retreat;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\TrainingProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class SiteContent
{
    public const LISTINGS = ['programs', 'retreats', 'teacher-training', 'teachers', 'destinations', 'gallery', 'blog'];

    public const DETAIL_MODELS = [
        'programs' => Program::class,
        'retreats' => Retreat::class,
        'training' => TrainingProgram::class,
        'blog' => Post::class,
    ];

    private const HOME_SECTIONS_BY_PAGE = [
        'index.html' => '#home',
        'about.html' => '#about',
        'programs.html' => '#services',
        'retreats.html' => '#retreats',
        'teacher-training.html' => '#training',
        'teachers.html' => '#teachers',
        'destinations.html' => '#explore',
        'gallery.html' => '#gallery',
        'blog.html' => '#journal',
        'contact.html' => '#contact',
    ];

    public static function html(?string $body): string
    {
        static $sanitizer;

        $sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowStaticElements()
                ->allowElement('button', ['type', 'data-book', 'data-program', 'data-lb', 'aria-expanded', 'aria-controls', 'aria-label'])
                ->allowElement('picture')
                ->allowElement('source', ['type'])
                ->allowAttribute('class', '*')
                ->allowAttribute('id', '*')
                ->allowAttribute('role', ['div', 'section'])
                ->allowAttribute('data-parallax', ['section'])
                ->allowAttribute('loading', ['img'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
        );

        return $sanitizer->sanitize($body ?? '');
    }

    public static function image(?string $path): ?string
    {
        if ($path && preg_match('~^/?assets/images/[a-z0-9/_-]+\.[a-z0-9]+$~iD', $path)) {
            return asset(ltrim($path, '/'));
        }

        if ($path && preg_match('~^media/[a-z0-9/_-]+\.(?:jpe?g|png|webp|gif|avif)$~iD', $path)) {
            return Storage::disk('public')->url($path);
        }

        return null;
    }

    public static function link(?string $target): ?string
    {
        $target = trim($target ?? '');
        if ($target === '') {
            return null;
        }

        if (preg_match('~^#[a-z0-9_-]+$~iD', $target)) {
            return $target;
        }

        if (preg_match('~^https?://~i', $target) && filter_var($target, FILTER_VALIDATE_URL)) {
            return $target;
        }

        if ($target === '/' || preg_match('~^/?[a-z0-9_-]+(?:/[a-z0-9_-]+)*\.html(?:#[a-z0-9_-]+)?$~iD', $target)) {
            return url('/'.ltrim($target, '/'));
        }

        return null;
    }

    public static function canonical(string $path): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public function layout(bool $home): array
    {
        $settings = Setting::pluck('value', 'key');
        $publishedPages = Page::where('status', 'published')->pluck('slug');
        $targets = $this->publishedTargets($publishedPages);
        $anchors = $this->homepageAnchors();
        $menus = NavigationItem::where('visible', true)->where('status', 'published')
            ->orderBy('display_order')->orderBy('id')->get()->groupBy('location');

        $header = $menus->get('header', collect())->groupBy('parent_id');
        $footer = $menus->get('footer', collect())->groupBy('footer_group');
        $programNames = collect([Program::class, Retreat::class, TrainingProgram::class])
            ->flatMap(fn (string $model) => $model::where('status', 'published')->orderBy('display_order')->pluck('title'))
            ->unique()->values();

        return [
            'siteSettings' => $settings,
            'siteSocial' => collect(json_decode($settings['social'] ?? '{}', true))->only(['instagram', 'facebook', 'youtube'])
                ->map(fn ($url) => is_string($url) && preg_match('~^https?://~i', $url) ? self::link($url) : null)->filter(),
            'headerMenu' => $this->menuTree($header, $targets, $anchors, $home),
            'footerMenu' => $footer->map(fn (Collection $items) => $items->map(function (NavigationItem $item) use ($targets, $anchors, $home) {
                $item->href = $this->menuLink($item, $targets, $anchors, $home);

                return $item;
            })->filter(fn (NavigationItem $item) => $item->href)),
            'enquiryPrograms' => $programNames,
            'whatsappNumber' => preg_replace('/\D+/', '', $settings['whatsapp'] ?? ''),
        ];
    }

    public static function pagePath(string $target): string
    {
        return ltrim(Str::before(trim($target), '#'), '/') ?: 'index.html';
    }

    public static function homepageCardId(string $section, string $slug): string
    {
        return $section.'-'.$slug;
    }

    public function publishedTargets(?Collection $pages = null): array
    {
        $pages ??= Page::where('status', 'published')->pluck('slug');

        $targets = $pages->reject(fn (string $slug) => str_starts_with($slug, 'home-') || str_starts_with($slug, 'listing-'))
            ->map(fn (string $slug) => $slug === 'home' ? 'index.html' : $slug.'.html');

        foreach (self::LISTINGS as $listing) {
            if ($pages->contains('listing-'.$listing)) {
                $targets->push($listing.'.html');
            }
        }

        foreach (self::DETAIL_MODELS as $path => $model) {
            $targets = $targets->concat($model::where('status', 'published')->pluck('slug')->map(fn (string $slug) => "$path/$slug.html"));
        }

        return array_fill_keys($targets->all(), true);
    }

    public function homepageAnchors(): array
    {
        $sections = ['services', 'retreats', 'training', 'explore', 'teachers', 'testimonials', 'gallery', 'journal', 'faq'];
        $copy = Page::where('status', 'published')
            ->whereIn('slug', ['home', ...array_map(fn (string $section) => 'home-'.$section, [...$sections, 'about', 'immersive', 'why', 'contact'])])
            ->pluck('body', 'slug');

        if (! $copy->has('home')) {
            return [];
        }

        if ($copy->has('home-testimonials') && ! Testimonial::where('status', 'published')->exists()) {
            $copy->forget('home-testimonials');
        }

        $anchors = ['#home'];
        foreach ($copy->except('home') as $slug => $body) {
            $section = Str::after($slug, 'home-');
            if (in_array($section, $sections, true)) {
                $anchors[] = '#'.$section;
            }

            preg_match_all('~\sid="([a-z0-9_-]+)"~i', self::html($body), $matches);
            foreach ($matches[1] as $id) {
                $anchors[] = '#'.$id;
            }
        }

        if ($copy->has('home-services')) {
            foreach (Program::where('status', 'published')->where('featured', true)->pluck('slug') as $slug) {
                $anchors[] = '#'.self::homepageCardId('services', $slug);
            }
        }

        if ($copy->has('home-training')) {
            foreach (TrainingProgram::where('status', 'published')->pluck('slug') as $slug) {
                $anchors[] = '#'.self::homepageCardId('training', $slug);
            }
        }

        return array_fill_keys($anchors, true);
    }

    public function headerAnchor(NavigationItem $item, ?array $anchors = null, ?array $targets = null): ?string
    {
        if (! in_array($item->target_type, ['anchor', 'page'], true)) {
            return null;
        }

        $anchors ??= $this->homepageAnchors();
        $target = trim($item->target_url ?? '');
        if ($item->target_type === 'anchor') {
            return isset($anchors[$target]) ? $target : null;
        }

        $preferred = trim($item->home_target ?? '');
        if (isset($anchors[$preferred])) {
            return $preferred;
        }

        $path = self::pagePath($target);
        if ($target !== '' && isset(self::HOME_SECTIONS_BY_PAGE[$path])) {
            $section = self::HOME_SECTIONS_BY_PAGE[$path];

            return isset($anchors[$section]) ? $section : null;
        }

        $targets ??= $this->publishedTargets();
        if (! isset($targets[$path])) {
            return null;
        }

        $section = match (Str::before($path, '/')) {
            'programs' => '#services',
            'training' => '#training',
            'retreats' => '#retreats',
            'blog' => '#journal',
            default => null,
        };

        if ($section === null || ! isset($anchors[$section])) {
            return null;
        }

        if (in_array($section, ['#services', '#training'], true) && str_contains($path, '/')) {
            $card = '#'.self::homepageCardId(ltrim($section, '#'), basename($path, '.html'));
            if (isset($anchors[$card])) {
                return $card;
            }
        }

        return $section;
    }

    private function menuTree(Collection $items, array $targets, array $anchors, bool $home, ?int $parent = null): Collection
    {
        return $items->get($parent ?? '', collect())->map(function (NavigationItem $item) use ($items, $targets, $anchors, $home) {
            $anchor = $this->headerAnchor($item, $anchors, $targets);
            $item->href = $anchor && ! $home ? route('home', absolute: false).$anchor : $anchor;
            $item->visibleChildren = $this->menuTree($items, $targets, $anchors, $home, $item->id);

            return $item;
        })->filter(fn (NavigationItem $item) => $item->href || $item->visibleChildren->isNotEmpty());
    }

    private function menuLink(NavigationItem $item, array $targets, array $anchors, bool $home): ?string
    {
        if ($item->target_type === 'group') {
            return null;
        }

        $target = trim($item->target_url ?? '');
        if ($item->target_type === 'page' && ! isset($targets[self::pagePath($target)])) {
            return null;
        }

        $homeTarget = trim($item->home_target ?? '');
        $link = $home && isset($anchors[$homeTarget]) ? $homeTarget : self::link($target);

        if ($link && str_starts_with($link, '#') && ! isset($anchors[$link])) {
            return null;
        }

        if ($link && str_starts_with($link, '#') && ! $home) {
            return route('home').$link;
        }

        return $link;
    }
}
