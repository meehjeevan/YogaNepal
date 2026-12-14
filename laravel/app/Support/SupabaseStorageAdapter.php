<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCheckFileExistence;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;
use RuntimeException;
use Symfony\Component\Mime\MimeTypes;

class SupabaseStorageAdapter implements FilesystemAdapter
{
    public function __construct(
        private string $endpoint,
        private string $key,
        private string $bucket,
    ) {}

    public function fileExists(string $path): bool
    {
        $response = $this->request('HEAD', $this->object('object/authenticated', $path));

        if ($response->notFound()) {
            return false;
        }
        if ($response->failed()) {
            throw new UnableToCheckFileExistence("Storage returned HTTP {$response->status()}.");
        }

        return true;
    }

    public function directoryExists(string $path): bool
    {
        foreach ($this->listContents($path, false) as $item) {
            return true;
        }

        return false;
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $this->upload($path, $contents, $config);
    }

    /** @param resource $contents */
    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->upload($path, $contents, $config);
    }

    public function read(string $path): string
    {
        return $this->download($path)->body();
    }

    /** @return resource */
    public function readStream(string $path)
    {
        $stream = $this->download($path, true)->toPsrResponse()->getBody()->detach();

        if (! is_resource($stream)) {
            throw UnableToReadFile::fromLocation($path);
        }

        return $stream;
    }

    public function delete(string $path): void
    {
        $response = $this->request('DELETE', 'object/'.$this->bucket, ['json' => ['prefixes' => [$path]]]);

        if ($response->failed() && ! $response->notFound()) {
            throw UnableToDeleteFile::atLocation($path, "Storage returned HTTP {$response->status()}.");
        }
    }

    public function deleteDirectory(string $path): void
    {
        foreach ($this->listContents($path, true) as $item) {
            $this->delete($item->path());
        }
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Object storage represents directories as prefixes.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        if ($visibility !== $this->visibility($path)->visibility()) {
            throw UnableToSetVisibility::atLocation($path, 'Access is determined by the storage path.');
        }
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, visibility: str_starts_with($path, 'media/') ? 'public' : 'private');
    }

    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path, mimeType: $this->metadata($path)->header('Content-Type'));
    }

    public function lastModified(string $path): FileAttributes
    {
        $modified = strtotime($this->metadata($path)->header('Last-Modified') ?? '');

        if ($modified === false) {
            throw UnableToRetrieveMetadata::lastModified($path);
        }

        return new FileAttributes($path, lastModified: $modified);
    }

    public function fileSize(string $path): FileAttributes
    {
        $size = $this->metadata($path)->header('Content-Length');

        if (! is_string($size) || ! ctype_digit($size)) {
            throw UnableToRetrieveMetadata::fileSize($path);
        }

        return new FileAttributes($path, fileSize: (int) $size);
    }

    /** @return iterable<FileAttributes|DirectoryAttributes> */
    public function listContents(string $path, bool $deep): iterable
    {
        $pageSize = 100;
        $prefix = $path === '' ? '' : rtrim($path, '/').'/';

        for ($offset = 0; ; $offset += $pageSize) {
            $response = $this->request('POST', 'object/list/'.$this->bucket, ['json' => [
                'prefix' => rtrim($path, '/'),
                'limit' => $pageSize,
                'offset' => $offset,
                'sortBy' => ['column' => 'name', 'order' => 'asc'],
            ]]);
            $entries = $response->json();

            if (! $response->successful() || ! is_array($entries)) {
                throw new RuntimeException("Could not list storage objects (HTTP {$response->status()}).");
            }

            foreach ($entries as $entry) {
                $entryPath = $prefix.$entry['name'];

                if (isset($entry['id'])) {
                    yield new FileAttributes($entryPath);
                } elseif ($deep) {
                    yield from $this->listContents($entryPath, true);
                } else {
                    yield new DirectoryAttributes($entryPath);
                }
            }

            if (count($entries) < $pageSize) {
                return;
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $stream = $this->readStream($source);

        try {
            $this->writeStream($destination, $stream, $config);
        } finally {
            fclose($stream);
        }
    }

    public function getUrl(string $path): string
    {
        return '/storage/'.$this->encodePath($path);
    }

    public function getTemporaryUrl(string $path, DateTimeInterface $expiration): string
    {
        $response = $this->request('POST', $this->object('object/sign', $path), ['json' => [
            'expiresIn' => max(1, $expiration->getTimestamp() - time()),
        ]]);
        $url = $response->json('signedURL');

        if (! $response->successful() || ! is_string($url) || ! str_starts_with($url, '/object/sign/')) {
            throw UnableToReadFile::fromLocation($path, "Storage returned HTTP {$response->status()}.");
        }

        return rtrim($this->endpoint, '/').'/storage/v1'.$url;
    }

    /** @param string|resource $contents */
    private function upload(string $path, $contents, Config $config): void
    {
        $mimeTypes = MimeTypes::getDefault()->getMimeTypes(strtolower(pathinfo($path, PATHINFO_EXTENSION)));
        $response = $this->request('POST', $this->object('object', $path), [
            'body' => $contents,
            'headers' => [
                'Content-Type' => $config->get('mimetype') ?? $mimeTypes[0] ?? 'application/octet-stream',
                'x-upsert' => 'true',
            ],
        ]);

        if (! $response->successful()) {
            throw UnableToWriteFile::atLocation($path, "Storage returned HTTP {$response->status()}.");
        }
    }

    private function download(string $path, bool $stream = false): Response
    {
        $response = $this->request('GET', $this->object('object/authenticated', $path), ['stream' => $stream]);

        if (! $response->successful()) {
            throw UnableToReadFile::fromLocation($path, "Storage returned HTTP {$response->status()}.");
        }

        return $response;
    }

    private function metadata(string $path): Response
    {
        $response = $this->request('HEAD', $this->object('object/authenticated', $path));

        if (! $response->successful()) {
            throw UnableToRetrieveMetadata::create($path, 'headers', "Storage returned HTTP {$response->status()}.");
        }

        return $response;
    }

    private function object(string $prefix, string $path): string
    {
        return $prefix.'/'.$this->bucket.'/'.$this->encodePath($path);
    }

    private function encodePath(string $path): string
    {
        return implode('/', array_map(rawurlencode(...), explode('/', $path)));
    }

    /** @param array<string, mixed> $options */
    private function request(string $method, string $path, array $options = []): Response
    {
        $headers = ['apikey' => $this->key];

        if (! str_starts_with($this->key, 'sb_secret_')) {
            $headers['Authorization'] = 'Bearer '.$this->key;
        }

        return Http::baseUrl(rtrim($this->endpoint, '/').'/storage/v1')
            ->withHeaders($headers)
            ->withoutRedirecting()
            ->connectTimeout(5)
            ->timeout(20)
            ->send($method, $path, $options);
    }
}
