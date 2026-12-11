<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Flag, Flame, Snowflake } from '@lucide/vue';
import { computed } from 'vue';
import ActivityHeatmap from '@/components/dashboard/ActivityHeatmap.vue';
import PaceChart from '@/components/dashboard/PaceChart.vue';
import StatTile from '@/components/dashboard/StatTile.vue';
import ProgressBar from '@/components/learning/ProgressBar.vue';
import StatusBadge from '@/components/learning/StatusBadge.vue';
import TypeBadge from '@/components/learning/TypeBadge.vue';
import { formatDate, formatHours } from '@/lib/format';
import { dashboard, roadmap } from '@/routes';
import { show as showModule } from '@/routes/modules';
import { show as showTask } from '@/routes/tasks';
import type { PhaseData, ProgressData, TaskSummary } from '@/types';

type Props = {
    overall: ProgressData;
    phases: (PhaseData & { projected_end_on: string | null })[];
    today: (TaskSummary & { module_title: string })[];
    isStudyDay: boolean;
    streak: {
        current: number;
        longest: number;
        active_today: boolean;
        freeze_available: boolean;
        frozen_days: string[];
    };
    week: {
        goal_hours: number;
        logged_hours: number;
        percent: number;
        week_start: string;
    };
    heatmap: {
        days: { date: string; minutes: number }[];
        target_minutes: number;
    };
    pace: {
        points: { date: string; planned: number; actual: number }[];
        total_hours: number;
        delta_hours: number;
        delta_days: number;
    };
    milestone: {
        slug: string;
        code: string | null;
        title: string;
        progress: number;
        planned_end_on: string | null;
        projected_end_on: string | null;
        days_left: number | null;
        slip_days: number | null;
    } | null;
};

const props = defineProps<Props>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Prehľad', href: dashboard() }] },
});

const paceLabel = computed(() => {
    const { delta_hours: h, delta_days: d } = props.pace;

    if (Math.abs(h) < 0.5) {
        return { text: 'Presne podľa plánu', tone: 'text-muted-foreground' };
    }

    const days = Math.abs(d);
    const unit =
        days === 1
            ? 'študijný deň'
            : days >= 2 && days <= 4
              ? 'študijné dni'
              : 'študijných dní';

    return h > 0
        ? {
              text: `Pred plánom o ${formatHours(h)} (${days} ${unit})`,
              tone: 'text-emerald-600 dark:text-emerald-400',
          }
        : {
              text: `Za plánom o ${formatHours(-h)} (${days} ${unit})`,
              tone: 'text-amber-600 dark:text-amber-400',
          };
});

const streakDays = computed(() => {
    const n = props.streak.current;

    return n === 1 ? 'deň' : n >= 2 && n <= 4 ? 'dni' : 'dní';
});
</script>

<template>
    <Head title="Prehľad" />

    <div class="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
        <!-- Headline numbers -->
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <StatTile
                label="Celkový progres"
                :value="`${overall.percent} %`"
                :hint="`${overall.done_count} z ${overall.total_count} úloh`"
            >
                <ProgressBar
                    :percent="overall.percent"
                    size="sm"
                    class="mt-2"
                />
            </StatTile>
            <StatTile
                label="Streak"
                :value="`${streak.current} ${streakDays}`"
                :hint="`Najdlhší: ${streak.longest}`"
            >
                <div
                    class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs"
                >
                    <span
                        :class="
                            streak.active_today
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                        class="inline-flex items-center gap-1"
                    >
                        <Flame class="size-3.5" />
                        {{
                            streak.active_today
                                ? 'Dnes splnené'
                                : 'Dnes ešte nie'
                        }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1 text-muted-foreground"
                        :title="'1 voľný deň týždenne bez straty streaku'"
                    >
                        <Snowflake class="size-3.5" />
                        {{
                            streak.freeze_available
                                ? 'Voľný deň k dispozícii'
                                : 'Voľný deň použitý'
                        }}
                    </span>
                </div>
            </StatTile>
            <StatTile
                label="Tento týždeň"
                :value="`${formatHours(week.logged_hours)} / ${formatHours(week.goal_hours)}`"
                :hint="`${week.percent} % týždenného cieľa`"
            >
                <ProgressBar
                    :percent="week.percent"
                    size="sm"
                    class="mt-2"
                    label="Týždenný cieľ"
                />
            </StatTile>
            <StatTile
                label="Tempo"
                :value="
                    pace.delta_hours >= 0
                        ? `+${formatHours(pace.delta_hours)}`
                        : `−${formatHours(-pace.delta_hours)}`
                "
            >
                <span class="text-xs" :class="paceLabel.tone">{{
                    paceLabel.text
                }}</span>
            </StatTile>
        </section>

        <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
            <!-- Today -->
            <section class="space-y-3 rounded-xl border bg-card p-5">
                <div>
                    <h2 class="text-lg font-semibold">Čo robím dnes</h2>
                    <p v-if="!isStudyDay" class="text-xs text-muted-foreground">
                        Dnes nie je študijný deň – oddych je tiež plán.
                    </p>
                </div>
                <ol v-if="today.length" class="space-y-2">
                    <li v-for="task in today" :key="task.id">
                        <Link
                            :href="showTask(task.id)"
                            class="group flex items-start gap-3 rounded-lg border p-3 transition-colors hover:border-primary/40 hover:bg-muted/40"
                        >
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <p class="text-xs text-muted-foreground">
                                    {{ task.module_title }}
                                </p>
                                <p class="leading-snug font-medium">
                                    {{ task.title }}
                                </p>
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
                                    <span class="text-xs text-muted-foreground">
                                        {{ formatHours(task.logged_hours) }} /
                                        {{ formatHours(task.estimated_hours) }}
                                    </span>
                                </div>
                            </div>
                            <ArrowRight
                                class="mt-1 size-4 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-0.5"
                            />
                        </Link>
                    </li>
                </ol>
                <p v-else class="text-sm text-muted-foreground">
                    Všetko hotové. Čas na retrospektívu a ďalšiu fázu.
                </p>
            </section>

            <!-- Milestone -->
            <section
                v-if="milestone"
                class="flex flex-col gap-3 rounded-xl border bg-card p-5"
            >
                <p
                    class="flex items-center gap-1.5 text-xs font-medium tracking-wide text-primary uppercase"
                >
                    <Flag class="size-3.5" /> Najbližší míľnik
                </p>
                <Link
                    :href="showModule(milestone.slug)"
                    class="text-lg leading-snug font-semibold hover:underline"
                >
                    {{ milestone.title }}
                </Link>
                <div
                    v-if="milestone.days_left !== null"
                    class="flex items-baseline gap-2"
                >
                    <span
                        class="text-4xl font-semibold tracking-tight tabular-nums"
                        >{{ Math.max(0, milestone.days_left) }}</span
                    >
                    <span class="text-sm text-muted-foreground">
                        {{
                            milestone.days_left < 0
                                ? 'dní po termíne'
                                : 'dní do plánovaného termínu'
                        }}
                    </span>
                </div>
                <ProgressBar :percent="milestone.progress" size="sm" />
                <dl class="grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <dt class="text-muted-foreground">Plán</dt>
                        <dd class="font-medium">
                            {{ formatDate(milestone.planned_end_on) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Odhad podľa tempa</dt>
                        <dd
                            class="font-medium"
                            :class="
                                (milestone.slip_days ?? 0) > 0
                                    ? 'text-amber-600 dark:text-amber-400'
                                    : ''
                            "
                        >
                            {{ formatDate(milestone.projected_end_on) }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        <!-- Pace chart -->
        <section class="space-y-3 rounded-xl border bg-card p-5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-lg font-semibold">Nahromadené hodiny</h2>
                <span class="text-xs text-muted-foreground"
                    >Celý plán: {{ formatHours(pace.total_hours) }}</span
                >
            </div>
            <PaceChart :points="pace.points" />
        </section>

        <!-- Heatmap -->
        <section class="space-y-3 rounded-xl border bg-card p-5">
            <h2 class="text-lg font-semibold">Aktivita</h2>
            <ActivityHeatmap
                :days="heatmap.days"
                :target-minutes="heatmap.target_minutes"
            />
        </section>

        <!-- Phases -->
        <section class="space-y-3">
            <div class="flex items-baseline justify-between">
                <h2 class="text-lg font-semibold">Fázy</h2>
                <Link
                    :href="roadmap()"
                    class="text-sm text-primary hover:underline"
                    >Celý plán</Link
                >
            </div>
            <div class="grid gap-3 md:grid-cols-3">
                <article
                    v-for="phase in phases"
                    :key="phase.id"
                    class="space-y-3 rounded-xl border bg-card p-4"
                >
                    <div class="flex items-baseline justify-between gap-2">
                        <h3 class="font-medium">{{ phase.title }}</h3>
                        <span class="text-sm font-semibold tabular-nums"
                            >{{ phase.progress.percent }} %</span
                        >
                    </div>
                    <ProgressBar :percent="phase.progress.percent" size="sm" />
                    <ul class="space-y-1.5">
                        <li
                            v-for="module in phase.modules"
                            :key="module.id"
                            class="flex items-center gap-2 text-xs"
                        >
                            <span
                                class="w-8 shrink-0 font-mono text-muted-foreground"
                                >{{ module.code }}</span
                            >
                            <Link
                                :href="showModule(module.slug)"
                                class="min-w-0 flex-1 truncate hover:underline"
                                >{{ module.title }}</Link
                            >
                            <span
                                class="w-8 shrink-0 text-right text-muted-foreground tabular-nums"
                                >{{ module.progress.percent }}%</span
                            >
                        </li>
                    </ul>
                    <dl class="grid grid-cols-2 gap-2 border-t pt-3 text-xs">
                        <div>
                            <dt class="text-muted-foreground">Plán</dt>
                            <dd class="font-medium">
                                {{ formatDate(phase.planned_end_on) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Odhad</dt>
                            <dd class="font-medium">
                                {{ formatDate(phase.projected_end_on) }}
                            </dd>
                        </div>
                    </dl>
                </article>
            </div>
        </section>
    </div>
</template>
