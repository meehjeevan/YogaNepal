<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\CmsSnapshotMigrationController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RetreatController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TrainingController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

if (env('VERCEL_ENV') === 'preview' && env('YOGA_MIGRATION_TOKEN')) {
    Route::post('/__deployment/cms/{action}', CmsSnapshotMigrationController::class)
        ->whereIn('action', ['initialize', 'files', 'content'])
        ->withoutMiddleware('web');
}

Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/admin-login.html', '/admin/login');
Route::get('/404.html', fn () => abort(404));

if (config('filesystems.disks.public.driver') === 'supabase') {
    Route::get('/storage/{path}', function (string $path) {
        $disk = Storage::disk('public');
        abort_unless($disk->fileExists($path), 404);

        return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(15)))
            ->header('Cache-Control', 'public, max-age=300, s-maxage=300');
    })->where('path', 'media/[a-zA-Z0-9/_-]+\.(?i:jpe?g|png|webp|gif|avif)')->withoutMiddleware('web');
}

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/about.html', [PageController::class, 'show'])->defaults('slug', 'about')->name('about');
Route::get('/contact.html', [PageController::class, 'show'])->defaults('slug', 'contact')->name('contact');
Route::get('/privacy-policy.html', [PageController::class, 'show'])->defaults('slug', 'privacy-policy')->name('privacy');
Route::get('/terms.html', [PageController::class, 'show'])->defaults('slug', 'terms')->name('terms');

Route::get('/programs.html', [ProgramController::class, 'index'])->name('programs.index');
Route::get('/programs/{slug}.html', [ProgramController::class, 'show'])->name('programs.show');

Route::get('/retreats.html', [RetreatController::class, 'index'])->name('retreats.index');
Route::get('/retreats/{slug}.html', [RetreatController::class, 'show'])->name('retreats.show');

Route::get('/teacher-training.html', [TrainingController::class, 'index'])->name('training.index');
Route::get('/training/{slug}.html', [TrainingController::class, 'show'])->name('training.show');

Route::get('/teachers.html', [TeacherController::class, 'index'])->name('teachers.index');

Route::get('/destinations.html', [DestinationController::class, 'index'])->name('destinations.index');

Route::get('/gallery.html', [GalleryController::class, 'index'])->name('gallery.index');

Route::get('/blog.html', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}.html', [BlogController::class, 'show'])->name('blog.show');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/{slug}.html', [PageController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('pages.show');
