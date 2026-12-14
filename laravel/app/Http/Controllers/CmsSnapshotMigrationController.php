<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CmsSnapshotMigrationController extends Controller
{
    private const ExpiresAt = 1797238601;

    private const Tables = [
        'destinations', 'faqs', 'gallery_items', 'hero_slides', 'media', 'navigation_items', 'pages',
        'posts', 'programs', 'retreats', 'settings', 'teachers', 'testimonials', 'training_programs',
    ];

    private const ImageTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];

    public function __invoke(Request $request, string $action): JsonResponse
    {
        $token = env('YOGA_MIGRATION_TOKEN');

        abort_unless(
            env('VERCEL_ENV') === 'preview'
            && env('SUPABASE_PROJECT_REF') === 'ruutvomhjpyepjnpgoot'
            && time() < self::ExpiresAt
            && is_string($token) && strlen($token) >= 40
            && hash_equals($token, (string) $request->bearerToken()),
            404,
        );
        abort_unless(config('database.default') === 'pgsql' && config('database.connections.pgsql.search_path') === 'yoga_cms', 503);

        try {
            if ($action === 'initialize') {
                DB::statement('create schema if not exists yoga_cms');
                DB::statement('revoke all on schema yoga_cms from public');
            }

            if (Schema::hasTable('pages') && DB::table('pages')->exists()) {
                return response()->json(['error' => 'The destination already contains CMS content.'], 409);
            }

            return match ($action) {
                'initialize' => $this->initialize(),
                'files' => $this->upload($request),
                'content' => $this->import($request),
                default => abort(404),
            };
        } catch (HttpExceptionInterface $error) {
            throw $error;
        } catch (Throwable $error) {
            return response()->json([
                'stage' => $action,
                'error' => class_basename($error),
                'code' => $error instanceof QueryException ? ($error->errorInfo[0] ?? null) : null,
            ], 500);
        }
    }

    private function initialize(): JsonResponse
    {
        abort_unless(Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]) === 0, 500);

        $endpoint = config('filesystems.disks.public.endpoint');
        $key = config('filesystems.disks.public.key');
        $bucket = config('filesystems.disks.public.bucket');
        abort_unless(is_string($endpoint) && is_string($key) && $bucket === 'yoga-cms-media', 503);

        $headers = ['apikey' => $key];
        if (! str_starts_with($key, 'sb_secret_')) {
            $headers['Authorization'] = 'Bearer '.$key;
        }

        $storage = Http::baseUrl(rtrim($endpoint, '/').'/storage/v1')->withHeaders($headers)->timeout(15);
        $bucketInfo = $storage->get('bucket/'.$bucket);

        if ($bucketInfo->notFound() || (string) $bucketInfo->json('statusCode') === '404') {
            $created = $storage->post('bucket', [
                'id' => $bucket,
                'name' => $bucket,
                'public' => false,
                'file_size_limit' => 4194304,
                'allowed_mime_types' => self::ImageTypes,
            ]);

            if (! $created->successful()) {
                return response()->json(['stage' => 'create bucket', 'status' => $created->status()], 502);
            }
        } elseif (! $bucketInfo->successful() || $bucketInfo->json('public') !== false) {
            return response()->json(['stage' => 'inspect private bucket', 'status' => $bucketInfo->status()], 502);
        }

        return response()->json(['migrations' => DB::table('migrations')->count(), 'storage' => $bucket]);
    }

    private function upload(Request $request): JsonResponse
    {
        $files = $request->json('files');
        abort_unless(is_array($files) && $files !== [], 422);
        $disk = Storage::disk('public');
        $uploaded = 0;

        foreach ($files as $path => $file) {
            abort_unless(is_string($path) && preg_match('~^media/[a-zA-Z0-9/_-]+\.(?:jpe?g|png|webp|gif|avif)$~iD', $path), 422);
            abort_unless(is_array($file) && is_string($file['data'] ?? null) && is_string($file['sha256'] ?? null), 422);
            $bytes = base64_decode($file['data'], true);
            abort_unless(is_string($bytes) && strlen($bytes) <= 4194304 && hash_equals($file['sha256'], hash('sha256', $bytes)), 422);
            $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            abort_unless(in_array($mimeType, self::ImageTypes, true), 422);

            $disk->put($path, $bytes, ['mimetype' => $mimeType]);
            abort_unless(hash_equals($file['sha256'], hash('sha256', $disk->get($path))), 502);
            $uploaded++;
        }

        return response()->json(['verified_uploads' => $uploaded]);
    }

    private function import(Request $request): JsonResponse
    {
        $content = $request->json('content');
        $admin = $request->json('admin');
        abort_unless(is_array($content) && array_keys($content) === self::Tables, 422);
        abort_unless(
            is_array($admin)
            && is_string($admin['name'] ?? null)
            && filter_var($admin['email'] ?? '', FILTER_VALIDATE_EMAIL)
            && is_string($admin['password'] ?? null) && strlen($admin['password']) >= 24,
            422,
        );

        $counts = DB::transaction(function () use ($content, $admin): array {
            $counts = [];
            $parents = [];

            foreach ($content as $table => $rows) {
                abort_unless(is_array($rows), 422);

                if ($table === 'navigation_items') {
                    foreach ($rows as &$row) {
                        if (! empty($row['parent_id'])) {
                            $parents[$row['id']] = $row['parent_id'];
                            $row['parent_id'] = null;
                        }
                    }
                    unset($row);
                }

                if ($rows !== []) {
                    DB::table($table)->insert($rows);
                    $sequence = DB::selectOne("select pg_get_serial_sequence(?, 'id') as sequence", ['yoga_cms.'.$table]);

                    if ($sequence?->sequence) {
                        DB::select('select setval(cast(? as regclass), ?, true)', [$sequence->sequence, max(array_column($rows, 'id'))]);
                    }
                }
                $counts[$table] = DB::table($table)->count();
                abort_unless($counts[$table] === count($rows), 409);
            }

            foreach ($parents as $id => $parentId) {
                DB::table('navigation_items')->where('id', $id)->update(['parent_id' => $parentId]);
            }

            $user = new User;
            $user->forceFill([
                'name' => $admin['name'],
                'email' => $admin['email'],
                'password' => $admin['password'],
                'is_admin' => true,
            ])->save();

            return $counts;
        });

        return response()->json(['tables' => $counts, 'total' => array_sum($counts), 'admin_created' => true]);
    }
}
