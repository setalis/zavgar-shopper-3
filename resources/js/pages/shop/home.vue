<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    useDocumentVisibility,
    useFocusWithin,
    useIntersectionObserver,
    useIntervalFn,
    usePreferredReducedMotion,
    useResizeObserver,
    useTimeoutFn,
} from '@vueuse/core';
import {
    ArrowRight,
    Boxes,
    CarFront,
    ChevronLeft,
    ChevronRight,
    Droplet,
    Filter,
    Headphones,
    LayoutGrid,
    Lightbulb,
    Pause,
    Play,
    Radio,
    SprayCan,
    Truck,
    Video,
    Wrench,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import DiscountBanners from '@/components/shop/discount-banners.vue';
import ProductCard from '@/components/shop/product-card.vue';
import { oilAdvisor, useCatalogHome } from '@/composables/useCatalogHome';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useTrans } from '@/composables/useTrans';
import * as shop from '@/routes/shop';
import type {
    Brand,
    Category,
    Collection,
    HomepageBanner,
    Product,
} from '@/types/shop';

const props = defineProps<{
    bentoBanners: HomepageBanner[];
    promoBanners: HomepageBanner[];
    featuredProducts: Product[];
    latestProducts: Product[];
    featuredCollections: Collection[];
    categories: Category[];
    brands: Pick<Brand, 'id' | 'name' | 'slug'>[];
}>();

const { t } = useTrans();
const { localized } = useLocalizedRoute();
const { categoryUrl, searchUrl } = useCatalogHome();

const categoryIcons = {
    'olivi-ta-avtohimiya': Droplet,
    avtosvitlo: Lightbulb,
    'mijka-avto': SprayCan,
    instrumenti: Wrench,
    avtotovari: Filter,
    'farbuvannya-avto': SprayCan,
    avtozvuk: Radio,
    elektronika: Video,
};
const categoryRows = computed(() =>
    props.categories.slice(0, 8).map((category) => ({
        ...category,
        icon:
            categoryIcons[category.slug as keyof typeof categoryIcons] ??
            LayoutGrid,
    })),
);
const brandsShown = computed(() => {
    const preferred = ['northsea', 'venor', 'temol', 'idrobase'];
    const featured = preferred.flatMap(
        (slug) => props.brands.find((brand) => brand.slug === slug) ?? [],
    );

    return [
        ...featured,
        ...props.brands.filter((brand) => !featured.includes(brand)),
    ];
});
const brandTrack = ref<HTMLDivElement | null>(null);
const canScrollBrandsBack = ref(false);
const canScrollBrandsForward = ref(false);
const brandsInView = ref(false);
const brandsHovered = ref(false);
const brandAutoplayEnabled = ref(true);
const { focused: brandLinkFocused } = useFocusWithin(brandTrack);
const reducedMotion = usePreferredReducedMotion();
const documentVisibility = useDocumentVisibility();
const { isPending: brandInteractionPending, start: deferBrandAutoplay } =
    useTimeoutFn(() => {}, 6500, { immediate: false });
const hasScrollableBrands = computed(
    () => canScrollBrandsBack.value || canScrollBrandsForward.value,
);

function updateBrandControls() {
    const track = brandTrack.value;
    canScrollBrandsBack.value = !!track && track.scrollLeft > 1;
    canScrollBrandsForward.value =
        !!track && track.scrollWidth - track.clientWidth - track.scrollLeft > 1;
}

function scrollBrands(direction: -1 | 1, singleCard = false) {
    const track = brandTrack.value;

    if (
        !track ||
        !(direction === -1
            ? canScrollBrandsBack.value
            : canScrollBrandsForward.value)
    ) {
        return;
    }

    const first = track.children[0];
    const second = track.children[1];

    if (!first || !second) {
        return;
    }

    const step =
        second.getBoundingClientRect().left -
        first.getBoundingClientRect().left;

    if (step <= 0) {
        return;
    }

    const pageSize = singleCard
        ? 1
        : Math.max(1, Math.floor(track.clientWidth / step));
    track.scrollBy({ left: direction * pageSize * step });
}

function navigateBrands(direction: -1 | 1) {
    deferBrandAutoplay();
    scrollBrands(direction);
}

function setBrandHover(event: PointerEvent, hovered: boolean) {
    if (event.pointerType === 'mouse') {
        brandsHovered.value = hovered;
    }
}

useIntersectionObserver(
    brandTrack,
    ([entry]) => {
        brandsInView.value = (entry?.intersectionRatio ?? 0) >= 0.5;
    },
    { threshold: 0.5 },
);

const { pause: stopBrandTimer, resume: startBrandTimer } = useIntervalFn(
    () => {
        if (canScrollBrandsForward.value) {
            scrollBrands(1, true);
        } else {
            brandTrack.value?.scrollTo({ left: 0, behavior: 'instant' });
        }
    },
    3000,
    { immediate: false },
);

watch(
    () =>
        hasScrollableBrands.value &&
        brandsInView.value &&
        brandAutoplayEnabled.value &&
        !brandsHovered.value &&
        !brandLinkFocused.value &&
        !brandInteractionPending.value &&
        documentVisibility.value === 'visible' &&
        reducedMotion.value !== 'reduce',
    (canAutoplay) => {
        if (canAutoplay) {
            startBrandTimer();
        } else {
            stopBrandTimer();
        }
    },
    { immediate: true },
);

useResizeObserver(brandTrack, updateBrandControls);
watch(brandsShown, updateBrandControls, { flush: 'post' });

const activeTab = ref<'featured' | 'latest'>(
    props.featuredProducts.length ? 'featured' : 'latest',
);
const visibleProducts = computed(() =>
    (activeTab.value === 'featured' && props.featuredProducts.length
        ? props.featuredProducts
        : props.latestProducts
    ).slice(0, 8),
);

// The design supplies a default hero; the admin's featured banner can replace its content.
const hero = computed(
    () =>
        props.bentoBanners.find((banner) => banner.size === 'large') ??
        props.bentoBanners[0],
);
const promotions = computed(() => [
    ...props.promoBanners,
    ...props.bentoBanners.filter((banner) => banner.id !== hero.value?.id),
]);
const heroImage = computed(
    () => hero.value?.accent_image ?? '/images/storefront/wave-power.webp',
);

const services = computed(() => [
    { key: 'delivery', icon: Truck, href: localized(shop.delivery.url()) },
    { key: 'advisor', icon: CarFront, href: oilAdvisor },
    { key: 'business', icon: Boxes, href: localized(shop.wholesale.url()) },
    { key: 'help', icon: Headphones, href: localized(shop.contact.url()) },
]);
const guideItems = [
    {
        key: 'viscosity',
        img: '/images/storefront/viscosity.webp',
        href: searchUrl('5W-40'),
    },
    { key: 'advisor', img: null, href: oilAdvisor },
    {
        key: 'wash',
        img: '/images/storefront/car-care.webp',
        href: searchUrl(t('shop.design.query.wash')),
    },
];
</script>

<template>
    <Head :title="t('shop.home.title')" />

    <div class="zd-wrap pb-12">
        <nav class="zd-quick" :aria-label="t('shop.design.quick')">
            <span class="hidden shrink-0 text-xs text-[#50677c] md:block">{{
                t('shop.design.quick')
            }}</span>
            <Link
                v-for="query in [
                    '5W-30',
                    '5W-40',
                    t('shop.design.query.lights'),
                    t('shop.design.query.coolant'),
                    t('shop.design.query.wash'),
                ]"
                :key="query"
                :href="searchUrl(query)"
                >{{ query }}</Link
            >
            <a :href="oilAdvisor" class="zd-quick-advisor"
                ><CarFront class="size-3.5" />
                {{ t('shop.design.advisor.cta') }} ↗</a
            >
        </nav>

        <section class="zd-hero" aria-labelledby="storefront-hero">
            <div class="zd-hero-copy">
                <p class="zd-kicker">
                    <i />{{ hero?.eyebrow || t('shop.design.hero.kicker') }}
                </p>
                <h1 id="storefront-hero">
                    <template v-if="hero?.title"
                        >{{ hero.title
                        }}<span v-if="hero.highlight">
                            {{ hero.highlight }}</span
                        ></template
                    >
                    <template v-else
                        >{{ t('shop.design.hero.title1') }}<br />{{
                            t('shop.design.hero.title2')
                        }}<span>.</span></template
                    >
                </h1>
                <p
                    class="max-w-[29rem] text-sm leading-relaxed text-[#3f5c75] sm:text-[17px]"
                >
                    {{ hero?.description || t('shop.design.hero.body') }}
                </p>
                <div class="zd-hero-ctas mt-5 flex flex-wrap gap-2.5 sm:mt-6">
                    <a
                        v-if="
                            hero?.href?.match(/^https?:\/\//i) &&
                            hero.button_text
                        "
                        :href="hero.href"
                        class="zd-btn zd-yellow"
                        >{{ hero.button_text }} <ArrowRight class="size-4"
                    /></a>
                    <Link
                        v-else-if="hero?.href && hero.button_text"
                        :href="hero.href"
                        class="zd-btn zd-yellow"
                        >{{ hero.button_text }} <ArrowRight class="size-4"
                    /></Link>
                    <a v-else href="#categories" class="zd-btn zd-yellow"
                        >{{ t('shop.design.hero.catalog') }}
                        <ArrowRight class="size-4"
                    /></a>
                    <a :href="oilAdvisor" class="zd-btn zd-outline"
                        >{{ t('shop.design.advisor.cta') }}
                        <ArrowRight class="size-4"
                    /></a>
                </div>
            </div>
            <div class="zd-hero-art" aria-hidden="true">
                <img
                    v-if="hero?.background_image"
                    :src="hero.background_image"
                    alt=""
                    class="zd-hero-bg"
                />
                <span v-else class="zd-hero-word">WAVE</span>
                <img
                    :src="heroImage"
                    class="zd-hero-pack"
                    alt=""
                    fetchpriority="high"
                />
                <span v-if="!hero?.accent_image" class="zd-art-caption"
                    ><strong>WAVE POWER</strong>NORTH SEA LUBRICANTS</span
                >
            </div>
        </section>

        <section
            id="categories"
            class="zd-block scroll-mt-6"
            aria-labelledby="storefront-categories"
        >
            <div class="zd-section-title">
                <div>
                    <p class="zd-kicker">
                        01 / {{ t('shop.design.categories.kicker') }}
                    </p>
                    <h2 id="storefront-categories" class="zd-title">
                        {{ t('shop.design.categories.title') }}
                    </h2>
                    <p class="zd-subtitle">
                        {{ t('shop.design.categories.body') }}
                    </p>
                </div>
                <Link
                    :href="localized(shop.categories.url())"
                    class="zd-textlink"
                    >{{ t('shop.home.categories.view_all') }}
                    <ArrowRight class="size-4"
                /></Link>
            </div>
            <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-4">
                <Link
                    v-for="category in categoryRows"
                    :key="category.id"
                    :href="categoryUrl(category.slug)"
                    class="zd-category group"
                >
                    <span class="zd-category-icon"
                        ><component :is="category.icon" class="size-[22px]"
                    /></span>
                    <div class="min-w-0">
                        <h3
                            class="text-xs leading-tight font-bold break-words sm:text-sm"
                        >
                            {{ category.name }}
                        </h3>
                        <p
                            v-if="category.products_count !== undefined"
                            class="mt-1 text-[10px] text-[#50677c]"
                        >
                            {{
                                t('shop.design.categories.count', {
                                    count: category.products_count,
                                })
                            }}
                        </p>
                    </div>
                    <ArrowRight
                        class="ml-auto hidden size-4 shrink-0 text-[#4b7499] transition group-hover:translate-x-0.5 sm:block"
                        aria-hidden="true"
                    />
                </Link>
            </div>
        </section>

        <section
            v-if="visibleProducts.length"
            class="zd-block"
            aria-labelledby="storefront-popular"
        >
            <div class="zd-section-title">
                <div>
                    <p class="zd-kicker">
                        02 / {{ t('shop.design.products.kicker') }}
                    </p>
                    <h2 id="storefront-popular" class="zd-title">
                        {{ t('shop.design.products.title') }}
                    </h2>
                </div>
                <Link :href="localized(shop.index.url())" class="zd-textlink"
                    >{{ t('shop.home.featured.view_all') }}
                    <ArrowRight class="size-4"
                /></Link>
            </div>
            <div
                v-if="featuredProducts.length && latestProducts.length"
                class="mb-3 flex flex-wrap gap-2"
            >
                <button
                    v-for="tab in ['featured', 'latest'] as const"
                    :key="tab"
                    type="button"
                    class="zd-pill"
                    :aria-pressed="activeTab === tab"
                    @click="activeTab = tab"
                >
                    {{ t(`shop.home.trending.tabs.${tab}`) }}
                </button>
            </div>
            <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-4">
                <ProductCard
                    v-for="product in visibleProducts"
                    :key="product.id"
                    :product="product"
                    catalog-home
                />
            </div>
        </section>

        <section class="zd-trust mt-5" :aria-label="t('shop.design.services')">
            <component
                :is="service.href.startsWith('https://') ? 'a' : Link"
                v-for="service in services"
                :key="service.key"
                :href="service.href"
            >
                <component
                    :is="service.icon"
                    class="size-6 shrink-0 text-[#04518c]"
                    aria-hidden="true"
                />
                <span
                    ><strong class="block text-xs sm:text-[13px]">{{
                        t(`shop.design.service.${service.key}.title`)
                    }}</strong
                    ><small
                        class="mt-1 block text-[11px] leading-tight text-[#50677c]"
                        >{{
                            t(`shop.design.service.${service.key}.body`)
                        }}</small
                    ></span
                >
            </component>
        </section>

        <section
            class="zd-block zd-finder"
            aria-labelledby="storefront-advisor"
        >
            <div>
                <p class="zd-kicker"><i />OIL ADVISOR</p>
                <h2 id="storefront-advisor" class="zd-title">
                    {{ t('shop.design.advisor.title') }}
                </h2>
                <p class="zd-subtitle">{{ t('shop.design.advisor.body') }}</p>
                <a :href="oilAdvisor" class="zd-btn zd-yellow mt-5"
                    >{{ t('shop.design.advisor.open') }}
                    <ArrowRight class="size-4"
                /></a>
            </div>
            <div class="zd-finder-art" aria-hidden="true">
                <CarFront class="size-20 stroke-[1.25] sm:size-28" />
                <div class="flex flex-wrap justify-center gap-2">
                    <span
                        v-for="(step, index) in ['make', 'model', 'engine']"
                        :key="step"
                        >0{{ index + 1 }}
                        {{ t(`shop.design.advisor.${step}`) }}</span
                    >
                </div>
            </div>
        </section>

        <section
            v-if="brandsShown.length"
            class="zd-block"
            aria-labelledby="storefront-brands"
            @pointerenter="setBrandHover($event, true)"
            @pointerleave="setBrandHover($event, false)"
        >
            <div class="zd-section-title">
                <div>
                    <p class="zd-kicker">
                        03 / {{ t('shop.design.brands.kicker') }}
                    </p>
                    <h2 id="storefront-brands" class="zd-title">
                        {{ t('shop.design.brands.title') }}
                    </h2>
                    <p class="zd-subtitle">
                        {{ t('shop.design.brands.body') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <Link
                        :href="localized(shop.brands.url())"
                        class="zd-textlink"
                        >{{ t('shop.design.brands.all') }}
                        <ArrowRight class="size-4"
                    /></Link>
                    <div v-if="hasScrollableBrands" class="flex gap-1.5">
                        <button
                            v-if="reducedMotion !== 'reduce'"
                            type="button"
                            class="zd-brand-arrow"
                            aria-controls="storefront-brand-track"
                            :aria-label="
                                t(
                                    brandAutoplayEnabled
                                        ? 'shop.design.brands.pause'
                                        : 'shop.design.brands.play',
                                )
                            "
                            @click="
                                brandAutoplayEnabled = !brandAutoplayEnabled
                            "
                        >
                            <Pause
                                v-if="brandAutoplayEnabled"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <Play v-else class="size-4" aria-hidden="true" />
                        </button>
                        <button
                            type="button"
                            class="zd-brand-arrow"
                            aria-controls="storefront-brand-track"
                            :aria-label="t('shop.design.brands.previous')"
                            :aria-disabled="!canScrollBrandsBack"
                            @click="navigateBrands(-1)"
                        >
                            <ChevronLeft class="size-4" aria-hidden="true" />
                        </button>
                        <button
                            type="button"
                            class="zd-brand-arrow"
                            aria-controls="storefront-brand-track"
                            :aria-label="t('shop.design.brands.next')"
                            :aria-disabled="!canScrollBrandsForward"
                            @click="navigateBrands(1)"
                        >
                            <ChevronRight class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </div>
            <div
                id="storefront-brand-track"
                ref="brandTrack"
                class="zd-brand-track"
                @pointerdown="deferBrandAutoplay()"
                @pointerup="deferBrandAutoplay()"
                @pointercancel="deferBrandAutoplay()"
                @wheel.passive="deferBrandAutoplay()"
                @scroll.passive="updateBrandControls"
            >
                <Link
                    v-for="brand in brandsShown"
                    :key="brand.id"
                    :href="
                        brand.slug
                            ? localized(shop.brand.url({ brand: brand.slug }))
                            : localized(shop.brands.url())
                    "
                    class="zd-brand"
                    >{{ brand.name }}</Link
                >
            </div>
        </section>

        <section
            class="zd-block zd-business"
            aria-labelledby="storefront-business"
        >
            <div>
                <p class="zd-kicker">
                    <i />{{ t('shop.design.business.kicker') }}
                </p>
                <h2 id="storefront-business" class="zd-title">
                    {{ t('shop.design.business.title') }}
                </h2>
                <p class="zd-subtitle">{{ t('shop.design.business.body') }}</p>
                <Link
                    :href="localized(shop.wholesale.url())"
                    class="zd-btn zd-outline mt-5"
                    >{{ t('shop.design.business.cta') }}
                    <ArrowRight class="size-4"
                /></Link>
            </div>
            <div class="grid gap-2">
                <span
                    v-for="(segment, index) in ['repair', 'retail', 'wash']"
                    :key="segment"
                    ><component
                        :is="[Wrench, Boxes, SprayCan][index]"
                        class="size-5 text-[#04518c]"
                    />{{ t(`shop.design.business.${segment}`) }}</span
                >
            </div>
        </section>

        <section class="zd-block" aria-labelledby="storefront-guides">
            <div class="zd-section-title">
                <div>
                    <p class="zd-kicker">
                        04 / {{ t('shop.design.guides.kicker') }}
                    </p>
                    <h2 id="storefront-guides" class="zd-title">
                        {{ t('shop.design.guides.title') }}
                    </h2>
                    <p class="zd-subtitle">
                        {{ t('shop.design.guides.body') }}
                    </p>
                </div>
                <Link :href="localized(shop.news.url())" class="zd-textlink"
                    >{{ t('shop.design.guides.all') }}
                    <ArrowRight class="size-4"
                /></Link>
            </div>
            <div class="grid gap-2.5 md:grid-cols-3">
                <component
                    :is="guide.href.startsWith('https://') ? 'a' : Link"
                    v-for="(guide, index) in guideItems"
                    :key="guide.key"
                    :href="guide.href"
                    class="zd-guide"
                >
                    <div class="zd-guide-art">
                        <span
                            >0{{ index + 1 }} /
                            {{ t(`shop.design.guide.${guide.key}.tag`) }}</span
                        >
                        <img
                            v-if="guide.img"
                            :src="guide.img"
                            alt=""
                            loading="lazy"
                        />
                        <CarFront
                            v-else
                            class="absolute right-[13%] size-24 stroke-[1.25] text-[#04518c]"
                            aria-hidden="true"
                        />
                    </div>
                    <div class="p-4">
                        <h3 class="text-base font-extrabold">
                            {{ t(`shop.design.guide.${guide.key}.title`) }}
                        </h3>
                        <p class="zd-subtitle mt-1">
                            {{ t(`shop.design.guide.${guide.key}.body`) }}
                        </p>
                        <span class="zd-textlink mt-3"
                            >{{ t('shop.design.guides.cta') }}
                            <ArrowRight class="size-4"
                        /></span>
                    </div>
                </component>
            </div>
        </section>

        <DiscountBanners v-if="promotions.length" :banners="promotions" />
        <div
            v-if="featuredCollections.length"
            class="mt-7 flex flex-wrap gap-2"
            :aria-label="t('shop.home.collections.title')"
        >
            <Link
                v-for="collection in featuredCollections"
                :key="collection.id"
                :href="
                    localized(
                        shop.collection.url({ collection: collection.slug }),
                    )
                "
                class="zd-pill"
                >{{ collection.name }}</Link
            >
        </div>
    </div>
</template>
