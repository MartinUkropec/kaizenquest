<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        percent: number;
        size?: 'sm' | 'md';
        label?: string;
    }>(),
    { size: 'md', label: undefined },
);

const width = computed(() => `${Math.min(100, Math.max(0, props.percent))}%`);
</script>

<template>
    <div
        class="w-full overflow-hidden rounded-full bg-muted"
        :class="size === 'sm' ? 'h-1.5' : 'h-2.5'"
        role="progressbar"
        :aria-valuenow="percent"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-label="label ?? 'Progres'"
    >
        <div
            class="h-full rounded-full bg-primary transition-[width] duration-500"
            :style="{ width }"
        />
    </div>
</template>
