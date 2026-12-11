<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { useStream } from '@laravel/stream-vue';
import { Bot, Send, Trash2 } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import TutorController from '@/actions/App/Http/Controllers/Ai/TutorController';
import { Button } from '@/components/ui/button';
import type { TutorMessageData } from '@/types';

const props = defineProps<{
    moduleSlug: string;
    messages: TutorMessageData[];
}>();

// Must match TutorController::ERROR_MARKER.
const ERROR_MARKER = '\u0000ERROR:';

const input = ref('');
const pendingQuestion = ref<string | null>(null);
const log = ref<HTMLElement | null>(null);

const { data, isFetching, isStreaming, send, clearData } = useStream<{
    message: string;
}>(TutorController.ask.url(props.moduleSlug), {
    onFinish: () => {
        // Reload persisted history (server-rendered markdown) and drop the live buffer.
        router.reload({
            only: ['ai'],
            onFinish: () => {
                // The question is persisted server-side either way; an error stays visible.
                pendingQuestion.value = null;

                if (!streamError.value) {
                    clearData();
                }
            },
        });
    },
    onError: () => {
        pendingQuestion.value = null;
    },
});

const busy = computed(() => isFetching.value || isStreaming.value);
const streamError = computed(() =>
    data.value.includes(ERROR_MARKER)
        ? data.value.split(ERROR_MARKER)[1]
        : null,
);
const liveAnswer = computed(() => data.value.split(ERROR_MARKER)[0]);

function ask() {
    const message = input.value.trim();

    if (!message || busy.value) {
        return;
    }

    clearData();
    pendingQuestion.value = message;
    input.value = '';
    send({ message });
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        ask();
    }
}

function clearHistory() {
    if (confirm('Vymazať celú konverzáciu s tútorom pre tento modul?')) {
        router.visit(TutorController.clear(props.moduleSlug), {
            preserveScroll: true,
            only: ['ai'],
        });
    }
}

watch([() => props.messages.length, data], async () => {
    await nextTick();
    log.value?.scrollTo({ top: log.value.scrollHeight });
});

const starters = [
    'Vysvetli mi hlavný pojem tohto modulu na príklade z Laravelu.',
    'Polož mi otázku, ktorá overí, či rozumiem svojim poznámkam.',
    'Na čo si mám dať pozor pri ďalšej úlohe?',
];
</script>

<template>
    <section class="flex flex-col rounded-xl border bg-card">
        <header
            class="flex items-center justify-between gap-3 border-b px-4 py-3"
        >
            <div class="flex items-center gap-2">
                <Bot class="size-4 text-primary" />
                <h2 class="text-sm font-semibold whitespace-nowrap">
                    AI tútor
                </h2>
                <span
                    class="hidden truncate text-xs text-muted-foreground 2xl:inline"
                >
                    pozná tento modul a tvoje poznámky · navádza otázkami
                </span>
            </div>
            <Button
                v-if="messages.length"
                variant="ghost"
                size="sm"
                class="h-7 text-xs text-muted-foreground"
                :disabled="busy"
                @click="clearHistory"
            >
                <Trash2 class="size-3.5" /> Vymazať
            </Button>
        </header>

        <div
            ref="log"
            class="max-h-[28rem] min-h-40 space-y-3 overflow-y-auto px-4 py-4"
            aria-live="polite"
        >
            <p
                v-if="!messages.length && !pendingQuestion"
                class="text-sm text-muted-foreground"
            >
                Spýtaj sa na čokoľvek k modulu. Tútor ti nedá hotové riešenie,
                ale pomôže ti k nemu dôjsť.
            </p>

            <template v-for="message in messages" :key="message.id">
                <div
                    v-if="message.role === 'user'"
                    class="ml-auto max-w-[85%] rounded-xl rounded-br-sm bg-primary/10 px-3 py-2 text-sm whitespace-pre-line"
                >
                    {{ message.content }}
                </div>
                <div
                    v-else
                    class="prose-kq max-w-[95%] text-sm"
                    v-html="message.html"
                />
            </template>

            <template v-if="pendingQuestion">
                <div
                    class="ml-auto max-w-[85%] rounded-xl rounded-br-sm bg-primary/10 px-3 py-2 text-sm whitespace-pre-line"
                >
                    {{ pendingQuestion }}
                </div>
                <div class="max-w-[95%] text-sm whitespace-pre-line">
                    <span v-if="liveAnswer">{{ liveAnswer }}</span>
                    <span
                        v-else-if="busy"
                        class="inline-flex gap-1 text-muted-foreground"
                        aria-label="Tútor premýšľa"
                    >
                        <span
                            class="size-1.5 animate-bounce rounded-full bg-current"
                        />
                        <span
                            class="size-1.5 animate-bounce rounded-full bg-current [animation-delay:150ms]"
                        />
                        <span
                            class="size-1.5 animate-bounce rounded-full bg-current [animation-delay:300ms]"
                        />
                    </span>
                </div>
            </template>
            <p
                v-if="streamError"
                class="rounded-lg border border-destructive/40 bg-destructive/5 px-3 py-2 text-sm text-destructive"
            >
                {{ streamError }}
            </p>
        </div>

        <div
            v-if="!messages.length && !pendingQuestion"
            class="flex flex-wrap gap-1.5 px-4 pb-3"
        >
            <button
                v-for="starter in starters"
                :key="starter"
                type="button"
                class="rounded-full border px-2.5 py-1 text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                @click="input = starter"
            >
                {{ starter }}
            </button>
        </div>

        <form class="flex items-end gap-2 border-t p-3" @submit.prevent="ask">
            <label for="tutor-input" class="sr-only">Otázka pre tútora</label>
            <textarea
                id="tutor-input"
                v-model="input"
                rows="2"
                maxlength="4000"
                placeholder="Napíš otázku… (Enter odošle, Shift+Enter nový riadok)"
                class="min-h-10 flex-1 resize-none rounded-lg border bg-transparent px-3 py-2 text-sm focus:ring-2 focus:ring-ring focus:outline-none"
                @keydown="onKeydown"
            />
            <Button
                type="submit"
                size="icon"
                :disabled="busy || !input.trim()"
                aria-label="Odoslať"
            >
                <Send class="size-4" />
            </Button>
        </form>
    </section>
</template>
