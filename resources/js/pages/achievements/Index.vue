<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Head } from '@inertiajs/vue3';
import { Award, Check, Lock } from '@lucide/vue';
import AchievementController from '@/actions/App/Http/Controllers/Learning/AchievementController';
import ProgressBar from '@/components/learning/ProgressBar.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import { index } from '@/routes/achievements';
import type { LevelData } from '@/types';

type BadgeData = {
    key: string;
    title: string;
    description: string;
    manual: boolean;
    earned_at: string | null;
};

defineProps<{
    level: LevelData;
    levels: { number: number; min_xp: number; title: string }[];
    badges: BadgeData[];
    history: {
        id: number;
        amount: number;
        reason: string;
        occurred_at: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Úspechy', href: index() }] },
});

function claim(badge: BadgeData) {
    if (
        confirm(
            `Naozaj si splnil „${badge.title}“? Tento odznak si udeľuješ sám.`,
        )
    ) {
        router.visit(AchievementController.claim(badge.key), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="Úspechy" />

    <div class="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-8">
        <section
            class="grid gap-6 rounded-xl border bg-card p-5 md:grid-cols-[1fr_16rem]"
        >
            <div class="space-y-3">
                <p
                    class="text-xs font-medium tracking-wide text-primary uppercase"
                >
                    Level {{ level.number }}
                </p>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ level.title }}
                </h1>
                <ProgressBar
                    :percent="level.progress"
                    label="Progres k ďalšiemu levelu"
                />
                <p class="text-sm text-muted-foreground">
                    <span class="font-medium text-foreground tabular-nums"
                        >{{ level.xp.toLocaleString('sk-SK') }} XP</span
                    >
                    <template v-if="level.next_title">
                        ·
                        {{
                            (
                                (level.next_min_xp ?? 0) - level.xp
                            ).toLocaleString('sk-SK')
                        }}
                        XP do „{{ level.next_title }}“
                    </template>
                </p>
            </div>
            <ol class="space-y-1.5 text-sm">
                <li
                    v-for="l in levels"
                    :key="l.number"
                    class="flex items-center justify-between gap-3"
                    :class="
                        l.number <= level.number
                            ? 'text-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    <span class="flex items-center gap-2">
                        <Check
                            v-if="l.number < level.number"
                            class="size-3.5 text-primary"
                        />
                        <span
                            v-else-if="l.number === level.number"
                            class="size-2 rounded-full bg-primary"
                        />
                        <span v-else class="size-2 rounded-full bg-muted" />
                        {{ l.title }}
                    </span>
                    <span class="text-xs tabular-nums">{{
                        l.min_xp.toLocaleString('sk-SK')
                    }}</span>
                </li>
            </ol>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-semibold">Odznaky</h2>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="badge in badges"
                    :key="badge.key"
                    class="flex gap-3 rounded-xl border p-4"
                    :class="
                        badge.earned_at
                            ? 'border-primary/30 bg-primary/5'
                            : 'bg-card'
                    "
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-full"
                        :class="
                            badge.earned_at
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        <Award v-if="badge.earned_at" class="size-5" />
                        <Lock v-else class="size-4" />
                    </div>
                    <div class="min-w-0 space-y-1">
                        <p
                            class="leading-tight font-medium"
                            :class="{
                                'text-muted-foreground': !badge.earned_at,
                            }"
                        >
                            {{ badge.title }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ badge.description }}
                        </p>
                        <p v-if="badge.earned_at" class="text-xs text-primary">
                            Získané {{ formatDate(badge.earned_at) }}
                        </p>
                        <Button
                            v-else-if="badge.manual"
                            size="sm"
                            variant="outline"
                            class="mt-1 h-7 text-xs"
                            @click="claim(badge)"
                        >
                            Splnil som
                        </Button>
                    </div>
                </li>
            </ul>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-semibold">História XP</h2>
            <ul
                v-if="history.length"
                class="divide-y rounded-xl border bg-card"
            >
                <li
                    v-for="event in history"
                    :key="event.id"
                    class="flex items-center gap-3 px-4 py-2.5 text-sm"
                >
                    <span
                        class="w-16 shrink-0 font-medium tabular-nums"
                        :class="
                            event.amount > 0
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                    >
                        {{ event.amount > 0 ? '+' : '' }}{{ event.amount }} XP
                    </span>
                    <span class="min-w-0 flex-1 truncate">{{
                        event.reason
                    }}</span>
                    <span class="shrink-0 text-xs text-muted-foreground">{{
                        formatDate(event.occurred_at, true)
                    }}</span>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                Prvé XP prídu s prvou dokončenou úlohou.
            </p>
        </section>
    </div>
</template>
