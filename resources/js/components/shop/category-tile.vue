<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    CarFront,
    Droplet,
    Filter,
    LayoutGrid,
    Lightbulb,
    Radio,
    SprayCan,
    Video,
    Wrench,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import * as shop from '@/routes/shop';
import type { Category } from '@/types/shop';

const props = defineProps<{
    category: Category;
    href?: string;
    catalogDesign?: boolean;
}>();

const { t } = useTrans();
const { localized } = useLocalizedRoute();

const categoryHref = computed<string>(
    () =>
        props.href ??
        localized(shop.category.url({ category: props.category.slug })),
);

const icons = {
    'olivi-ta-avtohimiya': Droplet,
    avtosvitlo: Lightbulb,
    'mijka-avto': SprayCan,
    instrumenti: Wrench,
    avtotovari: Filter,
    'farbuvannya-avto': CarFront,
    avtozvuk: Radio,
    elektronika: Video,
};
const categoryIcon = computed(
    () => icons[props.category.slug as keyof typeof icons] ?? LayoutGrid,
);

function productLabel(count: number): string {
    return t('shop.categories.product_count', {
        count,
        label:
            count === 1
                ? t('shop.categories.product')
                : t('shop.categories.products'),
    });
}
</script>

<template>
    <Link v-if="catalogDesign" :href="categoryHref" class="zd-category group">
        <span class="zd-category-icon">
            <img
                v-if="category.thumbnail"
                :src="category.thumbnail"
                alt=""
                class="size-8 object-contain"
                loading="lazy"
            />
            <component
                :is="categoryIcon"
                v-else
                class="size-[22px]"
                aria-hidden="true"
            />
        </span>
        <span class="min-w-0">
            <strong
                class="block text-xs leading-tight break-words sm:text-sm"
                >{{ category.name }}</strong
            >
            <span
                v-if="category.products_count !== undefined"
                class="mt-1 block text-[10px] text-[#50677c]"
                >{{ productLabel(category.products_count) }}</span
            >
        </span>
        <ArrowRight
            class="ml-auto hidden size-4 shrink-0 text-[#4b7499] transition group-hover:translate-x-0.5 sm:block"
            aria-hidden="true"
        />
    </Link>

    <Link
        v-else
        :href="categoryHref"
        class="group rounded-lg border border-rule bg-paper p-5 text-center transition duration-200 ease-brand hover:-translate-y-[3px] hover:border-brand-line hover:bg-brand-soft"
    >
        <div
            class="mx-auto mb-3 grid size-20 place-items-center overflow-hidden rounded-full bg-muted"
        >
            <img
                v-if="category.thumbnail"
                :src="category.thumbnail"
                :alt="category.name"
                loading="lazy"
                class="size-full object-cover object-center"
            />
            <LayoutGrid
                v-else
                class="size-7 text-ink-faint"
                aria-hidden="true"
            />
        </div>

        <span class="block font-heading text-sm font-bold text-ink">
            {{ category.name }}
        </span>
        <span
            v-if="category.products_count !== undefined"
            class="mt-1 block font-mono text-[11px] text-ink-mute"
        >
            {{ productLabel(category.products_count) }}
        </span>
    </Link>
</template>
