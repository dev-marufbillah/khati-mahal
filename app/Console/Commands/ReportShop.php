<?php

namespace App\Console\Commands;

use App\Domain\Updates\ShopReport;
use Illuminate\Console\Command;

class ReportShop extends Command
{
    protected $signature = 'hellosquare:report-shop {--show : Only show what would be sent}';

    protected $description = 'Send the optional shop address and version report to the configured project registry';

    public function handle(ShopReport $report): int
    {
        if ($this->option('show')) {
            $payload = $report->payload();
            $this->line($payload === null ? 'Nothing is sent from this shop.' : (string) json_encode($payload, JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }
        $this->line($report->send() ? 'Sent.' : 'Nothing sent.');

        return self::SUCCESS;
    }
}
