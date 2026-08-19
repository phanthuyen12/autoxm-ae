<script setup lang="ts">
import {
    IconBrandDiscord,
    IconBrandFacebook,
    IconBrandInstagram,
    IconBrandLinkedin,
    IconBrandMastodon,
    IconBrandPinterest,
    IconBrandTelegram,
    IconBrandThreads,
    IconBrandTiktok,
    IconBrandWhatsapp,
    IconBrandX,
    IconBrandYoutube,
    IconMessage,
} from '@tabler/icons-vue';
import { computed } from 'vue';

type Props = {
    provider: string;
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    class: 'size-4',
});

const iconComponent = computed(() => {
    const map: Record<string, any> = {
        facebook: IconBrandFacebook,
        instagram: IconBrandInstagram,
        x: IconBrandX,
        linkedin: IconBrandLinkedin,
        youtube: IconBrandYoutube,
        tiktok: IconBrandTiktok,
        threads: IconBrandThreads,
        pinterest: IconBrandPinterest,
        telegram: IconBrandTelegram,
        whatsapp: IconBrandWhatsapp,
        mastodon: IconBrandMastodon,
        discord: IconBrandDiscord,
    };
    return map[props.provider.toLowerCase()] || IconMessage;
});
</script>

<template>
    <component :is="iconComponent" :class="props.class" />
</template>
