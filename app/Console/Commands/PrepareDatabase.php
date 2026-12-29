<?php

namespace App\Console\Commands;

use Database\Seeders\CatalogSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\LocationSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Brings a persistent database up to date on container start.
 *
 * Runs `migrate --force` (additive only — never `migrate:fresh`), then the three
 * seeders as separate stages. Each stage guards itself and commits its own rows,
 * so a stage that is cut short by a container restart picks up where it stopped
 * instead of starting over, and a database that already has data is left alone.
 *
 * Progress is written to the `cache` table as plain text so it can be read from
 * outside the container if a stage ever fails.
 */
class PrepareDatabase extends Command
{
    protected $signature = 'shop:prepare-db';

    protected $description = 'Migrate (and seed once) the persistent database used by this deployment';

    /** @var list<string> */
    private array $lines = [];

    public function handle(): int
    {
        $this->note('start on '.$this->connectionLabel());

        $code = Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
        $this->note('migrate exit='.$code.' '.$this->lastLine());
        if ($code !== 0) {
            $this->flush();

            return self::FAILURE;
        }

        foreach ([LocationSeeder::class, ContentSeeder::class, CatalogSeeder::class] as $seeder) {
            try {
                Artisan::call('db:seed', ['--class' => $seeder, '--force' => true, '--no-interaction' => true]);
                $this->note(class_basename($seeder).' ok');
            } catch (\Throwable $e) {
                $this->note(class_basename($seeder).' FAILED: '.$e::class.': '.mb_substr($e->getMessage(), 0, 400));
            }
            $this->flush();
        }

        Artisan::call('storage:link', ['--force' => true]);
        $this->note('done: '.$this->counts());
        $this->flush();

        return self::SUCCESS;
    }

    private function note(string $line): void
    {
        $this->lines[] = now()->format('H:i:s').' '.$line;
        $this->line($line);
    }

    private function lastLine(): string
    {
        $out = trim(Artisan::output());
        $parts = preg_split('/\R/', $out) ?: [];

        return mb_substr((string) end($parts), 0, 200);
    }

    private function counts(): string
    {
        try {
            return sprintf(
                'categories=%d products=%d districts=%d pages=%d users=%d',
                DB::table('categories')->count(),
                DB::table('products')->count(),
                DB::table('districts')->count(),
                DB::table('pages')->count(),
                DB::table('users')->count(),
            );
        } catch (\Throwable) {
            return 'counts unavailable';
        }
    }

    /** Keep a plain-text trail in the database so a failure can be inspected later. */
    private function flush(): void
    {
        try {
            DB::table('cache')->updateOrInsert(
                ['key' => 'prepare-db.log'],
                ['value' => implode("\n", array_slice($this->lines, -40)), 'expiration' => now()->addDays(7)->getTimestamp()],
            );
        } catch (\Throwable) {
            // The log is a convenience; never let it break the boot.
        }
    }

    private function connectionLabel(): string
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $host = (string) config("database.connections.{$connection}.host");

        return $connection.($host ? ' @ '.$host : '').($database ? ' / '.basename($database) : '');
    }
}
