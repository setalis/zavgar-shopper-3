<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Truck,
    CreditCard,
    Building2,
    RotateCcw,
    ArrowRight,
    Headphones,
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
    { label: t('shop.design.service.delivery.title') },
]);
const sections = [
    { key: 'shipping', icon: Truck, points: ['carriers', 'cost', 'pickup'] },
    {
        key: 'payment',
        icon: CreditCard,
        points: ['currency', 'methods', 'cod'],
    },
    { key: 'company', icon: Building2, points: ['tax', 'details'] },
    {
        key: 'returns',
        icon: RotateCcw,
        points: ['period', 'condition', 'shipping', 'refund'],
    },
] as const;
</script>

<template>
    <Head :title="t('shop.design.service.delivery.title')" />
    <PageHead
        catalog-design
        :title="t('shop.design.service.delivery.title')"
        :description="t('shop.info.delivery.subtitle')"
        :crumbs="crumbs"
    />
    <div
        class="zd-wrap grid gap-4 pt-6 pb-12 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start"
    >
        <div class="grid min-w-0 gap-4 sm:grid-cols-2">
            <section
                v-for="section in sections"
                :id="section.key"
                :key="section.key"
                class="zd-detail-panel scroll-mt-6 p-5 sm:p-6"
            >
                <span
                    class="mb-4 grid size-12 place-items-center rounded-xl bg-[#e8f4fc] text-[#04518c]"
                >
                    <component
                        :is="section.icon"
                        class="size-6"
                        aria-hidden="true"
                    />
                </span>
                <h2 class="mb-3 text-xl font-bold text-[#082748]">
                    {{ t(`shop.info.delivery.${section.key}.title`) }}
                </h2>
                <ul
                    class="space-y-3 text-sm leading-relaxed text-[#50677c] sm:text-base"
                >
                    <li
                        v-for="point in section.points"
                        :key="point"
                        class="flex items-start gap-2"
                    >
                        <span
                            class="mt-2 size-2 shrink-0 rounded-full bg-[#ffcc17]"
                            aria-hidden="true"
                        />
                        <span>{{
                            t(`shop.info.delivery.${section.key}.${point}`)
                        }}</span>
                    </li>
                </ul>
            </section>
        </div>
        <aside class="zd-detail-panel p-5 sm:p-6">
            <Headphones class="mb-3 size-8 text-[#04518c]" aria-hidden="true" />
            <h2 class="text-lg font-bold">{{ t('shop.info.help.title') }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-[#50677c]">
                {{ t('shop.info.help.body') }}
            </p>
            <a
                href="tel:+380955807707"
                class="mt-3 flex min-h-11 items-center text-lg font-bold text-[#04518c]"
                >{{ t('shop.contact.info.phone.primary') }}</a
            >
            <a
                href="tel:+380735807707"
                class="flex min-h-11 items-center text-lg font-bold text-[#04518c]"
                >{{ t('shop.contact.info.phone.secondary') }}</a
            >
            <p class="my-3 text-sm text-[#50677c]">
                {{ t('shop.contact.info.hours.value') }}
            </p>
            <Link
                :href="localized(shop.contact.url())"
                class="zd-btn zd-yellow w-full"
                >{{ t('shop.footer.help.contact') }}
                <ArrowRight class="size-4" aria-hidden="true"
            /></Link>
            <Link
                :href="
                    localized(shop.contact.url({ query: { topic: 'returns' } }))
                "
                class="zd-btn zd-outline mt-2 w-full"
                >{{ t('shop.info.delivery.returns.cta') }}</Link
            >
            <Link
                :href="localized(shop.index.url())"
                class="zd-btn zd-outline mt-2 w-full"
                >{{ t('shop.design.header.view_catalog') }}</Link
            >
        </aside>
    </div>
</template>
