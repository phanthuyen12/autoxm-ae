<script setup lang="ts">
import {
    IconArrowLeft,
    IconCheck,
    IconChevronDown,
    IconDotsVertical,
    IconLayoutSidebar,
    IconMailOpened,
    IconLayoutSidebarRight,
    IconPhone,
    IconStar,
    IconUserCheck,
} from '@tabler/icons-vue';

import ProviderIcon from '@/components/omnichat/shared/ProviderIcon.vue';
import { Avatar } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type Props = {
    conversation: {
        contact: {
            display_name: string;
            avatar_url: string | null;
        };
        channel: {
            provider: string;
            name: string;
            status: string;
        };
        status: string;
    } | null;
    showChannelPanel?: boolean;
    showChannelToggle?: boolean;
    showContactPanel?: boolean;
    showBackButton?: boolean;
};

withDefaults(defineProps<Props>(), {
    showChannelPanel: false,
    showChannelToggle: false,
    showContactPanel: false,
    showBackButton: false,
});

const emit = defineEmits<{
    (e: 'back'): void;
    (e: 'toggle-channel-panel'): void;
    (e: 'toggle-contact-panel'): void;
}>();
</script>

<template>
    <div
        v-if="conversation"
        class="flex min-h-16 shrink-0 items-center justify-between gap-3 border-b border-border bg-card px-4 py-2.5"
    >
        <div class="flex min-w-0 items-center gap-3">
            <Button
                v-if="showBackButton"
                variant="ghost"
                size="icon"
                class="size-9 shrink-0"
                @click="emit('back')"
            >
                <IconArrowLeft class="size-4" />
            </Button>
            <Avatar
                :src="conversation.contact.avatar_url"
                :name="conversation.contact.display_name"
                class="size-10 shrink-0"
                fallback-class="bg-violet-100 text-violet-700 font-bold"
            />
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <h2 class="truncate text-sm font-semibold">{{ conversation.contact.display_name }}</h2>
                    <IconStar class="size-3.5 text-muted-foreground" />
                </div>
                <div class="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <ProviderIcon
                        :provider="conversation.channel.provider"
                        class="size-3"
                    />
                    <span class="truncate">{{ conversation.channel.name }}</span>
                    <span class="size-1.5 rounded-full bg-emerald-500" />
                    <Badge
                        v-if="conversation.channel.status === 'connected'"
                        variant="success"
                        class="h-4 border-0 bg-transparent px-0 text-[10px] text-emerald-600 shadow-none"
                    >
                        <IconCheck class="size-2.5" /> Online
                    </Badge>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-1">
            <Button
                v-if="showChannelToggle"
                variant="ghost"
                size="icon"
                class="size-9"
                title="Channels"
                @click="emit('toggle-channel-panel')"
            >
                <IconLayoutSidebar
                    class="size-4"
                    :class="showChannelPanel ? 'text-primary' : ''"
                />
            </Button>

            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button variant="ghost" size="sm" class="h-8">
                        <IconUserCheck class="size-4" />
                        <span class="hidden 2xl:inline">{{ $t('omnichat.conversation.assign') }}</span>
                        <IconChevronDown class="size-3" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem>
                        {{ $t('omnichat.conversation.assign_to_me') }}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem>
                        {{ $t('omnichat.conversation.unassign') }}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <Button variant="ghost" size="icon" class="size-9">
                <IconPhone class="size-4" />
            </Button>

            <Button variant="ghost" size="icon" class="size-9">
                <IconMailOpened class="size-4" />
            </Button>

            <Button variant="ghost" size="icon" class="size-9"><IconDotsVertical class="size-4" /></Button>

            <Button
                variant="ghost"
                size="icon"
                class="size-9"
                @click="emit('toggle-contact-panel')"
            >
                <IconLayoutSidebarRight
                    class="size-4"
                    :class="showContactPanel ? 'text-primary' : ''"
                />
            </Button>
        </div>
    </div>
</template>
