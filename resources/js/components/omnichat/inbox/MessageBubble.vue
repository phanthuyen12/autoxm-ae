<script setup lang="ts">
import { IconCheck, IconChecks, IconClock, IconExclamationCircle } from '@tabler/icons-vue';
import { computed } from 'vue';

import { Avatar } from '@/components/ui/avatar';
import date from '@/date';
import type { OmnichatMessage } from '@/types/omnichat';

type Props = {
    message: OmnichatMessage;
    showSender?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showSender: true,
});

const isInbound = computed(() => props.message.direction === 'inbound');
const isInternal = computed(() => props.message.direction === 'internal');

const statusIcon = computed(() => {
    if (props.message.status === 'failed') return IconExclamationCircle;
    if (props.message.status === 'pending') return IconClock;
    if (props.message.status === 'read') return IconChecks;
    if (props.message.status === 'delivered') return IconChecks;
    if (props.message.status === 'sent') return IconCheck;
    return null;
});

const statusColor = computed(() => {
    if (props.message.status === 'failed') return 'text-destructive';
    if (props.message.status === 'read') return 'text-blue-500';
    return 'text-muted-foreground';
});

const formatTime = (value: string | null): string => {
    if (!value) return '';
    return date.formatTime(value);
};
</script>

<template>
    <div
        :class="[
            'flex gap-2.5',
            isInbound ? 'justify-start' : 'justify-end',
            isInternal && 'mx-auto max-w-2xl',
        ]"
    >
        <Avatar
            v-if="isInbound && showSender && message.sender"
            :src="message.sender.avatar_url"
            :name="message.sender.name"
            class="size-8 shrink-0"
            fallback-class="bg-violet-100 text-violet-700 text-xs font-bold"
        />

        <div
            :class="[
                'flex max-w-[78%] flex-col gap-1',
                isInbound ? 'items-start' : 'items-end',
            ]"
        >
            <div
                v-if="showSender && message.sender"
                class="px-1 text-xs font-medium text-foreground/70"
            >
                {{ message.sender.name }}
            </div>

            <div
                :class="[
                    'rounded-2xl px-4 py-2.5 shadow-sm',
                    isInternal
                        ? 'border border-amber-300 bg-amber-50 dark:border-amber-700 dark:bg-amber-950/30'
                        : isInbound
                          ? 'rounded-tl-md border border-border bg-card'
                          : 'rounded-tr-md bg-amber-100 text-amber-950 dark:bg-amber-900/50 dark:text-amber-50',
                ]"
            >
                <div
                    v-if="isInternal"
                    class="mb-1 text-xs font-semibold text-yellow-700 dark:text-yellow-300"
                >
                    {{ $t('omnichat.message.internal_note') }}
                </div>
                <p class="whitespace-pre-wrap break-words text-sm">
                    {{ message.body }}
                </p>
            </div>

            <div class="flex items-center gap-1 px-1 text-xs text-muted-foreground">
                <span>{{ formatTime(message.created_at) }}</span>
                <component
                    :is="statusIcon"
                    v-if="!isInbound && statusIcon"
                    :class="['size-3', statusColor]"
                />
                <span v-if="message.status === 'failed'" class="text-destructive">
                    {{ $t('omnichat.message.failed') }}
                </span>
            </div>
        </div>

        <Avatar
            v-if="!isInbound && !isInternal && showSender && message.sender"
            :src="message.sender.avatar_url"
            :name="message.sender.name"
            class="size-8 shrink-0"
            fallback-class="bg-blue-100 text-blue-700 text-xs font-bold"
        />
    </div>
</template>
