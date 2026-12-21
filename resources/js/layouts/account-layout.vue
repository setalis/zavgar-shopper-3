<script setup lang="ts">
import { Form, Link, usePage } from '@inertiajs/vue3';
import {
    Heart,
    LayoutDashboard,
    LogOut,
    MapPin,
    ShieldCheck,
    ShoppingBag,
    UserRound,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import { dashboard, home, login, logout } from '@/routes';
import { addresses, orders } from '@/routes/account';
import * as profile from '@/routes/profile';
import * as security from '@/routes/security';
import * as shop from '@/routes/shop';

const page = usePage();
const { t } = useTrans();
const { localized } = useLocalizedRoute();

const user = computed(() => page.props.auth.user);
const items = computed(() => {
    const wishlist = {
        href: localized(shop.wishlist.url()),
        label: t('account.nav.wishlist'),
        icon: Heart,
    };

    if (!user.value) {
        return [wishlist];
    }

    return [
        {
            href: localized(dashboard.url()),
            label: t('account.nav.overview'),
            icon: LayoutDashboard,
        },
        {
            href: localized(orders.url()),
            label: t('account.nav.orders'),
            icon: ShoppingBag,
        },
        wishlist,
        {
            href: localized(addresses.url()),
            label: t('account.nav.addresses'),
            icon: MapPin,
        },
        {
            href: localized(profile.edit.url()),
            label: t('account.nav.profile'),
            icon: UserRound,
        },
        ...(user.value.email_verified_at
            ? [
                  {
                      href: localized(security.edit.url()),
                      label: t('settings.nav.security'),
                      icon: ShieldCheck,
                  },
              ]
            : []),
    ];
});

const title = computed(() =>
    user.value ? t('account.nav.title') : t('account.nav.wishlist'),
);

function isActive(href: string): boolean {
    const path = page.url.split(/[?#]/)[0];

    return path === href || path.startsWith(href + '/');
}
</script>

<template>
    <div class="zd-wrap pb-12">
        <section class="zd-account-hero">
            <div class="min-w-0">
                <nav
                    class="mb-2 flex gap-2 text-xs text-[#50677c]"
                    :aria-label="title"
                >
                    <Link
                        :href="localized(home.url())"
                        class="hover:text-[#04518c]"
                        >{{ t('shop.nav.home') }}</Link
                    >
                    <span aria-hidden="true">/</span>
                    <span>{{ title }}</span>
                </nav>
                <p class="zd-title">{{ title }}</p>
                <p v-if="user" class="zd-subtitle">
                    {{ t('shop.design.account.subtitle') }}
                </p>
            </div>
            <Form
                v-if="user"
                v-bind="logout.form()"
                v-slot="{ processing }"
                class="shrink-0"
            >
                <button
                    type="submit"
                    :disabled="processing"
                    class="zd-btn zd-outline disabled:opacity-50"
                >
                    <LogOut class="size-4" aria-hidden="true" />{{
                        t('account.nav.log_out')
                    }}
                </button>
            </Form>
            <Link
                v-else
                :href="login.url()"
                class="zd-btn zd-yellow shrink-0"
                >{{ t('shop.nav.sign_in') }}</Link
            >
        </section>

        <div
            class="mt-4 grid min-w-0 items-start gap-4 lg:grid-cols-[218px_minmax(0,1fr)] lg:gap-5"
        >
            <nav class="zd-account-nav" :aria-label="title">
                <Link
                    v-for="item in items"
                    :key="item.href"
                    :href="item.href"
                    :aria-current="isActive(item.href) ? 'page' : undefined"
                >
                    <component
                        :is="item.icon"
                        class="size-[18px] shrink-0"
                        aria-hidden="true"
                    />
                    {{ item.label }}
                </Link>
            </nav>
            <div class="zd-account-main min-w-0">
                <slot />
            </div>
        </div>
    </div>
</template>
