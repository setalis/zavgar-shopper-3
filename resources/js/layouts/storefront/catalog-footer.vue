<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ZoneSelector from '@/components/shop/zone-selector.vue';
import { oilAdvisor, useCatalogHome } from '@/composables/useCatalogHome';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import { dashboard, home, login } from '@/routes';
import * as shop from '@/routes/shop';

const { categoryUrl } = useCatalogHome();
const { localized } = useLocalizedRoute();
const { t } = useTrans();
const page = usePage();
const categories = computed(() =>
    (page.props.shop?.footer_categories ?? []).slice(0, 3),
);
const year = new Date().getFullYear();
</script>

<template>
    <footer class="bg-[#082748] py-10 text-white md:pt-12 md:pb-5">
        <div class="zd-wrap">
            <div
                class="grid grid-cols-2 gap-x-5 gap-y-6 border-b border-white/15 pb-8 lg:grid-cols-[1.45fr_1fr_1fr_1fr]"
            >
                <div>
                    <Link
                        :href="localized(home.url())"
                        class="text-2xl font-black tracking-tight sm:text-3xl"
                        >{{ page.props.name.toUpperCase()
                        }}<span class="text-[#ffcc17]">.</span></Link
                    >
                    <p
                        class="mt-3 max-w-[30ch] text-xs leading-relaxed text-[#b8cee1] sm:text-sm"
                    >
                        {{ t('shop.design.footer.tagline') }}
                    </p>
                    <div class="mt-3"><ZoneSelector /></div>
                </div>
                <div class="zd-footer-links">
                    <h2>{{ t('shop.design.header.catalog') }}</h2>
                    <Link
                        v-for="category in categories"
                        :key="category.id"
                        :href="categoryUrl(category.slug)"
                        >{{ category.name }}</Link
                    >
                    <Link :href="localized(shop.categories.url())">{{
                        t('shop.nav.all_categories')
                    }}</Link>
                </div>
                <div class="zd-footer-links">
                    <h2>{{ t('shop.design.footer.customers') }}</h2>
                    <Link :href="localized(shop.delivery.url())">{{
                        t('shop.design.service.delivery.title')
                    }}</Link>
                    <a :href="oilAdvisor">{{ t('shop.design.advisor.cta') }}</a>
                    <Link :href="localized(shop.news.url())">{{
                        t('shop.footer.resources.news')
                    }}</Link>
                    <Link :href="localized(shop.wholesale.url())">{{
                        t('shop.design.business.cta')
                    }}</Link>
                    <Link
                        :href="
                            page.props.auth.user
                                ? localized(dashboard.url())
                                : login.url()
                        "
                        >{{ t('shop.nav.account') }}</Link
                    >
                </div>
                <div class="zd-footer-links">
                    <h2>{{ t('shop.footer.help.contact') }}</h2>
                    <a href="tel:+380955807707">{{
                        t('shop.contact.info.phone.primary')
                    }}</a>
                    <a href="tel:+380735807707">{{
                        t('shop.contact.info.phone.secondary')
                    }}</a>
                    <Link :href="localized(shop.contact.url())"
                        >{{ t('shop.design.footer.all_contacts') }} ↗</Link
                    >
                </div>
            </div>
            <div
                class="mt-4 flex items-center justify-between gap-3 text-xs text-[#b8cee1]"
            >
                <span>© {{ year }} {{ page.props.name }}</span>
                <a href="#top">{{ t('shop.design.footer.to_top') }} ↑</a>
            </div>
        </div>
    </footer>
</template>
