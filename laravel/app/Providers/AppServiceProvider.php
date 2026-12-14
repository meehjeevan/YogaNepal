<?php

namespace App\Providers;

use App\Support\SiteContent;
use App\Support\SupabaseStorageAdapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Storage::extend('supabase', function ($app, array $config): FilesystemAdapter {
            $adapter = new SupabaseStorageAdapter($config['endpoint'], $config['key'], $config['bucket']);

            return new FilesystemAdapter(new Filesystem($adapter), $adapter, $config);
        });

        View::composer('layouts.app', function (BladeView $view): void {
            $view->with(app(SiteContent::class)->layout(request()->routeIs('home')));
        });
    }
}
