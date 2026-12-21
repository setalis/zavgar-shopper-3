<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Newspaper, Search } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import NewsCard from '@/components/shop/news-card.vue';
import PageHead from '@/components/shop/page-head.vue';
import ProductPagination from '@/components/shop/product-pagination.vue';
import type { PaginatorLink } from '@/components/shop/product-pagination.vue';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import { home } from '@/routes';
import * as shop from '@/routes/shop';
import type { NewsArticle } from '@/types/shop';

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: PaginatorLink[];
};

type Filters = {
    q: string;
};

const props = defineProps<{
    articles: Paginated<NewsArticle>;
    filters: Filters;
}>();

const { t } = useTrans();
const { localized } = useLocalizedRoute();

const search = ref<string>(props.filters.q);
let debounceId: number | undefined;

const featuredArticle = computed(() =>
    props.articles.current_page === 1 && !props.filters.q
        ? props.articles.data[0]
        : undefined,
);
const remainingArticles = computed(() =>
    featuredArticle.value ? props.articles.data.slice(1) : props.articles.data,
);

onBeforeUnmount(() => window.clearTimeout(debounceId));

const crumbs = computed(() => [
    { label: t('shop.nav.home'), href: localized(home.url()) },
    { label: t('shop.news.heading') },
]);

function visit(overrides: Partial<Filters> = {}): void {
    const next = { ...props.filters, ...overrides };

    router.get(
        localized(shop.news.url()),
        {
            q: next.q || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watch(search, (value) => {
    window.clearTimeout(debounceId);
    debounceId = window.setTimeout(() => {
        visit({ q: value });
    }, 300);
});
</script>

<template>
    <Head :title="t('shop.news.title')" />

    <PageHead
        catalog-design
        :title="t('shop.news.heading')"
        :description="t('shop.news.subtitle')"
        :crumbs="crumbs"
    >
        <div class="relative mt-6 max-w-[560px]">
            <Search
                class="pointer-events-none absolute top-1/2 left-5 size-[18px] -translate-y-1/2 text-ink-faint"
                aria-hidden="true"
            />
            <input
                v-model="search"
                type="search"
                maxlength="100"
                :placeholder="t('shop.news.search_placeholder')"
                :aria-label="t('shop.news.search_aria')"
                class="w-full rounded-[10px] border border-[#d9e5ee] bg-white py-3.5 pr-5 pl-13 text-base transition placeholder:text-ink-faint focus:border-brand focus:ring-4 focus:ring-brand/12 focus:outline-none"
            />
        </div>
    </PageHead>

    <div class="zd-wrap pt-5 pb-12 sm:pt-7">
        <div
            v-if="!articles.data.length"
            class="zd-detail-panel flex flex-col items-center justify-center px-6 py-14 text-center"
        >
            <Newspaper class="size-10 text-ink-faint" aria-hidden="true" />
            <h3 class="mt-4 font-heading text-md font-bold text-ink">
                {{ t('shop.news.empty') }}
            </h3>
        </div>

        <template v-else>
            <NewsCard
                v-if="featuredArticle"
                :article="featuredArticle"
                featured
            />
            <div
                v-if="remainingArticles.length"
                class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
            >
                <NewsCard
                    v-for="article in remainingArticles"
                    :key="article.id"
                    :article="article"
                />
            </div>

            <ProductPagination
                :links="articles.links"
                :label="t('shop.news.pagination')"
            />
        </template>
    </div>
</template>
