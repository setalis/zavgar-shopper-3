<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CarFront,
    LayoutGrid,
    Search,
    ShoppingBag,
    UserRound,
} from 'lucide-vue-next';
import { computed, ref, useTemplateRef } from 'vue';
import { Toaster } from '@/components/ui/sonner';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useShop } from '@/composables/useShop';
import { useTrans } from '@/composables/useTrans';
import CatalogFooter from '@/layouts/storefront/catalog-footer.vue';
import CatalogHeader from '@/layouts/storefront/catalog-header.vue';
import StoreMobileDrawer from '@/layouts/storefront/store-mobile-drawer.vue';
import { dashboard, home, login } from '@/routes';
import * as shop from '@/routes/shop';

const { t } = useTrans();
const { localized } = useLocalizedRoute();
const { cartCount } = useShop();
const page = usePage();
const accountUrl = computed(() =>
    page.props.auth.user ? localized(dashboard.url()) : login.url(),
);
const drawerOpen = ref(false);
const header = useTemplateRef<InstanceType<typeof CatalogHeader>>('header');
</script>

<template>
    <div id="top" class="zd-store flex min-h-dvh flex-col pb-16 md:pb-0">
        <a
            href="#main"
            class="sr-only rounded-md bg-ink px-4 py-2 text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-100"
            >{{ t('shop.nav.skip_to_content') }}</a
        >
        <CatalogHeader
            ref="header"
            :mobile-menu-open="drawerOpen"
            @open-menu="drawerOpen = true"
            @close-menu="drawerOpen = false"
        />
        <StoreMobileDrawer v-model:open="drawerOpen" />

        <main id="main" class="min-w-0 flex-1"><slot /></main>

        <CatalogFooter />
        <nav :aria-label="t('shop.nav.primary')" class="zd-mobile">
            <Link :href="localized(home.url())"
                ><CarFront class="size-5" aria-hidden="true" />{{
                    t('shop.nav.home')
                }}</Link
            >
            <Link :href="localized(shop.categories.url())"
                ><LayoutGrid class="size-5" aria-hidden="true" />{{
                    t('shop.design.header.catalog')
                }}</Link
            >
            <button type="button" @click="header?.focusSearch()">
                <Search class="size-5" aria-hidden="true" />{{
                    t('shop.nav.search')
                }}
            </button>
            <Link
                :href="localized(shop.cart.url())"
                :aria-label="t('shop.nav.cart')"
                ><ShoppingBag class="size-5" aria-hidden="true" />{{
                    t('shop.nav.cart')
                }}<b v-if="cartCount">{{ cartCount }}</b></Link
            >
            <Link :href="accountUrl"
                ><UserRound class="size-5" aria-hidden="true" />{{
                    t('shop.nav.account')
                }}</Link
            >
        </nav>
        <Toaster />
    </div>
</template>
