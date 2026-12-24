<script setup lang="ts">
import HomepageBannerCard from '@/components/shop/homepage-banner-card.vue';
import type { HomepageBanner } from '@/types/shop';

defineProps<{ banners: HomepageBanner[] }>();

const sizeClasses: Record<HomepageBanner['size'], string> = {
    large: 'sm:col-span-2 lg:col-span-6',
    medium: 'lg:col-span-3',
    small: 'lg:col-span-2',
};
</script>

<template>
    <section
        v-if="banners.length"
        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6"
        data-banner-placement="bento"
    >
        <HomepageBannerCard
            v-for="banner in banners"
            :key="banner.id"
            :banner="banner"
            :class="sizeClasses[banner.size]"
        />
    </section>
</template>
