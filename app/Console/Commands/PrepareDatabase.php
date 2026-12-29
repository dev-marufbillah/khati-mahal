<?php

namespace App\Console\Commands;

use App\Domain\Shipping\Models\District;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * Brings a persistent database up to date on container start.
 *
 * Runs `migrate --force` (additive only — never `migrate:fresh`, so existing
 * rows are never deleted) and seeds the shop once, only when the database is
 * still empty. Safe to run on every boot: migrations are idempotent and every
 * seeder bails out when its table already holds rows.
 */
class PrepareDatabase extends Command
{
    protected $signature = 'shop:prepare-db';

    protected $description = 'Migrate (and seed once) the persistent database used by this deployment';

    public function handle(): int
    {
        $this->info('Preparing the database ('.$this->connectionLabel().')…');

        $migrate = Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
        $this->line(trim(Artisan::output()));
        if ($migrate !== 0) {
            $this->error('Migration failed — the shop keeps whatever schema it already had.');

            return self::FAILURE;
        }

        try {
            $empty = District::query()->doesntExist();
        } catch (\Throwable $e) {
            $empty = true; // tables just created
        }

        if ($empty) {
            $this->info('Empty database: seeding roles, locations, starter pages and the catalog…');
            Artisan::call('db:seed', ['--force' => true, '--no-interaction' => true]);
            $this->line(trim(Artisan::output()));
        } else {
            $this->info('Database already has data: nothing to seed.');
        }

        Artisan::call('storage:link', ['--force' => true]);

        $this->info('Database ready.');

        return self::SUCCESS;
    }

    private function connectionLabel(): string
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $host = (string) config("database.connections.{$connection}.host");

        return $connection.($host ? ' @ '.$host : '').($database ? ' / '.basename($database) : '');
    }
}
