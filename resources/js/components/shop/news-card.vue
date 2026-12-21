<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Newspaper } from 'lucide-vue-next';
import { computed } from 'vue';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import { formatLocale } from '@/lib/format';
import { show as articleShow } from '@/routes/shop/news';
import type { NewsArticle } from '@/types/shop';

const props = defineProps<{
    article: NewsArticle;
    featured?: boolean;
}>();

const page = usePage();
const { t } = useTrans();
const { localized } = useLocalizedRoute();

const href = computed<string>(() =>
    localized(articleShow.url({ article: props.article.slug })),
);

const publishedAt = computed<string>(() => {
    if (!props.article.published_at) {
        return '';
    }

    return new Date(props.article.published_at).toLocaleDateString(
        formatLocale(page.props.locale),
        { year: 'numeric', month: 'long', day: 'numeric' },
    );
});
</script>

<template>
    <Link
        :href="href"
        class="zd-news-card group"
        :class="{ 'zd-news-featured': featured }"
    >
        <div class="zd-news-art" :class="'zd-news-tone-' + (article.id % 3)">
            <img
                v-if="article.thumbnail"
                :src="article.thumbnail"
                :alt="article.title"
                loading="lazy"
                class="absolute inset-0 size-full object-cover transition duration-200 group-hover:scale-[1.03]"
            />
            <div v-else class="zd-news-placeholder" aria-hidden="true">
                <Newspaper class="size-16 stroke-[1.2]" />
                <span>{{ t('shop.news.heading') }}</span>
            </div>
        </div>

        <div class="flex min-w-0 flex-1 flex-col items-start gap-2 p-4 sm:p-5">
            <time
                v-if="publishedAt"
                class="font-mono text-[11px] tracking-[0.04em] text-ink-mute uppercase"
                :datetime="article.published_at ?? undefined"
            >
                {{ publishedAt }}
            </time>
            <h2
                class="text-lg leading-tight font-extrabold break-words"
                :class="{ 'sm:text-3xl': featured }"
            >
                {{ article.title }}
            </h2>
            <p
                v-if="article.summary"
                class="line-clamp-3 text-sm text-ink-mute"
            >
                {{ article.summary }}
            </p>
            <span class="zd-textlink mt-auto pt-2"
                >{{ t('shop.design.news.read') }}
                <ArrowRight class="size-4" aria-hidden="true"
            /></span>
        </div>
    </Link>
</template>
