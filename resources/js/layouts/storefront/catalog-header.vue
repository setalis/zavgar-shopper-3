<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { onClickOutside, useMediaQuery } from '@vueuse/core';
import {
    ChevronDown,
    Headphones,
    Heart,
    LayoutGrid,
    ShoppingBag,
    UserRound,
} from 'lucide-vue-next';
import { computed, ref, useTemplateRef, watch } from 'vue';
import HeaderSearch from '@/components/shop/header-search.vue';
import LocaleSwitcher from '@/components/shop/locale-switcher.vue';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useShop } from '@/composables/useShop';
import { useTrans } from '@/composables/useTrans';
import CatalogMegaMenu from '@/layouts/storefront/catalog-mega-menu.vue';
import { dashboard, home, login } from '@/routes';
import * as shop from '@/routes/shop';

const props = defineProps<{ mobileMenuOpen?: boolean }>();
const emit = defineEmits<{ openMenu: []; closeMenu: [] }>();
const desktop = useMediaQuery('(min-width: 1024px)');
const megaOpen = ref(false);
const megaRoot = useTemplateRef<HTMLElement>('megaRoot');
const megaTrigger = useTemplateRef<HTMLButtonElement>('megaTrigger');

function toggleMenu(): void {
    if (desktop.value) {
        megaOpen.value = !megaOpen.value;
    } else {
        emit('openMenu');
    }
}

function closeMega(returnFocus = false): void {
    if (!megaOpen.value) {
        return;
    }

    megaOpen.value = false;

    if (returnFocus) {
        megaTrigger.value?.focus();
    }
}

function handleFocusOut(event: FocusEvent): void {
    const target = event.relatedTarget;

    if (target instanceof Node && !megaRoot.value?.contains(target)) {
        closeMega();
    }
}

onClickOutside(megaRoot, () => closeMega());
watch(desktop, (value) => {
    closeMega();

    if (value) {
        emit('closeMenu');
    }
});
const search = useTemplateRef<InstanceType<typeof HeaderSearch>>('search');
defineExpose({
    focusSearch: () => {
        search.value?.focus();
        window.scrollTo({ top: 0, behavior: 'instant' });
    },
});

const page = usePage();
watch(
    () => page.url,
    () => closeMega(),
);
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
                <Link :href="localized(shop.delivery.url())">{{
                    t('shop.design.service.delivery.title')
                }}</Link>
                <Link :href="localized(shop.news.url())">{{
                    t('shop.footer.resources.news')
                }}</Link>
                <Link :href="localized(shop.contact.url())">{{
                    t('shop.footer.help.contact')
                }}</Link>
                <Link
                    :href="localized(shop.wholesale.url())"
                    class="hidden sm:inline"
                    >{{ t('shop.design.header.business') }} ↗</Link
                >
                <LocaleSwitcher />
            </div>
        </div>
    </div>

    <header class="zd-header relative z-40 border-b border-[#d9e5ee] bg-white">
        <div
            class="zd-wrap zd-header-row flex min-h-[4rem] flex-wrap items-center gap-2 py-2 sm:min-h-[85px] sm:flex-nowrap sm:gap-3 xl:gap-[18px]"
        >
            <Link :href="localized(home.url())" class="zd-header-brand">
                <img
                    v-if="page.props.shop?.logo"
                    :src="page.props.shop.logo"
                    alt=""
                    class="zd-header-logo"
                />
                <span v-else class="zd-header-emblem" aria-hidden="true">
                    <img src="/images/storefront/zavgar.webp" alt="" />
                </span>
                <span>ЗАВГАР</span>
            </Link>
            <div
                ref="megaRoot"
                class="shrink-0"
                @focusout="handleFocusOut"
                @keydown.esc="closeMega(true)"
            >
                <button
                    ref="megaTrigger"
                    type="button"
                    class="zd-btn zd-blue zd-catalog-trigger max-sm:gap-1.5 max-sm:px-2 max-sm:text-xs"
                    :aria-expanded="
                        desktop ? megaOpen : Boolean(props.mobileMenuOpen)
                    "
                    :aria-controls="desktop ? 'catalog-mega-menu' : undefined"
                    :aria-haspopup="desktop ? undefined : 'dialog'"
                    @click="toggleMenu"
                >
                    <LayoutGrid class="size-4" aria-hidden="true" />
                    {{ t('shop.design.header.catalog') }}
                    <ChevronDown
                        class="hidden size-4 transition-transform lg:block"
                        :class="{ 'rotate-180': megaOpen }"
                        aria-hidden="true"
                    />
                </button>
                <CatalogMegaMenu
                    v-show="desktop && megaOpen"
                    @close-menu="closeMega()"
                />
            </div>
            <div class="zd-header-search-slot">
                <HeaderSearch ref="search" catalog-home />
            </div>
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
