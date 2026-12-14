<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupabaseStorageTest extends TestCase
{
    public function test_cloud_disk_keeps_public_media_urls_and_signs_reads(): void
    {
        config([
            'filesystems.disks.public.driver' => 'supabase',
            'filesystems.disks.public.endpoint' => 'https://example.supabase.co',
            'filesystems.disks.public.key' => 'sb_secret_test',
            'filesystems.disks.public.bucket' => 'yoga-cms-media',
        ]);

        Http::preventStrayRequests()->fake([
            'example.supabase.co/storage/v1/object/yoga-cms-media/media/photo.webp' => Http::response(['Key' => 'yoga-cms-media/media/photo.webp']),
            'example.supabase.co/storage/v1/object/authenticated/yoga-cms-media/media/photo.webp' => Http::response('', 200, [
                'Content-Type' => 'image/webp',
                'Content-Length' => '12',
            ]),
            'example.supabase.co/storage/v1/object/sign/yoga-cms-media/media/photo.webp' => Http::response([
                'signedURL' => '/object/sign/yoga-cms-media/media/photo.webp?token=test',
            ]),
            'example.supabase.co/storage/v1/object/authenticated/yoga-cms-media/media/missing.webp' => Http::response('', 404),
        ]);

        $disk = Storage::disk('public');
        $this->assertTrue($disk->put('media/photo.webp', 'sample bytes'));
        $this->assertSame('/storage/media/photo.webp', $disk->url('media/photo.webp'));
        $this->assertSame(12, $disk->size('media/photo.webp'));
        $this->assertSame('image/webp', $disk->mimeType('media/photo.webp'));
        $this->assertFalse($disk->fileExists('media/missing.webp'));
        $this->assertSame(
            'https://example.supabase.co/storage/v1/object/sign/yoga-cms-media/media/photo.webp?token=test',
            $disk->temporaryUrl('media/photo.webp', now()->addMinutes(15)),
        );
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('apikey', 'sb_secret_test')
            && $request->hasHeader('Content-Type', 'image/webp')
            && $request->body() === 'sample bytes');
    }
}
