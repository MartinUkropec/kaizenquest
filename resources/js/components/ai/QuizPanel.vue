<script setup lang="ts">
import { router, usePoll } from '@inertiajs/vue3';
import { Check, ListChecks, LoaderCircle, X } from '@lucide/vue';
import { computed, watch } from 'vue';
import QuizController from '@/actions/App/Http/Controllers/Ai/QuizController';
import { Button } from '@/components/ui/button';
import type { ModuleAiData } from '@/types';

const props = defineProps<{ moduleSlug: string; ai: ModuleAiData }>();

const quiz = computed(() => props.ai.quiz);
const pending = computed(() => quiz.value?.status === 'pending');
const answered = computed(
    () => quiz.value?.questions.filter((q) => q.answered_index !== null) ?? [],
);
const score = computed(
    () =>
        answered.value.filter((q) => q.answered_index === q.correct_index)
            .length,
);
const finished = computed(
    () =>
        quiz.value?.status === 'ready' &&
        answered.value.length === quiz.value.questions.length,
);

// Generation runs on the queue; poll the AI props until the job finishes.
const { start, stop } = usePoll(2500, { only: ['ai'] }, { autoStart: false });
watch(pending, (isPending) => (isPending ? start() : stop()), {
    immediate: true,
});

function generate() {
    router.visit(QuizController.store(props.moduleSlug), {
        preserveScroll: true,
        only: ['ai', 'flash'],
    });
}

function answer(questionId: number, index: number) {
    router.visit(QuizController.answer(questionId), {
        data: { answer: index },
        preserveScroll: true,
        only: ['ai', 'reviewsDue'],
    });
}

function optionClass(
    q: { answered_index: number | null; correct_index: number | null },
    index: number,
) {
    if (q.answered_index === null) {
        return 'hover:border-primary/50 hover:bg-muted';
    }

    if (index === q.correct_index) {
        return 'border-success bg-success/10';
    }

    if (index === q.answered_index) {
        return 'border-destructive bg-destructive/5';
    }

    return 'opacity-60';
}
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header
            class="flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3"
        >
            <div class="flex items-center gap-2">
                <ListChecks class="size-4 text-primary" />
                <h2 class="text-sm font-semibold">Kvíz z mojich poznámok</h2>
                <span v-if="finished" class="text-xs text-muted-foreground"
                    >· {{ score }}/{{ quiz?.questions.length }} správne</span
                >
            </div>
            <Button
                v-if="ai.can_generate_quiz && !pending"
                size="sm"
                :variant="quiz && !ai.notes_changed ? 'outline' : 'default'"
                class="h-7 text-xs"
                @click="generate"
            >
                {{ quiz ? 'Nový kvíz' : 'Vygenerovať kvíz' }}
            </Button>
        </header>

        <div class="space-y-4 p-4">
            <p
                v-if="!ai.can_generate_quiz && !quiz"
                class="text-sm text-muted-foreground"
            >
                Kvíz sa generuje z tvojich poznámok v úlohách modulu. Napíš ich
                aspoň {{ ai.min_notes_chars }} znakov a AI ti z nich pripraví 5
                otázok. Chybné odpovede sa ti vrátia na opakovanie po 1, 3, 7 a
                14 dňoch.
            </p>

            <p
                v-if="pending"
                class="flex items-center gap-2 text-sm text-muted-foreground"
            >
                <LoaderCircle class="size-4 animate-spin" /> Pripravujem otázky…
                (beží na pozadí, môžeš pokračovať v práci)
            </p>

            <p
                v-if="quiz?.status === 'failed'"
                class="rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-sm text-destructive"
            >
                {{ quiz.error ?? 'Generovanie zlyhalo.' }}
            </p>

            <p
                v-if="quiz?.status === 'ready' && ai.notes_changed && finished"
                class="text-xs text-muted-foreground"
            >
                Poznámky sa od posledného kvízu zmenili, nový kvíz ich zohľadní.
            </p>

            <ol v-if="quiz?.status === 'ready'" class="space-y-5">
                <li
                    v-for="(q, qi) in quiz.questions"
                    :key="q.id"
                    class="space-y-2"
                >
                    <p class="text-sm font-medium">
                        {{ qi + 1 }}. {{ q.question }}
                    </p>
                    <div class="grid gap-1.5">
                        <button
                            v-for="(option, oi) in q.options"
                            :key="oi"
                            type="button"
                            :disabled="q.answered_index !== null"
                            class="flex items-start gap-2 rounded-lg border px-3 py-2 text-left text-sm transition-colors disabled:cursor-default"
                            :class="optionClass(q, oi)"
                            @click="answer(q.id, oi)"
                        >
                            <Check
                                v-if="
                                    q.answered_index !== null &&
                                    oi === q.correct_index
                                "
                                class="mt-0.5 size-4 shrink-0 text-success"
                            />
                            <X
                                v-else-if="q.answered_index === oi"
                                class="mt-0.5 size-4 shrink-0 text-destructive"
                            />
                            <span
                                v-else
                                class="mt-0.5 size-4 shrink-0 text-center text-xs text-muted-foreground"
                                >{{ 'ABCD'[oi] }}</span
                            >
                            {{ option }}
                        </button>
                    </div>
                    <p
                        v-if="q.explanation"
                        class="text-xs text-muted-foreground"
                    >
                        <template v-if="q.answered_index !== q.correct_index"
                            >Pridané do opakovania. </template
                        >{{ q.explanation }}
                    </p>
                </li>
            </ol>
        </div>
    </section>
</template>
