<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, PartyPopper, Repeat, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import ReviewController from '@/actions/App/Http/Controllers/Ai/ReviewController';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { show as showModule } from '@/routes/modules';
import { index } from '@/routes/reviews';

type DueItem = {
    id: number;
    step: number;
    due_on: string | null;
    module_title: string;
    module_slug: string;
    question: string;
    options: string[];
};

type Feedback = {
    correct: boolean;
    correct_option: string;
    explanation: string;
    next_due_on: string | null;
    mastered: boolean;
};

const props = defineProps<{
    due: DueItem[];
    upcoming: number;
    mastered: number;
    intervals: number[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Opakovanie', href: index() }] },
});

// The answered card stays on screen with feedback until the user moves on.
const answered = ref<{
    item: DueItem;
    chosen: number;
    feedback: Feedback;
} | null>(null);
const current = computed(() => answered.value?.item ?? props.due[0] ?? null);
const remaining = computed(() => props.due.length);

function answer(item: DueItem, chosen: number) {
    router.visit(ReviewController.answer(item.id), {
        data: { answer: chosen },
        preserveScroll: true,
        // Keep the local "answered" state: without this the page remounts on success.
        preserveState: true,
        onSuccess: (page) => {
            const feedback = page.flash.review as Feedback | undefined;

            if (feedback) {
                answered.value = { item, chosen, feedback };
            }
        },
    });
}

function next() {
    answered.value = null;
}
</script>

<template>
    <Head title="Opakovanie" />

    <div class="mx-auto w-full max-w-3xl space-y-6 p-4 md:p-8">
        <header class="space-y-1">
            <h1
                class="flex items-center gap-2 text-2xl font-semibold tracking-tight"
            >
                <Repeat class="size-5 text-primary" /> Opakovanie
            </h1>
            <p class="text-muted-foreground">
                Otázky z kvízov, ktoré si netrafil, sa vracajú po
                {{ intervals.join(', ') }} dňoch. Chyba vráti otázku na
                začiatok.
            </p>
            <p class="text-sm text-muted-foreground">
                Dnes:
                <span class="font-medium text-foreground tabular-nums">{{
                    remaining
                }}</span>
                · Neskôr: <span class="tabular-nums">{{ upcoming }}</span> ·
                Zvládnuté: <span class="tabular-nums">{{ mastered }}</span>
            </p>
        </header>

        <section v-if="current" class="space-y-4 rounded-xl border bg-card p-5">
            <p class="text-xs text-muted-foreground">
                <Link
                    :href="showModule(current.module_slug)"
                    class="hover:underline"
                    >{{ current.module_title }}</Link
                >
                · krok {{ current.step + 1 }}/{{ intervals.length }}
            </p>
            <p class="font-medium">{{ current.question }}</p>

            <div class="grid gap-1.5">
                <button
                    v-for="(option, oi) in current.options"
                    :key="oi"
                    type="button"
                    :disabled="answered !== null"
                    class="flex items-start gap-2 rounded-lg border px-3 py-2 text-left text-sm transition-colors disabled:cursor-default"
                    :class="
                        answered === null
                            ? 'hover:border-primary/50 hover:bg-muted'
                            : option === answered.feedback.correct_option
                              ? 'border-success bg-success/10'
                              : oi === answered.chosen
                                ? 'border-destructive bg-destructive/5'
                                : 'opacity-60'
                    "
                    @click="answer(current, oi)"
                >
                    <span
                        class="mt-0.5 size-4 shrink-0 text-center text-xs text-muted-foreground"
                        >{{ 'ABCD'[oi] }}</span
                    >
                    {{ option }}
                </button>
            </div>

            <div v-if="answered" class="space-y-3 border-t pt-4">
                <p
                    class="flex items-center gap-2 text-sm font-medium"
                    :class="
                        answered.feedback.correct
                            ? 'text-success'
                            : 'text-destructive'
                    "
                >
                    <Check v-if="answered.feedback.correct" class="size-4" />
                    <X v-else class="size-4" />
                    {{ answered.feedback.correct ? 'Správne' : 'Nesprávne' }}
                    <span class="font-normal text-muted-foreground">
                        ·
                        <template v-if="answered.feedback.mastered"
                            >otázka zvládnutá, už sa nevráti</template
                        >
                        <template v-else
                            >ďalšie opakovanie
                            {{
                                formatDate(answered.feedback.next_due_on)
                            }}</template
                        >
                    </span>
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ answered.feedback.explanation }}
                </p>
                <Button size="sm" @click="next">{{
                    due.length ? 'Ďalšia otázka' : 'Hotovo'
                }}</Button>
            </div>
        </section>

        <section
            v-else
            class="flex flex-col items-center gap-2 rounded-xl border border-dashed p-10 text-center"
        >
            <PartyPopper class="size-6 text-primary" />
            <p class="font-medium">Na dnes nič na opakovanie.</p>
            <p class="max-w-sm text-sm text-muted-foreground">
                Nové otázky pribudnú, keď v kvíze pri module netrafíš odpoveď.
            </p>
        </section>
    </div>
</template>
