<script setup lang="ts">
import { IconCircleFilled } from '@tabler/icons-vue';
import { computed } from 'vue';

import LabelBadge from '@/components/labels/LabelBadge.vue';
import ProviderIcon from '@/components/omnichat/shared/ProviderIcon.vue';
import { Avatar } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import date from '@/date';
import type { ConversationListItem } from '@/types/omnichat';

type Props = {
    conversation: ConversationListItem;
    active?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    active: false,
});

const formatTime = (value: string | null): string => {
    if (!value) return '';
    return date.diffForHumans(value);
};

const hasUnread = computed(() => props.conversation.unread_count > 0);
</script>

<template>
    <div
        :class="[
            'group flex cursor-pointer items-start gap-3 border-l-2 px-3 py-3 transition-colors hover:bg-muted/70',
            active
                ? 'border-primary bg-primary/8'
                : 'border-transparent bg-card',
        ]"
    >
        <Avatar
            :src="conversation.contact.avatar_url"
            :name="conversation.contact.display_name"
            class="size-10 shrink-0"
            fallback-class="bg-violet-100 text-violet-700 font-bold"
        />

        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-2">
                    <h3
                        :class="[
                            'truncate text-sm',
                            hasUnread ? 'font-bold' : 'font-medium',
                        ]"
                    >
                        {{ conversation.contact.display_name }}
                    </h3>
                    <ProviderIcon
                        :provider="conversation.channel.provider"
                        class="size-3.5 shrink-0 text-muted-foreground"
                    />
                </div>
                <span
                    class="shrink-0 text-xs text-muted-foreground"
                >{{ formatTime(conversation.last_message_at) }}</span>
            </div>

            <p
                :class="[
                    'mt-1 line-clamp-1 text-xs text-muted-foreground',
                    hasUnread ? 'font-medium' : 'font-normal',
                ]"
            >
                {{ conversation.last_message_preview || '—' }}
            </p>

            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                <Badge
                    v-if="hasUnread"
                    variant="default"
                    class="h-5 gap-1 px-1.5 text-xs"
                >
                    <IconCircleFilled class="size-2" />
                    {{ conversation.unread_count }}
                </Badge>

                <LabelBadge
                    v-for="label in conversation.labels.slice(0, 2)"
                    :key="label.id"
                    :label="label"
                    class="text-xs"
                />

                <span
                    v-if="conversation.labels.length > 2"
                    class="text-xs font-bold text-foreground/60"
                >
                    +{{ conversation.labels.length - 2 }}
                </span>

                <Avatar
                    v-if="conversation.assigned_user"
                    :src="conversation.assigned_user.avatar_url"
                    :name="conversation.assigned_user.name"
                    class="ml-auto size-5"
                    fallback-class="bg-blue-100 text-blue-700 text-[10px] font-bold"
                />
            </div>
        </div>
    </div>
</template>
