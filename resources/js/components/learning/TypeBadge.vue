<script setup lang="ts">
import { BookOpen, FlaskConical, Rocket } from '@lucide/vue';
import type { TaskType } from '@/types';

defineProps<{ type: TaskType; label: string; difficulty?: number }>();

const icons = { learn: BookOpen, practice: FlaskConical, project: Rocket };
</script>

<template>
    <span
        class="inline-flex items-center gap-1 text-xs text-muted-foreground"
        :title="label"
    >
        <component :is="icons[type]" class="size-3.5" />
        <span>{{ label }}</span>
        <span
            v-if="difficulty"
            class="ml-1 inline-flex gap-0.5"
            :aria-label="`Náročnosť ${difficulty} z 3`"
        >
            <span
                v-for="n in 3"
                :key="n"
                class="size-1.5 rounded-full"
                :class="n <= difficulty ? 'bg-foreground/60' : 'bg-muted'"
            />
        </span>
    </span>
</template>
