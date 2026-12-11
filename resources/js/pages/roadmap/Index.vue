<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Flag, Plus } from '@lucide/vue';
import { ref } from 'vue';
import ModuleController from '@/actions/App/Http/Controllers/Learning/ModuleController';
import InputError from '@/components/InputError.vue';
import ProgressBar from '@/components/learning/ProgressBar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatHours } from '@/lib/format';
import { roadmap } from '@/routes';
import { show as showModule } from '@/routes/modules';
import type { PhaseData } from '@/types';

const props = defineProps<{ phases: PhaseData[] }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Učebný plán', href: roadmap() }] },
});

const addingTo = ref<number | null>(null);
const form = useForm({ phase_id: 0, title: '', goal: '' });

function openAdd(phaseId: number) {
    addingTo.value = phaseId;
    form.reset();
    form.phase_id = phaseId;
}

function move(phase: PhaseData, index: number, delta: number) {
    const ids = phase.modules.map((m) => m.id);
    const target = index + delta;

    if (target < 0 || target >= ids.length) {
        return;
    }

    [ids[index], ids[target]] = [ids[target], ids[index]];
    router.visit(ModuleController.reorder(phase.id), {
        data: { ids },
        preserveScroll: true,
    });
}

const totalPercent = Math.round(
    (props.phases.reduce((sum, p) => sum + p.progress.done_hours, 0) /
        Math.max(
            1,
            props.phases.reduce((sum, p) => sum + p.progress.total_hours, 0),
        )) *
        100,
);
</script>

<template>
    <Head title="Učebný plán" />

    <div class="mx-auto w-full max-w-5xl space-y-10 p-4 md:p-8">
        <header class="space-y-3">
            <h1 class="text-2xl font-semibold tracking-tight">Učebný plán</h1>
            <p class="text-muted-foreground">
                Laravel vývojár → AI Integration / Automation Engineer. Tri
                fázy, {{ phases.reduce((n, p) => n + p.modules.length, 0) }}
                modulov.
            </p>
            <div class="flex items-center gap-3">
                <ProgressBar :percent="totalPercent" class="max-w-sm flex-1" />
                <span class="shrink-0 text-sm font-medium tabular-nums"
                    >{{ totalPercent }} %</span
                >
            </div>
        </header>

        <section v-for="phase in phases" :key="phase.id" class="space-y-4">
            <div
                class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <p
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Mesiace {{ phase.month_from }}–{{ phase.month_to }}
                        <template v-if="phase.planned_end_on">
                            · plán do {{ formatDate(phase.planned_end_on) }}
                        </template>
                    </p>
                    <h2 class="text-xl font-semibold">{{ phase.title }}</h2>
                    <p
                        v-if="phase.description"
                        class="max-w-2xl text-sm text-muted-foreground"
                    >
                        {{ phase.description }}
                    </p>
                </div>
                <div class="flex w-full items-center gap-3 sm:w-56">
                    <ProgressBar :percent="phase.progress.percent" size="sm" />
                    <span class="shrink-0 text-sm tabular-nums"
                        >{{ phase.progress.percent }} %</span
                    >
                </div>
            </div>

            <ol class="grid gap-3 md:grid-cols-2">
                <li
                    v-for="(module, index) in phase.modules"
                    :key="module.id"
                    class="group relative flex flex-col gap-3 rounded-xl border bg-card p-4 transition-colors hover:border-primary/40"
                >
                    <div class="flex items-start justify-between gap-3">
                        <Link
                            :href="showModule(module.slug)"
                            class="min-w-0 after:absolute after:inset-0"
                        >
                            <span
                                class="font-mono text-xs text-muted-foreground"
                                >{{ module.code ?? '•' }}</span
                            >
                            <h3 class="leading-snug font-medium">
                                {{ module.title }}
                            </h3>
                        </Link>
                        <Flag
                            v-if="module.is_milestone"
                            class="size-4 shrink-0 text-primary"
                            aria-label="Míľnik"
                        />
                    </div>
                    <p
                        v-if="module.goal"
                        class="line-clamp-2 text-sm text-muted-foreground"
                    >
                        {{ module.goal }}
                    </p>
                    <div class="mt-auto space-y-2">
                        <ProgressBar
                            :percent="module.progress.percent"
                            size="sm"
                        />
                        <div
                            class="flex flex-wrap items-center justify-between gap-x-3 text-xs text-muted-foreground"
                        >
                            <span
                                >{{ module.progress.done_count }}/{{
                                    module.progress.total_count
                                }}
                                úloh ·
                                {{ formatHours(module.planned_hours) }}</span
                            >
                            <span v-if="module.planned_end_on"
                                >{{ formatDate(module.planned_start_on, true) }}
                                –
                                {{
                                    formatDate(module.planned_end_on, true)
                                }}</span
                            >
                        </div>
                    </div>
                    <div
                        class="absolute top-2 right-9 z-10 hidden gap-1 group-focus-within:flex group-hover:flex"
                    >
                        <button
                            type="button"
                            class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground disabled:opacity-30"
                            :disabled="index === 0"
                            aria-label="Posunúť vyššie"
                            @click="move(phase, index, -1)"
                        >
                            <ArrowUp class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground disabled:opacity-30"
                            :disabled="index === phase.modules.length - 1"
                            aria-label="Posunúť nižšie"
                            @click="move(phase, index, 1)"
                        >
                            <ArrowDown class="size-3.5" />
                        </button>
                    </div>
                </li>
            </ol>

            <form
                v-if="addingTo === phase.id"
                class="grid gap-3 rounded-xl border border-dashed p-4 sm:grid-cols-[1fr_1fr_auto]"
                @submit.prevent="form.submit(ModuleController.store())"
            >
                <div>
                    <Input
                        v-model="form.title"
                        placeholder="Názov modulu"
                        required
                        v-focus
                    />
                    <InputError :message="form.errors.title" />
                </div>
                <Input v-model="form.goal" placeholder="Cieľ (voliteľné)" />
                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing"
                        >Pridať</Button
                    >
                    <Button
                        type="button"
                        variant="ghost"
                        @click="addingTo = null"
                        >Zrušiť</Button
                    >
                </div>
            </form>
            <Button
                v-else
                variant="ghost"
                size="sm"
                class="text-muted-foreground"
                @click="openAdd(phase.id)"
            >
                <Plus class="size-4" /> Vlastný modul
            </Button>
        </section>
    </div>
</template>
