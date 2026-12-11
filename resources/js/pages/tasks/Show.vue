<script setup lang="ts">
import {
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
    usePage,
} from '@inertiajs/vue3';
import { ExternalLink, Pencil, Play, Square, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import TaskController from '@/actions/App/Http/Controllers/Learning/TaskController';
import TimeEntryController from '@/actions/App/Http/Controllers/Learning/TimeEntryController';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/learning/StatusBadge.vue';
import TypeBadge from '@/components/learning/TypeBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatDate,
    formatHours,
    formatMinutes,
    localToday,
} from '@/lib/format';
import { roadmap } from '@/routes';
import { show as showModule } from '@/routes/modules';
import { show as showTask } from '@/routes/tasks';
import type { TaskDetail, TaskStatus } from '@/types';

const props = defineProps<{
    task: TaskDetail;
    statuses: { value: TaskStatus; label: string }[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Učebný plán', href: roadmap() },
        {
            title: props.task.module.title,
            href: showModule(props.task.module.slug),
        },
        { title: props.task.title, href: showTask(props.task.id) },
    ],
});

const page = usePage();
const timerRunsHere = computed(
    () => page.props.timer?.task_id === props.task.id,
);

const proofUrl = ref(props.task.proof_url ?? '');
const proofSaving = ref(false);
const proofError = computed(
    () => (page.props.errors as Record<string, string> | undefined)?.proof_url,
);

// --- status -------------------------------------------------------------
const statusForm = useForm({
    status: props.task.status as TaskStatus,
    skip_reason: '',
});
const askSkipReason = ref(false);

function changeStatus(status: TaskStatus) {
    if (status === 'skipped' && !askSkipReason.value) {
        askSkipReason.value = true;

        return;
    }

    statusForm.status = status;
    statusForm.submit(TaskController.status(props.task.id), {
        preserveScroll: true,
        onSuccess: () => (askSkipReason.value = false),
    });
}

const canComplete = computed(
    () => !props.task.requires_proof || !!props.task.proof_url,
);

// --- notes & proof --------------------------------------------------------
const editingNotes = ref(!props.task.notes);
const notesForm = useForm({ notes: props.task.notes ?? '' });

function saveNotes() {
    notesForm.submit(TaskController.update(props.task.id), {
        preserveScroll: true,
        onSuccess: () => (editingNotes.value = false),
    });
}

function saveProof() {
    router.visit(TaskController.update(props.task.id), {
        data: { proof_url: proofUrl.value },
        preserveScroll: true,
        onStart: () => (proofSaving.value = true),
        onFinish: () => (proofSaving.value = false),
    });
}

// --- time -----------------------------------------------------------------
const today = localToday();
const timeForm = useForm({ date: today, minutes: 60, note: '' });

function logTime() {
    timeForm.submit(TimeEntryController.store(props.task.id), {
        preserveScroll: true,
        onSuccess: () => timeForm.reset('minutes', 'note'),
    });
}

function toggleTimer() {
    router.visit(
        timerRunsHere.value
            ? TimeEntryController.stop()
            : TimeEntryController.start(props.task.id),
        { preserveScroll: true },
    );
}

function deleteEntry(id: number) {
    if (confirm('Zmazať tento záznam času?')) {
        router.visit(TimeEntryController.destroy(id), { preserveScroll: true });
    }
}

function deleteTask() {
    if (confirm('Naozaj zmazať túto vlastnú úlohu?')) {
        router.visit(TaskController.destroy(props.task.id));
    }
}
</script>

<template>
    <Head :title="task.title" />

    <div class="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
        <header class="space-y-3">
            <Link
                :href="showModule(task.module.slug)"
                class="text-xs font-medium tracking-wide text-muted-foreground uppercase hover:text-foreground"
            >
                Modul {{ task.module.code }} · {{ task.module.title }}
            </Link>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ task.title }}
            </h1>
            <div class="flex flex-wrap items-center gap-3">
                <StatusBadge :status="task.status" :label="task.status_label" />
                <TypeBadge
                    :type="task.type"
                    :label="task.type_label"
                    :difficulty="task.difficulty"
                />
                <span class="text-sm text-muted-foreground">
                    {{ formatHours(task.logged_hours) }} z
                    {{ formatHours(task.estimated_hours) }}
                </span>
                <span
                    v-if="task.completed_at"
                    class="text-sm text-muted-foreground"
                >
                    · hotové {{ formatDate(task.completed_at) }}
                </span>
            </div>
            <p
                v-if="task.status === 'skipped' && task.skip_reason"
                class="text-sm text-muted-foreground"
            >
                Preskočené: {{ task.skip_reason }}
            </p>
        </header>

        <div class="grid gap-8 lg:grid-cols-[1fr_20rem]">
            <div class="min-w-0 space-y-8">
                <section
                    v-if="task.description_html"
                    class="rounded-xl border bg-card p-5"
                >
                    <h2 class="mb-2 text-sm font-semibold">Zadanie</h2>
                    <div class="prose-kq" v-html="task.description_html" />
                </section>

                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold">Poznámky</h2>
                        <Button
                            v-if="!editingNotes"
                            variant="ghost"
                            size="sm"
                            @click="editingNotes = true"
                        >
                            <Pencil class="size-4" /> Upraviť
                        </Button>
                    </div>
                    <form
                        v-if="editingNotes"
                        class="space-y-2"
                        @submit.prevent="saveNotes"
                    >
                        <textarea
                            v-model="notesForm.notes"
                            rows="12"
                            class="w-full rounded-xl border bg-transparent p-3 font-mono text-sm focus:ring-2 focus:ring-ring focus:outline-none"
                            placeholder="Čo som sa naučil, odkazy, problémy… (markdown)"
                            aria-label="Poznámky v markdowne"
                        />
                        <InputError :message="notesForm.errors.notes" />
                        <div class="flex items-center gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="notesForm.processing"
                                >Uložiť</Button
                            >
                            <Button
                                v-if="task.notes"
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="editingNotes = false"
                            >
                                Zrušiť
                            </Button>
                            <span class="ml-auto text-xs text-muted-foreground"
                                >Markdown</span
                            >
                        </div>
                    </form>
                    <div
                        v-else
                        class="prose-kq rounded-xl border bg-card p-5"
                        v-html="task.notes_html"
                    />
                </section>

                <section class="space-y-3">
                    <h2 class="text-lg font-semibold">Záznamy času</h2>
                    <ul
                        v-if="task.time_entries.length"
                        class="divide-y rounded-xl border bg-card"
                    >
                        <li
                            v-for="entry in task.time_entries"
                            :key="entry.id"
                            class="flex items-center gap-3 px-4 py-2.5 text-sm"
                        >
                            <span class="w-24 shrink-0 text-muted-foreground">{{
                                formatDate(entry.started_at, true)
                            }}</span>
                            <span class="font-medium tabular-nums">
                                {{
                                    entry.ended_at
                                        ? formatMinutes(entry.minutes)
                                        : 'beží…'
                                }}
                            </span>
                            <span
                                class="min-w-0 flex-1 truncate text-muted-foreground"
                                >{{ entry.note }}</span
                            >
                            <button
                                type="button"
                                class="rounded p-1 text-muted-foreground hover:text-destructive"
                                aria-label="Zmazať záznam"
                                @click="deleteEntry(entry.id)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        Zatiaľ žiadny zaznamenaný čas.
                    </p>
                </section>
            </div>

            <aside class="order-first space-y-6 lg:order-last">
                <section class="space-y-3 rounded-xl border bg-card p-4">
                    <h2 class="text-sm font-semibold">Stav</h2>
                    <div class="grid grid-cols-2 gap-2">
                        <Button
                            v-for="s in statuses"
                            :key="s.value"
                            size="sm"
                            :variant="
                                task.status === s.value ? 'default' : 'outline'
                            "
                            :disabled="
                                statusForm.processing ||
                                (s.value === 'done' && !canComplete)
                            "
                            @click="changeStatus(s.value)"
                        >
                            {{ s.label }}
                        </Button>
                    </div>
                    <p
                        v-if="!canComplete"
                        class="text-xs text-muted-foreground"
                    >
                        Projektová úloha: najprv pridaj dôkaz (repo, commit
                        alebo demo).
                    </p>
                    <form
                        v-if="askSkipReason"
                        class="space-y-2"
                        @submit.prevent="changeStatus('skipped')"
                    >
                        <Label for="skip_reason">Prečo preskakuješ?</Label>
                        <Input
                            id="skip_reason"
                            v-model="statusForm.skip_reason"
                            required
                            v-focus
                        />
                        <div class="flex gap-2">
                            <Button type="submit" size="sm" variant="secondary"
                                >Preskočiť</Button
                            >
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                @click="askSkipReason = false"
                                >Zrušiť</Button
                            >
                        </div>
                    </form>
                    <InputError
                        :message="
                            statusForm.errors.status ??
                            statusForm.errors.skip_reason
                        "
                    />
                </section>

                <section class="space-y-3 rounded-xl border bg-card p-4">
                    <h2 class="text-sm font-semibold">Čas</h2>
                    <Button
                        class="w-full"
                        :variant="timerRunsHere ? 'secondary' : 'default'"
                        @click="toggleTimer"
                    >
                        <component
                            :is="timerRunsHere ? Square : Play"
                            class="size-4"
                        />
                        {{ timerRunsHere ? 'Zastaviť timer' : 'Spustiť timer' }}
                    </Button>
                    <form
                        class="grid grid-cols-2 gap-2"
                        @submit.prevent="logTime"
                    >
                        <Input
                            v-model="timeForm.date"
                            type="date"
                            :max="today"
                            aria-label="Dátum"
                        />
                        <Input
                            v-model="timeForm.minutes"
                            type="number"
                            min="1"
                            max="960"
                            aria-label="Minúty"
                        />
                        <Input
                            v-model="timeForm.note"
                            class="col-span-2"
                            placeholder="Poznámka (voliteľné)"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            class="col-span-2"
                            :disabled="timeForm.processing"
                        >
                            Zapísať ručne
                        </Button>
                        <InputError
                            class="col-span-2"
                            :message="
                                timeForm.errors.minutes ?? timeForm.errors.date
                            "
                        />
                    </form>
                </section>

                <section class="space-y-3 rounded-xl border bg-card p-4">
                    <h2 class="text-sm font-semibold">
                        Dôkaz o splnení
                        <span
                            v-if="task.requires_proof"
                            class="font-normal text-muted-foreground"
                            >(povinný)</span
                        >
                    </h2>
                    <form class="space-y-2" @submit.prevent="saveProof">
                        <Input
                            v-model="proofUrl"
                            type="url"
                            placeholder="https://github.com/…"
                            aria-label="Odkaz na dôkaz"
                        />
                        <InputError :message="proofError" />
                        <div class="flex items-center gap-2">
                            <Button
                                type="submit"
                                size="sm"
                                variant="outline"
                                :disabled="proofSaving"
                                >Uložiť</Button
                            >
                            <a
                                v-if="task.proof_url"
                                :href="task.proof_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-sm text-primary hover:underline"
                            >
                                Otvoriť <ExternalLink class="size-3.5" />
                            </a>
                        </div>
                    </form>
                </section>

                <Button
                    v-if="task.is_custom"
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    @click="deleteTask"
                >
                    <Trash2 class="size-4" /> Zmazať úlohu
                </Button>
            </aside>
        </div>
    </div>
</template>
