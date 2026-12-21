<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Heart,
    MapPin,
    ShoppingBag,
    UserRound,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import { addresses, orders } from '@/routes/account';
import * as profile from '@/routes/profile';
import * as shop from '@/routes/shop';

const page = usePage();
const { t } = useTrans();
const { localized } = useLocalizedRoute();

const firstName = computed(() => {
    const user = page.props.auth.user as {
        first_name?: string;
        name?: string;
    } | null;

    return user?.first_name || user?.name || '';
});
const tiles = [
    { key: 'orders', icon: ShoppingBag, href: localized(orders.url()) },
    { key: 'wishlist', icon: Heart, href: localized(shop.wishlist.url()) },
    { key: 'addresses', icon: MapPin, href: localized(addresses.url()) },
    { key: 'profile', icon: UserRound, href: localized(profile.edit.url()) },
];
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <h1 class="zd-account-title">
        {{
            firstName
                ? t('dashboard.welcome_name', { name: firstName })
                : t('dashboard.welcome')
        }}
    </h1>
    <p class="zd-subtitle mt-2">{{ t('shop.design.account.overview') }}</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        <Link
            v-for="tile in tiles"
            :key="tile.key"
            :href="tile.href"
            class="zd-account-tile group"
        >
            <span
                class="grid size-10 shrink-0 place-items-center rounded-[10px] bg-[#e7f4fc] text-[#04518c]"
                ><component :is="tile.icon" class="size-5" aria-hidden="true"
            /></span>
            <span class="min-w-0 flex-1">
                <strong class="block text-sm font-extrabold">{{
                    t('dashboard.' + tile.key + '.title')
                }}</strong>
                <span
                    class="mt-1 block text-xs leading-relaxed text-[#50677c]"
                    >{{ t('dashboard.' + tile.key + '.description') }}</span
                >
            </span>
            <ArrowRight
                class="size-4 shrink-0 text-[#04518c] transition group-hover:translate-x-0.5"
                aria-hidden="true"
            />
        </Link>
    </div>
</template>
