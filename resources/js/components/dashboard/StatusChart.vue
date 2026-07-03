<script setup lang="ts">
import { computed } from 'vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useChartTheme } from '@/composables/useChartTheme';

const props = defineProps<{ data: Array<{ status: string; count: number; total: string }> }>();

const { isDark } = useChartTheme();

const series = computed(() => props.data.map((d) => d.count));
const options = computed(() => ({
    chart: { type: 'donut', fontFamily: 'inherit' },
    theme: { mode: isDark.value ? 'dark' : 'light' },
    labels: props.data.map((d) => d.status),
    legend: { position: 'bottom' },
    dataLabels: { enabled: true },
}));
</script>

<template>
    <Card>
        <CardHeader><CardTitle>Orders by Status</CardTitle></CardHeader>
        <CardContent>
            <apexchart type="donut" height="300" :options="options" :series="series" />
        </CardContent>
    </Card>
</template>