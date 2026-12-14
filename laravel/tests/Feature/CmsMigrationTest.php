<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\GalleryItems\Pages\EditGalleryItem;
use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Filament\Resources\NavigationItems\Pages\CreateNavigationItem;
use App\Filament\Resources\NavigationItems\Pages\EditNavigationItem;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Retreats\Pages\EditRetreat;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Retreat;
use App\Models\Setting;
use App\Models\TrainingProgram;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Dom\Element;
use Dom\HTMLDocument;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CmsMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql' || ! str_ends_with($connection->getDatabaseName(), '_test')) {
            throw new \RuntimeException('CMS tests can only refresh a MySQL database whose name ends in _test.');
        }
    }

    public function test_legacy_routes_and_sitemap_resolve(): void
    {
        $files = [
            'about', 'contact', 'privacy-policy', 'terms', 'programs', 'retreats',
            'teacher-training', 'teachers', 'destinations', 'gallery', 'blog',
        ];
        $this->get('/')->assertOk()
            ->assertSee('Find Your Balance')
            ->assertSee('assets/images/hero/hero-slide-01.webp')
            ->assertSee('id="bform"', false)
            ->assertSee('aria-label="Instagram"', false)
            ->assertSee('aria-label="Facebook"', false)
            ->assertSee('aria-label="YouTube"', false);
        $this->get('/index.html')->assertStatus(301)->assertRedirect('/');
        $this->get('/admin-login.html')->assertStatus(301)->assertRedirect('/admin/login');
        $this->get('/404.html')->assertNotFound();
        $this->get('/programs/missing.html')->assertNotFound();

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        foreach ($files as $file) {
            $this->get('/'.$file.'.html')->assertOk();
            $sitemap->assertSee('/'.$file.'.html');
        }
        foreach ([
            'programs' => Program::class, 'retreats' => Retreat::class,
            'training' => TrainingProgram::class, 'blog' => Post::class,
        ] as $directory => $model) {
            foreach ($model::where('status', 'published')->pluck('slug') as $slug) {
                $path = "/$directory/$slug.html";
                $this->get($path)->assertOk();
                $sitemap->assertSee($path);
            }
        }
        $sitemap->assertDontSee('/home.html')->assertDontSee('listing-');
        $this->assertSame(6, Program::where('status', 'published')->count());
    }

    public function test_content_missing_in_early_import_is_available(): void
    {
        $this->get('/about.html')->assertSee('Rooted in Tradition');
        $this->get('/programs/sound-healing.html')->assertSee('singing bowls')->assertSee('Questions');
        $this->get('/retreats/himalayan-yoga-escape.html')->assertSee('Arrival')->assertSee('Inclusions');
        $this->get('/training/100-hour-yoga-training.html')->assertSee('A Typical Day')->assertSee('Eligibility');
        $this->get('/blog/the-art-of-daily-practice.html')->assertSee('five minutes of conscious breathing');
    }

    public function test_page_form_accepts_a_standalone_url_and_explains_program_urls(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $form = Livewire::actingAs($admin)->test(CreatePage::class)
            ->fillForm(['title' => 'Yoga & Wellness', 'slug' => 'programs/yoga-classes.html', 'status' => 'published'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'regex'])
            ->assertSee('URLs under /programs/ are managed in Programs.');

        $form->fillForm(['slug' => 'programs.html'])->call('create')
            ->assertHasFormErrors(['slug' => 'not_in']);

        $form->fillForm(['slug' => 'home-new-section'])->call('create')
            ->assertHasFormErrors(['slug' => 'doesnt_start_with']);

        $form->fillForm(['slug' => '/about.html'])->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        $form->fillForm(['slug' => '/yoga-wellness.html'])->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pages', ['slug' => 'yoga-wellness', 'title' => 'Yoga & Wellness']);
        $this->get('/yoga-wellness.html')->assertOk()->assertSee('Yoga & Wellness');
        $this->get('/')->assertDontSee('yoga-wellness.html">Yoga &amp; Wellness', false);
        $this->get('/programs/yoga-classes.html')->assertOk()->assertSee('Yoga Classes');
    }

    public function test_homepage_about_image_can_be_edited_with_its_reserved_slug(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $page = Page::where('slug', 'home-about')->firstOrFail();
        Storage::fake('public');
        $image = UploadedFile::fake()->image('about.jpg')->store('media', 'public');
        $body = str_replace('/assets/images/about/illustration-01.svg', '/storage/'.$image, $page->body);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($admin)->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['body' => $body])->call('save')->assertHasNoFormErrors();

        $this->assertSame('home-about', $page->refresh()->slug);
        $this->get('/')->assertOk()->assertSee('src="/storage/'.$image.'"', false);
    }

    public function test_menu_edits_in_filament_reach_public_pages(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $item = NavigationItem::where('import_key', 'nav-about')->firstOrFail();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditNavigationItem::class, ['record' => $item->getRouteKey()])
            ->assertFormSet(['target_type' => 'anchor', 'target_url' => '#about'])
            ->fillForm(['title' => 'Meet Nepal Yoga', 'display_order' => 3])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertSee('href="#about">Meet Nepal Yoga', false);
        $this->get('/contact.html')->assertSee('/#about">Meet Nepal Yoga', false);
        $item->refresh()->update(['visible' => false]);
        $this->get('/')->assertDontSee('Meet Nepal Yoga');
    }

    public function test_published_dropdown_links_validate_and_follow_cms_changes(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $parent = NavigationItem::where('import_key', 'nav-programs')->firstOrFail();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $form = Livewire::actingAs($admin)->test(CreateNavigationItem::class)->fillForm([
            'title' => 'Sound Healing Sessions',
            'parent_id' => $parent->id,
            'target_type' => 'page',
            'target_url' => 'programs/sound-healing.html',
            'status' => 'published',
        ]);
        $form->call('create')->assertHasFormErrors(['target_type']);

        $form->fillForm(['target_type' => 'anchor', 'target_url' => '#soundbath'])
            ->call('create')->assertHasFormErrors(['target_url'])
            ->assertSee('Choose a section that appears on the published homepage.');

        $parent->update(['visible' => false]);
        $form->fillForm(['target_url' => '#services-sound-healing'])
            ->call('create')->assertHasFormErrors(['parent_id']);

        $parent->update(['visible' => true]);
        $form->call('create')->assertHasNoFormErrors();

        $link = $parent->children()->where('title', 'Sound Healing Sessions')->firstOrFail();
        $homepage = $this->get('/')->assertOk();
        $document = HTMLDocument::createFromString($homepage->getContent(), LIBXML_NOERROR);
        $dropdownLinks = $document->querySelectorAll('#menu-'.$parent->id.' a[href="#services-sound-healing"]');
        $this->assertContains('Sound Healing Sessions', array_map(fn (Element $link): string => $link->textContent, iterator_to_array($dropdownLinks)));
        $this->get('/contact.html')->assertSee('/#services-sound-healing">Sound Healing Sessions</a>', false);

        Livewire::actingAs($admin)->test(EditNavigationItem::class, ['record' => $link->getRouteKey()])
            ->fillForm(['visible' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertDontSee('Sound Healing Sessions');
    }

    public function test_existing_header_links_scroll_to_available_homepage_sections_and_cards(): void
    {
        $homepage = $this->get('/')->assertOk();
        $document = HTMLDocument::createFromString($homepage->getContent(), LIBXML_NOERROR);
        $links = $document->querySelectorAll('#nav a[href]');
        $this->assertGreaterThan(0, $links->length);

        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            $this->assertStringStartsWith('#', $href);
            $this->assertNotNull($document->getElementById(substr($href, 1)), $href);
        }

        $homepage->assertSee('href="#services-yoga-classes">Yoga Classes', false)
            ->assertSee('href="#services-meditation-mindfulness">Meditation', false)
            ->assertSee('href="#training-100-hour-yoga-training">100-Hour', false)
            ->assertSee('/programs/sound-healing.html">View Details', false);
    }

    public function test_unpublished_content_is_absent_from_routes_menus_and_enquiries(): void
    {
        $retreat = Retreat::where('slug', 'himalayan-yoga-escape')->firstOrFail();
        $retreat->update(['title' => 'A private retreat name', 'status' => 'draft']);
        $post = Post::where('slug', 'the-art-of-daily-practice')->firstOrFail();
        $post->update(['status' => 'draft']);
        $page = Page::where('slug', 'about')->firstOrFail();
        $page->update(['status' => 'draft']);

        $this->get('/retreats/himalayan-yoga-escape.html')->assertNotFound();
        $this->get('/blog/the-art-of-daily-practice.html')->assertNotFound();
        $this->get('/about.html')->assertNotFound();
        $this->get('/')->assertDontSee('A private retreat name')
            ->assertDontSee('The Art of Daily Practice')
            ->assertSee('href="#about">About Us', false);
        Page::where('slug', 'home-about')->update(['status' => 'draft']);
        $this->get('/')->assertDontSee('href="#about">About Us', false);
        $this->get('/sitemap.xml')->assertDontSee('/retreats/himalayan-yoga-escape.html')
            ->assertDontSee('/blog/the-art-of-daily-practice.html')->assertDontSee('/about.html');

        $retreat->update(['status' => 'published']);
        $this->get('/programs.html')->assertSee('value="A private retreat name"', false);
    }

    public function test_import_reruns_preserve_edited_keys_and_content(): void
    {
        $gallery = GalleryItem::where('import_key', 'gal-1')->firstOrFail();
        $gallery->update(['image' => 'media/replacement.jpg']);
        $slide = HeroSlide::where('import_key', 'hero-1')->firstOrFail();
        $slide->update(['title' => 'An updated slide', 'cta_text' => null]);
        $article = Post::where('slug', 'the-art-of-daily-practice')->firstOrFail();
        $article->update(['slug' => 'edited-article', 'body' => 'Updated content']);
        $this->seed(ContentSeeder::class);
        $this->seed(ContentSeeder::class);

        $this->assertSame(6, GalleryItem::count());
        $this->assertSame(3, Post::count());
        $this->assertSame('media/replacement.jpg', $gallery->refresh()->image);
        $this->assertSame('An updated slide', $slide->refresh()->title);
        $this->assertNull($slide->cta_text);
        $this->assertSame('edited-article', $article->refresh()->slug);
        $this->assertSame('Updated content', $article->body);
    }

    public function test_import_upgrades_a_prior_cms_record_without_overwriting_copy(): void
    {
        $course = TrainingProgram::where('import_key', 't100')->firstOrFail();
        $course->forceFill([
            'import_key' => null,
            'slug' => 'training/100-hour-yoga-training.html',
            'body' => null,
            'curriculum' => null,
            'description' => 'Existing editor copy',
        ])->save();

        $this->seed(ContentSeeder::class);

        $course->refresh();
        $this->assertSame('t100', $course->import_key);
        $this->assertSame('100-hour-yoga-training', $course->slug);
        $this->assertSame('Existing editor copy', $course->description);
        $this->assertNotEmpty($course->curriculum);
        $this->get('/training/100-hour-yoga-training.html')->assertOk()->assertSee('Existing editor copy');
    }

    public function test_import_preserves_a_legacy_menu_moved_to_another_parent(): void
    {
        $programs = NavigationItem::where('import_key', 'nav-programs')->firstOrFail();
        $retreats = NavigationItem::where('import_key', 'nav-retreats')->firstOrFail();
        $programs->forceFill(['import_key' => null, 'parent_id' => $retreats->id])->save();

        $this->seed(ContentSeeder::class);
        $this->seed(ContentSeeder::class);

        $this->assertSame($retreats->id, $programs->refresh()->parent_id);
        $this->assertSame('nav-programs', $programs->import_key);
        $this->assertSame(1, NavigationItem::where('location', 'header')->where('target_url', 'programs.html')->count());
        $this->get('/')->assertSee('href="#services-sound-healing">Sound Healing</a>', false);
    }

    public function test_admin_login_is_branded_and_requires_panel_access(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Admin Sign In')
            ->assertSee('logo-standard-forest.svg')->assertSee('css/admin-login.css');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertForbidden();

        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_login_still_uses_the_filament_authentication_flow(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'incorrect'])
            ->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'password'])
            ->call('authenticate')->assertHasNoFormErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_password_reset_uses_confirmation_and_preserves_panel_access(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true, 'remember_token' => 'prior-token'])->save();
        $oldHash = $admin->password;

        $this->artisan('site:reset-admin-password', ['email' => $admin->email])
            ->expectsQuestion('New password', 'An updated password')
            ->expectsQuestion('Confirm new password', 'Does not match')
            ->assertFailed();
        $this->assertSame($oldHash, $admin->refresh()->password);

        $this->artisan('site:reset-admin-password', ['email' => $admin->email])
            ->expectsQuestion('New password', 'An updated password')
            ->expectsQuestion('Confirm new password', 'An updated password')
            ->assertSuccessful();

        $admin->refresh();
        $this->assertTrue(Hash::check('An updated password', $admin->password));
        $this->assertNull($admin->remember_token);
        $this->assertTrue($admin->is_admin);
    }

    public function test_filament_replaces_an_imported_gallery_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $image = GalleryItem::where('import_key', 'gal-1')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $editor = Livewire::actingAs($admin)->test(EditGalleryItem::class, ['record' => $image->getRouteKey()]);
        $editor->fillForm(['alt' => 'Updated alt text'])->call('save')->assertHasNoFormErrors();
        $this->assertStringStartsWith('assets/', $image->refresh()->image);

        $editor->set('data.image', [])
            ->set('data.image', [UploadedFile::fake()->image('replacement.jpg')])
            ->call('save')->assertHasNoFormErrors();

        $path = $image->refresh()->image;
        $this->assertStringStartsWith('media/', $path);
        Storage::disk('public')->assertExists($path);
        $this->get('/gallery.html')->assertSee('/storage/'.$path)->assertSee('Updated alt text');
    }

    public function test_gallery_item_can_choose_an_image_from_the_media_library(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/library-photo.jpg', 'fake image');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Media::create([
            'filename' => 'library-photo.jpg',
            'path' => 'media/library-photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 123,
        ]);
        $image = GalleryItem::where('import_key', 'gal-1')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditGalleryItem::class, ['record' => $image->getRouteKey()])
            ->fillForm(['media_path' => 'media/library-photo.jpg'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame('media/library-photo.jpg', $image->refresh()->image);
        $this->get('/gallery.html')->assertSee('/storage/media/library-photo.jpg');
    }

    public function test_homepage_journal_articles_can_be_chosen_on_the_journal_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $journal = Page::where('slug', 'home-journal')->firstOrFail();
        $first = Post::where('slug', 'the-art-of-daily-practice')->firstOrFail();
        $featured = Post::create([
            'title' => 'Featured Journal Story',
            'slug' => 'featured-journal-story',
            'excerpt' => 'A story chosen for the homepage.',
            'body' => '<p>Featured body.</p>',
            'image' => 'assets/images/blog/illustration-21.svg',
            'published_at' => now()->subYear(),
            'status' => 'published',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditPage::class, ['record' => $journal->getRouteKey()])
            ->fillForm(['journal_posts' => [$featured->id, $first->id]])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame(
            json_encode([$featured->id, $first->id]),
            Setting::where('key', 'home_journal_post_ids')->value('value'),
        );

        Livewire::test(EditPage::class, ['record' => $journal->getRouteKey()])
            ->assertFormSet(['journal_posts' => [$featured->id, $first->id]]);

        $this->get('/')->assertSee('Featured Journal Story')
            ->assertSee('The Art of Daily Practice')
            ->assertDontSee('Meditation for Beginners');

        $why = Page::where('slug', 'home-why')->firstOrFail();
        Livewire::test(EditPage::class, ['record' => $why->getRouteKey()])
            ->fillForm(['title' => $why->title])->call('save')->assertHasNoFormErrors();

        $this->assertSame(
            json_encode([$featured->id, $first->id]),
            Setting::where('key', 'home_journal_post_ids')->value('value'),
        );
    }

    public function test_homepage_immersive_background_can_be_chosen_from_the_media_library(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/immersive-photo.jpg', 'fake image');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Media::create([
            'filename' => 'immersive-photo.jpg',
            'path' => 'media/immersive-photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 123,
        ]);
        $page = Page::where('slug', 'home-immersive')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['immersive_background' => 'media/immersive-photo.jpg'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertStringContainsString('src="/storage/media/immersive-photo.jpg"', $page->refresh()->body);
        $this->get('/')->assertSee('src="/storage/media/immersive-photo.jpg"', false);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertFormSet(['immersive_background' => 'media/immersive-photo.jpg']);
    }

    public function test_retreat_gallery_images_can_be_chosen_from_the_media_library(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/retreat-gallery-one.jpg', 'fake image');
        Storage::disk('public')->put('media/retreat-gallery-two.jpg', 'fake image');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Media::create([
            'filename' => 'retreat-gallery-one.jpg',
            'path' => 'media/retreat-gallery-one.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 123,
        ]);
        Media::create([
            'filename' => 'retreat-gallery-two.jpg',
            'path' => 'media/retreat-gallery-two.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 124,
        ]);
        $retreat = Retreat::where('slug', 'himalayan-yoga-escape')->firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditRetreat::class, ['record' => $retreat->getRouteKey()])
            ->fillForm([
                'gallery_image_1' => 'media/retreat-gallery-one.jpg',
                'gallery_image_3' => 'media/retreat-gallery-two.jpg',
            ])
            ->call('save')->assertHasNoFormErrors();

        $body = $retreat->refresh()->body;
        $this->assertStringContainsString('src="/storage/media/retreat-gallery-one.jpg"', $body);
        $this->assertStringContainsString('src="/storage/media/retreat-gallery-two.jpg"', $body);
        $this->assertStringContainsString('src="/assets/images/other/illustration-17.svg"', $body);
        $this->get('/retreats/himalayan-yoga-escape.html')
            ->assertSee('src="/storage/media/retreat-gallery-one.jpg"', false)
            ->assertSee('src="/storage/media/retreat-gallery-two.jpg"', false);

        Livewire::test(EditRetreat::class, ['record' => $retreat->getRouteKey()])
            ->assertFormSet([
                'gallery_image_1' => 'media/retreat-gallery-one.jpg',
                'gallery_image_3' => 'media/retreat-gallery-two.jpg',
            ]);
    }

    public function test_blog_post_image_can_be_chosen_from_the_media_library(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/post-library-photo.jpg', 'fake image');
        Storage::disk('public')->put('media/post-second-photo.jpg', 'fake image');
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Media::create([
            'filename' => 'post-library-photo.jpg',
            'path' => 'media/post-library-photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 123,
        ]);
        Media::create([
            'filename' => 'post-second-photo.jpg',
            'path' => 'media/post-second-photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 124,
        ]);
        $post = Post::where('slug', 'the-art-of-daily-practice')->firstOrFail();
        $post->update(['image' => 'media/post-library-photo.jpg']);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditPost::class, ['record' => $post->getRouteKey()])
            ->assertFormSet(['media_path' => 'media/post-library-photo.jpg'])
            ->fillForm(['media_path' => 'media/post-second-photo.jpg'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame('media/post-second-photo.jpg', $post->refresh()->image);
        $this->get('/blog/the-art-of-daily-practice.html')->assertSee('/storage/media/post-second-photo.jpg');
    }

    public function test_media_uses_the_same_relative_url_for_previews_and_copying_into_pages(): void
    {
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($admin)->test(CreateMedia::class)
            ->set('data.path', [UploadedFile::fake()->image('homepage-about.jpg')])
            ->call('create')->assertHasNoFormErrors();

        $media = Media::sole();
        $publicUrl = '/storage/'.$media->path;
        Storage::disk('public')->assertExists($media->path);
        Livewire::test(ListMedia::class)->assertTableColumnFormattedStateSet('path', $publicUrl, $media);
        Livewire::test(ListMedia::class)->assertSeeHtml('src="'.$publicUrl.'"');
        Livewire::test(ListMedia::class)->assertSeeHtml('max-width: 250px');

        $editor = Livewire::test(EditMedia::class, ['record' => $media->getRouteKey()]);
        $upload = $editor->instance()->getSchema('form')->getComponent('path');
        $this->assertSame([$publicUrl], array_column($upload->getUploadedFiles(), 'url'));
    }

    public function test_header_shows_social_icons_and_uses_only_configured_links(): void
    {
        Setting::where('key', 'social')->update(['value' => json_encode([
            'instagram' => null,
            'facebook' => 'https://www.facebook.com/example',
            'youtube' => '#',
        ])]);

        foreach (['/', '/about.html'] as $path) {
            $response = $this->get($path)->assertOk();
            $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);
            $socials = $document->querySelector('.topbar .soc');

            $this->assertSame(3, $socials->querySelectorAll('svg')->length);
            $this->assertNotNull($socials->querySelector('span[aria-label="Instagram"] svg'));
            $this->assertNotNull($socials->querySelector('span[aria-label="YouTube"] svg'));
            $this->assertSame(1, $socials->querySelectorAll('a')->length);
            $this->assertSame('https://www.facebook.com/example', $socials->querySelector('a[aria-label="Facebook"]')?->getAttribute('href'));
        }
    }

    public function test_published_media_settings_and_safe_html_reach_public_site(): void
    {
        $image = GalleryItem::where('import_key', 'gal-1')->firstOrFail();
        $image->update(['image' => 'media/gallery-image.webp', 'alt' => 'Yoga session']);
        Setting::where('key', 'whatsapp')->update(['value' => '+977 9800000000']);
        $page = Page::where('slug', 'contact')->firstOrFail();
        $page->update(['body' => '<p class="note" onclick="alert(1)">Updated contact.</p><script>danger()</script>']);

        $this->get('/gallery.html')->assertSee('/storage/media/gallery-image.webp')->assertSee('Yoga session');
        $this->get('/contact.html')->assertSee('9779800000000')->assertSee('Updated contact.')
            ->assertDontSee('onclick="alert(1)"', false)->assertDontSee('danger()');
    }
}
