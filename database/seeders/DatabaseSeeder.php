<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{


    private const COUNTRY_WEIGHTS = ['US' => 350, 'GB' => 150, 'CA' => 120, 'DE' => 100,        'FR' => 40,  'AU' => 35,  'JP' => 30,  'NL' => 20,        'SE' => 15,  'IT' => 15,  'ES' => 12,  'BR' => 10,        'MX' => 10,  'IN' => 10,  'SG' => 8,   'CH' => 8,        'NO' => 7,   'DK' => 7,   'PL' => 6,   'NZ' => 5,        'ZA' => 4,   'AR' => 4,   'KR' => 4,   'PT' => 3,   'BE' => 3,];
    // Maps country code → native currency. Unlisted countries fall back to USD.
    private const COUNTRY_CURRENCY = [
        'US' => 'USD',
        'GB' => 'GBP',
        'CA' => 'CAD',
        'DE' => 'EUR',
        'FR' => 'EUR',
        'AU' => 'AUD',
        'JP' => 'JPY',
        'NL' => 'EUR',
        'SE' => 'SEK',
        'IT' => 'EUR',
        'ES' => 'EUR',
        'BR' => 'BRL',
        'MX' => 'MXN',
        'IN' => 'INR',
        'SG' => 'SGD',
        'CH' => 'CHF',
        'NO' => 'NOK',
        'DK' => 'DKK',
        'PL' => 'PLN',
        'NZ' => 'NZD',
        'ZA' => 'ZAR',
        'AR' => 'ARS',
        'KR' => 'KRW',
        'PT' => 'EUR',
        'BE' => 'EUR',
    ];

    private const PRODUCT_NAMES = [
        'Electronics'   => ['Wireless Earbuds', 'USB-C Hub', 'Mechanical Keyboard', 'Portable SSD', '4K Webcam', 'Noise-Cancelling Headphones', 'Smart Plug', 'Bluetooth Speaker'],
        'Clothing'      => ['Merino Wool Sweater', 'Oxford Shirt', 'Slim Chinos', 'Rain Jacket', 'Leather Belt', 'Cotton Hoodie', 'Wool Socks', 'Denim Jacket'],
        'Food'          => ['Single-Origin Coffee', 'Extra Virgin Olive Oil', 'Dark Chocolate Bar', 'Sea Salt Flakes', 'Herbal Tea Sampler', 'Aged Balsamic', 'Raw Honey', 'Artisan Pasta'],
        'Books'         => ['Design Patterns', 'Clean Architecture', 'The Pragmatic Programmer', 'Refactoring', 'Domain-Driven Design', 'Working Effectively with Legacy Code', 'The Mythical Man-Month', 'Code Complete'],
        'Software'      => ['Pro License', 'Team Plan', 'Analytics Add-on', 'API Access Tier', 'Cloud Backup', 'Priority Support', 'Advanced Reporting', 'SSO Integration'],
        'Home & Garden' => ['Standing Desk', 'LED Desk Lamp', 'Ceramic Planter Set', 'Storage Bins', 'Wool Throw Blanket', 'Cast Iron Skillet', 'Bamboo Cutting Board', 'Watering Can'],
    ];

    private const CATEGORIES = [
        'Electronics',
        'Clothing',
        'Food',
        'Books',
        'Software',
        'Home & Garden',
    ];

    public function run(): void
    {
        // Ensure MySQL session is UTC so generated timestamps are never in a DST gap
        DB::statement("SET time_zone = '+00:00'");

        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        $products  = $this->seedProducts();
        $customers = $this->seedCustomers();
        $this->seedOrders($products, $customers);

        User::factory()->create([
            'name'  => 'Demo User',
            'email' => 'demo@atlanticanalytics.com',
            'password' => bcrypt('demo-password-not-used-for-login'),
        ]);
    }

    // -------------------------------------------------------------------------
    // Products
    // -------------------------------------------------------------------------

    private function seedProducts(): array
    {
        $this->command?->info('Seeding 50 products...');

        $products = [];
        $catCount = count(self::CATEGORIES);
        $nameCounters = array_fill_keys(self::CATEGORIES, 0);

        for ($i = 0; $i < 50; $i++) {
            $category = self::CATEGORIES[$i % $catCount];

            $price = $i < 40
                ? fake()->randomFloat(2, 10, 80)
                : fake()->randomFloat(2, 200, 500);

            $products[] = Product::factory()->create([
                'name'     => $this->productName($category, $nameCounters[$category]++),
                'category' => $category,
                'price'    => round($price, 2),
            ]);
        }

        return $products;
    }

    /** Returns a product name for the category, cycling through the pool by index. */
    private function productName(string $category, int $index): string
    {
        $pool = self::PRODUCT_NAMES[$category] ?? ['Product'];
        return $pool[$index % count($pool)];
    }

    // -------------------------------------------------------------------------
    // Customers
    // -------------------------------------------------------------------------

    private function seedCustomers(): array
    {
        $this->command?->info('Seeding 500 customers...');

        $codes   = array_keys(self::COUNTRY_WEIGHTS);
        $weights = array_values(self::COUNTRY_WEIGHTS);
        $total   = array_sum($weights);
        $rows    = [];

        for ($i = 0; $i < 500; $i++) {
            $rows[] = [
                'name'       => fake()->name(),
                'email'      => fake()->unique()->safeEmail(),
                'country'    => $this->weightedRandom($codes, $weights, $total),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('customers')->insert($chunk);
        }

        return Customer::all()->all();
    }

    // -------------------------------------------------------------------------
    // Orders + Order Items
    // -------------------------------------------------------------------------

    private function seedOrders(array $products, array $customers): void
    {
        $this->command?->info('Seeding 5,000 orders with order items...');

        // 20% of customers ("top" pool) place 70% of orders
        shuffle($customers);
        $pivot        = (int) ceil(count($customers) * 0.20);
        $topCustomers = array_slice($customers, 0, $pivot);       // ~100
        $midCustomers = array_slice($customers, $pivot);           // ~400

        $dates    = $this->generateOrderDates(5000);
        $statuses = $this->generateStatuses(5000);

        // Build a flat descriptor list, then shuffle so top/mid customers are interleaved
        $descriptors = array_merge(
            $this->buildDescriptors($topCustomers, 3500, array_slice($dates, 0, 3500),    array_slice($statuses, 0, 3500)),
            $this->buildDescriptors($midCustomers, 1500, array_slice($dates, 3500, 1500), array_slice($statuses, 3500, 1500)),
        );
        shuffle($descriptors);

        $bar = $this->command?->getOutput()?->createProgressBar(count($descriptors));
        $bar?->start();

        // Process in chunks of 250; each chunk is its own transaction
        foreach (array_chunk($descriptors, 250) as $chunk) {
            DB::transaction(function () use ($products, $chunk, $bar) {
                $itemRows = [];

                foreach ($chunk as $d) {
                    // Compute line items first so total is accurate on insert
                    $picked  = $this->pickDistinct($products, random_int(1, 5));
                    $total   = 0.0;
                    $pending = [];

                    foreach ($picked as $product) {
                        $qty       = random_int(1, 10);
                        $unitPrice = (float) $product->price;
                        $total    += $qty * $unitPrice;
                        $pending[] = [
                            'product_id' => $product->id,
                            'quantity'   => $qty,
                            'unit_price' => $unitPrice,
                            'created_at' => $d['ordered_at'],
                            'updated_at' => $d['ordered_at'],
                        ];
                    }

                    $orderId = DB::table('orders')->insertGetId([
                        'customer_id' => $d['customer_id'],
                        'status'      => $d['status'],
                        'total'       => round($total, 2),
                        'currency' => $d['currency'],
                        'ordered_at'  => $d['ordered_at'],
                        'created_at'  => $d['ordered_at'],
                        'updated_at'  => $d['ordered_at'],
                    ]);

                    foreach ($pending as $row) {
                        $itemRows[] = ['order_id' => $orderId] + $row;
                    }

                    $bar?->advance();
                }

                // Batch-insert all items for this chunk in one go
                foreach (array_chunk($itemRows, 500) as $slice) {
                    DB::table('order_items')->insert($slice);
                }
            });
        }

        $bar?->finish();
        $this->command?->newLine();
    }

    // -------------------------------------------------------------------------
    // Date distribution
    // -------------------------------------------------------------------------

    /**
     * Returns $count Carbon timestamps distributed across the past 12 months with:
     *   - a linear trend so the most recent month gets ~50% more orders than the oldest
     *   - a +40% seasonal bump on any November or December month in the window
     */
    private function generateOrderDates(int $count): array
    {
        // Use UTC so month boundaries align with how MySQL DATE_FORMAT reads them back
        $now    = Carbon::now('UTC');
        $months = [];

        for ($i = 0; $i < 12; $i++) {
            // startOfMonth() first avoids Carbon's month-overflow (e.g. Jan-30 → Feb-30 → Mar-2)
            $start      = $now->copy()->startOfMonth()->subMonths(11 - $i);
            $end        = $start->copy()->endOfMonth();
            $baseWeight = 1.0 + 0.5 * ($i / 11); // 1.0 → 1.5 linear ramp

            if (in_array($start->month, [11, 12], true)) {
                $baseWeight *= 1.4; // seasonal bump
            }

            $months[] = [
                'start'  => $start->timestamp,
                'end'    => min($end->timestamp, $now->timestamp),
                'weight' => $baseWeight,
            ];
        }

        $totalWeight = array_sum(array_column($months, 'weight'));

        // Proportionally allocate orders; last bucket absorbs rounding slack
        $monthCounts = [];
        $allocated   = 0;
        foreach ($months as $i => $m) {
            if ($i < 11) {
                $n = (int) round($count * $m['weight'] / $totalWeight);
                $monthCounts[$i] = $n;
                $allocated += $n;
            } else {
                $monthCounts[$i] = $count - $allocated;
            }
        }

        $dates = [];
        foreach ($months as $i => $m) {
            $range = max(1, $m['end'] - $m['start']);
            for ($j = 0; $j < $monthCounts[$i]; $j++) {
                // Use UTC to avoid DST gaps producing invalid local datetimes
                $dates[] = Carbon::createFromTimestampUTC($m['start'] + random_int(0, $range));
            }
        }

        shuffle($dates);
        return $dates;
    }

    // -------------------------------------------------------------------------
    // Status distribution
    // -------------------------------------------------------------------------

    private function generateStatuses(int $count): array
    {
        $completed = (int) round($count * 0.80);
        $pending   = (int) round($count * 0.12);
        $refunded  = $count - $completed - $pending; // absorbs rounding → ~8%

        $statuses = array_merge(
            array_fill(0, $completed, 'completed'),
            array_fill(0, $pending,   'pending'),
            array_fill(0, $refunded,  'refunded'),
        );

        shuffle($statuses);
        return $statuses;
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function buildDescriptors(array $customers, int $count, array $dates, array $statuses): array
    {
        $n    = count($customers);
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $customer = $customers[random_int(0, $n - 1)];
            $rows[] = [
                'customer_id' => $customer->id,
                'currency'    => self::COUNTRY_CURRENCY[$customer->country] ?? 'USD',
                'ordered_at'  => $dates[$i],
                'status'      => $statuses[$i],
            ];
        }
        return $rows;
    }

    /** Picks $n distinct elements from $items (order not guaranteed). */
    private function pickDistinct(array $items, int $n): array
    {
        $n = min($n, count($items));
        if ($n === 1) {
            return [$items[array_rand($items)]];
        }
        $keys = array_rand($items, $n);
        return array_map(fn($k) => $items[$k], $keys);
    }

    /** Weighted random selection from a parallel keys/weights array. */
    private function weightedRandom(array $items, array $weights, int $total): string
    {
        $rand = random_int(1, $total);
        $cum  = 0;
        foreach ($items as $i => $item) {
            $cum += $weights[$i];
            if ($rand <= $cum) {
                return $item;
            }
        }
        return $items[array_key_last($items)];
    }
}
