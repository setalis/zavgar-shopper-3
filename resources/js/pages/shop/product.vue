<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Heart,
    MessageCircle,
    RotateCcw,
    ShieldCheck,
    ShoppingBag,
    ImageIcon,
    Star,
    Truck,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import ProductReviewController from '@/actions/App/Http/Controllers/Shop/ProductReviewController';
import InputError from '@/components/input-error.vue';
import BrandLink from '@/components/shop/brand-link.vue';
import HreflangLinks from '@/components/shop/hreflang-links.vue';
import PriceDisplay from '@/components/shop/price-display.vue';
import ProductCard from '@/components/shop/product-card.vue';
import QtyStepper from '@/components/shop/qty-stepper.vue';
import SectionHead from '@/components/shop/section-head.vue';
import StarRating from '@/components/shop/star-rating.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Progress } from '@/components/ui/progress';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useCart } from '@/composables/useCart';
import { deliveryInfo } from '@/composables/useCatalogHome';
import { useFormat } from '@/composables/useFormat';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import type { HreflangLink } from '@/composables/useLocalizedRoute';
import { useShop } from '@/composables/useShop';
import { useTrans } from '@/composables/useTrans';
import { useWishlist } from '@/composables/useWishlist';
import { home, login } from '@/routes';
import * as shop from '@/routes/shop';
import type {
    BundleComposition,
    Product,
    ProductAttribute,
    ProductVariant,
    StorefrontPrice,
    VariantOptions,
} from '@/types/shop';

type SpecSource = Pick<
    Product | ProductVariant,
    | 'sku'
    | 'barcode'
    | 'weight_value'
    | 'weight_unit'
    | 'width_value'
    | 'width_unit'
    | 'height_value'
    | 'depth_value'
    | 'volume_value'
    | 'volume_unit'
>;

type ProductReview = {
    id: number;
    rating: number;
    title: string | null;
    content: string | null;
    is_recommended: boolean;
    created_at: string;
    author?: {
        first_name?: string | null;
        last_name?: string | null;
    } | null;
};

type ReviewForm = {
    rating: number;
    title: string;
    content: string;
    is_recommended: boolean;
};

const props = defineProps<{
    product: Product;
    variantOptions: VariantOptions | null;
    productAttributes: ProductAttribute[];
    bundle: BundleComposition | null;
    canReview: boolean;
    hreflang: HreflangLink[];
}>();

const page = usePage();
const cart = useCart();
const { has, toggle } = useWishlist();
const { t } = useTrans();
const { localized } = useLocalizedRoute();
const { currency } = useShop();
const { money } = useFormat();

const selectedOptions = ref<Record<number, number>>({});
const manualVariantId = ref<number | null>(null);
const quantity = ref<number>(1);
const pendingPurchase = ref<{ variantId: number | null } | null>(null);
const manualImage = ref<string | null>(null);

const hasStructuredVariants = computed<boolean>(() =>
    Boolean(props.variantOptions?.hasStructuredAttributes),
);

const unstructuredVariants = computed(() => {
    if (hasStructuredVariants.value) {
        return [];
    }

    return props.product.variants ?? [];
});

const hasVariants = computed<boolean>(
    () => hasStructuredVariants.value || unstructuredVariants.value.length > 0,
);

watch(
    unstructuredVariants,
    (variants) => {
        if (variants.length === 1) {
            manualVariantId.value = variants[0]?.id ?? null;

            return;
        }

        if (
            manualVariantId.value !== null &&
            !variants.some((variant) => variant.id === manualVariantId.value)
        ) {
            manualVariantId.value = null;
        }
    },
    { immediate: true },
);

const selectedVariantId = computed<number | null>(() => {
    if (!hasVariants.value) {
        return null;
    }

    if (!hasStructuredVariants.value) {
        return manualVariantId.value;
    }

    if (!props.variantOptions) {
        return null;
    }

    const required = props.variantOptions.productOptions.length;

    if (Object.keys(selectedOptions.value).length !== required) {
        return null;
    }

    const key = Object.values(selectedOptions.value)
        .sort((a, b) => a - b)
        .join('-');

    return props.variantOptions.variantIndex[key] ?? null;
});

const selectedVariant = computed(() =>
    selectedVariantId.value && props.product.variants
        ? (props.product.variants.find(
              (v) => v.id === selectedVariantId.value,
          ) ?? null)
        : null,
);

function selectUnstructuredVariant(value: string): void {
    if (value === '') {
        return;
    }

    manualImage.value = null;
    manualVariantId.value = Number(value);
}

function unstructuredVariantLabel(variant: ProductVariant): string {
    const volume = Number(variant.volume_value);

    if (volume > 0) {
        return `${volume} ${variant.volume_unit ?? ''}`.trim();
    }

    const weight = Number(variant.weight_value);

    if (weight > 0) {
        return `${weight} ${variant.weight_unit ?? ''}`.trim();
    }

    return variant.name;
}

function mediaFileKey(url: string): string {
    const path = url.split('?')[0] ?? url;
    const segments = path.split('/');

    return segments[segments.length - 1] ?? path;
}

function mediaUrls(
    thumbnail: string | null | undefined,
    images: { url: string }[] | undefined,
): string[] {
    const urls: string[] = [];
    const keys = new Set<string>();

    const push = (url: string): void => {
        if (url === '') {
            return;
        }

        const key = mediaFileKey(url);

        if (keys.has(key) || urls.includes(url)) {
            return;
        }

        keys.add(key);
        urls.push(url);
    };

    if (thumbnail) {
        push(thumbnail);
    }

    for (const image of images ?? []) {
        push(image.url);
    }

    return urls;
}

const productGallery = computed<string[]>(() =>
    mediaUrls(props.product.thumbnail, props.product.images),
);

const variantGallery = computed<string[]>(() => {
    const variant = selectedVariant.value;

    if (!variant) {
        return [];
    }

    return mediaUrls(variant.thumbnail, variant.images);
});

const gallery = computed<string[]>(() =>
    variantGallery.value.length > 0
        ? variantGallery.value
        : productGallery.value,
);

const activeImage = computed<string | null>(() => {
    if (manualImage.value && gallery.value.includes(manualImage.value)) {
        return manualImage.value;
    }

    return gallery.value[0] ?? null;
});

function selectGalleryImage(url: string): void {
    manualImage.value = url;
}

function selectOption(optionId: number, valueId: string): void {
    if (valueId === '') {
        return;
    }

    manualImage.value = null;
    selectedOptions.value = {
        ...selectedOptions.value,
        [optionId]: Number(valueId),
    };
}

function variantPrice(variant: ProductVariant): StorefrontPrice | null {
    const price = variant.prices?.[0];

    return price?.amount != null
        ? {
              amount: price.amount,
              compare_amount: price.compare_amount ?? null,
              from: false,
          }
        : null;
}

function variantAvailable(variant: ProductVariant): boolean {
    return (variant.stock ?? 0) > 0 || Boolean(variant.allow_backorder);
}

const variantsById = computed(
    () =>
        new Map(
            Object.values(props.variantOptions?.variantMap ?? {}).map(
                (variant) => [variant.id, variant],
            ),
        ),
);

const packagingOption = computed(() => {
    const options = props.variantOptions;
    const option = options?.productOptions[0];
    const variants = props.product.variants ?? [];

    if (
        !options ||
        !option ||
        options.productOptions.length !== 1 ||
        !variants.length
    ) {
        return null;
    }

    const slug = option.slug.toLowerCase();
    const volumeAttribute =
        /(?:^|[-_])(?:volume|liters?|litres?|pack(?:aging)?|capacity|obiem|obyem|ob-yem|fasovka|fasuvannia|fasuvannya)(?:$|[-_])/.test(
            slug,
        );
    const volumes = option.values.every(({ value }) =>
        /^\s*\d+(?:[.,]\d+)?\s*(?:л|мл|l|ml|ltr|litres?|liters?)\.?\s*$/iu.test(
            value,
        ),
    );

    if (
        !volumeAttribute &&
        !volumes &&
        !variants.every((variant) => Number(variant.volume_value) > 0)
    ) {
        return null;
    }

    const mappingComplete = variants.every((variant) => {
        const values = variantsById.value.get(variant.id)?.values ?? [];
        const id = values[0];

        return (
            values.length === 1 &&
            id !== undefined &&
            option.values.some((value) => value.id === id) &&
            options.variantIndex[String(id)] === variant.id
        );
    });

    return mappingComplete ? option : null;
});

const variantRows = computed(() => {
    if (
        props.bundle ||
        props.product.is_bundle ||
        (hasStructuredVariants.value && !packagingOption.value)
    ) {
        return [];
    }

    const option = packagingOption.value;

    return (props.product.variants ?? []).map((variant) => {
        const valueId = variantsById.value.get(variant.id)?.values[0];
        const label =
            option?.values.find((value) => value.id === valueId)?.value ??
            unstructuredVariantLabel(variant);

        return {
            variant,
            label,
            valueId,
            price: variantPrice(variant),
            available: variantAvailable(variant),
        };
    });
});

type VariantRow = (typeof variantRows.value)[number];

function selectVariantRow(row: VariantRow): void {
    if (packagingOption.value && row.valueId !== undefined) {
        selectOption(packagingOption.value.id, String(row.valueId));
    } else {
        selectUnstructuredVariant(String(row.variant.id));
    }
}

watch(
    variantRows,
    (rows) => {
        if (rows.some((row) => row.variant.id === selectedVariantId.value)) {
            return;
        }

        const initial =
            rows.find((row) => row.available && row.price) ?? rows[0];

        if (initial) {
            selectVariantRow(initial);
        }
    },
    { immediate: true },
);

watch(
    () => props.product.id,
    () => {
        selectedOptions.value = {};
        manualVariantId.value = null;
        manualImage.value = null;
        quantity.value = 1;
    },
    { flush: 'sync' },
);

const displayPrice = computed<StorefrontPrice | null>(() => {
    if (selectedVariant.value) {
        return variantPrice(selectedVariant.value);
    }

    return props.product.storefront_price ?? null;
});

const savedAmount = computed<number | null>(() => {
    const price = displayPrice.value;

    if (!price?.compare_amount || price.compare_amount <= price.amount) {
        return null;
    }

    return price.compare_amount - price.amount;
});

const outOfStock = computed<boolean>(() => {
    if (hasVariants.value) {
        if (selectedVariant.value) {
            return (
                (selectedVariant.value.stock ?? 0) <= 0 &&
                !selectedVariant.value.allow_backorder
            );
        }

        return (props.product.variants ?? []).every(
            (variant) => (variant.stock ?? 0) <= 0 && !variant.allow_backorder,
        );
    }

    const stock = (props.product as { stock?: number }).stock ?? 0;

    return stock <= 0 && !props.product.allow_backorder;
});

function variantStatus(variant: ProductVariant): string {
    if ((variant.stock ?? 0) > 0) {
        return 'shop.product.in_stock';
    }

    return variant.allow_backorder
        ? 'shop.filters.availability_options.preorder'
        : 'shop.product.out_of_stock';
}

const availabilityKey = computed(() => {
    if (selectedVariant.value) {
        return variantStatus(selectedVariant.value);
    }

    if (outOfStock.value) {
        return 'shop.product.out_of_stock';
    }

    return hasVariants.value
        ? 'shop.product.choose_options'
        : 'shop.product.in_stock';
});

const reviews = computed<ProductReview[]>(
    () => (props.product.reviews as ProductReview[] | undefined) ?? [],
);

const reviewForm = useForm<ReviewForm>({
    rating: 5,
    title: '',
    content: '',
    is_recommended: false,
});

const cartError = computed(
    () => (page.props.errors as { cart?: string } | undefined)?.cart,
);

const reviewError = computed(
    () => (reviewForm.errors as { review?: string }).review,
);

const ratingStars = computed<number[]>(() => [1, 2, 3, 4, 5]);

const isAuthenticated = computed<boolean>(() => Boolean(page.props.auth.user));

const averageRating = computed<number>(() => {
    if (reviews.value.length === 0) {
        return 0;
    }

    return (
        reviews.value.reduce((total, review) => total + review.rating, 0) /
        reviews.value.length
    );
});

const ratingDistribution = computed(() =>
    [5, 4, 3, 2, 1].map((score) => {
        const matching = reviews.value.filter(
            (review) => Math.round(review.rating) === score,
        ).length;

        return {
            score,
            count: matching,
            percentage:
                reviews.value.length === 0
                    ? 0
                    : Math.round((matching / reviews.value.length) * 100),
        };
    }),
);

const specSource = computed<SpecSource>(
    () => selectedVariant.value ?? props.product,
);

function formatWeight(source: SpecSource): string | null {
    if (!(Number(source.weight_value) > 0)) {
        return null;
    }

    return `${source.weight_value} ${source.weight_unit ?? ''}`.trim();
}

function formatDimensions(source: SpecSource): string | null {
    if (
        !(Number(source.width_value) > 0) ||
        !(Number(source.height_value) > 0)
    ) {
        return null;
    }

    return `${source.width_value} × ${source.height_value} × ${source.depth_value ?? 0} ${source.width_unit ?? ''}`.trim();
}

function formatVolume(source: SpecSource): string | null {
    if (!(Number(source.volume_value) > 0)) {
        return null;
    }

    return `${source.volume_value} ${source.volume_unit ?? ''}`.trim();
}

const specs = computed(() =>
    [
        ...props.productAttributes.map((attribute) => ({
            label: attribute.name,
            value: attribute.value,
            html: attribute.type === 'richtext',
        })),
        { label: t('shop.product.specs.sku'), value: specSource.value.sku },
        {
            label: t('shop.product.specs.brand'),
            value: props.product.brand?.name,
        },
        {
            label: t('shop.product.specs.barcode'),
            value: specSource.value.barcode,
        },
        {
            label: t('shop.product.specs.weight'),
            value: formatWeight(specSource.value),
        },
        {
            label: t('shop.product.specs.volume'),
            value: formatVolume(specSource.value),
        },
        {
            label: t('shop.product.specs.dimensions'),
            value: formatDimensions(specSource.value),
        },
        {
            label: t('shop.product.specs.availability'),
            value: t(availabilityKey.value),
        },
    ].filter((spec) => Boolean(spec.value)),
);

const features = computed(() => [
    {
        icon: Truck,
        label: t('shop.design.service.delivery.title'),
        href: deliveryInfo,
    },
    {
        icon: ShieldCheck,
        label: t('shop.trust.secure_payment.title'),
        href: deliveryInfo,
    },
    {
        icon: RotateCcw,
        label: t('shop.footer.help.returns'),
        href: localized(shop.contact.url()),
    },
    {
        icon: MessageCircle,
        label: t('shop.design.service.help.title'),
        href: localized(shop.contact.url()),
    },
]);

function submitCart(variantId: number | null, units: number): void {
    pendingPurchase.value = { variantId };
    cart.add(
        {
            product_id: props.product.id,
            variant_id: variantId,
            quantity: units,
        },
        () => {
            pendingPurchase.value = null;
        },
    );
}

function addToCart(): void {
    if (pendingPurchase.value || outOfStock.value || !displayPrice.value) {
        return;
    }

    if (hasVariants.value && !selectedVariantId.value) {
        return;
    }

    submitCart(selectedVariantId.value, quantity.value);
}

function addVariantRow(row: VariantRow): void {
    if (pendingPurchase.value || !row.available || !row.price) {
        return;
    }

    selectVariantRow(row);
    submitCart(row.variant.id, 1);
}

const wishlisted = computed<boolean>(() => has(props.product.id));

function toggleWishlist(): void {
    toggle(props.product.id);
}

function reviewAuthorName(review: ProductReview): string {
    const author = review.author;
    const name = [author?.first_name, author?.last_name]
        .filter(Boolean)
        .join(' ');

    return name || t('shop.product.review_form.anonymous');
}

function formatReviewDate(value: string): string {
    return new Intl.DateTimeFormat(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    }).format(new Date(value));
}

function setReviewRating(rating: number): void {
    reviewForm.rating = rating;
}

function submitReview(): void {
    reviewForm.post(
        localized(ProductReviewController.store.url(props.product)),
        {
            preserveScroll: true,
            onSuccess: () => {
                reviewForm.reset();
                reviewForm.rating = 5;
                reviewForm.is_recommended = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="product.name">
        <HreflangLinks :links="hreflang" />
    </Head>

    <div class="zd-wrap pt-5 pb-12 sm:pt-8">
        <nav
            class="mb-5 flex flex-wrap items-center gap-2 text-xs text-[#50677c]"
            :aria-label="t('shop.product.breadcrumb')"
        >
            <Link
                :href="localized(home.url())"
                class="transition hover:text-brand"
            >
                {{ t('shop.nav.home') }}
            </Link>
            <span aria-hidden="true" class="text-ink-faint">/</span>
            <Link
                :href="localized(shop.index.url())"
                class="transition hover:text-brand"
            >
                {{ t('shop.nav.shop') }}
            </Link>
            <span aria-hidden="true" class="text-ink-faint">/</span>
            <span aria-current="page" class="text-ink">{{ product.name }}</span>
        </nav>

        <div
            class="zd-item-grid grid items-start gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-6"
        >
            <section
                class="zd-detail-panel zd-gallery"
                :aria-label="t('shop.design.detail.gallery')"
            >
                <div class="zd-gallery-stage">
                    <img
                        v-if="activeImage"
                        :src="activeImage"
                        :alt="product.name"
                        class="size-full object-contain p-5 sm:p-8"
                        fetchpriority="high"
                    />
                    <ImageIcon
                        v-else
                        class="size-16 text-[#86adc9]"
                        aria-hidden="true"
                    />
                </div>
                <div
                    v-if="gallery.length > 1"
                    class="mt-3 flex gap-2 overflow-x-auto px-1 py-1"
                >
                    <button
                        v-for="(url, index) in gallery"
                        :key="url"
                        type="button"
                        class="zd-gallery-thumb"
                        :aria-pressed="activeImage === url"
                        :aria-label="
                            t('shop.design.detail.photo', { number: index + 1 })
                        "
                        @click="selectGalleryImage(url)"
                    >
                        <img
                            :src="url"
                            alt=""
                            loading="lazy"
                            class="size-full object-contain p-1.5"
                        />
                    </button>
                </div>
            </section>

            <div
                class="zd-detail-panel zd-item-purchase min-w-0 p-4 sm:p-6 lg:p-7"
            >
                <div class="zd-product-heading">
                    <p
                        v-if="product.brand"
                        class="mb-2 font-mono text-xs tracking-[0.08em] text-brand uppercase"
                    >
                        <BrandLink :brand="product.brand" />
                    </p>

                    <h1 class="zd-detail-title mb-3">
                        {{ product.name }}
                    </h1>

                    <div
                        v-if="reviews.length"
                        class="mb-4 inline-flex items-center gap-3 text-sm text-ink-mute"
                    >
                        <StarRating
                            :rating="averageRating"
                            :count="reviews.length"
                            size="md"
                        />
                    </div>
                </div>
                <div class="zd-item-buy">
                    <div
                        v-if="!variantRows.length"
                        class="mt-5 flex flex-wrap items-baseline gap-4 border-t border-rule pt-5"
                    >
                        <template v-if="displayPrice">
                            <span
                                class="font-heading text-2xl font-extrabold text-ink md:text-3xl"
                            >
                                {{
                                    (displayPrice.from
                                        ? `${t('shop.price.from')} `
                                        : '') +
                                    money(displayPrice.amount, currency)
                                }}
                            </span>
                            <span
                                v-if="savedAmount"
                                class="font-mono text-ink-faint line-through"
                            >
                                {{
                                    money(
                                        displayPrice.compare_amount ?? 0,
                                        currency,
                                    )
                                }}
                            </span>
                            <span
                                v-if="savedAmount"
                                class="rounded-[4px] bg-card-green px-2 py-1 font-mono text-xs font-semibold text-paper"
                            >
                                {{
                                    t('shop.price.save', {
                                        amount: money(savedAmount, currency),
                                    })
                                }}
                            </span>
                        </template>
                        <span v-else class="font-heading text-xl text-ink-mute">
                            {{ t('shop.price.unavailable') }}
                        </span>
                    </div>

                    <p
                        v-if="product.summary"
                        class="mb-5 text-md leading-relaxed text-ink-soft"
                    >
                        {{ product.summary }}
                    </p>

                    <span
                        v-if="!variantRows.length"
                        class="mb-5 inline-flex items-center gap-2 font-mono text-xs tracking-[0.04em] text-ink-mute"
                    >
                        <span
                            class="size-1.5 rounded-full"
                            :class="outOfStock ? 'bg-rose' : 'bg-emerald'"
                            aria-hidden="true"
                        />
                        {{ t(availabilityKey) }}
                    </span>

                    <div
                        v-if="bundle"
                        class="mb-5 rounded-sm border border-rule p-4"
                    >
                        <p
                            class="mb-3 font-mono text-xs tracking-[0.08em] text-ink-mute uppercase"
                        >
                            {{ t('shop.product.bundle.title') }}
                        </p>

                        <ul class="divide-y divide-rule">
                            <li
                                v-for="item in bundle.items"
                                :key="`${item.productId}-${item.variantId ?? 0}`"
                                class="flex items-center gap-3 py-2.5"
                            >
                                <img
                                    v-if="item.thumbnail"
                                    :src="item.thumbnail"
                                    :alt="item.name"
                                    loading="lazy"
                                    class="size-12 shrink-0 rounded-sm bg-muted object-cover"
                                />
                                <div class="min-w-0 flex-1">
                                    <Link
                                        v-if="item.slug && item.isAvailable"
                                        :href="
                                            localized(
                                                shop.product.url({
                                                    product: item.slug,
                                                }),
                                            )
                                        "
                                        class="text-sm font-semibold text-ink transition hover:text-brand"
                                    >
                                        {{ item.name }}
                                    </Link>
                                    <span
                                        v-else
                                        class="text-sm font-semibold text-ink-mute"
                                    >
                                        {{ item.name }}
                                    </span>
                                    <p
                                        v-if="item.variantName"
                                        class="text-xs text-ink-mute"
                                    >
                                        {{ item.variantName }}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 font-mono text-sm text-ink-soft"
                                >
                                    &times;{{ item.quantity }}
                                </span>
                                <span
                                    v-if="item.unitAmount !== null"
                                    class="w-24 shrink-0 text-right font-mono text-sm text-ink-soft"
                                >
                                    {{
                                        money(
                                            item.unitAmount * item.quantity,
                                            currency,
                                        )
                                    }}
                                </span>
                            </li>
                        </ul>

                        <div
                            v-if="bundle.componentsTotal !== null"
                            class="mt-3 flex flex-wrap items-baseline justify-between gap-2 border-t border-rule pt-3 text-sm"
                        >
                            <span class="text-ink-mute">
                                {{ t('shop.product.bundle.components_total') }}
                                <span class="font-mono line-through">
                                    {{
                                        money(bundle.componentsTotal, currency)
                                    }}
                                </span>
                            </span>
                            <span
                                v-if="bundle.savings"
                                class="rounded-[4px] bg-card-green px-2 py-1 font-mono text-xs font-semibold text-paper"
                            >
                                {{
                                    t('shop.product.bundle.savings', {
                                        amount: money(bundle.savings, currency),
                                    })
                                }}
                            </span>
                        </div>
                    </div>

                    <section
                        v-if="variantRows.length"
                        class="mt-5"
                        aria-labelledby="product-variants"
                    >
                        <div
                            class="mb-3 flex flex-wrap items-center justify-between gap-2"
                        >
                            <h2 id="product-variants" class="text-lg font-bold">
                                {{
                                    packagingOption ||
                                    variantRows.some(
                                        (row) =>
                                            Number(row.variant.volume_value) >
                                            0,
                                    )
                                        ? t('shop.design.detail.packaging')
                                        : t('shop.product.choose_options')
                                }}
                            </h2>
                            <button
                                type="button"
                                class="zd-iconbtn border border-[#d9e5ee]"
                                :class="wishlisted ? 'text-rose' : ''"
                                :aria-pressed="wishlisted"
                                :aria-label="
                                    t(
                                        wishlisted
                                            ? 'shop.product.remove_from_wishlist'
                                            : 'shop.product.add_to_wishlist',
                                    )
                                "
                                @click="toggleWishlist"
                            >
                                <Heart
                                    class="size-5"
                                    :fill="wishlisted ? 'currentColor' : 'none'"
                                    aria-hidden="true"
                                />
                            </button>
                        </div>
                        <ul class="grid gap-2">
                            <li
                                v-for="row in variantRows"
                                :key="row.variant.id"
                                class="zd-variant-row"
                                :data-variant-id="row.variant.id"
                                :class="{
                                    'zd-variant-current':
                                        selectedVariantId === row.variant.id,
                                }"
                            >
                                <button
                                    type="button"
                                    class="flex min-w-0 items-start gap-2 text-left sm:items-center"
                                    :aria-pressed="
                                        selectedVariantId === row.variant.id
                                    "
                                    :aria-label="
                                        t('shop.design.detail.select', {
                                            label: row.label,
                                        })
                                    "
                                    @click="selectVariantRow(row)"
                                >
                                    <span class="zd-variant-chip">{{
                                        row.label
                                    }}</span>
                                    <span
                                        v-if="row.variant.sku"
                                        class="hidden min-w-0 truncate text-[11px] text-[#50677c] sm:block"
                                        >{{ row.variant.sku }}</span
                                    >
                                </button>
                                <div class="min-w-0">
                                    <PriceDisplay
                                        :price="row.price"
                                        size="sm"
                                        class="zd-variant-price"
                                    />
                                    <p
                                        class="mt-1 text-[10px] leading-tight"
                                        :class="
                                            (row.variant.stock ?? 0) > 0
                                                ? 'text-emerald-700'
                                                : 'text-[#50677c]'
                                        "
                                    >
                                        {{ t(variantStatus(row.variant)) }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="zd-btn zd-yellow zd-variant-buy"
                                    :disabled="
                                        !row.available ||
                                        !row.price ||
                                        pendingPurchase !== null
                                    "
                                    :aria-label="
                                        t('shop.design.detail.add', {
                                            label: row.label,
                                        })
                                    "
                                    @click="addVariantRow(row)"
                                >
                                    <ShoppingBag
                                        class="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                    {{
                                        pendingPurchase?.variantId ===
                                        row.variant.id
                                            ? t('shop.product.adding')
                                            : t('shop.design.detail.cart')
                                    }}
                                </button>
                            </li>
                        </ul>
                    </section>

                    <div
                        v-else-if="hasStructuredVariants && variantOptions"
                        class="space-y-5"
                    >
                        <div
                            v-for="option in variantOptions.productOptions"
                            :key="option.id"
                        >
                            <p
                                class="mb-3 font-mono text-xs tracking-[0.08em] text-ink-mute uppercase"
                            >
                                {{ option.name }}
                            </p>

                            <ToggleGroup
                                type="single"
                                :model-value="
                                    selectedOptions[option.id]?.toString() ?? ''
                                "
                                class="flex-wrap justify-start gap-2"
                                :aria-label="option.name"
                                @update:model-value="
                                    (value: unknown) =>
                                        selectOption(
                                            option.id,
                                            String(value ?? ''),
                                        )
                                "
                            >
                                <ToggleGroupItem
                                    v-for="value in option.values"
                                    :key="value.id"
                                    :value="value.id.toString()"
                                    :disabled="
                                        !(
                                            variantOptions.availabilityMatrix[
                                                option.id
                                            ]?.[value.id] ?? true
                                        )
                                    "
                                    :class="
                                        option.type === 'colorpicker'
                                            ? 'size-9 rounded-full border-2 border-rule-strong p-0 data-[state=on]:border-brand data-[state=on]:ring-2 data-[state=on]:ring-brand data-[state=on]:ring-offset-2'
                                            : 'h-auto rounded-sm border border-rule-strong px-4 py-2.5 text-sm font-semibold data-[state=on]:border-brand data-[state=on]:bg-primary data-[state=on]:text-paper'
                                    "
                                    :style="
                                        option.type === 'colorpicker' &&
                                        value.key
                                            ? { backgroundColor: value.key }
                                            : undefined
                                    "
                                    :title="value.value"
                                >
                                    <span
                                        v-if="option.type === 'colorpicker'"
                                        class="sr-only"
                                    >
                                        {{ value.value }}
                                    </span>
                                    <template v-else>{{
                                        value.value
                                    }}</template>
                                </ToggleGroupItem>
                            </ToggleGroup>
                        </div>
                    </div>

                    <div
                        v-else-if="unstructuredVariants.length"
                        class="space-y-5"
                    >
                        <div>
                            <p
                                class="mb-3 font-mono text-xs tracking-[0.08em] text-ink-mute uppercase"
                            >
                                {{ t('shop.product.choose_options') }}
                            </p>

                            <ToggleGroup
                                type="single"
                                :model-value="manualVariantId?.toString() ?? ''"
                                class="flex-wrap justify-start gap-2"
                                :aria-label="t('shop.product.choose_options')"
                                @update:model-value="
                                    (value: unknown) =>
                                        selectUnstructuredVariant(
                                            String(value ?? ''),
                                        )
                                "
                            >
                                <ToggleGroupItem
                                    v-for="variant in unstructuredVariants"
                                    :key="variant.id"
                                    :value="variant.id.toString()"
                                    :disabled="
                                        (variant.stock ?? 0) <= 0 &&
                                        !variant.allow_backorder
                                    "
                                    class="h-auto rounded-sm border border-rule-strong px-4 py-2.5 text-sm font-semibold data-[state=on]:border-brand data-[state=on]:bg-primary data-[state=on]:text-paper"
                                    :title="variant.name"
                                >
                                    {{ unstructuredVariantLabel(variant) }}
                                </ToggleGroupItem>
                            </ToggleGroup>
                        </div>
                    </div>

                    <div
                        v-if="!variantRows.length"
                        class="mt-4 flex flex-wrap items-center gap-3"
                    >
                        <QtyStepper
                            v-model="quantity"
                            :disabled="
                                outOfStock ||
                                (Boolean(selectedVariantId) && !displayPrice)
                            "
                            :max="10"
                        />

                        <Button
                            type="button"
                            size="lg"
                            class="zd-btn zd-yellow flex-1"
                            :disabled="
                                pendingPurchase !== null ||
                                outOfStock ||
                                !displayPrice ||
                                (hasVariants && !selectedVariantId)
                            "
                            @click="addToCart"
                        >
                            {{
                                outOfStock
                                    ? t('shop.product.out_of_stock')
                                    : pendingPurchase
                                      ? t('shop.product.adding')
                                      : t('shop.product.add_to_cart')
                            }}
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            size="icon-lg"
                            :class="
                                wishlisted ? 'border-rose/30 text-rose' : ''
                            "
                            :aria-label="
                                wishlisted
                                    ? t('shop.product.remove_from_wishlist')
                                    : t('shop.product.add_to_wishlist')
                            "
                            @click="toggleWishlist"
                        >
                            <Heart
                                class="size-5"
                                :fill="wishlisted ? 'currentColor' : 'none'"
                                aria-hidden="true"
                            />
                        </Button>
                    </div>

                    <InputError
                        v-if="cartError"
                        :message="cartError"
                        role="alert"
                        class="mt-3"
                    />

                    <div
                        class="mt-10 grid gap-3 border-t border-rule pt-5 sm:grid-cols-2"
                    >
                        <component
                            :is="
                                feature.href.startsWith('https://') ? 'a' : Link
                            "
                            v-for="feature in features"
                            :key="feature.label"
                            :href="feature.href"
                            class="flex items-center gap-3 text-sm text-ink-soft"
                        >
                            <span
                                class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-soft text-brand"
                            >
                                <component
                                    :is="feature.icon"
                                    class="size-4"
                                    aria-hidden="true"
                                />
                            </span>
                            {{ feature.label }}
                        </component>
                    </div>
                </div>
            </div>
        </div>

        <Tabs
            default-value="specs"
            class="zd-detail-panel mt-8 p-3 sm:p-5 lg:mt-12"
        >
            <TabsList
                class="zd-product-tabs h-auto w-full flex-wrap justify-start gap-1 rounded-lg bg-[#e7f4fc] p-1"
            >
                <TabsTrigger value="specs">
                    {{ t('shop.product.tabs.specs') }}
                </TabsTrigger>
                <TabsTrigger value="description">
                    {{ t('shop.product.tabs.description') }}
                </TabsTrigger>
                <TabsTrigger value="reviews">
                    {{ t('shop.product.tabs.reviews') }}
                </TabsTrigger>
            </TabsList>

            <TabsContent value="specs" class="pt-7">
                <dl
                    class="overflow-hidden rounded-lg border border-rule bg-paper"
                >
                    <div
                        v-for="(spec, index) in specs"
                        :key="`${spec.label}-${index}`"
                        :class="[
                            'grid gap-1 px-5 py-3.5 sm:grid-cols-[220px_1fr]',
                            index % 2 === 1 && 'bg-muted',
                        ]"
                    >
                        <dt
                            class="font-mono text-xs tracking-[0.08em] text-ink-mute uppercase"
                        >
                            {{ spec.label }}
                        </dt>
                        <dd
                            v-if="'html' in spec && spec.html"
                            class="prose prose-sm max-w-none text-sm text-ink prose-zinc"
                            v-html="spec.value"
                        />
                        <dd v-else class="text-sm text-ink">
                            {{ spec.value }}
                        </dd>
                    </div>
                </dl>
            </TabsContent>

            <TabsContent value="description" class="pt-7">
                <div
                    v-if="product.description"
                    class="prose prose-sm max-w-none prose-zinc"
                    v-html="product.description"
                />
                <p v-else class="text-sm text-ink-mute">
                    {{ t('shop.product.no_description') }}
                </p>
            </TabsContent>

            <TabsContent value="reviews" class="pt-7">
                <div class="space-y-10">
                    <div class="grid gap-7 lg:grid-cols-[240px_1fr]">
                        <div
                            class="rounded-lg border border-rule bg-paper p-5 text-center"
                        >
                            <p
                                class="font-heading text-3xl font-extrabold text-ink"
                            >
                                {{ averageRating.toFixed(1) }}
                            </p>
                            <StarRating
                                class="mt-2 justify-center"
                                :rating="averageRating"
                                size="md"
                            />
                            <p class="mt-2 font-mono text-xs text-ink-mute">
                                {{
                                    t('shop.product.review_count', {
                                        count: reviews.length,
                                    })
                                }}
                            </p>
                        </div>

                        <div class="space-y-2">
                            <div
                                v-for="bucket in ratingDistribution"
                                :key="bucket.score"
                                class="flex items-center gap-3"
                            >
                                <span
                                    class="w-10 font-mono text-xs text-ink-mute"
                                >
                                    {{ bucket.score }}★
                                </span>
                                <Progress
                                    :model-value="bucket.percentage"
                                    class="h-1.5 flex-1"
                                />
                                <span
                                    class="w-10 text-right font-mono text-xs text-ink-mute"
                                >
                                    {{ bucket.count }}
                                </span>
                            </div>

                            <p
                                v-if="!reviews.length"
                                class="pt-4 text-sm text-ink-mute"
                            >
                                {{ t('shop.product.no_reviews') }}
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-rule pt-7">
                        <p
                            v-if="!isAuthenticated"
                            class="text-sm text-ink-soft"
                        >
                            {{ t('shop.product.review_form.sign_in') }}
                            <Link
                                :href="login.url()"
                                class="hover:text-brand-dark font-semibold text-brand transition"
                            >
                                {{ t('shop.nav.sign_in') }}
                            </Link>
                        </p>

                        <p v-else-if="!canReview" class="text-sm text-ink-soft">
                            {{
                                t('shop.product.review_form.already_submitted')
                            }}
                        </p>

                        <form
                            v-else
                            class="max-w-2xl space-y-5"
                            @submit.prevent="submitReview"
                        >
                            <h3 class="font-heading text-lg font-bold text-ink">
                                {{ t('shop.product.review_form.title') }}
                            </h3>

                            <div class="space-y-2">
                                <Label>{{
                                    t('shop.product.review_form.rating')
                                }}</Label>
                                <div
                                    class="flex items-center gap-1"
                                    role="radiogroup"
                                    :aria-label="
                                        t('shop.product.review_form.rating')
                                    "
                                >
                                    <button
                                        v-for="star in ratingStars"
                                        :key="star"
                                        type="button"
                                        class="rounded-sm p-0.5 text-amber transition hover:scale-110"
                                        :aria-label="
                                            t(
                                                'shop.product.review_form.rating_sr',
                                                { rating: star },
                                            )
                                        "
                                        :aria-checked="
                                            reviewForm.rating === star
                                        "
                                        role="radio"
                                        @click="setReviewRating(star)"
                                    >
                                        <Star
                                            :class="[
                                                'size-6',
                                                star <= reviewForm.rating
                                                    ? 'fill-current'
                                                    : 'text-rule-strong',
                                            ]"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                                <InputError
                                    :message="reviewForm.errors.rating"
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="review-title">{{
                                    t('shop.product.review_form.title_label')
                                }}</Label>
                                <Input
                                    id="review-title"
                                    v-model="reviewForm.title"
                                    type="text"
                                    autocomplete="off"
                                />
                                <InputError
                                    :message="reviewForm.errors.title"
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="review-content">{{
                                    t('shop.product.review_form.content_label')
                                }}</Label>
                                <Textarea
                                    id="review-content"
                                    v-model="reviewForm.content"
                                    rows="5"
                                />
                                <InputError
                                    :message="reviewForm.errors.content"
                                />
                            </div>

                            <div class="flex items-center gap-2">
                                <Checkbox
                                    id="review-recommended"
                                    :model-value="reviewForm.is_recommended"
                                    @update:model-value="
                                        (value: boolean | 'indeterminate') =>
                                            (reviewForm.is_recommended =
                                                value === true)
                                    "
                                />
                                <Label
                                    for="review-recommended"
                                    class="cursor-pointer font-normal"
                                >
                                    {{
                                        t('shop.product.review_form.recommend')
                                    }}
                                </Label>
                            </div>

                            <InputError :message="reviewError" />

                            <Button
                                type="submit"
                                :disabled="reviewForm.processing"
                            >
                                {{ t('shop.product.review_form.submit') }}
                            </Button>
                        </form>
                    </div>

                    <div
                        v-if="reviews.length"
                        class="space-y-5 border-t border-rule pt-7"
                    >
                        <article
                            v-for="review in reviews"
                            :key="review.id"
                            class="rounded-lg border border-rule bg-paper p-5"
                        >
                            <div
                                class="flex flex-wrap items-start justify-between gap-3"
                            >
                                <div>
                                    <p class="font-semibold text-ink">
                                        {{ reviewAuthorName(review) }}
                                    </p>
                                    <p class="font-mono text-xs text-ink-mute">
                                        {{
                                            formatReviewDate(review.created_at)
                                        }}
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <StarRating
                                        :rating="review.rating"
                                        size="md"
                                    />
                                    <span
                                        v-if="review.is_recommended"
                                        class="rounded-[4px] bg-brand-soft px-2 py-1 font-mono text-[11px] font-semibold text-brand"
                                    >
                                        {{
                                            t(
                                                'shop.product.review_form.recommended_badge',
                                            )
                                        }}
                                    </span>
                                </div>
                            </div>

                            <h4
                                v-if="review.title"
                                class="mt-4 font-heading text-md font-bold text-ink"
                            >
                                {{ review.title }}
                            </h4>

                            <p
                                v-if="review.content"
                                class="mt-2 text-sm leading-relaxed text-ink-soft"
                            >
                                {{ review.content }}
                            </p>
                        </article>
                    </div>
                </div>
            </TabsContent>
        </Tabs>

        <section
            v-if="product.related_products?.length"
            class="mt-14 border-t border-rule pt-14 md:mt-20 md:pt-20"
        >
            <SectionHead
                :title="t('shop.product.related')"
                :view-all-href="localized(shop.index.url())"
                :view-all-label="t('shop.home.featured.view_all')"
            />

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                <ProductCard
                    v-for="related in product.related_products"
                    :key="related.id"
                    :product="related"
                    catalog-home
                />
            </div>
        </section>
    </div>
</template>
