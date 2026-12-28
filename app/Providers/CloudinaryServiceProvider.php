<?php

namespace App\Providers;

use App\Domain\Media\Cloudinary\CloudinaryAdapter;
use App\Domain\Media\Cloudinary\CloudinaryClient;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

/**
 * Registers the `cloudinary` filesystem driver.
 *
 * Enabled by setting MEDIA_DISK=cloudinary and the three CLOUDINARY_* variables.
 * Nothing changes for shops that keep MEDIA_DISK=public: the driver is only
 * built when a disk asks for it.
 */
class CloudinaryServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Storage::extend('cloudinary', function ($app, array $config) {
            $client = new CloudinaryClient(
                (string) ($config['cloud_name'] ?? ''),
                (string) ($config['api_key'] ?? ''),
                (string) ($config['api_secret'] ?? ''),
                (string) ($config['folder'] ?? ''),
            );

            $adapter = new CloudinaryAdapter(
                $client,
                (string) ($config['local_fallback'] ?? ''),
                (string) ($config['transform'] ?? ''),
                (string) ($config['fallback_url'] ?? ''),
            );

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
