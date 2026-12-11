<script setup lang="ts">
defineProps<{ label: string; value: string; hint?: string }>();
</script>

<template>
    <div class="flex flex-col gap-1 rounded-xl border bg-card p-4">
        <span class="text-xs font-medium text-muted-foreground">{{
            label
        }}</span>
        <span class="text-2xl font-semibold tracking-tight tabular-nums">{{
            value
        }}</span>
        <span v-if="hint" class="text-xs text-muted-foreground">{{
            hint
        }}</span>
        <slot />
    </div>
</template>
