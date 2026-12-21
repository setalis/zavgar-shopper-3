<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, LayoutGrid } from 'lucide-vue-next';
import { computed } from 'vue';
import { useCatalogHome } from '@/composables/useCatalogHome';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import CatalogMegaLink from '@/layouts/storefront/catalog-mega-link.vue';
import * as shop from '@/routes/shop';

defineEmits<{ closeMenu: [] }>();
const page = usePage();
const { categoryUrl } = useCatalogHome();
const { localized } = useLocalizedRoute();
const { t } = useTrans();
const categories = computed(() => page.props.shop?.nav_categories ?? []);
const customLinks = computed(() => page.props.shop?.nav_menu ?? []);
</script>

<template>
    <div id="catalog-mega-menu" class="zd-mega-position">
        <nav
            :aria-label="t('shop.design.header.catalog')"
            class="zd-wrap zd-mega-menu"
        >
            <div class="zd-mega-heading">
                <span class="inline-flex items-center gap-2 font-extrabold"
                    ><LayoutGrid
                        class="size-5 text-[#04518c]"
                        aria-hidden="true"
                    />{{ t('shop.nav.all_categories') }}</span
                >
                <Link
                    :href="localized(shop.categories.url())"
                    class="zd-textlink"
                    @click="$emit('closeMenu')"
                >
                    {{ t('shop.design.header.view_catalog') }}
                    <ArrowRight class="size-4" aria-hidden="true" />
                </Link>
            </div>

            <ul v-if="categories.length" class="zd-mega-grid">
                <li
                    v-for="category in categories"
                    :key="category.id"
                    class="zd-mega-group"
                >
                    <Link
                        :href="categoryUrl(category.slug)"
                        class="zd-mega-category"
                        @click="$emit('closeMenu')"
                    >
                        <span class="zd-mega-icon"
                            ><img
                                v-if="category.thumbnail"
                                :src="category.thumbnail"
                                alt=""
                                class="size-7 object-contain" /><LayoutGrid
                                v-else
                                class="size-4"
                                aria-hidden="true"
                        /></span>
                        <span class="min-w-0 flex-1 break-words">{{
                            category.name
                        }}</span>
                        <ArrowRight
                            class="size-4 shrink-0 text-[#04518c]"
                            aria-hidden="true"
                        />
                    </Link>
                    <ul
                        v-if="category.children?.length"
                        class="mt-2 grid gap-1"
                    >
                        <li v-for="child in category.children" :key="child.id">
                            <Link
                                :href="categoryUrl(child.slug)"
                                class="zd-mega-sub"
                                @click="$emit('closeMenu')"
                                >{{ child.name }}</Link
                            >
                        </li>
                    </ul>
                </li>
            </ul>

            <ul v-if="customLinks.length" class="zd-mega-links">
                <CatalogMegaLink
                    v-for="item in customLinks"
                    :key="item.id"
                    :item="item"
                    @close-menu="$emit('closeMenu')"
                />
            </ul>
        </nav>
    </div>
</template>
