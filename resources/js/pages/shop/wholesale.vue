<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Boxes,
    Wrench,
    SprayCan,
    Handshake,
    Phone,
} from 'lucide-vue-next';
import { computed } from 'vue';
import PageHead from '@/components/shop/page-head.vue';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import { home } from '@/routes';
import * as shop from '@/routes/shop';

const { t } = useTrans();
const { localized } = useLocalizedRoute();
const crumbs = computed(() => [
    { label: t('shop.nav.home'), href: localized(home.url()) },
    { label: t('shop.info.trade.title') },
]);
const segments = [
    { key: 'repair', icon: Wrench },
    { key: 'retail', icon: Boxes },
    { key: 'wash', icon: SprayCan },
] as const;
</script>

<template>
    <Head :title="t('shop.info.trade.title')" />
    <PageHead
        catalog-design
        :title="t('shop.info.trade.title')"
        :description="t('shop.info.trade.subtitle')"
        :crumbs="crumbs"
    />
    <div class="zd-wrap space-y-5 pt-6 pb-12">
        <section class="rounded-2xl bg-[#082748] p-6 text-white sm:p-10">
            <div
                class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-center"
            >
                <div>
                    <Handshake
                        class="mb-4 size-10 text-[#ffcc17]"
                        aria-hidden="true"
                    />
                    <h2
                        class="max-w-2xl text-2xl font-black text-white sm:text-4xl"
                    >
                        {{ t('shop.info.trade.hero') }}
                    </h2>
                    <p
                        class="mt-4 max-w-2xl text-base leading-relaxed text-[#d4e6f3]"
                    >
                        {{ t('shop.info.trade.description') }}
                    </p>
                    <Link
                        :href="
                            localized(
                                shop.contact.url({ query: { topic: 'trade' } }),
                            )
                        "
                        class="zd-btn zd-yellow mt-6 w-full sm:w-auto"
                        >{{ t('shop.info.trade.cta') }}
                        <ArrowRight class="size-4" aria-hidden="true"
                    /></Link>
                </div>
                <div class="rounded-xl border border-white/20 bg-white/10 p-5">
                    <Phone
                        class="mb-2 size-6 text-[#ffcc17]"
                        aria-hidden="true"
                    />
                    <a
                        href="tel:+380955807707"
                        class="flex min-h-11 items-center text-lg font-bold text-white"
                        >{{ t('shop.contact.info.phone.primary') }}</a
                    >
                    <a
                        href="tel:+380735807707"
                        class="flex min-h-11 items-center text-lg font-bold text-white"
                        >{{ t('shop.contact.info.phone.secondary') }}</a
                    >
                    <p class="mt-2 text-sm text-[#d4e6f3]">
                        {{ t('shop.contact.info.hours.value') }}
                    </p>
                </div>
            </div>
        </section>
        <section
            class="grid gap-3 sm:grid-cols-3"
            :aria-label="t('shop.info.trade.audience')"
        >
            <article
                v-for="segment in segments"
                :key="segment.key"
                class="zd-detail-panel p-5 sm:p-6"
            >
                <component
                    :is="segment.icon"
                    class="mb-4 size-8 text-[#04518c]"
                    aria-hidden="true"
                />
                <h2 class="text-lg font-bold">
                    {{ t(`shop.design.business.${segment.key}`) }}
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-[#50677c]">
                    {{ t(`shop.info.trade.${segment.key}`) }}
                </p>
            </article>
        </section>
        <section class="grid gap-4 lg:grid-cols-2">
            <div class="zd-detail-panel p-5 sm:p-7">
                <h2 class="text-xl font-bold">
                    {{ t('shop.info.trade.brands.title') }}
                </h2>
                <p class="mt-3 text-base leading-relaxed text-[#50677c]">
                    {{ t('shop.info.trade.brands.body') }}
                </p>
                <Link
                    :href="localized(shop.brands.url())"
                    class="zd-btn zd-outline mt-4"
                    >{{ t('shop.info.trade.brands.cta') }}</Link
                >
            </div>
            <div class="zd-detail-panel p-5 sm:p-7">
                <h2 class="text-xl font-bold">
                    {{ t('shop.info.trade.terms.title') }}
                </h2>
                <p class="mt-3 text-base leading-relaxed text-[#50677c]">
                    {{ t('shop.info.trade.terms.body') }}
                </p>
                <Link
                    :href="localized(shop.delivery.url())"
                    class="zd-btn zd-outline mt-4"
                    >{{ t('shop.design.service.delivery.title') }}</Link
                >
            </div>
        </section>
    </div>
</template>
