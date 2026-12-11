<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { computed, ref, useTemplateRef } from 'vue';
import { formatDate, formatHours } from '@/lib/format';

type Point = { date: string; planned: number; actual: number };

const props = defineProps<{ points: Point[] }>();

const container = useTemplateRef<HTMLDivElement>('container');
const { width: rawWidth } = useElementSize(container);

const HEIGHT = 200;
const PAD = { top: 12, right: 12, bottom: 24, left: 36 };

const width = computed(() => Math.max(280, rawWidth.value));
const innerW = computed(() => width.value - PAD.left - PAD.right);
const innerH = HEIGHT - PAD.top - PAD.bottom;

const maxY = computed(() => {
    const max = Math.max(
        1,
        ...props.points.flatMap((p) => [p.planned, p.actual]),
    );
    const step = niceStep(max / 4);

    return Math.ceil(max / step) * step;
});

function niceStep(raw: number): number {
    const magnitude = 10 ** Math.floor(Math.log10(raw));
    const normalized = raw / magnitude;

    return (
        (normalized <= 1 ? 1 : normalized <= 2 ? 2 : normalized <= 5 ? 5 : 10) *
        magnitude
    );
}

const ticks = computed(() => {
    const step = maxY.value / 4;

    return [0, 1, 2, 3, 4].map((i) => Math.round(i * step));
});

function x(index: number): number {
    const n = Math.max(1, props.points.length - 1);

    return PAD.left + (index / n) * innerW.value;
}

function y(value: number): number {
    return PAD.top + innerH - (value / maxY.value) * innerH;
}

function path(key: 'planned' | 'actual'): string {
    return props.points
        .map(
            (p, i) =>
                `${i === 0 ? 'M' : 'L'}${x(i).toFixed(1)},${y(p[key]).toFixed(1)}`,
        )
        .join(' ');
}

const hoverIndex = ref<number | null>(null);
const hovered = computed(() =>
    hoverIndex.value === null ? null : props.points[hoverIndex.value],
);

function onMove(event: PointerEvent) {
    const rect = (event.currentTarget as SVGElement).getBoundingClientRect();
    const rel = (event.clientX - rect.left - PAD.left) / innerW.value;
    const index = Math.round(rel * (props.points.length - 1));

    hoverIndex.value = Math.min(props.points.length - 1, Math.max(0, index));
}

const xLabels = computed(() => {
    if (props.points.length < 2) {
        return props.points.map((p, i) => ({
            i,
            text: formatDate(p.date, true),
        }));
    }

    const every = Math.max(
        1,
        Math.ceil(
            props.points.length / Math.max(2, Math.floor(innerW.value / 80)),
        ),
    );

    return props.points
        .map((p, i) => ({ i, text: formatDate(p.date, true) }))
        .filter((l) => l.i % every === 0 || l.i === props.points.length - 1)
        .filter(
            (l, idx, arr) =>
                idx === arr.length - 1 || arr[idx + 1].i - l.i >= every,
        );
});
</script>

<template>
    <div class="space-y-3">
        <div
            class="flex flex-wrap gap-4 text-xs text-muted-foreground"
            aria-hidden="true"
        >
            <span class="flex items-center gap-1.5">
                <svg width="16" height="4">
                    <line
                        x1="0"
                        y1="2"
                        x2="16"
                        y2="2"
                        class="stroke-primary"
                        stroke-width="2"
                    />
                </svg>
                Realita
            </span>
            <span class="flex items-center gap-1.5">
                <svg width="16" height="4">
                    <line
                        x1="0"
                        y1="2"
                        x2="16"
                        y2="2"
                        class="stroke-muted-foreground"
                        stroke-width="2"
                        stroke-dasharray="4 3"
                    />
                </svg>
                Plán
            </span>
        </div>

        <div ref="container" class="relative w-full">
            <p
                v-if="points.length === 0"
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Graf sa zobrazí po dátume štartu.
            </p>
            <svg
                v-else
                :width="width"
                :height="HEIGHT"
                class="block touch-none"
                role="img"
                aria-label="Nahromadené hodiny: plán vs. realita"
                @pointermove="onMove"
                @pointerleave="hoverIndex = null"
            >
                <g>
                    <line
                        v-for="t in ticks"
                        :key="t"
                        :x1="PAD.left"
                        :x2="width - PAD.right"
                        :y1="y(t)"
                        :y2="y(t)"
                        class="stroke-border"
                        stroke-width="1"
                    />
                    <text
                        v-for="t in ticks"
                        :key="`l${t}`"
                        :x="PAD.left - 6"
                        :y="y(t) + 3"
                        text-anchor="end"
                        class="fill-muted-foreground text-[10px] tabular-nums"
                    >
                        {{ t }}
                    </text>
                    <text
                        v-for="l in xLabels"
                        :key="`x${l.i}`"
                        :x="x(l.i)"
                        :y="HEIGHT - 6"
                        :text-anchor="
                            l.i === 0
                                ? 'start'
                                : l.i === points.length - 1
                                  ? 'end'
                                  : 'middle'
                        "
                        class="fill-muted-foreground text-[10px]"
                    >
                        {{ l.text }}
                    </text>
                </g>
                <path
                    :d="path('planned')"
                    fill="none"
                    class="stroke-muted-foreground"
                    stroke-width="2"
                    stroke-dasharray="5 4"
                />
                <path
                    :d="path('actual')"
                    fill="none"
                    class="stroke-primary"
                    stroke-width="2"
                    stroke-linejoin="round"
                />
                <g v-if="hovered && hoverIndex !== null">
                    <line
                        :x1="x(hoverIndex)"
                        :x2="x(hoverIndex)"
                        :y1="PAD.top"
                        :y2="PAD.top + innerH"
                        class="stroke-foreground/30"
                        stroke-width="1"
                    />
                    <circle
                        :cx="x(hoverIndex)"
                        :cy="y(hovered.planned)"
                        r="4"
                        class="fill-muted-foreground stroke-card"
                        stroke-width="2"
                    />
                    <circle
                        :cx="x(hoverIndex)"
                        :cy="y(hovered.actual)"
                        r="4"
                        class="fill-primary stroke-card"
                        stroke-width="2"
                    />
                </g>
            </svg>
            <div
                v-if="hovered && hoverIndex !== null"
                class="pointer-events-none absolute top-0 z-10 rounded-md border bg-popover px-2.5 py-1.5 text-xs shadow-md"
                :style="{
                    left: `${Math.min(x(hoverIndex) + 10, width - 150)}px`,
                }"
            >
                <div class="mb-1 font-medium">
                    {{ formatDate(hovered.date) }}
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-muted-foreground">Realita</span>
                    <span class="font-medium tabular-nums">{{
                        formatHours(hovered.actual)
                    }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-muted-foreground">Plán</span>
                    <span class="font-medium tabular-nums">{{
                        formatHours(hovered.planned)
                    }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
