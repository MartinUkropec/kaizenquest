<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ExternalLink,
    Flag,
    Plus,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import ModuleController from '@/actions/App/Http/Controllers/Learning/ModuleController';
import QuizPanel from '@/components/ai/QuizPanel.vue';
import TutorChat from '@/components/ai/TutorChat.vue';
import TaskController from '@/actions/App/Http/Controllers/Learning/TaskController';
import InputError from '@/components/InputError.vue';
import ProgressBar from '@/components/learning/ProgressBar.vue';
import StatusBadge from '@/components/learning/StatusBadge.vue';
import TypeBadge from '@/components/learning/TypeBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatHours } from '@/lib/format';
import { roadmap } from '@/routes';
import { show as showModule } from '@/routes/modules';
import { show as showTask } from '@/routes/tasks';
import type { ModuleAiData, ModuleDetail } from '@/types';

const props = defineProps<{ module: ModuleDetail; ai: ModuleAiData }>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Učebný plán', href: roadmap() },
        { title: props.module.title, href: showModule(props.module.slug) },
    ],
});

const adding = ref(false);
const taskForm = useForm({
    title: '',
    type: 'practice',
    difficulty: 2,
    estimated_hours: 2,
    description: '',
});

function addTask() {
    taskForm.submit(TaskController.store(props.module.slug), {
        onSuccess: () => {
            adding.value = false;
            taskForm.reset();
        },
    });
}

function move(index: number, delta: number) {
    const ids = props.module.tasks.map((t) => t.id);
    const target = index + delta;

    if (target < 0 || target >= ids.length) {
        return;
    }

    [ids[index], ids[target]] = [ids[target], ids[index]];
    router.visit(TaskController.reorder(props.module.slug), {
        data: { ids },
        preserveScroll: true,
    });
}

function destroyModule() {
    if (confirm('Naozaj zmazať tento vlastný modul aj s úlohami?')) {
        router.visit(ModuleController.destroy(props.module.slug));
    }
}
</script>

<template>
    <Head :title="module.title" />

    <div class="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
        <header class="space-y-4">
            <div class="space-y-1">
                <p
                    class="flex items-center gap-2 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    <span>{{ module.phase.title }}</span>
                    <span v-if="module.code">· Modul {{ module.code }}</span>
                    <span
                        v-if="module.is_milestone"
                        class="inline-flex items-center gap-1 text-primary"
                        ><Flag class="size-3" /> Míľnik</span
                    >
                </p>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ module.title }}
                </h1>
                <p v-if="module.goal" class="max-w-3xl text-muted-foreground">
                    {{ module.goal }}
                </p>
            </div>

            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl border bg-card p-3">
                    <dt class="text-xs text-muted-foreground">Progres</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums">
                        {{ module.progress.percent }} %
                    </dd>
                    <ProgressBar
                        :percent="module.progress.percent"
                        size="sm"
                        class="mt-2"
                    />
                </div>
                <div class="rounded-xl border bg-card p-3">
                    <dt class="text-xs text-muted-foreground">Úlohy</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums">
                        {{ module.progress.done_count }} /
                        {{ module.progress.total_count }}
                    </dd>
                </div>
                <div class="rounded-xl border bg-card p-3">
                    <dt class="text-xs text-muted-foreground">
                        Odpracované / plán
                    </dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums">
                        {{ formatHours(module.logged_hours) }} /
                        {{ formatHours(module.planned_hours) }}
                    </dd>
                </div>
                <div class="rounded-xl border bg-card p-3">
                    <dt class="text-xs text-muted-foreground">Termín</dt>
                    <dd class="mt-1 text-sm font-semibold">
                        {{ formatDate(module.planned_start_on, true) }} –
                        {{ formatDate(module.planned_end_on, true) }}
                    </dd>
                </div>
            </dl>
        </header>

        <div class="grid gap-8 lg:grid-cols-[1fr_18rem]">
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">Úlohy</h2>
                    <Button
                        v-if="!adding"
                        variant="outline"
                        size="sm"
                        @click="adding = true"
                    >
                        <Plus class="size-4" /> Vlastná úloha
                    </Button>
                </div>

                <form
                    v-if="adding"
                    class="grid gap-3 rounded-xl border border-dashed p-4"
                    @submit.prevent="addTask"
                >
                    <div>
                        <Input
                            v-model="taskForm.title"
                            placeholder="Konkrétna úloha s merateľným výstupom"
                            required
                            v-focus
                        />
                        <InputError :message="taskForm.errors.title" />
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <select
                            v-model="taskForm.type"
                            class="h-9 rounded-md border bg-transparent px-2 text-sm"
                            aria-label="Typ"
                        >
                            <option value="learn">Učenie</option>
                            <option value="practice">Prax</option>
                            <option value="project">Projekt</option>
                        </select>
                        <select
                            v-model.number="taskForm.difficulty"
                            class="h-9 rounded-md border bg-transparent px-2 text-sm"
                            aria-label="Náročnosť"
                        >
                            <option :value="1">Ľahká</option>
                            <option :value="2">Stredná</option>
                            <option :value="3">Náročná</option>
                        </select>
                        <Input
                            v-model="taskForm.estimated_hours"
                            type="number"
                            step="0.5"
                            min="0.25"
                            aria-label="Odhad hodín"
                        />
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" :disabled="taskForm.processing"
                            >Pridať úlohu</Button
                        >
                        <Button
                            type="button"
                            variant="ghost"
                            @click="adding = false"
                            >Zrušiť</Button
                        >
                    </div>
                </form>

                <ol class="divide-y overflow-hidden rounded-xl border bg-card">
                    <li
                        v-for="(task, index) in module.tasks"
                        :key="task.id"
                        class="group relative flex items-start gap-3 p-4 hover:bg-muted/40"
                    >
                        <span
                            class="mt-0.5 w-5 shrink-0 text-right font-mono text-xs text-muted-foreground"
                            >{{ index + 1 }}</span
                        >
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <Link
                                :href="showTask(task.id)"
                                class="block leading-snug font-medium after:absolute after:inset-0"
                                :class="{
                                    'text-muted-foreground line-through':
                                        task.status === 'skipped',
                                }"
                            >
                                {{ task.title }}
                            </Link>
                            <div
                                class="flex flex-wrap items-center gap-x-3 gap-y-1"
                            >
                                <StatusBadge
                                    :status="task.status"
                                    :label="task.status_label"
                                />
                                <TypeBadge
                                    :type="task.type"
                                    :label="task.type_label"
                                    :difficulty="task.difficulty"
                                />
                                <span class="text-xs text-muted-foreground"
                                    >{{ formatHours(task.logged_hours) }} /
                                    {{
                                        formatHours(task.estimated_hours)
                                    }}</span
                                >
                            </div>
                        </div>
                        <div
                            class="relative z-10 flex flex-col opacity-0 group-focus-within:opacity-100 group-hover:opacity-100"
                        >
                            <button
                                type="button"
                                class="rounded p-1 text-muted-foreground hover:bg-muted disabled:opacity-30"
                                :disabled="index === 0"
                                aria-label="Posunúť vyššie"
                                @click="move(index, -1)"
                            >
                                <ArrowUp class="size-3.5" />
                            </button>
                            <button
                                type="button"
                                class="rounded p-1 text-muted-foreground hover:bg-muted disabled:opacity-30"
                                :disabled="index === module.tasks.length - 1"
                                aria-label="Posunúť nižšie"
                                @click="move(index, 1)"
                            >
                                <ArrowDown class="size-3.5" />
                            </button>
                        </div>
                    </li>
                </ol>
            </section>

            <aside class="space-y-6">
                <section
                    v-if="module.definition_of_done_html"
                    class="rounded-xl border bg-card p-4"
                >
                    <h2 class="mb-2 text-sm font-semibold">
                        Definition of done
                    </h2>
                    <div
                        class="prose-kq"
                        v-html="module.definition_of_done_html"
                    />
                </section>

                <section
                    v-if="module.resources.length"
                    class="rounded-xl border bg-card p-4"
                >
                    <h2 class="mb-2 text-sm font-semibold">Zdroje</h2>
                    <ul class="space-y-1.5">
                        <li v-for="r in module.resources" :key="r.url">
                            <a
                                :href="r.url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-start gap-1.5 text-sm text-primary hover:underline"
                            >
                                <ExternalLink
                                    class="mt-0.5 size-3.5 shrink-0"
                                />
                                {{ r.title }}
                            </a>
                        </li>
                    </ul>
                </section>

                <Button
                    v-if="module.is_custom"
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    @click="destroyModule"
                >
                    <Trash2 class="size-4" /> Zmazať modul
                </Button>
            </aside>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <TutorChat :module-slug="module.slug" :messages="ai.tutor" />
            <QuizPanel :module-slug="module.slug" :ai="ai" />
        </div>
    </div>
</template>
