<script setup lang="ts">
import { IconMoodSmile, IconPaperclip, IconSend, IconSticker } from '@tabler/icons-vue';
import { ref } from 'vue';

import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';

type Props = {
    disabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    disabled: false,
});

const emit = defineEmits<{
    (e: 'send', body: string, isInternal: boolean): void;
}>();

const messageBody = ref('');
const mode = ref<'reply' | 'internal'>('reply');

const handleSend = () => {
    if (!messageBody.value.trim()) return;

    emit('send', messageBody.value, mode.value === 'internal');
    messageBody.value = '';
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        handleSend();
    }
};
</script>

<template>
    <div
        :class="[
            'shrink-0 border-t border-border bg-card px-4 py-3',
            mode === 'internal'
                ? 'bg-yellow-50 dark:bg-yellow-950/30'
                : 'bg-card',
        ]"
    >
        <div class="mx-auto mb-2 flex max-w-3xl items-center justify-between">
            <div class="flex items-center gap-1" role="group">
                <Button
                    type="button"
                    size="sm"
                    :variant="mode === 'reply' ? 'secondary' : 'ghost'"
                    @click="mode = 'reply'"
                >
                    {{ $t('omnichat.composer.reply') }}
                </Button>
                <Button
                    type="button"
                    size="sm"
                    :variant="mode === 'internal' ? 'secondary' : 'ghost'"
                    @click="mode = 'internal'"
                >
                    {{ $t('omnichat.composer.internal_note') }}
                </Button>
            </div>

            <div class="flex items-center gap-1">
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8"
                    :disabled="disabled"
                >
                    <IconMoodSmile class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8"
                    :disabled="disabled"
                >
                    <IconPaperclip class="size-4" />
                </Button>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8"
                    :disabled="disabled"
                >
                    <IconSticker class="size-4" />
                </Button>
            </div>
        </div>

        <div class="relative mx-auto max-w-3xl rounded-xl border border-border bg-background shadow-sm focus-within:ring-2 focus-within:ring-primary/20">
            <Textarea
                v-model="messageBody"
                :placeholder="
                    mode === 'internal'
                        ? $t('omnichat.composer.internal_placeholder')
                        : $t('omnichat.composer.reply_placeholder')
                "
                :disabled="disabled"
                class="min-h-[72px] resize-none border-0 bg-transparent pr-12 shadow-none focus-visible:ring-0"
                @keydown="handleKeyDown"
            />
            <Button
                size="icon"
                class="absolute bottom-2 right-2 size-8"
                :disabled="disabled || !messageBody.trim()"
                @click="handleSend"
            >
                <IconSend class="size-4" />
            </Button>
        </div>

        <p class="mx-auto mt-2 max-w-3xl text-[11px] text-muted-foreground">
            <kbd class="rounded border border-border bg-muted px-1.5 py-0.5">Enter</kbd>
            {{ $t('omnichat.composer.send_hint') }}
            <kbd class="rounded border border-border bg-muted px-1.5 py-0.5">Shift+Enter</kbd>
            {{ $t('omnichat.composer.newline_hint') }}
        </p>
    </div>
</template>
