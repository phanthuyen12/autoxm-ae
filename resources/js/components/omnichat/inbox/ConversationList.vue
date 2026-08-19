<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    IconAdjustmentsHorizontal,
    IconCheck,
    IconChevronDown,
    IconRefresh,
    IconSearch,
    IconSettings,
} from '@tabler/icons-vue';
import { computed, ref } from 'vue';

import ConversationListItem from '@/components/omnichat/inbox/ConversationListItem.vue';
import ProviderIcon from '@/components/omnichat/shared/ProviderIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { ScrollArea } from '@/components/ui/scroll-area';
import { accounts } from '@/routes/app';
import type { ConversationListItem as ConversationItem } from '@/types/omnichat';

type Props = {
    conversations: {
        data: ConversationItem[];
        meta: {
            hasNextPage: boolean;
        };
    };
    selectedConversationId: string | null;
    search: string;
    canManagePages?: boolean;
    channels: Array<{
        id: string;
        provider: string;
        name: string;
        status: 'connected' | 'disconnected' | 'token_expired';
        is_active: boolean;
    }>;
};

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'select', conversationId: string): void;
    (e: 'update:search', value: string): void;
    (e: 'refresh'): void;
}>();

const searchQuery = ref(props.search);
const enabledPageIds = ref(new Set(props.channels.filter((channel) => channel.is_active).map((channel) => channel.id)));

const enabledProviders = computed(
    () =>
        new Set(
            props.channels
                .filter((channel) => enabledPageIds.value.has(channel.id))
                .map((channel) => channel.provider),
        ),
);

const togglePage = (pageId: string) => {
    const next = new Set(enabledPageIds.value);

    if (next.has(pageId)) {
        next.delete(pageId);
    } else {
        next.add(pageId);
    }

    enabledPageIds.value = next;
};

const handleSearchInput = (event: Event) => {
    const value = (event.target as HTMLInputElement).value;
    searchQuery.value = value;
    emit('update:search', value);
};

const unreadCount = computed(() => {
    return props.conversations.data.reduce((sum, conv) => sum + conv.unread_count, 0);
});

const filteredConversations = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase();

    const pageConversations = props.conversations.data.filter((conversation) =>
        enabledProviders.value.has(conversation.channel.provider),
    );

    if (!query) return pageConversations;

    return pageConversations.filter((conversation) =>
        [conversation.contact.display_name, conversation.last_message_preview]
            .filter(Boolean)
            .some((value) => value?.toLocaleLowerCase().includes(query)),
    );
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col overflow-hidden border-r border-border bg-card">
        <!-- Header -->
        <div class="shrink-0 border-b border-border bg-background p-3">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ $t('omnichat.inbox.title') }}</p>
                    <p class="text-xs text-muted-foreground">{{ conversations.data.length }} conversations</p>
                </div>

                <Popover>
                    <PopoverTrigger as-child>
                        <Button variant="outline" size="sm" class="h-8 shrink-0 gap-1.5 px-2.5 text-xs">
                            Pages {{ enabledPageIds.size }}/{{ channels.length }}
                            <IconChevronDown class="size-3.5" />
                        </Button>
                    </PopoverTrigger>
                    <PopoverContent align="end" class="w-72 p-0">
                        <div class="border-b border-border px-3 py-3">
                            <p class="text-sm font-semibold">Pages nhận tin nhắn</p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Chọn những Page được hiển thị trong Omnichat.
                            </p>
                        </div>

                        <div class="max-h-72 space-y-1 overflow-y-auto p-2">
                            <button
                                v-for="channel in channels"
                                :key="channel.id"
                                class="flex w-full items-center gap-2.5 rounded-lg px-2 py-2 text-left hover:bg-muted"
                                @click="togglePage(channel.id)"
                            >
                                <span
                                    class="flex size-4 shrink-0 items-center justify-center rounded border"
                                    :class="
                                        enabledPageIds.has(channel.id)
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-border'
                                    "
                                >
                                    <IconCheck v-if="enabledPageIds.has(channel.id)" class="size-3" />
                                </span>
                                <ProviderIcon :provider="channel.provider" class="size-4 shrink-0" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-medium">{{ channel.name }}</span>
                                    <span class="block truncate text-[11px] capitalize text-muted-foreground">
                                        {{ channel.provider }} · {{ channel.status }}
                                    </span>
                                </span>
                            </button>

                            <p v-if="channels.length === 0" class="px-2 py-4 text-center text-xs text-muted-foreground">
                                Chưa có Page nào được kết nối.
                            </p>
                        </div>

                        <div v-if="canManagePages" class="border-t border-border p-2">
                            <Button as-child variant="ghost" size="sm" class="w-full justify-start text-xs">
                                <Link :href="accounts.url()">
                                    <IconSettings class="size-3.5" />
                                    {{ $t('omnichat.channel.manage') }}
                                </Link>
                            </Button>
                        </div>
                    </PopoverContent>
                </Popover>
            </div>

            <!-- Search -->
            <div class="relative">
                <IconSearch
                    class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-foreground/60"
                />
                <Input
                    :value="searchQuery"
                    :placeholder="$t('omnichat.inbox.search_placeholder')"
                    class="h-10 rounded-xl border-border bg-card pl-9 pr-10 shadow-none"
                    @input="handleSearchInput"
                />
                <IconAdjustmentsHorizontal class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
            </div>

            <div class="mt-3 flex items-center gap-1.5 overflow-x-auto text-xs">
                <button class="flex shrink-0 items-center gap-1 rounded-full bg-primary px-3 py-1.5 font-medium text-primary-foreground">
                    All
                    <span class="rounded-full bg-primary-foreground/20 px-1.5">{{ filteredConversations.length }}</span>
                </button>
                <button class="shrink-0 rounded-full px-3 py-1.5 font-medium text-muted-foreground hover:bg-muted">Unread {{ unreadCount }}</button>
                <button class="shrink-0 rounded-full px-3 py-1.5 font-medium text-muted-foreground hover:bg-muted">Mentions</button>
                <Button variant="ghost" size="icon" class="ml-auto size-7 shrink-0" @click="emit('refresh')">
                    <IconRefresh class="size-3.5" />
                </Button>
            </div>

            <button class="mt-3 flex w-full items-center justify-end gap-1 text-xs font-medium text-muted-foreground">
                Newest
                <IconChevronDown class="size-3.5" />
            </button>
        </div>

        <!-- Conversation List -->
        <ScrollArea class="min-h-0 flex-1">
            <div class="space-y-1 p-2">
                <ConversationListItem
                    v-for="conversation in filteredConversations"
                    :key="conversation.id"
                    :conversation="conversation"
                    :active="conversation.id === selectedConversationId"
                    @click="emit('select', conversation.id)"
                />
            </div>

            <div
                v-if="filteredConversations.length === 0"
                class="flex flex-col items-center justify-center p-8 text-center"
            >
                <IconInbox class="mb-3 size-12 text-muted-foreground/50" />
                <p class="text-sm font-medium text-foreground">
                    {{ $t('omnichat.inbox.empty.title') }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ $t('omnichat.inbox.empty.description') }}
                </p>
            </div>
        </ScrollArea>
    </div>
</template>
