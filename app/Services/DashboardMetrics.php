<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class DashboardMetrics
{
    // Headline KPI cards — the first thing the eye hits.
    public function kpis(): array
    {
        // Revenue and order count from completed orders, converted to USD.
        $completedRevenue = Order::query()
            ->leftJoin('exchange_rates', 'exchange_rates.currency', '=', 'orders.currency')
            ->where('orders.status', 'completed')
            ->selectRaw('SUM(orders.total * COALESCE(exchange_rates.rate_to_usd, 1)) as revenue')
            ->selectRaw('COUNT(*) as orders')
            ->first();

        $revenue = (float) $completedRevenue->revenue;
        $orders  = (int) $completedRevenue->orders;

        return [
            'total_revenue'   => $revenue,
            'total_orders'    => $orders,
            'avg_order_value' => $orders > 0 ? round($revenue / $orders, 2) : 0,
            'total_customers' => \App\Models\Customer::count(),
            'refund_rate'     => $this->refundRate(),
        ];
    }

    private function refundRate(): float
    {
        $total    = Order::count();
        $refunded = Order::where('status', 'refunded')->count();
        return $total > 0 ? round($refunded / $total * 100, 1) : 0;
    }

    // 1. Revenue over time — the headline chart. Completed only, last 12 months.
    public function revenueOverTime(): array
    {
        return Order::query()
            ->leftJoin('exchange_rates', 'exchange_rates.currency', '=', 'orders.currency')
            ->where('orders.status', 'completed')
            ->where('orders.ordered_at', '>=', now()->subMonths(12)->startOfMonth())
            ->selectRaw("DATE_FORMAT(orders.ordered_at, '%Y-%m') as month")
            ->selectRaw('SUM(orders.total * COALESCE(exchange_rates.rate_to_usd, 1)) as revenue')
            ->selectRaw('COUNT(*) as orders')
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->toArray();
    }

    // 2. Revenue by category — from line items, completed orders only.
    public function revenueByCategory(): array
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', 'completed')
            ->selectRaw('products.category')
            ->selectRaw('SUM(order_items.quantity * order_items.unit_price) as revenue')
            ->groupBy('products.category')
            ->orderByDesc('revenue')
            ->get()
            ->toArray();
    }

    // 3. Orders by status — the deliberate exception: ALL statuses.
    public function ordersByStatus(): array
    {
        return Order::query()
            ->selectRaw('status')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->toArray();
    }

    // 4. Top products by revenue. Completed only, top 10.
    public function topProducts(int $limit = 10): array
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', 'completed')
            ->selectRaw('products.id, products.name, products.category')
            ->selectRaw('SUM(order_items.quantity) as units')
            ->selectRaw('SUM(order_items.quantity * order_items.unit_price) as revenue')
            ->groupBy('products.id', 'products.name', 'products.category')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    // 5. Top customers by revenue. Completed only, top 10.
    public function topCustomers(int $limit = 10): array
    {
        return Order::query()
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->leftJoin('exchange_rates', 'exchange_rates.currency', '=', 'orders.currency')
            ->where('orders.status', 'completed')
            ->selectRaw('customers.id, customers.name, customers.country')
            ->selectRaw('COUNT(orders.id) as orders')
            ->selectRaw('SUM(orders.total * COALESCE(exchange_rates.rate_to_usd, 1)) as revenue')
            ->groupBy('customers.id', 'customers.name', 'customers.country')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    // 6. Geographic breakdown by customer country. Completed only.
    public function revenueByCountry(): array
    {
        return Order::query()
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->leftJoin('exchange_rates', 'exchange_rates.currency', '=', 'orders.currency')
            ->where('orders.status', 'completed')
            ->selectRaw('customers.country')
            ->selectRaw('COUNT(orders.id) as orders')
            ->selectRaw('SUM(orders.total * COALESCE(exchange_rates.rate_to_usd, 1)) as revenue')
            ->groupBy('customers.country')
            ->orderByDesc('revenue')
            ->get()
            ->toArray();
    }
}
