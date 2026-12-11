<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { NotebookPen } from '@lucide/vue';
import { computed } from 'vue';
import { index as retrospectives } from '@/routes/retrospectives';

const page = usePage();
const visible = computed(
    () => page.props.retroDue && !page.url.startsWith('/retrospectives'),
);
</script>

<template>
    <div v-if="visible" class="mx-4 mt-4 md:mx-8">
        <Link
            :href="retrospectives()"
            class="flex items-center gap-3 rounded-xl border border-primary/30 bg-primary/10 px-4 py-3 text-sm transition-colors hover:bg-primary/15"
        >
            <NotebookPen class="size-4 shrink-0 text-primary" />
            <span class="flex-1">
                <span class="font-medium"
                    >Je piatok – čas na týždennú retrospektívu.</span
                >
                <span class="text-muted-foreground">
                    Čo išlo, čo nie a plán na ďalší týždeň. 5 minút.</span
                >
            </span>
            <span class="hidden font-medium text-primary sm:inline"
                >Napísať →</span
            >
        </Link>
    </div>
</template>
