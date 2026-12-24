<script setup lang="ts">
import HomepageBannerCard from '@/components/shop/homepage-banner-card.vue';
import type { HomepageBanner } from '@/types/shop';

defineProps<{ banners: HomepageBanner[] }>();
</script>

<template>
    <section
        v-if="banners.length"
        class="zd-block grid gap-3 md:grid-cols-2"
        data-banner-placement="promo"
    >
        <HomepageBannerCard
            v-for="banner in banners"
            :key="banner.id"
            :banner="banner"
            promo
        />
    </section>
</template>
