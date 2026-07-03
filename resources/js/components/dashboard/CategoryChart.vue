<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useChartTheme } from '@/composables/useChartTheme';

const props = defineProps<{ data: Array<{ category: string; revenue: string }> }>();

const { isDark } = useChartTheme();


const series = computed(() => props.data.map((d) => Number(d.revenue)));
const options = computed(() => ({
    chart: { type: 'donut', fontFamily: 'inherit' },
    theme: { mode: isDark.value ? 'dark' : 'light' },
    labels: props.data.map((d) => d.category),
    legend: { position: 'bottom' },
    dataLabels: { enabled: false },
    tooltip: {
        y: { formatter: (v: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(v) },
    },
}));
</script>

<template>
    <Card>
        <CardHeader><CardTitle>Revenue by Category</CardTitle></CardHeader>
        <CardContent>
            <apexchart type="donut" height="300" :options="options" :series="series" />
        </CardContent>
    </Card>
</template>