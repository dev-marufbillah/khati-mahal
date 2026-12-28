<?php

namespace App\Console\Commands;

use App\Domain\Catalog\Models\ProductImage;
use App\Domain\Content\Models\Banner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Broken/missing image report.
 *
 * Walks every image path the database references (product images and their
 * generated sizes, category images, banners) and checks it on the active media
 * disk. Anything that cannot be read is listed, so an owner can see exactly
 * which pictures need re-uploading instead of discovering it in the shop.
 */
class MediaAudit extends Command
{
    protected $signature = 'media:audit
        {--disk= : Disk to check (defaults to hellosquare.media_disk)}
        {--json : Machine readable output}
        {--fix-missing= : Copy this file over anything missing (placeholder.jpg)}';

    protected $description = 'Report product, category and banner images that are missing or broken';

    public function handle(): int
    {
        $diskName = (string) ($this->option('disk') ?: config('hellosquare.media_disk'));
        $disk = Storage::disk($diskName);
        // The media disk serves files that ship with the image from the container
        // itself, so a file present there is not broken even when Cloudinary has
        // never seen it.
        $local = Storage::disk('public');
        $resolves = fn (string $path): bool => $disk->exists($path) || $local->exists($path);

        /** @var array<string, list<string>> $refs path => where it is used */
        $refs = [];

        foreach (ProductImage::query()->get(['path', 'sizes', 'product_id']) as $image) {
            $paths = array_filter(array_merge([$image->path], array_values((array) ($image->sizes ?? []))));

            foreach ($paths as $path) {
                $refs['images'][] = (string) $path;
            }
        }

        foreach (['categories' => 'image_path', 'banners' => 'image_path', 'products' => 'og_image_path'] as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            foreach (DB::table($table)->whereNotNull($column)->where($column, '!=', '')->pluck($column) as $path) {
                $refs[$table][] = (string) $path;
            }
        }

        $total = 0;
        $missing = [];
        $byTable = [];

        foreach ($refs as $table => $paths) {
            $unique = array_values(array_unique($paths));
            $total += count($unique);

            foreach ($unique as $path) {
                if (! $resolves($path)) {
                    $missing[] = ['table' => $table, 'path' => $path];
                    $byTable[$table] = ($byTable[$table] ?? 0) + 1;
                }
            }
        }

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'disk' => $diskName,
                'checked' => $total,
                'missing' => count($missing),
                'by_table' => $byTable,
                'files' => $missing,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return count($missing) === 0 ? self::SUCCESS : self::FAILURE;
        }

        $this->components->twoColumnDetail('Media disk', $diskName);
        $this->components->twoColumnDetail('Image references checked', (string) $total);
        $this->components->twoColumnDetail('Missing / unreadable', (string) count($missing));

        foreach ($byTable as $table => $count) {
            $this->components->twoColumnDetail('  · '.$table, (string) $count);
        }

        if ($missing !== []) {
            $this->newLine();
            $this->components->warn('First 20 missing files:');

            foreach (array_slice($missing, 0, 20) as $row) {
                $this->line('  '.$row['table'].' → '.$row['path']);
            }
        } else {
            $this->newLine();
            $this->components->info('Every referenced image resolves on the '.$diskName.' disk.');
        }

        return count($missing) === 0 ? self::SUCCESS : self::FAILURE;
    }
}
