<script setup lang="ts">
import { Card, CardContent } from '@/components/ui/card';

defineProps<{ label: string; value: string; caption?: string }>();
</script>

<template>
    <Card>
        <CardContent class="p-6">
            <p class="text-sm text-muted-foreground">{{ label }}</p>
            <p class="text-2xl font-bold mt-1">{{ value }}</p>
            <p v-if="caption" class="mt-2 text-xs text-muted-foreground">{{ caption }}</p>
        </CardContent>
    </Card>
</template>