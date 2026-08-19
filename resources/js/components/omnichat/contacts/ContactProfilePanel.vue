<script setup lang="ts">
import {
    IconCalendar,
    IconChevronUp,
    IconClock,
    IconExternalLink,
    IconMail,
    IconMessageCircle,
    IconNote,
    IconPhone,
    IconTag,
    IconUser,
} from '@tabler/icons-vue';

import LabelBadge from '@/components/labels/LabelBadge.vue';
import ProviderIcon from '@/components/omnichat/shared/ProviderIcon.vue';
import { Avatar } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ScrollArea } from '@/components/ui/scroll-area';

type Props = {
    conversation: {
        contact: {
            id: string;
            display_name: string;
            avatar_url: string | null;
            email: string | null;
            phone: string | null;
            status: string;
        };
        channel: {
            provider: string;
        };
        labels: Array<{
            id: string;
            name: string;
            color: string;
        }>;
        assigned_user: {
            name: string;
            avatar_url: string | null;
        } | null;
    } | null;
};

defineProps<Props>();
</script>

<template>
    <div
        v-if="conversation"
        class="flex h-full min-h-0 flex-col overflow-hidden border-l border-border bg-card"
    >
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-border px-4">
            <h2 class="text-sm font-semibold">
                {{ $t('omnichat.contact.profile') }}
            </h2>
            <IconChevronUp class="size-4 text-muted-foreground" />
        </div>

        <ScrollArea class="min-h-0 flex-1">
            <div>
                <!-- Contact Info -->
                <div class="border-b border-border px-4 py-5 text-center">
                    <Avatar
                        :src="conversation.contact.avatar_url"
                        :name="conversation.contact.display_name"
                        class="mx-auto size-16 ring-4 ring-muted"
                        fallback-class="bg-violet-100 text-violet-700 text-xl font-bold"
                    />
                    <h3 class="mt-3 text-lg font-semibold">
                        {{ conversation.contact.display_name }}
                    </h3>
                    <Badge variant="outline" class="mt-2 h-6 rounded-full text-[11px]">
                        <IconUser class="size-3" />
                        {{ $t(`omnichat.contact.status.${conversation.contact.status}`) }}
                    </Badge>
                    <Button variant="outline" size="sm" class="mt-3 w-full">
                        View profile
                        <IconExternalLink class="size-3.5" />
                    </Button>
                </div>

                <!-- Contact Details -->
                <div class="space-y-3 border-b border-border p-4">
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        {{ $t('omnichat.contact.details') }}
                    </h4>

                    <div class="flex items-start gap-2 text-sm">
                        <IconMail class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-muted-foreground">
                                {{ $t('omnichat.contact.email') }}
                            </p>
                            <p class="truncate">{{ conversation.contact.email || 'customer@example.com' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2 text-sm">
                        <IconPhone class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <div class="min-w-0 flex-1">
                            <p class="text-xs text-muted-foreground">
                                {{ $t('omnichat.contact.phone') }}
                            </p>
                            <p>{{ conversation.contact.phone || '+84 912 345 678' }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2 text-sm">
                        <IconCalendar class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Customer since</p>
                            <p>May 12, 2024</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2 text-sm">
                        <IconMessageCircle class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Total conversations</p>
                            <p>15</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-2 text-sm">
                        <IconClock class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <div>
                            <p class="text-xs text-muted-foreground">Last contact</p>
                            <p>Today · 10:30 AM</p>
                        </div>
                    </div>
                </div>

                <!-- Channel Identities -->
                <div class="space-y-3 border-b border-border p-4">
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        {{ $t('omnichat.contact.identities') }}
                    </h4>

                    <div class="space-y-2">
                        <div class="flex items-center gap-2 rounded-lg border border-border bg-muted/40 p-2.5">
                            <ProviderIcon
                                :provider="conversation.channel.provider"
                                class="size-4 text-muted-foreground"
                            />
                            <span class="text-sm font-medium capitalize">
                                {{ conversation.channel.provider }}
                            </span>
                            <Badge variant="success" class="ml-auto h-5 text-xs">
                                {{ $t('omnichat.channel.active') }}
                            </Badge>
                        </div>
                    </div>
                </div>

                <!-- Labels -->
                <div class="space-y-3 border-b border-border p-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                            {{ $t('omnichat.contact.labels') }}
                        </h4>
                        <Button variant="ghost" size="sm" class="h-7 px-2">
                            <IconTag class="size-3" />
                            {{ $t('omnichat.contact.add_label') }}
                        </Button>
                    </div>

                    <div
                        v-if="conversation.labels.length > 0"
                        class="flex flex-wrap gap-1.5"
                    >
                        <LabelBadge
                            v-for="label in conversation.labels"
                            :key="label.id"
                            :label="label"
                        />
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ $t('omnichat.contact.no_labels') }}
                    </p>
                </div>

                <!-- Notes -->
                <div class="space-y-3 border-b border-border p-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Notes</h4>
                        <IconNote class="size-4 text-muted-foreground" />
                    </div>
                    <div class="rounded-lg border border-border bg-muted/30 p-3 text-xs leading-relaxed">
                        Interested in the technical analysis course.
                        <p class="mt-2 text-[11px] text-muted-foreground">Updated today · 09:45 AM</p>
                    </div>
                    <Button variant="outline" size="sm" class="w-full">+ Add note</Button>
                </div>

                <!-- Assigned To -->
                <div class="space-y-3 p-4">
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                        {{ $t('omnichat.contact.assigned_to') }}
                    </h4>

                    <div
                        v-if="conversation.assigned_user"
                        class="flex items-center gap-2"
                    >
                        <Avatar
                            :src="conversation.assigned_user.avatar_url"
                            :name="conversation.assigned_user.name"
                            class="size-8"
                            fallback-class="bg-blue-100 text-blue-700 text-xs font-bold"
                        />
                        <span class="text-sm font-medium">
                            {{ conversation.assigned_user.name }}
                        </span>
                    </div>
                    <p v-else class="text-sm text-muted-foreground">
                        {{ $t('omnichat.contact.unassigned') }}
                    </p>
                </div>
            </div>
        </ScrollArea>
    </div>
</template>
