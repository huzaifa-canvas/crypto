<?php

namespace App\Console\Commands;

use App\Services\Payments\PriceTiers;
use Illuminate\Console\Command;

/**
 * App Store Connect / Google Play / RevenueCat mein banane wale consumable products ki list (CSV).
 *   php artisan revenuecat:tiers                       → screen par
 *   php artisan revenuecat:tiers --file=tiers.csv      → file mein
 */
class ExportPriceTiers extends Command
{
    protected $signature = 'revenuecat:tiers {--file= : CSV file path}';

    protected $description = 'List the consumable in-app products (price tiers) to create in the stores and RevenueCat';

    public function handle(): int
    {
        $rows = ["product_id,type,price_usd,reference_name"];
        foreach (range(PriceTiers::step(), PriceTiers::max(), PriceTiers::step()) as $amount) {
            $rows[] = sprintf('%s,consumable,%d.00,Payment $%d', PriceTiers::productId($amount), $amount, $amount);
        }

        if ($file = $this->option('file')) {
            file_put_contents($file, implode(PHP_EOL, $rows) . PHP_EOL);
            $this->info(count($rows) - 1 . " products written to {$file}");
        } else {
            $this->line(implode(PHP_EOL, $rows));
        }

        return self::SUCCESS;
    }
}
