<script setup lang="ts">
import { IconChevronDown } from '@tabler/icons-vue';
import { computed } from 'vue';

import MessageBubble from '@/components/omnichat/inbox/MessageBubble.vue';
import { Button } from '@/components/ui/button';
import { ScrollArea } from '@/components/ui/scroll-area';
import date from '@/date';
import type { OmnichatMessage } from '@/types/omnichat';

type Props = {
    messages: {
        data: OmnichatMessage[];
        meta: {
            hasNextPage: boolean;
        };
    } | null;
};

const props = defineProps<Props>();

const groupedMessages = computed(() => {
    if (!props.messages?.data) return [];

    const groups: Array<{ date: string; messages: OmnichatMessage[] }> = [];
    let currentGroup: { date: string; messages: OmnichatMessage[] } | null = null;

    props.messages.data.forEach((message) => {
        const messageDate = date.formatDate(message.created_at);

        if (!currentGroup || currentGroup.date !== messageDate) {
            currentGroup = { date: messageDate, messages: [] };
            groups.push(currentGroup);
        }

        currentGroup.messages.push(message);
    });

    return groups;
});

const shouldShowSender = (message: OmnichatMessage, index: number, messages: OmnichatMessage[]): boolean => {
    if (index === 0) return true;

    const prevMessage = messages[index - 1];
    if (!prevMessage) return true;

    if (message.direction !== prevMessage.direction) return true;
    if (message.sender_contact_id !== prevMessage.sender_contact_id) return true;
    if (message.sender_user_id !== prevMessage.sender_user_id) return true;

    const timeDiff = new Date(message.created_at).getTime() - new Date(prevMessage.created_at).getTime();
    if (timeDiff > 5 * 60 * 1000) return true;

    return false;
};
</script>

<template>
    <ScrollArea class="min-h-0 flex-1 bg-muted/20">
        <div v-if="!messages" class="flex h-full items-center justify-center">
            <p class="text-sm text-muted-foreground">
                {{ $t('omnichat.inbox.select_conversation') }}
            </p>
        </div>

        <div v-else class="mx-auto w-full max-w-3xl space-y-5 px-5 py-6">
            <div
                v-if="messages.meta.hasNextPage"
                class="flex justify-center"
            >
                <Button variant="outline" size="sm">
                    <IconChevronDown class="size-4" />
                    {{ $t('omnichat.inbox.load_older') }}
                </Button>
            </div>

            <div
                v-for="group in groupedMessages"
                :key="group.date"
                class="space-y-3"
            >
                <div class="flex items-center justify-center">
                    <div class="rounded-full border border-border bg-background px-3 py-1 text-[11px] font-medium text-muted-foreground shadow-sm">
                        {{ group.date }}
                    </div>
                </div>

                <MessageBubble
                    v-for="(message, index) in group.messages"
                    :key="message.id"
                    :message="message"
                    :show-sender="shouldShowSender(message, index, group.messages)"
                />
            </div>
        </div>
    </ScrollArea>
</template>
