<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    ShoppingBag,
    Trash2,
    Truck,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/input-error.vue';
import PageHead from '@/components/shop/page-head.vue';
import QtyStepper from '@/components/shop/qty-stepper.vue';
import { useCart } from '@/composables/useCart';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useShop } from '@/composables/useShop';
import { useTrans } from '@/composables/useTrans';
import { formatMoney } from '@/lib/format';
import { home } from '@/routes';
import * as shop from '@/routes/shop';
import * as checkout from '@/routes/shop/checkout';
import type { Cart, CartContext, CartLine } from '@/types/shop';

const props = defineProps<{
    cart: Cart | null;
    cartContext: CartContext | null;
}>();
const page = usePage();
const { currency } = useShop();
const cartActions = useCart();
const { t } = useTrans();
const { localized } = useLocalizedRoute();

const pending = ref(false);
const errors = computed(
    () => page.props.errors as { cart?: string; quantity?: string } | undefined,
);
const crumbs = computed(() => [
    { label: t('shop.nav.home'), href: localized(home.url()) },
    { label: t('shop.cart.heading') },
]);

type BundleContent = { name: string; variant: string | null; quantity: number };

const lines = computed(() =>
    (props.cart?.lines ?? []).map((line) => {
        const item = line.purchasable;
        const parent = line.storefront_product;
        const slug =
            parent?.slug ??
            ('slug' in item && typeof item.slug === 'string'
                ? item.slug
                : null);

        return {
            ...line,
            title: parent?.name || item.name,
            variant:
                parent?.name && item.name !== parent.name ? item.name : null,
            sku: item.sku,
            url: slug ? localized(shop.product.url({ product: slug })) : null,
            image:
                item.thumbnail ??
                item.images?.[0]?.url ??
                parent?.thumbnail ??
                null,
            bundle:
                (item as { bundle_contents?: BundleContent[] })
                    .bundle_contents ?? [],
        };
    }),
);

function finish(): void {
    pending.value = false;
}

function changeQuantity(line: CartLine, quantity: number): void {
    if (
        pending.value ||
        quantity === line.quantity ||
        !Number.isInteger(quantity) ||
        quantity < 1 ||
        quantity > 10
    ) {
        return;
    }

    pending.value = true;
    cartActions.update(line.id, quantity, finish);
}

function removeLine(id: number): void {
    if (pending.value) {
        return;
    }

    pending.value = true;
    cartActions.remove(id, finish);
}

function confirmClear(): void {
    if (!pending.value && window.confirm(t('shop.cart.clear_confirm'))) {
        pending.value = true;
        cartActions.clear(finish);
    }
}
</script>

<template>
    <Head :title="t('shop.cart.title')" />

    <PageHead catalog-design :title="t('shop.cart.heading')" :crumbs="crumbs">
        <p v-if="lines.length" class="mt-2 text-sm text-[#50677c]">
            {{ t('shop.design.cart.lines', { count: lines.length }) }}
        </p>
    </PageHead>

    <div class="zd-wrap py-5 sm:py-7">
        <InputError
            v-if="errors?.cart || errors?.quantity"
            :message="errors.cart || errors.quantity"
            role="alert"
            class="mb-4 rounded-lg border border-rose/20 bg-white p-4"
        />
        <section
            v-if="!lines.length"
            class="zd-detail-panel grid justify-items-center gap-3 px-5 py-14 text-center sm:py-20"
        >
            <div
                class="grid size-16 place-items-center rounded-[14px] bg-[#e7f4fc] text-[#04518c]"
            >
                <ShoppingBag class="size-8" aria-hidden="true" />
            </div>
            <h2 class="text-xl font-extrabold">
                {{ t('shop.cart.empty.title') }}
            </h2>
            <p class="zd-subtitle">{{ t('shop.cart.empty.subtitle') }}</p>
            <Link
                :href="localized(shop.index.url())"
                class="zd-btn zd-yellow mt-2"
                >{{ t('shop.cart.continue_shopping') }}
                <ArrowRight class="size-4" aria-hidden="true"
            /></Link>
        </section>

        <div
            v-else
            class="grid items-start gap-4 pb-7 lg:grid-cols-[minmax(0,1fr)_minmax(290px,360px)] lg:gap-6"
            :aria-busy="pending"
        >
            <div class="min-w-0">
                <ul
                    class="zd-detail-panel divide-y divide-[#d9e5ee] overflow-hidden"
                    :aria-label="t('shop.cart.heading')"
                >
                    <li
                        v-for="line in lines"
                        :key="line.id"
                        :data-line-id="line.id"
                        class="zd-cart-line"
                    >
                        <div class="zd-cart-picture">
                            <img
                                v-if="line.image"
                                :src="line.image"
                                :alt="line.title"
                                class="absolute inset-0 size-full object-contain p-2"
                            />
                            <ShoppingBag
                                v-else
                                class="size-6 text-[#86adc9]"
                                aria-hidden="true"
                            />
                        </div>
                        <div class="zd-cart-name min-w-0">
                            <h2
                                class="leading-tight font-bold break-words sm:text-[15px]"
                            >
                                <Link
                                    v-if="line.url"
                                    :href="line.url"
                                    class="hover:text-[#04518c]"
                                    >{{ line.title }}</Link
                                >
                                <template v-else>{{ line.title }}</template>
                            </h2>
                            <p
                                v-if="line.variant || line.sku"
                                class="mt-1 text-xs text-[#50677c]"
                            >
                                {{
                                    [line.variant, line.sku]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </p>
                            <p class="mt-1 text-xs text-[#50677c]">
                                {{
                                    t('shop.design.cart.unit', {
                                        price: formatMoney(
                                            line.unit_price_amount,
                                            currency,
                                        ),
                                    })
                                }}
                            </p>
                            <ul
                                v-if="line.bundle.length"
                                class="mt-2 space-y-1 text-xs text-[#50677c]"
                                :aria-label="t('shop.product.bundle.contents')"
                            >
                                <li
                                    v-for="(item, index) in line.bundle"
                                    :key="index"
                                >
                                    {{ item.quantity }} × {{ item.name
                                    }}<template v-if="item.variant">
                                        / {{ item.variant }}</template
                                    >
                                </li>
                            </ul>
                        </div>
                        <QtyStepper
                            :model-value="line.quantity"
                            :max="10"
                            :disabled="pending"
                            class="zd-cart-qty"
                            @update:model-value="
                                (value) => changeQuantity(line, value)
                            "
                        />
                        <p
                            class="zd-cart-amount text-sm font-extrabold sm:text-base"
                        >
                            {{
                                formatMoney(
                                    cartContext?.lineSubtotals?.[line.id] ??
                                        line.unit_price_amount * line.quantity,
                                    currency,
                                )
                            }}
                        </p>
                        <button
                            type="button"
                            :disabled="pending"
                            class="zd-cart-remove grid size-9 place-items-center rounded-lg text-[#50677c] hover:bg-rose/10 hover:text-rose disabled:opacity-50"
                            :aria-label="
                                t('shop.design.cart.remove', {
                                    name: [line.title, line.variant]
                                        .filter(Boolean)
                                        .join(', '),
                                })
                            "
                            @click="removeLine(line.id)"
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                        </button>
                    </li>
                </ul>

                <div
                    class="mt-4 flex flex-wrap items-center justify-between gap-3 px-1"
                >
                    <Link
                        :href="localized(shop.index.url())"
                        class="zd-textlink"
                        ><ArrowLeft class="size-4" aria-hidden="true" />{{
                            t('shop.cart.continue_shopping')
                        }}</Link
                    >
                    <button
                        type="button"
                        :disabled="pending"
                        class="text-sm font-semibold text-destructive disabled:opacity-50"
                        @click="confirmClear"
                    >
                        {{ t('shop.cart.clear') }}
                    </button>
                </div>
            </div>

            <aside
                class="zd-detail-panel p-4 sm:p-6 lg:sticky lg:top-4"
                aria-labelledby="basket-total"
            >
                <h2 id="basket-total" class="text-xl font-extrabold">
                    {{ t('shop.cart.order_summary') }}
                </h2>
                <dl
                    v-if="cartContext"
                    class="mt-4 grid gap-3 text-sm text-[#50677c]"
                >
                    <div class="flex justify-between gap-2">
                        <dt>{{ t('shop.cart.subtotal') }}</dt>
                        <dd class="font-semibold text-[#102a44]">
                            {{ formatMoney(cartContext.subtotal, currency) }}
                        </dd>
                    </div>
                    <div
                        v-if="cartContext.discountTotal > 0"
                        class="flex justify-between gap-2"
                    >
                        <dt>{{ t('shop.cart.discount') }}</dt>
                        <dd class="font-semibold text-emerald-700">
                            −{{
                                formatMoney(cartContext.discountTotal, currency)
                            }}
                        </dd>
                    </div>
                    <div
                        v-if="
                            cartContext.taxTotal > 0 &&
                            !cartContext.taxInclusive
                        "
                        class="flex justify-between gap-2"
                    >
                        <dt>{{ t('shop.cart.tax') }}</dt>
                        <dd class="font-semibold text-[#102a44]">
                            {{ formatMoney(cartContext.taxTotal, currency) }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt>{{ t('shop.cart.delivery') }}</dt>
                        <dd class="max-w-[64%] text-right">
                            {{
                                cartContext.shippingTotal > 0
                                    ? formatMoney(
                                          cartContext.shippingTotal,
                                          currency,
                                      )
                                    : t('shop.cart.delivery_calculated')
                            }}
                        </dd>
                    </div>
                    <div
                        class="flex justify-between gap-2 border-t border-[#d9e5ee] pt-3 text-base font-extrabold text-[#102a44]"
                    >
                        <dt>{{ t('shop.design.cart.total') }}</dt>
                        <dd aria-live="polite">
                            {{ formatMoney(cartContext.total, currency) }}
                        </dd>
                    </div>
                </dl>
                <Link
                    v-if="!pending"
                    :href="localized(checkout.index.url())"
                    class="zd-btn zd-yellow mt-5 w-full"
                    >{{ t('shop.cart.proceed_checkout') }}
                    <ArrowRight class="size-4 shrink-0" aria-hidden="true"
                /></Link>
                <button
                    v-else
                    type="button"
                    disabled
                    class="zd-btn zd-yellow mt-5 w-full opacity-50"
                >
                    {{ t('shop.cart.proceed_checkout') }}
                </button>
                <Link
                    :href="localized(shop.delivery.url())"
                    class="zd-textlink mt-4"
                    ><Truck class="size-4" aria-hidden="true" />{{
                        t('shop.design.service.delivery.title')
                    }}</Link
                >
            </aside>
        </div>
    </div>
</template>
