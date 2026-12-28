<?php

namespace App\Domain\Media\Cloudinary;

use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToDeleteFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToWriteFile;

/**
 * Laravel/Flysystem disk backed by Cloudinary.
 *
 * Paths stay exactly as the application already stores them
 * (`products/2026/12/<hex>-card.webp`), so the database needs no migration:
 * Cloudinary stores the file under the path without its extension and the
 * delivery URL adds it back, keeping `Storage::disk(...)->url($path)` correct.
 *
 * Reads fall back to the local `storage/app/public` copy, so images baked into
 * the Docker image keep working until they are synced to Cloudinary.
 */
class CloudinaryAdapter implements FilesystemAdapter
{
    public function __construct(
        private readonly CloudinaryClient $client,
        private readonly string $localFallbackRoot = '',
        private readonly string $transform = '',
        private readonly string $fallbackUrl = '',
    ) {}

    public function fileExists(string $path): bool
    {
        // Only Cloudinary counts as "exists": the local copy is a read fallback,
        // and treating it as present made media:cloudinary-sync skip every file.
        return $this->client->exists($path);
    }

    public function directoryExists(string $path): bool
    {
        return is_dir($this->localPath($path));
    }

    public function write(string $path, string $contents, Config $config): void
    {
        if (! $this->client->configured()) {
            throw UnableToWriteFile::atLocation($path, 'Cloudinary credentials are not configured.');
        }

        try {
            $this->client->upload($path, $contents, $this->mimeTypeFor($path));
        } catch (\Throwable $e) {
            throw UnableToWriteFile::atLocation($path, $e->getMessage());
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $data = is_resource($contents) ? (string) stream_get_contents($contents) : (string) $contents;
        $this->write($path, $data, $config);
    }

    public function read(string $path): string
    {
        $body = $this->client->fetch($path);

        if ($body !== null) {
            return $body;
        }

        $local = $this->localPath($path);

        if (is_file($local)) {
            return (string) file_get_contents($local);
        }

        throw UnableToReadFile::fromLocation($path, 'Not found on Cloudinary or the local fallback disk.');
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'r+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $ok = $this->client->destroy($path);
        $local = $this->localPath($path);

        if (is_file($local)) {
            @unlink($local);
            $ok = true;
        }

        if (! $ok) {
            throw UnableToDeleteFile::atLocation($path);
        }
    }

    public function deleteDirectory(string $path): void
    {
        foreach ($this->client->list(trim($path, '/')) as $resource) {
            $this->client->destroy($this->client->pathFromPublicId((string) ($resource['public_id'] ?? '')));
        }
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Cloudinary creates folders implicitly on upload.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // Delivery is public by default for this account.
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, visibility: 'public');
    }

    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path, mimeType: $this->mimeTypeFor($path));
    }

    public function lastModified(string $path): FileAttributes
    {
        $local = $this->localPath($path);
        $time = is_file($local) ? (int) filemtime($local) : time();

        return new FileAttributes($path, lastModified: $time);
    }

    public function fileSize(string $path): FileAttributes
    {
        $local = $this->localPath($path);

        return new FileAttributes($path, fileSize: is_file($local) ? (int) filesize($local) : 0);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        foreach ($this->client->list(trim($path, '/')) as $resource) {
            $publicId = (string) ($resource['public_id'] ?? '');

            if ($publicId === '') {
                continue;
            }

            yield new FileAttributes(
                path: $this->client->pathFromPublicId($publicId),
                fileSize: isset($resource['bytes']) ? (int) $resource['bytes'] : null,
                lastModified: isset($resource['created_at']) ? (int) strtotime((string) $resource['created_at']) : null,
                mimeType: isset($resource['format']) ? 'image/'.$resource['format'] : null,
            );
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->write($destination, $this->read($source), $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->write($destination, $this->read($source), $config);
    }

    /** Delivery URL used by Storage::disk('cloudinary')->url($path). */
    public function getUrl(string $path): string
    {
        return $this->url($path);
    }

    /**
     * Files shipped inside the image (demo catalogue, imported media) are served
     * from the container itself: they always exist, and a stat is cheaper than a
     * CDN round-trip. Anything written at runtime exists only in Cloudinary, so
     * that is where the URL points — which is what makes admin uploads survive a
     * container restart.
     */
    public function url(string $path): string
    {
        $local = $this->localPath($path);

        if ($local !== '' && is_file($local) && $this->fallbackUrl !== '') {
            return rtrim($this->fallbackUrl, '/').'/'.ltrim($path, '/');
        }

        return $this->client->url($this->client->publicId($path), $this->transform);
    }

    private function localPath(string $path): string
    {
        return $this->localFallbackRoot !== ''
            ? rtrim($this->localFallbackRoot, '/').'/'.ltrim($path, '/')
            : '';
    }

    private function mimeTypeFor(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'avif' => 'image/avif',
            'pdf' => 'application/pdf',
            default => 'image/webp',
        };
    }
}
