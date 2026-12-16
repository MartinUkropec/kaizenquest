<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProgressBar from '@/components/learning/ProgressBar.vue';
import { formatDate } from '@/lib/format';
import { aiUsage } from '@/routes';

type FeatureRow = {
    feature: string;
    calls: number;
    input_tokens: number;
    output_tokens: number;
    cache_read_tokens: number;
    cost_usd: number;
    avg_latency_ms: number;
    failed: number;
};

type Call = {
    id: number;
    feature: string;
    model: string;
    status: 'ok' | 'refused' | 'error';
    tokens: number;
    cost_usd: number;
    latency_ms: number;
    error: string | null;
    created_at: string;
};

const props = defineProps<{
    budget: number;
    spent: number;
    model: string;
    fallback_model: string;
    by_feature: FeatureRow[];
    daily: { date: string; cost_usd: number }[];
    recent: Call[];
    configured: boolean;
    driver: 'anthropic' | 'claude_code';
    metered: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'AI náklady', href: aiUsage() }] },
});

const featureLabels: Record<string, string> = {
    tutor: 'AI tútor',
    quiz: 'Kvízy',
    weekly_review: 'Týždenné zhodnotenie',
};

const usd = (value: number, digits = 2) =>
    value.toLocaleString('sk-SK', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    });
const int = (value: number) => value.toLocaleString('sk-SK');

const percent = computed(() =>
    props.budget > 0
        ? Math.min(100, Math.round((props.spent / props.budget) * 100))
        : 0,
);
const totalCalls = computed(() =>
    props.by_feature.reduce((sum, row) => sum + row.calls, 0),
);

// Daily cost bars: single series, so no legend; hover shows the exact value.
const maxDaily = computed(() =>
    Math.max(0.01, ...props.daily.map((d) => d.cost_usd)),
);
const hovered = ref<number | null>(null);
const hoveredDay = computed(() =>
    hovered.value === null ? null : props.daily[hovered.value],
);
</script>

<template>
    <Head title="AI náklady" />

    <div class="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
        <header class="space-y-1">
            <h1 class="text-2xl font-semibold tracking-tight">
                AI náklady a volania
            </h1>
            <p class="text-muted-foreground">
                Každé volanie modelu sa loguje s tokenmi, cenou a latenciou.
                Model {{ model }}, záložný {{ fallback_model }}.
            </p>
        </header>

        <p
            v-if="!configured"
            class="rounded-xl border border-warning/50 bg-warning/10 px-4 py-3 text-sm"
        >
            Chýba <code class="font-mono">ANTHROPIC_API_KEY</code> v
            <code class="font-mono">.env</code>. AI funkcie zatiaľ nebudú
            fungovať (alebo použijú prihlásenie cez
            <code class="font-mono">ant auth login</code>, ak ho máš).
        </p>

        <section class="grid gap-3 sm:grid-cols-3">
            <div
                v-if="!metered"
                class="rounded-xl border bg-card p-4 sm:col-span-2"
            >
                <p class="text-xs text-muted-foreground">Režim</p>
                <p class="mt-1 text-2xl font-semibold">Claude Code</p>
                <p class="mt-2 text-xs text-muted-foreground">
                    Volania idú cez lokálne Claude Code CLI v rámci tvojho
                    predplatného, za tokeny sa neplatí a mesačný rozpočet sa
                    neuplatňuje. Tokeny sa stále logujú.
                </p>
            </div>
            <div v-else class="rounded-xl border bg-card p-4 sm:col-span-2">
                <p class="text-xs text-muted-foreground">Tento mesiac</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums">
                    {{ usd(spent) }}
                    <span class="text-base font-normal text-muted-foreground"
                        >z {{ usd(budget) }}</span
                    >
                </p>
                <ProgressBar
                    :percent="percent"
                    class="mt-3"
                    label="Čerpanie mesačného rozpočtu"
                />
                <p class="mt-2 text-xs text-muted-foreground">
                    Po vyčerpaní rozpočtu sa AI funkcie do konca mesiaca vypnú.
                </p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-xs text-muted-foreground">
                    Volania tento mesiac
                </p>
                <p class="mt-1 text-2xl font-semibold tabular-nums">
                    {{ int(totalCalls) }}
                </p>
            </div>
        </section>

        <section class="space-y-3 rounded-xl border bg-card p-4">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-sm font-semibold">Denné náklady (30 dní)</h2>
                <p
                    class="text-xs text-muted-foreground tabular-nums"
                    aria-live="polite"
                >
                    <template v-if="hoveredDay"
                        >{{ formatDate(hoveredDay.date) }}:
                        {{ usd(hoveredDay.cost_usd, 4) }}</template
                    >
                    <template v-else
                        >max. {{ usd(maxDaily, 4) }} / deň</template
                    >
                </p>
            </div>
            <div
                class="flex h-32 items-end gap-0.5"
                role="img"
                aria-label="Stĺpcový graf denných nákladov na AI za posledných 30 dní"
            >
                <div
                    v-for="(day, i) in daily"
                    :key="day.date"
                    class="flex h-full flex-1 items-end"
                    @mouseenter="hovered = i"
                    @mouseleave="hovered = null"
                >
                    <div
                        class="w-full rounded-t-[4px] transition-colors"
                        :class="hovered === i ? 'bg-primary' : 'bg-primary/70'"
                        :style="{
                            height:
                                day.cost_usd > 0
                                    ? `max(2px, ${(day.cost_usd / maxDaily) * 100}%)`
                                    : '0',
                        }"
                    />
                </div>
            </div>
            <div
                class="flex justify-between border-t pt-1 text-xs text-muted-foreground"
            >
                <span>{{ formatDate(daily[0]?.date, true) }}</span>
                <span>dnes</span>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-semibold">Podľa funkcie (tento mesiac)</h2>
            <div class="overflow-x-auto rounded-xl border bg-card">
                <table class="w-full text-sm">
                    <thead class="text-xs text-muted-foreground">
                        <tr class="border-b">
                            <th class="px-4 py-2 text-left font-medium">
                                Funkcia
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Volania
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Vstup
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Z cache
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Výstup
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Ø latencia
                            </th>
                            <th class="px-4 py-2 text-right font-medium">
                                Cena
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in by_feature"
                            :key="row.feature"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-2">
                                {{ featureLabels[row.feature] ?? row.feature }}
                                <span
                                    v-if="row.failed"
                                    class="text-xs text-destructive"
                                    >· {{ row.failed }} zlyhaní</span
                                >
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ int(row.calls) }}
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ int(row.input_tokens) }}
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ int(row.cache_read_tokens) }}
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ int(row.output_tokens) }}
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ (row.avg_latency_ms / 1000).toFixed(1) }} s
                            </td>
                            <td
                                class="px-4 py-2 text-right font-medium tabular-nums"
                            >
                                {{ usd(row.cost_usd, 4) }}
                            </td>
                        </tr>
                        <tr v-if="!by_feature.length">
                            <td
                                colspan="7"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                Tento mesiac zatiaľ žiadne volania.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section v-if="recent.length" class="space-y-3">
            <h2 class="text-lg font-semibold">Posledné volania</h2>
            <ul class="divide-y rounded-xl border bg-card text-sm">
                <li
                    v-for="call in recent"
                    :key="call.id"
                    class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-2.5"
                >
                    <span
                        class="size-2 shrink-0 rounded-full"
                        :class="{
                            'bg-success': call.status === 'ok',
                            'bg-warning': call.status === 'refused',
                            'bg-destructive': call.status === 'error',
                        }"
                        :aria-label="call.status"
                    />
                    <span class="w-40 shrink-0">{{
                        featureLabels[call.feature] ?? call.feature
                    }}</span>
                    <span class="text-xs text-muted-foreground">{{
                        call.model
                    }}</span>
                    <span
                        class="ml-auto text-xs text-muted-foreground tabular-nums"
                    >
                        {{ int(call.tokens) }} tok ·
                        {{ (call.latency_ms / 1000).toFixed(1) }} s ·
                        {{ usd(call.cost_usd, 4) }} ·
                        {{ formatDate(call.created_at, true) }}
                    </span>
                    <p
                        v-if="call.error"
                        class="w-full truncate text-xs text-destructive"
                        :title="call.error"
                    >
                        {{ call.error }}
                    </p>
                </li>
            </ul>
        </section>
    </div>
</template>
