<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Retreat;
use App\Models\Setting;
use App\Models\Teacher;
use App\Models\Testimonial;
use App\Models\TrainingProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $source = json_decode(file_get_contents(__DIR__.'/content/legacy-pages.json'), true, flags: JSON_THROW_ON_ERROR);
        $records = $source['records'];

        DB::transaction(function () use ($source, $records): void {
            foreach ($source['pages'] as $slug => $page) {
                $this->import(Page::class, $slug, ['slug' => $slug], $page + ['status' => 'published']);
            }

            foreach ($source['settings'] as $key => $value) {
                Setting::firstOrCreate(['key' => $key], ['value' => $value]);
            }

            foreach ($source['programs'] as $slug => $program) {
                $this->import(Program::class, $slug, ['slug' => $slug], $program + [
                    'status' => 'published',
                    'featured' => true,
                ]);
            }

            foreach ($source['legacy_training_program_slugs'] as $slug) {
                Program::where('slug', $slug)->whereNull('import_key')->whereNull('description')->update(['status' => 'draft']);
            }

            foreach ($records['retreats'] as $index => $retreat) {
                $slug = $this->slug($retreat);
                $detail = Arr::except($source['retreats'][$slug], ['notice', 'image']);
                $this->import(Retreat::class, $retreat['id'], ['slug' => $slug], $this->ordered($retreat, $index) + [
                    'title' => $retreat['title'],
                    'image' => $retreat['image'],
                    'category' => $retreat['category'],
                    'location' => $retreat['location'],
                    'duration' => $retreat['duration'],
                    'price' => $retreat['price'],
                    'currency' => $retreat['currency'],
                    'short_description' => $retreat['shortDescription'] ?? null,
                ] + $detail);
            }

            foreach ($records['training'] as $index => $course) {
                $slug = $this->slug($course);
                $this->import(TrainingProgram::class, $course['id'], ['slug' => [$slug, $course['slug']]], $this->ordered($course, $index) + [
                    'slug' => $slug,
                    'title' => $course['title'],
                    'duration' => $course['duration'],
                    'price' => $course['price'],
                ] + Arr::except($source['training'][$slug], 'notice'), ['slug' => $course['slug']]);
            }

            foreach ($records['blog'] as $article) {
                $slug = $this->slug($article);
                $this->import(Post::class, $article['id'], ['slug' => $slug], [
                    'excerpt' => $article['shortDescription'] ?? $article['description'],
                    'status' => $article['status'],
                ] + Arr::except($source['blog'][$slug], 'description'));
            }

            foreach ($records['teachers'] as $index => $teacher) {
                $slug = $teacher['slug'] ?? Str::slug($teacher['title'].'-'.$teacher['id']);
                $this->import(Teacher::class, $teacher['id'], ['slug' => $slug], $this->ordered($teacher, $index) + [
                    'name' => $teacher['title'],
                    'image' => $teacher['image'],
                    'focus' => $teacher['focus'],
                    'bio' => $teacher['biography'] ?? $teacher['description'],
                ]);
            }

            foreach ($records['destinations'] as $index => $destination) {
                $this->import(Destination::class, $destination['id'], ['slug' => $destination['id']], $this->ordered($destination, $index) + [
                    'name' => $destination['title'],
                    'image' => $destination['image'],
                    'description' => $destination['description'],
                ]);
            }

            foreach ($records['gallery'] as $index => $image) {
                $this->import(GalleryItem::class, $image['id'], ['image' => $image['image']], Arr::except($this->ordered($image, $index), 'featured') + [
                    'alt' => $image['imageAlt'],
                    'caption' => $image['shortDescription'] ?? $image['caption'] ?? null,
                    'category' => $image['category'],
                ], fallback: ['display_order' => $image['displayOrder']]);
            }

            foreach ($records['faqs'] as $index => $faq) {
                $this->import(Faq::class, $faq['id'], ['question' => $faq['title']], Arr::except($this->ordered($faq, $index), 'featured') + [
                    'answer' => $faq['description'],
                ]);
            }

            foreach ($records['testimonials'] as $index => $testimonial) {
                $legacyName = $testimonial['name'].'-'.$testimonial['id'];
                $this->import(Testimonial::class, $testimonial['id'], ['name' => [$legacyName, $testimonial['name']], 'quote' => $testimonial['quote']], $this->ordered($testimonial, $index) + [
                    'name' => $testimonial['name'],
                    'country' => $testimonial['country'],
                ], ['name' => $legacyName]);
            }

            foreach ($source['hero'] as $index => $slide) {
                $this->import(HeroSlide::class, 'hero-'.($index + 1), ['image' => $slide['image']], $slide + ['active' => true], [
                    'title' => str_replace("\n", ' ', $slide['title']),
                ], ['display_order' => $index + 1]);
            }

            $this->menus($records['navigation']);
        });
    }

    private function menus(array $items): void
    {
        $anchors = [
            'index.html' => '#home', 'about.html' => '#about', 'programs.html' => '#services',
            'retreats.html' => '#retreats', 'teacher-training.html' => '#training',
            'gallery.html' => '#gallery', 'blog.html' => '#journal', 'contact.html' => '#contact',
        ];

        foreach ($items as $item) {
            $parent = $this->menu($item, 'header', $anchors[$item['slug']]);
            foreach ($item['children'] ?? [] as $child) {
                $this->menu($child, 'header', parent: $parent->getKey());
            }
        }

        $groups = [
            'explore' => [
                ['About Us', 'about.html'], ['Yoga Programs', 'programs.html'],
                ['Retreats', 'retreats.html'], ['Teacher Training', 'teacher-training.html'],
            ],
            'more' => [
                ['Gallery', 'gallery.html'], ['Blog', 'blog.html'],
                ['FAQs', '#faq'], ['Contact', 'contact.html'],
            ],
            'legal' => [
                ['Privacy Policy', 'privacy-policy.html'], ['Terms & Conditions', 'terms.html'],
            ],
        ];

        foreach ($groups as $group => $links) {
            foreach ($links as $index => [$title, $target]) {
                $this->menu([
                    'id' => 'footer-'.$group.'-'.($index + 1),
                    'slug' => $target,
                    'title' => $title,
                    'displayOrder' => $index + 1,
                ], 'footer', $anchors[$target] ?? null, group: $group);
            }
        }
    }

    private function menu(array $item, string $location, ?string $homeTarget = null, ?int $parent = null, ?string $group = null): Model
    {
        $identity = ['slug' => $item['slug'], 'location' => $location];

        return $this->import(NavigationItem::class, $item['id'], [
            ...$identity, 'parent_id' => $parent,
        ], [
            'title' => $item['title'],
            'target_type' => str_starts_with($item['slug'], '#') ? 'anchor' : 'page',
            'target_url' => $item['slug'],
            'home_target' => $homeTarget,
            'footer_group' => $group,
            'display_order' => $item['displayOrder'],
            'status' => $item['status'] ?? 'published',
            'visible' => true,
        ], fallback: $location === 'header' ? $identity + ['title' => $item['title']] : []);
    }

    private function slug(array $record): string
    {
        return basename($record['slug'], '.html');
    }

    private function ordered(array $record, int $index): array
    {
        return [
            'display_order' => $record['displayOrder'] ?? $index + 1,
            'featured' => $record['featured'] ?? false,
            'status' => $record['status'] ?? 'published',
        ];
    }

    /**
     * Adopt a row from the first migration once. Fill newly available fields
     * without removing existing edits, then use the immutable source key.
     *
     * @param  class-string<Model>  $model
     */
    private function import(string $model, string $key, array $legacy, array $values, array $knownOldValues = [], array $fallback = []): Model
    {
        $imported = $model::where('import_key', $key)->first();
        if ($imported) {
            return $imported;
        }

        $candidates = $model::whereNull('import_key')->lockForUpdate();
        foreach ($legacy as $column => $value) {
            if (is_array($value)) {
                $candidates->whereIn($column, $value);
            } else {
                $candidates->where($column, $value);
            }
        }
        $record = $candidates->first();
        if (! $record && $fallback) {
            $matches = $model::whereNull('import_key')->where($fallback)->lockForUpdate()->limit(2)->get();
            $record = $matches->count() === 1 ? $matches->first() : null;
        }

        if (! $record) {
            $defaults = array_filter($legacy, fn ($value) => ! is_array($value));

            return $model::query()->createOrFirst(['import_key' => $key], $values + $defaults);
        }

        foreach ($values as $field => $value) {
            if ($record->{$field} === null || (array_key_exists($field, $knownOldValues) && $record->{$field} === $knownOldValues[$field])) {
                $record->{$field} = $value;
            }
        }

        $record->forceFill(['import_key' => $key])->save();

        return $record;
    }
}
