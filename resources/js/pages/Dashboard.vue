<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

import StatCard from '@/components/dashboard/StatCard.vue';
import CategoryChart from '@/components/dashboard/CategoryChart.vue';
import StatusChart from '@/components/dashboard/StatusChart.vue';
import TopCustomersTable from '@/components/dashboard/TopCustomersTable.vue';
import TopProductsTable from '@/components/dashboard/TopProductsTable.vue';

import RevenueChart from '@/components/dashboard/RevenueChart.vue';

import { computed } from 'vue';



const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
    
];

const money = (n: number) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(n);

const props = defineProps<{
    name?: string;
     kpis: {
        total_revenue: number;
        total_orders: number;
        avg_order_value: number;
        total_customers: number;
        refund_rate: number;
    };

    revenueOverTime: Array<{ month: string; revenue: string; orders: number }>;
    revenueByCategory: Array<{ category: string; revenue: string }>;
    ordersByStatus: Array<{ status: string; count: number; total: string }>;
    topProducts: Array<Record<string, any>>;
    topCustomers: Array<Record<string, any>>;
    revenueByCountry: Array<{ country: string; orders: number; revenue: string }>;
     ratesUpdatedAt: string | null;
}>();




const ratesCaption = computed(() =>
    props.ratesUpdatedAt
        ? `Normalized to USD · rates as of ${new Date(props.ratesUpdatedAt).toLocaleDateString()}`
        : 'Normalized to USD',
);


</script>

<template>
    <Head title="Dashboard" />


    <AppLayout :breadcrumbs="breadcrumbs">

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
    <StatCard label="Total Revenue" :value="money(kpis.total_revenue)" :caption="ratesCaption" />
    <StatCard label="Total Orders" :value="kpis.total_orders.toLocaleString()" />
    <StatCard label="Avg Order Value" :value="money(kpis.avg_order_value)" />
    <StatCard label="Total Customers" :value="kpis.total_customers.toLocaleString()" />
    <StatCard label="Refund Rate" :value="`${kpis.refund_rate}%`" />
</div>


<div class="mt-4">
    <RevenueChart :data="revenueOverTime" />
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <CategoryChart :data="revenueByCategory" />
    <StatusChart :data="ordersByStatus" />
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
    <TopProductsTable :data="topProducts" />
    <TopCustomersTable :data="topCustomers" />
</div>


        <!-- <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <div class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <PlaceholderPattern />
                </div>
                <div class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <PlaceholderPattern />
                </div>
                <div class="relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <PlaceholderPattern />
                </div>
            </div>
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border md:min-h-min">
                <PlaceholderPattern />
            </div>
        </div> -->
    </AppLayout>
</template>
