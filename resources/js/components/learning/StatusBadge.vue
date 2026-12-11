<script setup lang="ts">
import type { TaskStatus } from '@/types';

defineProps<{ status: TaskStatus; label: string }>();

const styles: Record<TaskStatus, string> = {
    not_started: 'bg-muted text-muted-foreground',
    in_progress:
        'bg-warning/15 text-warning-foreground text-amber-700 dark:text-amber-300',
    done: 'bg-success/15 text-emerald-700 dark:text-emerald-300',
    skipped: 'bg-muted text-muted-foreground line-through',
};
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="styles[status]"
    >
        {{ label }}
    </span>
</template>
