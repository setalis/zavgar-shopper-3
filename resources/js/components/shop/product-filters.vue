<script setup lang="ts">
import { computed, useAttrs } from 'vue';
import PriceRangeFilter from '@/components/shop/price-range-filter.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { useTrans } from '@/composables/useTrans';
import { cn } from '@/lib/utils';
import type { Category, PriceRange } from '@/types/shop';

defineOptions({ inheritAttrs: false });

export type FilterCategory = Pick<Category, 'id' | 'name' | 'slug'> & {
    products_count?: number;
    children?: FilterCategory[];
};

const props = defineProps<{
    categories: FilterCategory[];
    activeCategory: number | null;
    priceRange: PriceRange | null;
    priceMin: number | null;
    priceMax: number | null;
}>();

const emit = defineEmits<{
    selectCategory: [value: number | null];
    changePrice: [min: number | null, max: number | null];
}>();

const { t } = useTrans();

const attrs = useAttrs();
const rootClass = computed<string>(() =>
    cn(
        'self-start rounded-xl border border-[#d9e5ee] bg-white p-5 lg:sticky lg:max-h-[calc(100dvh-2rem)] lg:overflow-y-auto',
        attrs.class as string,
    ),
);

function toggleCategory(id: number): void {
    emit('selectCategory', props.activeCategory === id ? null : id);
}
</script>

<template>
    <aside
        v-bind="{ ...$attrs, class: undefined }"
        :class="rootClass"
        :style="{ top: '1rem' }"
        :aria-label="t('shop.filters.title')"
    >
        <div class="border-b border-rule pb-5">
            <h3
                class="mb-3 font-heading text-sm font-bold tracking-[0.06em] text-ink uppercase"
            >
                {{ t('shop.filters.category') }}
            </h3>

            <div class="space-y-0.5">
                <button
                    type="button"
                    :class="[
                        'flex w-full items-center gap-2 py-1.5 text-sm transition hover:text-brand',
                        activeCategory === null
                            ? 'font-semibold text-brand'
                            : 'text-ink-soft',
                    ]"
                    @click="emit('selectCategory', null)"
                >
                    {{ t('shop.filters.all_categories') }}
                </button>

                <div v-for="category in categories" :key="category.id">
                    <label
                        class="flex cursor-pointer items-center gap-2 py-1.5 text-sm text-ink-soft transition hover:text-brand"
                    >
                        <Checkbox
                            :model-value="activeCategory === category.id"
                            @update:model-value="toggleCategory(category.id)"
                        />
                        <span class="flex-1">{{ category.name }}</span>
                        <span
                            v-if="category.products_count !== undefined"
                            class="font-mono text-[11px] text-ink-faint"
                        >
                            {{ category.products_count }}
                        </span>
                    </label>

                    <div
                        v-if="category.children?.length"
                        class="ml-6 border-l border-rule pl-3"
                    >
                        <label
                            v-for="child in category.children"
                            :key="child.id"
                            class="flex cursor-pointer items-center gap-2 py-1.5 text-sm text-ink-mute transition hover:text-brand"
                        >
                            <Checkbox
                                :model-value="activeCategory === child.id"
                                @update:model-value="toggleCategory(child.id)"
                            />
                            <span class="flex-1">{{ child.name }}</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="priceRange" class="border-b border-rule py-5">
            <PriceRangeFilter
                :bounds="priceRange"
                :price-min="priceMin"
                :price-max="priceMax"
                @change="(min, max) => emit('changePrice', min, max)"
            />
        </div>
    </aside>
</template>
