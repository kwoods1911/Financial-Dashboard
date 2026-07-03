<?php

namespace App\Console\Commands;

use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FetchExchangeRates extends Command
{
    protected $signature = 'rates:fetch';
    protected $description = 'Fetch latest exchange rates from Frankfurter and cache them';

    public function handle(): int
    {
        $this->info('Fetching exchange rates from Frankfurter...');

        // Frankfurter gives rates relative to a base. We ask for USD as base,
        // which returns "1 USD = X foreign". We need the inverse (foreign → USD).
        $response = Http::timeout(10)->get('https://api.frankfurter.app/latest', [
            'base' => 'USD',
        ]);

        if ($response->failed()) {
            $this->error('Frankfurter request failed: HTTP '.$response->status());
            return self::FAILURE;
        }

        $data  = $response->json();
        $rates = $data['rates'] ?? null;

        if (! is_array($rates) || empty($rates)) {
            $this->error('Unexpected response shape from Frankfurter.');
            return self::FAILURE;
        }

        $now = now();

        // USD → USD is always 1.0; Frankfurter won't include the base itself.
        ExchangeRate::updateOrCreate(
            ['currency' => 'USD'],
            ['rate_to_usd' => 1.0, 'fetched_at' => $now],
        );

        foreach ($rates as $currency => $usdToForeign) {
            // Frankfurter returns "1 USD = $usdToForeign FOREIGN".
            // We want "1 FOREIGN = ? USD", which is the inverse.
            if (! is_numeric($usdToForeign) || $usdToForeign == 0) {
                continue; // skip anything malformed
            }

            ExchangeRate::updateOrCreate(
                ['currency' => $currency],
                ['rate_to_usd' => 1 / $usdToForeign, 'fetched_at' => $now],
            );
        }

        $count = ExchangeRate::count();
        $this->info("Done. {$count} currencies cached.");

        return self::SUCCESS;
    }
}