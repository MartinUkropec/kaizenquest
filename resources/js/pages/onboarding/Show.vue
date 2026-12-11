<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import OnboardingController from '@/actions/App/Http/Controllers/Learning/OnboardingController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { weekdayLabels } from '@/lib/format';
import { show } from '@/routes/onboarding';

type ModuleOption = {
    id: number;
    code: string | null;
    title: string;
    known_percent: number;
};

const props = defineProps<{
    settings: {
        weekly_hours: number;
        study_days: number[];
        start_date: string;
    };
    isFirstRun: boolean;
    modules: ModuleOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Kapacita a harmonogram', href: show() }],
    },
});

const form = useForm({
    weekly_hours: props.settings.weekly_hours,
    study_days: [...props.settings.study_days],
    start_date: props.settings.start_date,
    known: Object.fromEntries(
        props.modules.map((m) => [m.id, m.known_percent]),
    ) as Record<number, number>,
});

const knownLevels = [
    { value: 0, label: 'Nové' },
    { value: 30, label: 'Trochu' },
    { value: 60, label: 'Dosť' },
    { value: 100, label: 'Viem' },
];

const hoursPerDay = computed(() =>
    form.study_days.length
        ? (Number(form.weekly_hours) / form.study_days.length).toFixed(1)
        : '—',
);

function toggleDay(day: number) {
    form.study_days = form.study_days.includes(day)
        ? form.study_days.filter((d) => d !== day)
        : [...form.study_days, day].sort();
}

function submit() {
    form.submit(OnboardingController.store());
}
</script>

<template>
    <Head title="Kapacita a harmonogram" />

    <div class="mx-auto w-full max-w-3xl space-y-8 p-4 md:p-8">
        <header class="space-y-2">
            <p
                v-if="isFirstRun"
                class="text-sm font-medium tracking-wide text-primary uppercase"
            >
                Vitaj v KaizenQuest
            </p>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{
                    isFirstRun
                        ? 'Nastavme realistický plán'
                        : 'Kapacita a harmonogram'
                }}
            </h1>
            <p class="text-muted-foreground">
                Podľa tvojej reálnej kapacity a toho, čo už vieš, prepočítam
                dátumy modulov a fáz. Kedykoľvek sa sem môžeš vrátiť a plán
                upraviť.
            </p>
        </header>

        <form class="space-y-8" @submit.prevent="submit">
            <section
                class="grid gap-6 rounded-xl border bg-card p-5 sm:grid-cols-2"
            >
                <div class="grid gap-2">
                    <Label for="weekly_hours">Hodín týždenne</Label>
                    <Input
                        id="weekly_hours"
                        v-model="form.weekly_hours"
                        type="number"
                        min="1"
                        max="80"
                        step="0.5"
                        required
                    />
                    <p class="text-xs text-muted-foreground">
                        ≈ {{ hoursPerDay }} h na študijný deň
                    </p>
                    <InputError :message="form.errors.weekly_hours" />
                </div>

                <div class="grid gap-2">
                    <Label for="start_date">Dátum štartu</Label>
                    <Input
                        id="start_date"
                        v-model="form.start_date"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.start_date" />
                </div>

                <fieldset class="grid gap-2 sm:col-span-2">
                    <legend class="mb-2 text-sm font-medium">
                        Študijné dni
                    </legend>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="(label, day) in weekdayLabels"
                            :key="day"
                            type="button"
                            class="h-10 w-12 rounded-lg border text-sm font-medium transition-colors"
                            :class="
                                form.study_days.includes(Number(day))
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'hover:bg-muted'
                            "
                            :aria-pressed="
                                form.study_days.includes(Number(day))
                            "
                            @click="toggleDay(Number(day))"
                        >
                            {{ label }}
                        </button>
                    </div>
                    <InputError :message="form.errors.study_days" />
                </fieldset>
            </section>

            <section class="space-y-3">
                <div>
                    <h2 class="text-lg font-semibold">Čo už čiastočne vieš?</h2>
                    <p class="text-sm text-muted-foreground">
                        Znalosť zníži plánované hodiny modulu. Úlohy ostanú v
                        pláne, len sa s nimi počíta kratšie.
                    </p>
                </div>

                <ul class="divide-y rounded-xl border bg-card">
                    <li
                        v-for="module in modules"
                        :key="module.id"
                        class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <span class="text-sm">
                            <span
                                class="mr-2 font-mono text-xs text-muted-foreground"
                                >{{ module.code }}</span
                            >{{ module.title }}
                        </span>
                        <div
                            class="inline-flex shrink-0 rounded-lg border p-0.5"
                            role="radiogroup"
                            :aria-label="`Znalosť: ${module.title}`"
                        >
                            <button
                                v-for="level in knownLevels"
                                :key="level.value"
                                type="button"
                                role="radio"
                                :aria-checked="
                                    form.known[module.id] === level.value
                                "
                                class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                                :class="
                                    form.known[module.id] === level.value
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                @click="form.known[module.id] = level.value"
                            >
                                {{ level.label }}
                            </button>
                        </div>
                    </li>
                </ul>
            </section>

            <div class="sticky bottom-4 flex justify-end">
                <Button
                    type="submit"
                    size="lg"
                    :disabled="form.processing"
                    class="shadow-lg"
                >
                    {{
                        isFirstRun
                            ? 'Vytvoriť harmonogram'
                            : 'Prepočítať harmonogram'
                    }}
                </Button>
            </div>
        </form>
    </div>
</template>
