<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

import ChannelSidebar from '@/components/omnichat/channels/ChannelSidebar.vue';
import ContactProfilePanel from '@/components/omnichat/contacts/ContactProfilePanel.vue';
import ConversationHeader from '@/components/omnichat/inbox/ConversationHeader.vue';
import ConversationList from '@/components/omnichat/inbox/ConversationList.vue';
import MessageComposer from '@/components/omnichat/inbox/MessageComposer.vue';
import MessageTimeline from '@/components/omnichat/inbox/MessageTimeline.vue';
import { Sheet, SheetContent } from '@/components/ui/sheet';
import AppLayout from '@/layouts/AppLayout.vue';
import { index as omnichatInbox } from '@/routes/app/omnichat';
import type { User } from '@/types';
import type {
    ConversationFilters,
    OmnichatConversation,
    OmnichatMessage,
} from '@/types/omnichat';

type Props = {
    conversations: {
        data: Array<{
            id: string;
            contact: {
                display_name: string;
                avatar_url: string | null;
            };
            channel: {
                provider: string;
            };
            last_message_preview: string | null;
            last_message_at: string | null;
            unread_count: number;
            status: 'open' | 'pending' | 'resolved' | 'spam';
            assigned_user: {
                name: string;
                avatar_url: string | null;
            } | null;
            labels: Array<{
                id: string;
                name: string;
                color: string;
            }>;
        }>;
        meta: {
            hasNextPage: boolean;
        };
    };
    selectedConversation: OmnichatConversation | null;
    messages: {
        data: OmnichatMessage[];
        meta: {
            hasNextPage: boolean;
        };
    } | null;
    filters: ConversationFilters;
    filterOptions: {
        channels: Array<{
            id: string;
            provider: string;
            name: string;
        }>;
        assignees: Array<{
            id: string;
            name: string;
            avatar_url: string | null;
        }>;
        labels: Array<{
            id: string;
            name: string;
            color: string;
        }>;
    };
    connectedChannels: Array<{
        id: string;
        provider: string;
        name: string;
        avatar_url: string | null;
        status: 'connected' | 'disconnected' | 'token_expired';
        is_active: boolean;
    }>;
    permissions: {
        manageChannels: boolean;
        assignConversations: boolean;
        sendMessages: boolean;
        editContacts: boolean;
    };
};

const props = defineProps<Props>();
const page = usePage();
const user = computed(() => page.props.auth.user as User);

const showChannelPanel = ref(false);
const showContactPanel = ref(false);
const showContactSheet = ref(false);
const localMessages = ref(props.messages);

const desktopGridClass = computed(() => {
    if (showChannelPanel.value && showContactPanel.value) {
        return 'grid-cols-[210px_280px_minmax(0,1fr)_260px] 2xl:grid-cols-[220px_300px_minmax(0,1fr)_280px]';
    }

    if (showChannelPanel.value) {
        return 'grid-cols-[210px_280px_minmax(0,1fr)] 2xl:grid-cols-[220px_300px_minmax(0,1fr)]';
    }

    if (showContactPanel.value) {
        return 'grid-cols-[280px_minmax(0,1fr)_260px] 2xl:grid-cols-[300px_minmax(0,1fr)_280px]';
    }

    return 'grid-cols-[280px_minmax(0,1fr)] 2xl:grid-cols-[300px_minmax(0,1fr)]';
});

watch(
    () => props.messages,
    (messages) => {
        localMessages.value = messages
            ? { data: [...messages.data], meta: { ...messages.meta } }
            : null;
    },
);

const selectedConversationId = computed(() => props.selectedConversation?.id ?? null);

const handleSelectConversation = (conversationId: string) => {
    router.get(
        omnichatInbox.url(),
        { conversation: conversationId },
        {
            preserveState: true,
            preserveScroll: true,
            only: ['selectedConversation', 'messages'],
        },
    );
};

const handleSearchUpdate = (value: string) => {
    router.get(
        omnichatInbox.url(),
        { ...props.filters, search: value },
        {
            preserveState: true,
            preserveScroll: true,
            only: ['conversations'],
        },
    );
};

const handleRefresh = () => {
    router.reload({ only: ['conversations', 'selectedConversation', 'messages'] });
};

const handleSendMessage = (body: string, isInternal: boolean) => {
    if (!props.selectedConversation || !localMessages.value) return;

    const timestamp = new Date().toISOString();

    localMessages.value.data.push({
        id: `demo-${Date.now()}`,
        workspace_id: props.selectedConversation.workspace_id,
        conversation_id: props.selectedConversation.id,
        sender_contact_id: null,
        sender_user_id: user.value.id,
        external_id: null,
        client_id: null,
        direction: isInternal ? 'internal' : 'outbound',
        type: 'text',
        body,
        status: isInternal ? 'sent' : 'delivered',
        sender: {
            id: user.value.id,
            name: user.value.name,
            avatar_url: user.value.photo_url,
        },
        attachments: [],
        sent_at: timestamp,
        delivered_at: isInternal ? null : timestamp,
        read_at: null,
        failed_at: null,
        error_message: null,
        created_at: timestamp,
    });
};

const toggleContactPanel = () => {
    showContactPanel.value = !showContactPanel.value;
};

const toggleChannelPanel = () => {
    showChannelPanel.value = !showChannelPanel.value;
};

const openContactSheet = () => {
    showContactSheet.value = true;
};
</script>

<template>
    <Head :title="$t('omnichat.inbox.page_title')" />

    <AppLayout full-width>
        <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
            <!-- Desktop: channel filters, conversations, chat, customer profile -->
            <div
                class="hidden min-h-0 flex-1 overflow-hidden lg:grid"
                :class="desktopGridClass"
            >
                <ChannelSidebar
                    v-if="showChannelPanel"
                    class="flex"
                    :channels="connectedChannels"
                    :can-manage-channels="permissions.manageChannels"
                />

                <ConversationList
                    class="min-h-0 min-w-0"
                    :conversations="conversations"
                    :channels="connectedChannels"
                    :selected-conversation-id="selectedConversationId"
                    :search="filters.search"
                    :can-manage-pages="permissions.manageChannels"
                    @select="handleSelectConversation"
                    @update:search="handleSearchUpdate"
                    @refresh="handleRefresh"
                />

                <div class="flex min-h-0 min-w-0 flex-col bg-background">
                    <ConversationHeader
                        v-if="selectedConversation"
                        :conversation="selectedConversation"
                        :show-channel-panel="showChannelPanel"
                        :show-channel-toggle="true"
                        :show-contact-panel="showContactPanel"
                        @toggle-channel-panel="toggleChannelPanel"
                        @toggle-contact-panel="toggleContactPanel"
                    />

                    <MessageTimeline
                        :messages="localMessages"
                        class="min-h-0 flex-1"
                    />

                    <MessageComposer
                        v-if="selectedConversation && permissions.sendMessages"
                        @send="handleSendMessage"
                    />
                </div>

                <ContactProfilePanel
                    v-if="showContactPanel && selectedConversation"
                    class="flex min-h-0 min-w-0"
                    :conversation="selectedConversation"
                />
            </div>

            <!-- Tablet: Two-panel layout with contact sheet -->
            <div class="hidden min-h-0 flex-1 grid-cols-[300px_minmax(0,1fr)] overflow-hidden md:grid lg:hidden">
                <ConversationList
                    class="min-h-0 min-w-0"
                    :conversations="conversations"
                    :channels="connectedChannels"
                    :selected-conversation-id="selectedConversationId"
                    :search="filters.search"
                    :can-manage-pages="permissions.manageChannels"
                    @select="handleSelectConversation"
                    @update:search="handleSearchUpdate"
                    @refresh="handleRefresh"
                />

                <div class="flex min-h-0 min-w-0 flex-col bg-background">
                    <ConversationHeader
                        v-if="selectedConversation"
                        :conversation="selectedConversation"
                        :show-contact-panel="false"
                        @toggle-contact-panel="openContactSheet"
                    />

                    <MessageTimeline
                        :messages="localMessages"
                        class="min-h-0 flex-1"
                    />

                    <MessageComposer
                        v-if="selectedConversation && permissions.sendMessages"
                        @send="handleSendMessage"
                    />
                </div>

                <!-- Contact Sheet for Tablet -->
                <Sheet v-model:open="showContactSheet">
                    <SheetContent side="right" class="w-full sm:max-w-md">
                        <ContactProfilePanel
                            v-if="selectedConversation"
                            :conversation="selectedConversation"
                        />
                    </SheetContent>
                </Sheet>
            </div>

            <!-- Mobile: Single panel at a time -->
            <div class="flex min-h-0 flex-1 flex-col overflow-hidden md:hidden">
                <ConversationList
                    v-if="!selectedConversation"
                    :conversations="conversations"
                    :channels="connectedChannels"
                    :selected-conversation-id="selectedConversationId"
                    :search="filters.search"
                    :can-manage-pages="permissions.manageChannels"
                    @select="handleSelectConversation"
                    @update:search="handleSearchUpdate"
                    @refresh="handleRefresh"
                />

                <div v-else class="flex min-h-0 flex-1 flex-col bg-background">
                    <ConversationHeader
                        :conversation="selectedConversation"
                        :show-contact-panel="false"
                        :show-back-button="true"
                        @toggle-contact-panel="openContactSheet"
                        @back="handleSelectConversation('')"
                    />

                    <MessageTimeline
                        :messages="localMessages"
                        class="min-h-0 flex-1"
                    />

                    <MessageComposer
                        v-if="permissions.sendMessages"
                        @send="handleSendMessage"
                    />
                </div>

                <!-- Contact Sheet for Mobile -->
                <Sheet v-model:open="showContactSheet">
                    <SheetContent side="right" class="w-full">
                        <ContactProfilePanel
                            v-if="selectedConversation"
                            :conversation="selectedConversation"
                        />
                    </SheetContent>
                </Sheet>
            </div>
        </div>
    </AppLayout>
</template>
