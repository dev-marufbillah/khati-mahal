<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copies the images that live on the local public disk into Cloudinary.
 *
 * Needed once when a shop moves to a host with an ephemeral filesystem
 * (Vercel container): the files baked into the image are uploaded to
 * Cloudinary so the paths already stored in the database keep resolving after
 * MEDIA_DISK is switched to cloudinary.
 *
 * Safe to re-run: files already on Cloudinary are skipped unless --force.
 */
class MediaCloudinarySync extends Command
{
    protected $signature = 'media:cloudinary-sync
        {--dry-run : Only list what would be uploaded}
        {--force : Upload again even when the file already exists in Cloudinary}
        {--limit=0 : Stop after this many uploads (0 = no limit)}';

    protected $description = 'Upload local product, category and banner images to Cloudinary';

    public function handle(): int
    {
        $local = Storage::disk('public');

        if (! config('filesystems.disks.cloudinary.cloud_name')) {
            $this->components->error('CLOUDINARY_CLOUD_NAME is not set.');

            return self::FAILURE;
        }

        $cloud = Storage::disk('cloudinary');
        $files = collect($local->allFiles())
            ->filter(fn (string $f) => ! Str::startsWith($f, ['private/', '.git']))
            ->filter(fn (string $f) => preg_match('/\.(jpe?g|png|webp|gif|avif|svg)$/i', $f) === 1)
            ->values();

        $this->components->info($files->count().' local image(s) found on the public disk.');

        $uploaded = $existing = $failed = 0;
        $limit = (int) $this->option('limit');
        $dry = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        foreach ($files as $file) {
            if ($limit > 0 && $uploaded >= $limit) {
                $this->line('Limit reached ('.$limit.').');

                break;
            }

            try {
                if (! $force && $cloud->exists($file)) {
                    $existing++;

                    continue;
                }

                if ($dry) {
                    $this->line('would upload: '.$file);
                    $uploaded++;

                    continue;
                }

                $cloud->put($file, $local->get($file));

                // Trust but verify: an upload that never landed is a broken image
                // on the shop, so only a confirmed asset counts as uploaded.
                if (! $cloud->exists($file)) {
                    $failed++;
                    $this->components->warn('not stored: '.$file);

                    continue;
                }

                $uploaded++;
                $this->line('uploaded: '.$file);

                // Gentle pacing keeps the free plan's rate limit happy.
                usleep(120_000);
            } catch (Throwable $e) {
                $failed++;
                $this->components->warn('failed: '.$file.' — '.Str::limit($e->getMessage(), 160));
            }
        }

        $this->newLine();
        $this->components->twoColumnDetail('Uploaded', (string) $uploaded);
        $this->components->twoColumnDetail('Already on Cloudinary', (string) $existing);
        $this->components->twoColumnDetail('Failed', (string) $failed);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
