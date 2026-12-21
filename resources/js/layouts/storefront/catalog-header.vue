<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Headphones,
    Heart,
    LayoutGrid,
    ShoppingBag,
    UserRound,
} from 'lucide-vue-next';
import { computed, useTemplateRef } from 'vue';
import HeaderSearch from '@/components/shop/header-search.vue';
import LocaleSwitcher from '@/components/shop/locale-switcher.vue';
import { businessInfo, deliveryInfo } from '@/composables/useCatalogHome';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useShop } from '@/composables/useShop';
import { useTrans } from '@/composables/useTrans';
import { dashboard, home, login } from '@/routes';
import * as shop from '@/routes/shop';

defineEmits<{ openMenu: [] }>();
const search = useTemplateRef<InstanceType<typeof HeaderSearch>>('search');
defineExpose({
    focusSearch: () => {
        search.value?.focus();
        window.scrollTo({ top: 0, behavior: 'instant' });
    },
});

const page = usePage();
const { localized } = useLocalizedRoute();
const { t } = useTrans();
const { cartCount, wishlistCount } = useShop();
const accountUrl = computed(() =>
    page.props.auth.user ? localized(dashboard.url()) : login.url(),
);
</script>

<template>
    <div class="zd-top">
        <div
            class="zd-wrap flex min-h-8 items-center justify-between gap-2 sm:min-h-9"
        >
            <span class="hidden lg:block">{{
                t('shop.design.header.tagline')
            }}</span>
            <div
                class="flex flex-1 items-center justify-between gap-2 text-[10px] sm:justify-end sm:gap-5 sm:text-xs"
            >
                <a :href="deliveryInfo">{{
                    t('shop.design.service.delivery.title')
                }}</a>
                <Link :href="localized(shop.news.url())">{{
                    t('shop.footer.resources.news')
                }}</Link>
                <Link :href="localized(shop.contact.url())">{{
                    t('shop.footer.help.contact')
                }}</Link>
                <a :href="businessInfo" class="hidden sm:inline"
                    >{{ t('shop.design.header.business') }} ↗</a
                >
                <LocaleSwitcher />
            </div>
        </div>
    </div>

    <header class="relative z-40 border-b border-[#d9e5ee] bg-white">
        <div
            class="zd-wrap flex min-h-[4rem] flex-wrap items-center gap-2 py-2 sm:min-h-[85px] sm:flex-nowrap sm:gap-3 xl:gap-[18px]"
        >
            <Link :href="localized(home.url())" class="shrink-0">
                <img
                    :src="
                        page.props.shop?.logo ||
                        '/images/storefront/zavgar.webp'
                    "
                    :alt="page.props.name"
                    class="h-10 w-[87px] object-contain mix-blend-multiply sm:h-14 sm:w-[110px] xl:w-[142px]"
                />
            </Link>
            <button
                type="button"
                class="zd-btn zd-blue max-sm:min-h-9 max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs"
                @click="$emit('openMenu')"
            >
                <LayoutGrid class="size-4" aria-hidden="true" />
                {{ t('shop.design.header.catalog') }}
            </button>
            <HeaderSearch ref="search" catalog-home />
            <div
                class="zd-actions ml-auto flex shrink-0 items-center gap-3 text-[#284b6b] xl:gap-4"
            >
                <Link
                    :href="localized(shop.contact.url())"
                    :aria-label="t('shop.design.service.help.title')"
                    class="hidden! lg:flex!"
                    ><Headphones class="size-5" aria-hidden="true" /><span>{{
                        t('shop.utility.help')
                    }}</span></Link
                >
                <Link
                    :href="localized(shop.wishlist.url())"
                    :aria-label="t('shop.nav.wishlist')"
                    ><Heart class="size-5" aria-hidden="true" /><span>{{
                        t('shop.nav.wishlist')
                    }}</span
                    ><b v-if="wishlistCount">{{ wishlistCount }}</b></Link
                >
                <Link
                    :href="accountUrl"
                    :aria-label="t('shop.nav.account')"
                    class="hidden! md:flex!"
                    ><UserRound class="size-5" aria-hidden="true" /><span>{{
                        t('shop.nav.account')
                    }}</span></Link
                >
                <Link
                    :href="localized(shop.cart.url())"
                    :aria-label="t('shop.nav.cart')"
                    ><ShoppingBag class="size-5" aria-hidden="true" /><span>{{
                        t('shop.nav.cart')
                    }}</span
                    ><b v-if="cartCount">{{ cartCount }}</b></Link
                >
            </div>
        </div>
    </header>
</template>
