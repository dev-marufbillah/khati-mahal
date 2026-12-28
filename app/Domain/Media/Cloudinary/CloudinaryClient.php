<?php

namespace App\Domain\Media\Cloudinary;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Small, dependency-free client for the Cloudinary upload/destroy REST API.
 *
 * The official SDK is not installed on purpose: Vercel builds run
 * `composer install --no-dev` from the committed lock file, so adding a package
 * would mean regenerating composer.lock. Everything we need (signed upload,
 * signed destroy, delivery URL, Admin API listing) is three HTTP calls.
 */
class CloudinaryClient
{
    public function __construct(
        private readonly string $cloudName,
        private readonly string $apiKey,
        private readonly string $apiSecret,
        private readonly string $uploadFolder = '',
    ) {}

    public function cloudName(): string
    {
        return $this->cloudName;
    }

    public function configured(): bool
    {
        return $this->cloudName !== '' && $this->apiKey !== '' && $this->apiSecret !== '';
    }

    /** Public delivery URL. Cloudinary resolves the trailing extension to the format. */
    public function url(string $publicId, string $transform = ''): string
    {
        $base = 'https://res.cloudinary.com/'.$this->cloudName.'/image/upload';
        $path = ltrim(($transform !== '' ? trim($transform, '/').'/' : '').$publicId, '/');

        return $base.'/'.$path;
    }

    /**
     * Upload raw bytes under an explicit public id (extension is dropped: Cloudinary
     * keeps the format itself, and the delivery URL rebuilds it).
     *
     * @return array{public_id: string, url: string, bytes: int, format: string|null}
     */
    public function upload(string $path, string $contents, string $mimeType = 'image/webp'): array
    {
        $publicId = $this->publicId($path);
        $timestamp = time();

        $params = [
            'invalidate' => 'true',
            'overwrite' => 'true',
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];

        $payload = [
                ['name' => 'file', 'contents' => 'data:'.$mimeType.';base64,'.base64_encode($contents)],
                ['name' => 'api_key', 'contents' => $this->apiKey],
                ['name' => 'timestamp', 'contents' => (string) $timestamp],
                ['name' => 'public_id', 'contents' => $publicId],
                ['name' => 'overwrite', 'contents' => 'true'],
                ['name' => 'invalidate', 'contents' => 'true'],
                ['name' => 'signature', 'contents' => $this->signature($params)],
        ];

        $json = [];
        $lastError = '';

        // Three attempts with a short backoff: a burst of uploads can hit the
        // account's rate limit, and a dropped connection should not lose a file.
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $response = Http::asMultipart()->timeout(60)->post($this->endpoint('upload'), $payload);

                if ($response->successful()) {
                    $json = (array) ($response->json() ?? []);

                    break;
                }

                $lastError = $response->status().' '.substr((string) $response->body(), 0, 300);
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
            }

            usleep(400_000 * $attempt);
        }

        if ($json === []) {
            throw new CloudinaryException('Upload failed for '.$path.': '.$lastError);
        }

        return [
            'public_id' => (string) ($json['public_id'] ?? $publicId),
            'url' => (string) ($json['secure_url'] ?? $this->url($publicId)),
            'bytes' => (int) ($json['bytes'] ?? strlen($contents)),
            'format' => isset($json['format']) ? (string) $json['format'] : null,
        ];
    }

    /** Delete by stored path (public id is derived the same way as on upload). */
    public function destroy(string $path): bool
    {
        $timestamp = time();
        $params = [
            'invalidate' => 'true',
            'public_id' => $this->publicId($path),
            'timestamp' => $timestamp,
        ];

        try {
            $response = Http::asMultipart()
                ->timeout(30)
                ->post($this->endpoint('destroy'), [
                    ['name' => 'api_key', 'contents' => $this->apiKey],
                    ['name' => 'timestamp', 'contents' => (string) $timestamp],
                    ['name' => 'public_id', 'contents' => $params['public_id']],
                    ['name' => 'invalidate', 'contents' => 'true'],
                    ['name' => 'signature', 'contents' => $this->signature($params)],
                ]);
        } catch (Throwable) {
            return false;
        }

        return $response->successful() && (($response->json('result') ?? '') === 'ok');
    }

    /** True when Cloudinary already holds this asset (HEAD on the delivery URL). */
    public function exists(string $path): bool
    {
        try {
            return Http::timeout(15)->head($this->url($this->publicId($path)))->successful();
        } catch (Throwable) {
            return false;
        }
    }

    public function fetch(string $path): ?string
    {
        try {
            $response = Http::timeout(30)->get($this->url($this->publicId($path)));

            return $response->successful() ? $response->body() : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Files under a prefix, from the Admin API (basic auth).
     *
     * @return list<array{public_id: string, bytes: int, created_at: string}>
     */
    public function list(string $prefix = '', int $max = 500): array
    {
        try {
            $response = Http::withBasicAuth($this->apiKey, $this->apiSecret)
                ->timeout(30)
                ->get('https://api.cloudinary.com/v1_1/'.$this->cloudName.'/resources/image', [
                    'prefix' => $prefix,
                    'max_results' => $max,
                ]);
        } catch (Throwable) {
            return [];
        }

        return $response->successful() ? ($response->json('resources') ?? []) : [];
    }

    /** Cloudinary public id: the stored path without its file extension. */
    public function publicId(string $path): string
    {
        $clean = ltrim($path, '/');
        $clean = preg_replace('/\.[A-Za-z0-9]{1,5}$/', '', $clean) ?? $clean;

        return $this->uploadFolder !== '' ? trim($this->uploadFolder, '/').'/'.$clean : $clean;
    }

    /** Stored path back from a public id (symmetry helper for listing/repair). */
    public function pathFromPublicId(string $publicId): string
    {
        $prefix = $this->uploadFolder !== '' ? trim($this->uploadFolder, '/').'/' : '';

        return $prefix !== '' && str_starts_with($publicId, $prefix) ? substr($publicId, strlen($prefix)) : $publicId;
    }

    private function endpoint(string $action): string
    {
        return 'https://api.cloudinary.com/v1_1/'.$this->cloudName.'/image/'.$action;
    }

    /** Cloudinary signature: sha1 of the alphabetically sorted params + api secret. */
    private function signature(array $params): string
    {
        ksort($params);
        $pairs = [];

        foreach ($params as $key => $value) {
            $pairs[] = $key.'='.$value;
        }

        return sha1(implode('&', $pairs).$this->apiSecret);
    }
}
