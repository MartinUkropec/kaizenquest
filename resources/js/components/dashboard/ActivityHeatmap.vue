<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatDate, formatMinutes } from '@/lib/format';

type Day = { date: string; minutes: number };

const props = defineProps<{ days: Day[]; targetMinutes: number }>();

const CELL = 11;
const GAP = 3;
const STEP = CELL + GAP;
const LEFT = 22;
const TOP = 16;

// Sequential single hue: the primary color at increasing strength.
const levelClasses = [
    'fill-muted',
    'fill-primary/25',
    'fill-primary/50',
    'fill-primary/75',
    'fill-primary',
];

function level(minutes: number): number {
    if (minutes === 0) {
        return 0;
    }

    const ratio = minutes / Math.max(1, props.targetMinutes);

    if (ratio < 0.5) {
        return 1;
    }

    if (ratio < 1) {
        return 2;
    }

    return ratio < 1.5 ? 3 : 4;
}

const cells = computed(() =>
    props.days.map((day, index) => ({
        ...day,
        x: LEFT + Math.floor(index / 7) * STEP,
        y: TOP + (index % 7) * STEP,
        level: level(day.minutes),
    })),
);

const weeks = computed(() => Math.ceil(props.days.length / 7));
const width = computed(() => LEFT + weeks.value * STEP);
const height = TOP + 7 * STEP;

const monthLabels = computed(() => {
    const labels: { x: number; text: string }[] = [];
    let lastMonth = -1;

    for (let week = 0; week < weeks.value; week++) {
        const day = props.days[week * 7];

        if (!day) {
            continue;
        }

        const month = new Date(day.date).getMonth();

        if (month !== lastMonth) {
            labels.push({
                x: LEFT + week * STEP,
                text: new Intl.DateTimeFormat('sk-SK', {
                    month: 'short',
                }).format(new Date(day.date)),
            });
            lastMonth = month;
        }
    }

    // Drop a label that would collide with the next one.
    return labels.filter(
        (l, i) => i === labels.length - 1 || labels[i + 1].x - l.x >= STEP * 3,
    );
});

const totalHours = computed(
    () => Math.round(props.days.reduce((s, d) => s + d.minutes, 0) / 6) / 10,
);
const activeDays = computed(
    () => props.days.filter((d) => d.minutes > 0).length,
);

const hovered = ref<(typeof cells.value)[number] | null>(null);
</script>

<template>
    <div class="space-y-3">
        <div class="relative overflow-x-auto pb-1" dir="rtl">
            <!-- rtl container keeps the most recent weeks visible on narrow screens -->
            <svg
                :viewBox="`0 0 ${width} ${height}`"
                :width="width"
                :height="height"
                class="block"
                dir="ltr"
                role="img"
                :aria-label="`Aktivita za posledný rok: ${totalHours} hodín, ${activeDays} aktívnych dní`"
                @mouseleave="hovered = null"
            >
                <text
                    v-for="m in monthLabels"
                    :key="m.x"
                    :x="m.x"
                    y="10"
                    class="fill-muted-foreground text-[9px]"
                >
                    {{ m.text }}
                </text>
                <text
                    :x="0"
                    :y="TOP + STEP + 9"
                    class="fill-muted-foreground text-[9px]"
                >
                    Ut
                </text>
                <text
                    :x="0"
                    :y="TOP + 3 * STEP + 9"
                    class="fill-muted-foreground text-[9px]"
                >
                    Št
                </text>
                <text
                    :x="0"
                    :y="TOP + 5 * STEP + 9"
                    class="fill-muted-foreground text-[9px]"
                >
                    So
                </text>
                <rect
                    v-for="cell in cells"
                    :key="cell.date"
                    :x="cell.x"
                    :y="cell.y"
                    :width="CELL"
                    :height="CELL"
                    rx="2"
                    :class="[
                        levelClasses[cell.level],
                        hovered?.date === cell.date ? 'stroke-foreground' : '',
                    ]"
                    stroke-width="1.5"
                    @mouseenter="hovered = cell"
                />
            </svg>
            <div
                v-if="hovered"
                class="pointer-events-none absolute z-10 rounded-md border bg-popover px-2 py-1 text-xs whitespace-nowrap shadow-md"
                dir="ltr"
                :style="{
                    left: `${hovered.x + CELL + 6}px`,
                    top: `${hovered.y - 6}px`,
                }"
            >
                <span class="font-medium">{{
                    hovered.minutes
                        ? formatMinutes(hovered.minutes)
                        : 'Bez aktivity'
                }}</span>
                <span class="text-muted-foreground">
                    · {{ formatDate(hovered.date) }}</span
                >
            </div>
        </div>
        <div
            class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground"
        >
            <span
                >{{ totalHours.toLocaleString('sk-SK') }} h za rok ·
                {{ activeDays }} aktívnych dní</span
            >
            <span class="flex items-center gap-1">
                Menej
                <svg
                    v-for="(cls, i) in levelClasses"
                    :key="i"
                    width="11"
                    height="11"
                    aria-hidden="true"
                >
                    <rect width="11" height="11" rx="2" :class="cls" />
                </svg>
                Viac
            </span>
        </div>
    </div>
</template>
