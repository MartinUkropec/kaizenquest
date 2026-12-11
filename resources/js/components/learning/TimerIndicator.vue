<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Square } from '@lucide/vue';
import { useIntervalFn } from '@vueuse/core';
import { computed, ref } from 'vue';
import TimeEntryController from '@/actions/App/Http/Controllers/Learning/TimeEntryController';
import { formatElapsed } from '@/lib/format';
import { show as showTask } from '@/routes/tasks';

const page = usePage();
const timer = computed(() => page.props.timer);
const now = ref(Date.now());

useIntervalFn(() => (now.value = Date.now()), 1000);

const elapsed = computed(() =>
    timer.value
        ? Math.max(
              0,
              Math.floor(
                  (now.value - new Date(timer.value.started_at).getTime()) /
                      1000,
              ),
          )
        : 0,
);

function stop() {
    router.visit(TimeEntryController.stop(), { preserveScroll: true });
}
</script>

<template>
    <div
        v-if="timer"
        class="flex min-w-0 items-center gap-2 rounded-full border border-primary/30 bg-primary/10 py-1 pr-1 pl-3 text-sm"
    >
        <span class="relative flex size-2 shrink-0">
            <span
                class="absolute inline-flex size-full animate-ping rounded-full bg-primary opacity-60"
            />
            <span class="relative inline-flex size-2 rounded-full bg-primary" />
        </span>
        <Link
            :href="showTask(timer.task_id)"
            class="hidden max-w-48 truncate hover:underline sm:inline"
        >
            {{ timer.task_title }}
        </Link>
        <span class="font-mono tabular-nums">{{ formatElapsed(elapsed) }}</span>
        <button
            type="button"
            class="inline-flex size-7 items-center justify-center rounded-full bg-primary text-primary-foreground hover:opacity-90"
            aria-label="Zastaviť timer"
            @click="stop"
        >
            <Square class="size-3 fill-current" />
        </button>
    </div>
</template>
