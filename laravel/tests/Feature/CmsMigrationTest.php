<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\GalleryItems\Pages\EditGalleryItem;
use App\Filament\Resources\NavigationItems\Pages\EditNavigationItem;
use App\Models\GalleryItem;
use App\Models\HeroSlide;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Retreat;
use App\Models\Setting;
use App\Models\TrainingProgram;
use App\Models\User;
use Database\Seeders\ContentSeeder;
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
            ->assertSee('id="bform"', false);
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

    public function test_menu_edits_in_filament_reach_public_pages(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $item = NavigationItem::where('import_key', 'nav-about')->firstOrFail();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($admin)->test(EditNavigationItem::class, ['record' => $item->getRouteKey()])
            ->fillForm(['title' => 'Meet Nepal Yoga', 'display_order' => 3])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertSee('href="#about">Meet Nepal Yoga', false);
        $this->get('/contact.html')->assertSee('/about.html">Meet Nepal Yoga', false);
        $item->refresh()->update(['visible' => false]);
        $this->get('/')->assertDontSee('Meet Nepal Yoga');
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
            ->assertDontSee('href="#about">About Us', false);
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
