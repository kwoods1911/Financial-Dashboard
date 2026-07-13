<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

import { useChartTheme } from '@/composables/useChartTheme';

const props = defineProps<{
    data: Array<{ month: string; revenue: string; orders: number }>;
}>();


const { isDark } = useChartTheme();


const series = computed(() => [
    { name: 'Revenue', data: props.data.map((d) => Number(d.revenue)) },
]);

const options = computed(() => ({
    chart: { type: 'area', toolbar: { show: false }, fontFamily: 'inherit' },
    theme: { mode: isDark.value ? 'dark' : 'light' },
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 2 },
    fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0.05 } },
    xaxis: { categories: props.data.map((d) => d.month) },
    yaxis: {
        labels: {
            formatter: (v: number) =>
                new Intl.NumberFormat('en-US', { notation: 'compact', style: 'currency', currency: 'USD' }).format(v),
        },
    },
    tooltip: {
        y: { formatter: (v: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(v) },
    },
    grid: { borderColor: 'rgba(128,128,128,0.15)' },
}));
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>Revenue Over Time</CardTitle>
        </CardHeader>
        <CardContent>
            <apexchart type="area" height="320" :options="options" :series="series" :key="isDark ? 'dark' : 'light'" />
        </CardContent>
    </Card>
</template>