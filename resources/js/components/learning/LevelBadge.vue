<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProgressBar from '@/components/learning/ProgressBar.vue';
import { index as achievements } from '@/routes/achievements';

const page = usePage();
const level = computed(() => page.props.gamification);
</script>

<template>
    <Link
        v-if="level"
        :href="achievements()"
        class="block space-y-2 rounded-lg border border-sidebar-border bg-sidebar-accent/40 p-3 transition-colors group-data-[collapsible=icon]:hidden hover:bg-sidebar-accent"
    >
        <div class="flex items-baseline justify-between gap-2">
            <span
                class="text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                >Level {{ level.number }}</span
            >
            <span class="text-[11px] text-muted-foreground tabular-nums"
                >{{ level.xp.toLocaleString('sk-SK') }} XP</span
            >
        </div>
        <p class="text-sm leading-tight font-semibold">{{ level.title }}</p>
        <ProgressBar
            :percent="level.progress"
            size="sm"
            label="Progres k ďalšiemu levelu"
        />
        <p v-if="level.next_title" class="text-[11px] text-muted-foreground">
            {{ (level.next_min_xp ?? 0) - level.xp }} XP do „{{
                level.next_title
            }}“
        </p>
    </Link>
</template>
