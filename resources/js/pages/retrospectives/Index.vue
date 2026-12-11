<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Sparkles } from '@lucide/vue';
import RetrospectiveController from '@/actions/App/Http/Controllers/Learning/RetrospectiveController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatDate, formatHours } from '@/lib/format';
import { index } from '@/routes/retrospectives';

type Retro = {
    id: number;
    week_start: string;
    went_well: string;
    went_badly: string;
    next_week: string;
    energy: number | null;
    ai_feedback_html: string | null;
    ai_feedback_at: string | null;
};

const props = defineProps<{
    week: {
        start: string;
        end: string;
        logged_hours: number;
        completed: string[];
    };
    current: Retro | null;
    history: Retro[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Retrospektívy', href: index() }] },
});

const form = useForm({
    went_well: props.current?.went_well ?? '',
    went_badly: props.current?.went_badly ?? '',
    next_week: props.current?.next_week ?? '',
    energy: props.current?.energy ?? 3,
});

const fields = [
    {
        key: 'went_well',
        label: 'Čo išlo',
        placeholder: 'Čo sa podarilo, čo ma bavilo…',
    },
    {
        key: 'went_badly',
        label: 'Čo nešlo',
        placeholder: 'Kde som sa zasekol, čo som odkladal a prečo…',
    },
    {
        key: 'next_week',
        label: 'Plán na ďalší týždeň',
        placeholder: 'Konkrétne 1–3 veci, ktoré urobím…',
    },
] as const;

function regenerate() {
    if (props.current) {
        router.visit(RetrospectiveController.review(props.current.id), {
            preserveScroll: true,
        });
    }
}

const energyLabels = ['Vyčerpaný', 'Unavený', 'OK', 'Dobre', 'Výborne'];
</script>

<template>
    <Head title="Retrospektívy" />

    <div class="mx-auto w-full max-w-4xl space-y-8 p-4 md:p-8">
        <header class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">
                Týždenná retrospektíva
            </h1>
            <p class="text-muted-foreground">
                Týždeň {{ formatDate(week.start, true) }} –
                {{ formatDate(week.end) }} ·
                {{ formatHours(week.logged_hours) }} ·
                {{ week.completed.length }} hotových úloh
            </p>
        </header>

        <div class="grid gap-6 lg:grid-cols-[1fr_16rem]">
            <form
                class="space-y-5 rounded-xl border bg-card p-5"
                @submit.prevent="form.submit(RetrospectiveController.store())"
            >
                <div
                    v-for="field in fields"
                    :key="field.key"
                    class="grid gap-2"
                >
                    <Label :for="field.key">{{ field.label }}</Label>
                    <textarea
                        :id="field.key"
                        v-model="form[field.key]"
                        rows="3"
                        required
                        :placeholder="field.placeholder"
                        class="w-full rounded-lg border bg-transparent p-3 text-sm focus:ring-2 focus:ring-ring focus:outline-none"
                    />
                    <InputError :message="form.errors[field.key]" />
                </div>

                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">Energia</legend>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="(label, i) in energyLabels"
                            :key="i"
                            type="button"
                            class="rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                            :class="
                                form.energy === i + 1
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'hover:bg-muted'
                            "
                            :aria-pressed="form.energy === i + 1"
                            @click="form.energy = i + 1"
                        >
                            {{ label }}
                        </button>
                    </div>
                </fieldset>

                <Button type="submit" :disabled="form.processing">
                    {{
                        current
                            ? 'Aktualizovať'
                            : 'Uložiť retrospektívu (+30 XP)'
                    }}
                </Button>
            </form>

            <aside class="space-y-3">
                <section class="rounded-xl border bg-card p-4">
                    <h2 class="mb-2 text-sm font-semibold">
                        Hotové tento týždeň
                    </h2>
                    <ul
                        v-if="week.completed.length"
                        class="space-y-1.5 text-sm"
                    >
                        <li
                            v-for="title in week.completed"
                            :key="title"
                            class="leading-snug"
                        >
                            ✓ {{ title }}
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        Zatiaľ nič. Aj to je informácia.
                    </p>
                </section>
                <section
                    v-if="current?.ai_feedback_html"
                    class="rounded-xl border border-primary/30 bg-primary/5 p-4"
                >
                    <h2
                        class="mb-2 flex items-center gap-1.5 text-sm font-semibold"
                    >
                        <Sparkles class="size-4 text-primary" /> AI zhodnotenie
                    </h2>
                    <div class="prose-kq" v-html="current.ai_feedback_html" />
                </section>
            </aside>
        </div>

        <section v-if="history.length" class="space-y-3">
            <h2 class="text-lg font-semibold">Predchádzajúce týždne</h2>
            <details
                v-for="retro in history"
                :key="retro.id"
                class="group rounded-xl border bg-card"
            >
                <summary
                    class="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 text-sm font-medium"
                >
                    Týždeň od {{ formatDate(retro.week_start) }}
                    <span class="text-xs font-normal text-muted-foreground">
                        Energia {{ retro.energy ?? '–' }}/5<template
                            v-if="retro.ai_feedback_at"
                        >
                            · AI zhodnotenie</template
                        >
                    </span>
                </summary>
                <div
                    class="grid gap-4 border-t px-4 py-4 text-sm md:grid-cols-3"
                >
                    <div>
                        <h3
                            class="mb-1 text-xs font-medium text-muted-foreground"
                        >
                            Čo išlo
                        </h3>
                        <p class="whitespace-pre-line">{{ retro.went_well }}</p>
                    </div>
                    <div>
                        <h3
                            class="mb-1 text-xs font-medium text-muted-foreground"
                        >
                            Čo nešlo
                        </h3>
                        <p class="whitespace-pre-line">
                            {{ retro.went_badly }}
                        </p>
                    </div>
                    <div>
                        <h3
                            class="mb-1 text-xs font-medium text-muted-foreground"
                        >
                            Plán
                        </h3>
                        <p class="whitespace-pre-line">{{ retro.next_week }}</p>
                    </div>
                    <div
                        v-if="retro.ai_feedback_html"
                        class="prose-kq rounded-lg bg-muted/50 p-3 md:col-span-3"
                        v-html="retro.ai_feedback_html"
                    />
                </div>
            </details>
        </section>
    </div>
</template>
