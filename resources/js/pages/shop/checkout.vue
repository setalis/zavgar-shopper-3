<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, ChevronRight, Lock, ShoppingBag } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import PasswordInput from '@/components/password-input.vue';
import Container from '@/components/shop/container.vue';
import NovaPoshtaPicker from '@/components/shop/nova-poshta-picker.vue';
import PageHead from '@/components/shop/page-head.vue';
import StripePaymentForm from '@/components/shop/stripe-payment-form.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Spinner } from '@/components/ui/spinner';
import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import { useShop } from '@/composables/useShop';
import { useTrans } from '@/composables/useTrans';
import { formatMoney } from '@/lib/format';
import { home, login } from '@/routes';
import * as shop from '@/routes/shop';
import * as checkout from '@/routes/shop/checkout';
import type {
    Address,
    Cart,
    CartContext,
    DeliveryOption,
    NovaPoshtaDeliveryType,
    NovaPoshtaSelection,
} from '@/types/shop';

type ShippingAddressForm = {
    email?: string;
    create_account?: boolean;
    continue_as_guest?: boolean;
    password?: string;
    password_confirmation?: string;
    first_name: string;
    last_name: string;
    street_address: string;
    street_address_plus: string;
    city: string;
    state: string;
    phone_number: string;
};

type ShippingOptionForm = {
    service_code: string;
    street_address: string;
    street_address_plus: string;
    city: string;
    state: string;
    np: NovaPoshtaSelection;
};

const props = defineProps<{
    cart: Cart;
    cartContext: CartContext;
    savedAddresses: Address[];
    isGuest: boolean;
    checkoutEmail: string | null;
    checkoutEmailExists: boolean;
    shippingAddress: ShippingAddressForm | null;
    deliveryOptions: DeliveryOption[];
    selectedDeliveryOption: string | number | null;
    novaPoshta:
        | (Partial<NovaPoshtaSelection> & { type: NovaPoshtaDeliveryType })
        | null;
    paymentOptions: Array<{
        id: number;
        title: string;
        driver: string;
        logo?: string | null;
    }>;
    selectedPaymentMethod: number | null;
    step: 1 | 2 | 3;
    stripeData: {
        client_secret: string;
        publishable_key: string;
        return_url: string;
    } | null;
}>();

const { currency, zone } = useShop();
const { t } = useTrans();
const { localized } = useLocalizedRoute();

const step = computed<1 | 2 | 3>(() => props.step);

const maxStep = computed<1 | 2 | 3>(() => {
    if (props.selectedDeliveryOption !== null) {
        return 3;
    }

    if (props.shippingAddress) {
        return 2;
    }

    return 1;
});

const selectedAddressId = ref<number | null>(null);

const addressForm = useForm<ShippingAddressForm>({
    email: props.checkoutEmail ?? '',
    create_account: false,
    continue_as_guest: false,
    password: '',
    password_confirmation: '',
    first_name: props.shippingAddress?.first_name ?? '',
    last_name: props.shippingAddress?.last_name ?? '',
    street_address: props.shippingAddress?.street_address ?? '',
    street_address_plus: props.shippingAddress?.street_address_plus ?? '',
    city: props.shippingAddress?.city ?? '',
    state: props.shippingAddress?.state ?? '',
    phone_number: props.shippingAddress?.phone_number ?? '',
});

const savedStreetAddress = props.novaPoshta ? null : props.shippingAddress;

const shippingForm = useForm<ShippingOptionForm>({
    service_code: String(props.selectedDeliveryOption ?? ''),
    street_address: savedStreetAddress?.street_address ?? '',
    street_address_plus: savedStreetAddress?.street_address_plus ?? '',
    city: savedStreetAddress?.city ?? '',
    state: savedStreetAddress?.state ?? '',
    np: {
        city_name: props.novaPoshta?.city_name ?? '',
        warehouse_name: props.novaPoshta?.warehouse_name ?? '',
        street_name: props.novaPoshta?.street_name ?? '',
        house: props.novaPoshta?.house ?? '',
        flat: props.novaPoshta?.flat ?? '',
    },
});

const chosenDelivery = computed<DeliveryOption | null>(
    () =>
        props.deliveryOptions.find(
            (o) => String(o.service_code) === shippingForm.service_code,
        ) ?? null,
);

const shippingErrors = computed(
    () => shippingForm.errors as Partial<Record<string, string>>,
);

const paymentForm = useForm<{ payment_method_id: number | null }>({
    payment_method_id: props.selectedPaymentMethod ?? null,
});

const selectedDelivery = computed<DeliveryOption | null>(
    () =>
        props.deliveryOptions.find(
            (o) => o.service_code === props.selectedDeliveryOption,
        ) ?? null,
);

const currentPaymentMethod = computed(
    () =>
        props.paymentOptions.find(
            (m) => m.id === paymentForm.payment_method_id,
        ) ?? null,
);

const isStripeSelected = computed<boolean>(
    () => currentPaymentMethod.value?.driver === 'stripe',
);
const preparingStripe = ref<boolean>(false);
const stripeMounted = ref<boolean>(false);

watch(
    () => isStripeSelected.value && Boolean(props.stripeData),
    (active) => {
        if (active) {
            stripeMounted.value = true;
        }
    },
    { immediate: true },
);

watch(
    () => paymentForm.payment_method_id,
    (id) => {
        if (!id) {
            return;
        }

        const method = props.paymentOptions.find((m) => m.id === id) ?? null;

        if (!method) {
            return;
        }

        if (method.driver === 'stripe' && !props.stripeData) {
            preparingStripe.value = true;
            router.post(
                localized(checkout.preparePayment.url()),
                { payment_method_id: id },
                {
                    preserveScroll: true,
                    onFinish: () => (preparingStripe.value = false),
                },
            );
        }
    },
);

const total = computed<number>(() => props.cartContext?.total ?? 0);

const crumbs = computed(() => [
    { label: t('shop.nav.home'), href: localized(home.url()) },
    { label: t('shop.cart.heading'), href: localized(shop.cart.url()) },
    { label: t('shop.checkout.heading') },
]);

const steps = computed(() => [
    { n: 1 as const, label: t('shop.checkout.step.shipping') },
    { n: 2 as const, label: t('shop.checkout.step.delivery') },
    { n: 3 as const, label: t('shop.checkout.step.payment') },
]);

function selectAddress(address: Address): void {
    selectedAddressId.value = address.id;
    addressForm.first_name = address.first_name ?? '';
    addressForm.last_name = address.last_name ?? '';
    addressForm.street_address = address.street_address ?? '';
    addressForm.street_address_plus = address.street_address_plus ?? '';
    addressForm.city = address.city ?? '';
    addressForm.state = address.state ?? '';
    addressForm.phone_number = address.phone_number ?? '';
}

function clearAddress(): void {
    selectedAddressId.value = null;
    addressForm.reset();
}

function goToStep(target: 1 | 2 | 3): void {
    if (target === step.value) {
        return;
    }

    if (target > maxStep.value) {
        return;
    }

    router.get(
        localized(checkout.index.url()),
        { step: target },
        { preserveScroll: true, preserveState: false },
    );
}

watch(
    () => addressForm.email,
    () => {
        addressForm.continue_as_guest = false;
    },
);

function submitAddress(): void {
    addressForm
        .transform((data) =>
            props.isGuest
                ? data
                : {
                      first_name: data.first_name,
                      last_name: data.last_name,
                      street_address: data.street_address,
                      street_address_plus: data.street_address_plus,
                      city: data.city,
                      state: data.state,
                      phone_number: data.phone_number,
                  },
        )
        .post(localized(checkout.shippingAddress.url()), {
            preserveScroll: true,
            preserveState: true,
            onFinish: () =>
                addressForm.reset('password', 'password_confirmation'),
        });
}

function continueAsGuest(): void {
    addressForm.create_account = false;
    addressForm.continue_as_guest = true;
    submitAddress();
}

function submitShipping(): void {
    shippingForm
        .transform((data) =>
            chosenDelivery.value?.nova_poshta_type
                ? { service_code: data.service_code, np: data.np }
                : {
                      service_code: data.service_code,
                      street_address: data.street_address,
                      street_address_plus: data.street_address_plus,
                      city: data.city,
                      state: data.state,
                  },
        )
        .post(localized(checkout.shippingOption.url()), {
            preserveScroll: true,
        });
}

function deliveryPrice(option: DeliveryOption): string {
    if (option.price_hidden) {
        return t('shop.checkout.np.carrier_tariff');
    }

    return option.amount > 0
        ? formatMoney(option.amount, option.currency)
        : t('shop.checkout.free');
}

function placeOrder(): void {
    paymentForm.post(localized(checkout.placeOrder.url()), {
        preserveScroll: true,
    });
}

function lineImage(line: Cart['lines'][number]): string | null {
    return (
        line.purchasable.thumbnail ?? line.purchasable.images?.[0]?.url ?? null
    );
}

function lineName(line: Cart['lines'][number]): string {
    return (line.purchasable as { name?: string })?.name ?? '';
}
</script>

<template>
    <Head :title="t('shop.checkout.title')" />

    <PageHead
        class="zd-checkout-heading"
        :title="t('shop.checkout.heading')"
        :crumbs="crumbs"
    />

    <Container class="zd-checkout-body py-10 md:py-14">
        <nav
            class="zd-checkout-progress mb-10"
            :aria-label="t('shop.checkout.heading')"
        >
            <ol class="zd-checkout-steps flex flex-wrap items-center gap-2">
                <li
                    v-for="(s, i) in steps"
                    :key="s.n"
                    class="flex items-center gap-2"
                >
                    <button
                        type="button"
                        :disabled="s.n > maxStep"
                        :aria-current="step === s.n ? 'step' : undefined"
                        :class="[
                            'flex items-center gap-2 text-sm font-semibold transition',
                            step === s.n
                                ? 'text-ink'
                                : maxStep > s.n
                                  ? 'text-emerald'
                                  : 'text-ink-faint',
                        ]"
                        @click="goToStep(s.n as 1 | 2 | 3)"
                    >
                        <span
                            :class="[
                                'grid size-7 place-items-center rounded-full font-mono text-xs font-bold',
                                step === s.n
                                    ? 'bg-primary text-paper'
                                    : step > s.n
                                      ? 'bg-emerald/12 text-emerald'
                                      : 'bg-muted text-ink-faint',
                            ]"
                        >
                            <Check
                                v-if="step > s.n"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <template v-else>{{ s.n }}</template>
                        </span>
                        {{ s.label }}
                    </button>
                    <ChevronRight
                        v-if="i < steps.length - 1"
                        class="size-4 text-rule-strong"
                        aria-hidden="true"
                    />
                </li>
            </ol>
        </nav>

        <div class="grid gap-10 lg:grid-cols-[1.6fr_1fr]">
            <div>
                <template v-if="step === 1">
                    <div v-if="savedAddresses.length" class="mb-8">
                        <h2 class="text-lg">
                            {{ t('shop.checkout.saved_addresses') }}
                        </h2>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <button
                                v-for="address in savedAddresses"
                                :key="address.id"
                                type="button"
                                :class="[
                                    'rounded-lg border bg-paper p-5 text-left transition',
                                    selectedAddressId === address.id
                                        ? 'border-brand ring-1 ring-brand'
                                        : 'border-rule hover:border-brand-line',
                                ]"
                                @click="selectAddress(address)"
                            >
                                <p
                                    class="font-heading text-sm font-bold text-ink"
                                >
                                    {{ address.first_name }}
                                    {{ address.last_name }}
                                </p>
                                <p class="mt-1 text-xs text-ink-mute">
                                    {{ address.street_address }},
                                    {{ address.city }}
                                    {{ address.postal_code }}
                                </p>
                                <p class="text-xs text-ink-mute">
                                    {{ address.country?.name }}
                                </p>
                                <span
                                    v-if="address.shipping_default"
                                    class="mt-2 inline-flex items-center rounded-full bg-brand-soft px-2.5 py-0.5 font-mono text-[11px] font-semibold text-brand-deep"
                                >
                                    {{ t('shop.checkout.default') }}
                                </span>
                            </button>
                        </div>

                        <button
                            v-if="selectedAddressId"
                            type="button"
                            class="mt-3 text-sm text-ink-mute underline underline-offset-4 transition hover:text-brand"
                            @click="clearAddress"
                        >
                            {{ t('shop.checkout.use_new_address') }}
                        </button>

                        <hr class="my-6 border-rule" />
                    </div>

                    <form class="space-y-5" @submit.prevent="submitAddress">
                        <template v-if="isGuest">
                            <div
                                class="flex flex-wrap items-baseline justify-between gap-2"
                            >
                                <h2 class="text-lg">
                                    {{ t('shop.checkout.contact') }}
                                </h2>
                                <p class="text-sm text-ink-mute">
                                    {{ t('shop.checkout.have_account') }}
                                    <Link
                                        :href="localized(login.url())"
                                        class="font-semibold text-ink underline underline-offset-4 transition hover:text-brand"
                                    >
                                        {{ t('shop.checkout.log_in') }}
                                    </Link>
                                </p>
                            </div>

                            <div class="grid gap-2">
                                <Label for="email">
                                    {{ t('shop.checkout.email') }}
                                </Label>
                                <Input
                                    id="email"
                                    v-model="addressForm.email"
                                    type="email"
                                    autocomplete="email"
                                />
                                <p
                                    v-if="addressForm.errors.email"
                                    class="text-xs text-destructive"
                                >
                                    {{ addressForm.errors.email }}
                                </p>
                            </div>

                            <div
                                v-if="
                                    checkoutEmailExists &&
                                    !addressForm.continue_as_guest
                                "
                                role="status"
                                class="space-y-3 rounded-lg border border-brand-line bg-brand-soft p-4"
                            >
                                <p class="text-sm text-ink">
                                    {{ t('shop.checkout.email_exists') }}
                                </p>
                                <div class="flex flex-wrap gap-3">
                                    <Button as-child size="sm">
                                        <Link :href="localized(login.url())">
                                            {{ t('shop.checkout.log_in') }}
                                        </Link>
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        :disabled="addressForm.processing"
                                        @click="continueAsGuest"
                                    >
                                        {{
                                            t('shop.checkout.continue_as_guest')
                                        }}
                                    </Button>
                                </div>
                            </div>

                            <Label
                                for="create_account"
                                class="flex items-center gap-3"
                            >
                                <Checkbox
                                    id="create_account"
                                    v-model="addressForm.create_account"
                                />
                                <span>{{
                                    t('shop.checkout.create_account')
                                }}</span>
                            </Label>

                            <div
                                v-if="addressForm.create_account"
                                class="grid gap-4 sm:grid-cols-2"
                            >
                                <div class="grid gap-2">
                                    <Label for="password">
                                        {{ t('shop.checkout.password') }}
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        v-model="addressForm.password"
                                        autocomplete="new-password"
                                    />
                                    <p
                                        v-if="addressForm.errors.password"
                                        class="text-xs text-destructive"
                                    >
                                        {{ addressForm.errors.password }}
                                    </p>
                                </div>
                                <div class="grid gap-2">
                                    <Label for="password_confirmation">
                                        {{
                                            t(
                                                'shop.checkout.password_confirmation',
                                            )
                                        }}
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        v-model="
                                            addressForm.password_confirmation
                                        "
                                        autocomplete="new-password"
                                    />
                                </div>
                            </div>

                            <hr class="border-rule" />
                        </template>

                        <h2 class="text-lg">
                            {{ t('shop.checkout.recipient') }}
                        </h2>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="first_name">
                                    {{ t('shop.checkout.first_name') }}
                                </Label>
                                <Input
                                    id="first_name"
                                    v-model="addressForm.first_name"
                                />
                                <p
                                    v-if="addressForm.errors.first_name"
                                    class="text-xs text-destructive"
                                >
                                    {{ addressForm.errors.first_name }}
                                </p>
                            </div>
                            <div class="grid gap-2">
                                <Label for="last_name">
                                    {{ t('shop.checkout.last_name') }}
                                </Label>
                                <Input
                                    id="last_name"
                                    v-model="addressForm.last_name"
                                />
                                <p
                                    v-if="addressForm.errors.last_name"
                                    class="text-xs text-destructive"
                                >
                                    {{ addressForm.errors.last_name }}
                                </p>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-2">
                                <Label for="phone_number">
                                    {{ t('shop.checkout.phone') }}
                                </Label>
                                <Input
                                    id="phone_number"
                                    v-model="addressForm.phone_number"
                                    type="tel"
                                    autocomplete="tel"
                                />
                                <p
                                    v-if="addressForm.errors.phone_number"
                                    class="text-xs text-destructive"
                                >
                                    {{ addressForm.errors.phone_number }}
                                </p>
                            </div>
                            <div class="grid gap-2">
                                <Label for="country">
                                    {{ t('shop.checkout.country') }}
                                </Label>
                                <Input
                                    id="country"
                                    :value="zone?.country_name ?? ''"
                                    readonly
                                />
                            </div>
                        </div>

                        <Button
                            type="submit"
                            :disabled="addressForm.processing"
                        >
                            {{ t('shop.checkout.continue_delivery') }}
                        </Button>
                    </form>
                </template>

                <template v-else-if="step === 2">
                    <div v-if="!deliveryOptions.length">
                        <div
                            class="flex items-center gap-4 rounded-lg border border-rule bg-paper p-5"
                        >
                            <ShoppingBag
                                class="size-5 text-ink-faint"
                                aria-hidden="true"
                            />
                            <p class="text-sm text-ink-soft">
                                {{ t('shop.checkout.no_delivery') }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="mt-4 text-sm text-ink-mute transition hover:text-brand"
                            @click="goToStep(1)"
                        >
                            {{ t('shop.checkout.return_shipping') }}
                        </button>
                    </div>

                    <form
                        v-else
                        class="space-y-5"
                        @submit.prevent="submitShipping"
                    >
                        <h2 class="text-lg">
                            {{ t('shop.checkout.delivery_method') }}
                        </h2>
                        <p
                            v-if="shippingForm.errors.service_code"
                            class="text-xs text-destructive"
                        >
                            {{ shippingForm.errors.service_code }}
                        </p>

                        <RadioGroup
                            v-model="shippingForm.service_code"
                            class="gap-3"
                        >
                            <label
                                v-for="option in deliveryOptions"
                                :key="option.service_code"
                                :class="[
                                    'flex cursor-pointer items-center justify-between gap-4 rounded-lg border bg-paper p-5 transition',
                                    shippingForm.service_code ===
                                    String(option.service_code)
                                        ? 'border-brand ring-1 ring-brand'
                                        : 'border-rule hover:border-brand-line',
                                ]"
                            >
                                <div class="flex items-start gap-3">
                                    <RadioGroupItem
                                        :value="String(option.service_code)"
                                        class="mt-1"
                                    />
                                    <img
                                        v-if="option.carrier_logo"
                                        :src="option.carrier_logo"
                                        :alt="option.carrier_name ?? ''"
                                        class="mt-0.5 size-6 rounded-full object-cover"
                                    />
                                    <div class="flex flex-col">
                                        <span
                                            class="font-heading text-sm font-semibold text-ink"
                                        >
                                            {{ option.service_name }}
                                        </span>
                                        <span
                                            v-if="option.estimated_days"
                                            class="text-sm text-ink-mute"
                                        >
                                            {{
                                                t(
                                                    'shop.checkout.days_delivery',
                                                    {
                                                        days: option.estimated_days,
                                                    },
                                                )
                                            }}
                                        </span>
                                        <span
                                            v-else-if="option.description"
                                            class="text-sm text-ink-mute"
                                        >
                                            {{ option.description }}
                                        </span>
                                    </div>
                                </div>
                                <span
                                    :class="[
                                        'shrink-0 text-right font-heading text-sm',
                                        option.price_hidden
                                            ? 'font-semibold text-ink-mute'
                                            : 'font-bold text-ink',
                                    ]"
                                >
                                    {{ deliveryPrice(option) }}
                                </span>
                            </label>
                        </RadioGroup>

                        <div
                            v-if="chosenDelivery?.nova_poshta_type"
                            class="rounded-lg border border-rule bg-paper p-5"
                        >
                            <NovaPoshtaPicker
                                v-model="shippingForm.np"
                                :type="chosenDelivery.nova_poshta_type"
                                :errors="shippingErrors"
                            />
                        </div>

                        <div
                            v-else-if="chosenDelivery"
                            class="space-y-4 rounded-lg border border-rule bg-paper p-5"
                        >
                            <h3
                                class="font-heading text-sm font-semibold text-ink"
                            >
                                {{ t('shop.checkout.shipping_address') }}
                            </h3>

                            <div class="grid gap-2">
                                <Label for="street_address">
                                    {{ t('shop.checkout.address') }}
                                </Label>
                                <Input
                                    id="street_address"
                                    v-model="shippingForm.street_address"
                                    autocomplete="address-line1"
                                />
                                <p
                                    v-if="shippingForm.errors.street_address"
                                    class="text-xs text-destructive"
                                >
                                    {{ shippingForm.errors.street_address }}
                                </p>
                            </div>

                            <div class="grid gap-2">
                                <Label for="street_address_plus">
                                    {{ t('shop.checkout.address_line_2') }}
                                </Label>
                                <Input
                                    id="street_address_plus"
                                    v-model="shippingForm.street_address_plus"
                                    autocomplete="address-line2"
                                />
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="city">
                                        {{ t('shop.checkout.city') }}
                                    </Label>
                                    <Input
                                        id="city"
                                        v-model="shippingForm.city"
                                        autocomplete="address-level2"
                                    />
                                    <p
                                        v-if="shippingForm.errors.city"
                                        class="text-xs text-destructive"
                                    >
                                        {{ shippingForm.errors.city }}
                                    </p>
                                </div>
                                <div class="grid gap-2">
                                    <Label for="state">
                                        {{ t('shop.checkout.state') }}
                                    </Label>
                                    <Input
                                        id="state"
                                        v-model="shippingForm.state"
                                        autocomplete="address-level1"
                                    />
                                </div>
                            </div>
                        </div>

                        <Button
                            type="submit"
                            :disabled="
                                !shippingForm.service_code ||
                                shippingForm.processing
                            "
                        >
                            {{ t('shop.checkout.continue_payment') }}
                        </Button>
                    </form>
                </template>

                <template v-else>
                    <div class="space-y-5">
                        <div>
                            <h2 class="text-lg">
                                {{ t('shop.checkout.payment_method') }}
                            </h2>
                            <p class="mt-1 text-sm text-ink-mute">
                                {{ t('shop.checkout.secure_transactions') }}
                            </p>
                        </div>

                        <p
                            v-if="paymentForm.errors.payment_method_id"
                            class="text-xs text-destructive"
                        >
                            {{ paymentForm.errors.payment_method_id }}
                        </p>

                        <p
                            v-if="!paymentOptions.length"
                            class="text-sm text-ink-soft"
                        >
                            {{ t('shop.checkout.no_payment_methods') }}
                        </p>

                        <template v-else>
                            <div class="flex flex-col gap-1">
                                <label
                                    v-for="method in paymentOptions"
                                    :key="method.id"
                                    :class="[
                                        'flex cursor-pointer items-center justify-between gap-6 rounded-md px-3 py-3 transition',
                                        paymentForm.payment_method_id ===
                                        method.id
                                            ? 'bg-brand-soft'
                                            : 'hover:bg-muted',
                                    ]"
                                >
                                    <div class="flex items-center gap-3">
                                        <span
                                            :class="[
                                                'grid size-4 place-items-center rounded-full border-2 transition',
                                                paymentForm.payment_method_id ===
                                                method.id
                                                    ? 'border-brand'
                                                    : 'border-rule-strong',
                                            ]"
                                        >
                                            <span
                                                v-if="
                                                    paymentForm.payment_method_id ===
                                                    method.id
                                                "
                                                class="size-2 rounded-full bg-primary"
                                            />
                                        </span>
                                        <input
                                            v-model="
                                                paymentForm.payment_method_id
                                            "
                                            type="radio"
                                            :value="method.id"
                                            name="payment_method_id"
                                            class="sr-only"
                                        />
                                        <span
                                            class="font-heading text-sm font-semibold text-ink"
                                        >
                                            {{ method.title }}
                                        </span>
                                    </div>
                                    <img
                                        v-if="method.logo"
                                        :src="method.logo"
                                        :alt="method.title"
                                        class="h-5 w-auto object-contain"
                                    />
                                </label>
                            </div>

                            <div
                                v-show="isStripeSelected && stripeData"
                                class="space-y-4 pt-2"
                            >
                                <div class="flex items-center gap-3">
                                    <h3
                                        class="font-mono text-xs tracking-[0.08em] text-ink-mute uppercase"
                                    >
                                        {{ t('shop.checkout.card_details') }}
                                    </h3>
                                    <span class="h-px flex-1 bg-rule" />
                                </div>

                                <StripePaymentForm
                                    v-if="stripeMounted && stripeData"
                                    :key="stripeData.client_secret"
                                    :client-secret="stripeData.client_secret"
                                    :publishable-key="
                                        stripeData.publishable_key
                                    "
                                    :return-url="stripeData.return_url"
                                    :total="total"
                                />
                            </div>

                            <div
                                v-if="currentPaymentMethod && !isStripeSelected"
                                class="flex flex-col gap-3 border-t border-rule pt-5"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-4"
                                >
                                    <div class="flex flex-col">
                                        <span
                                            class="font-mono text-xs text-ink-mute"
                                        >
                                            {{ t('shop.checkout.total') }}
                                        </span>
                                        <span
                                            class="font-heading text-xl font-extrabold text-ink"
                                        >
                                            {{ formatMoney(total, currency) }}
                                        </span>
                                    </div>
                                    <Button
                                        type="button"
                                        size="lg"
                                        :disabled="paymentForm.processing"
                                        @click="placeOrder"
                                    >
                                        {{
                                            paymentForm.processing
                                                ? t('shop.checkout.processing')
                                                : t('shop.checkout.place_order')
                                        }}
                                    </Button>
                                </div>
                                <p
                                    class="inline-flex items-center gap-1.5 font-mono text-xs text-ink-mute"
                                >
                                    <Lock class="size-3" aria-hidden="true" />
                                    {{ t('shop.checkout.secure_encrypted') }}
                                </p>
                            </div>

                            <div
                                v-if="
                                    isStripeSelected &&
                                    !stripeData &&
                                    preparingStripe
                                "
                                class="flex items-center gap-2 pt-3 text-sm text-ink-mute"
                            >
                                <Spinner class="size-4" />
                                {{ t('shop.checkout.preparing_payment') }}
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div
                class="self-start lg:sticky"
                :style="{ top: 'calc(var(--header-h) + var(--nav-h) + 1rem)' }"
            >
                <div class="rounded-lg border border-rule bg-paper p-6">
                    <h2 class="text-lg">
                        {{ t('shop.checkout.order_summary') }}
                    </h2>

                    <ul
                        v-if="cart"
                        role="list"
                        class="mt-4 divide-y divide-rule"
                    >
                        <li
                            v-for="line in cart.lines"
                            :key="line.id"
                            class="flex gap-3 py-3"
                        >
                            <div
                                class="size-14 shrink-0 overflow-hidden rounded-sm bg-muted"
                            >
                                <img
                                    v-if="lineImage(line)"
                                    :src="lineImage(line) as string"
                                    :alt="lineName(line)"
                                    class="size-full object-cover"
                                />
                            </div>
                            <div class="flex flex-1 justify-between gap-3">
                                <div class="min-w-0">
                                    <p
                                        class="font-heading text-sm font-semibold text-ink"
                                    >
                                        {{ lineName(line) }}
                                    </p>
                                    <p class="font-mono text-xs text-ink-mute">
                                        {{
                                            t('shop.checkout.qty', {
                                                quantity: line.quantity,
                                            })
                                        }}
                                    </p>
                                </div>
                                <p
                                    class="font-heading text-sm font-bold text-ink"
                                >
                                    {{
                                        formatMoney(
                                            line.unit_price_amount *
                                                line.quantity,
                                            currency,
                                        )
                                    }}
                                </p>
                            </div>
                        </li>
                    </ul>

                    <dl
                        class="mt-4 space-y-3 border-t border-rule pt-4 text-sm text-ink-mute"
                    >
                        <div
                            class="flex items-center justify-between border-b border-rule pb-3"
                        >
                            <dt>{{ t('shop.checkout.delivery') }}</dt>
                            <dd class="font-heading font-semibold text-ink">
                                <template v-if="selectedDelivery">
                                    {{ deliveryPrice(selectedDelivery) }}
                                </template>
                                <template v-else>
                                    {{ t('shop.checkout.delivery_calculated') }}
                                </template>
                            </dd>
                        </div>

                        <div
                            v-if="cartContext && cartContext.discountTotal > 0"
                            class="flex items-center justify-between border-b border-rule pb-3"
                        >
                            <dt>{{ t('shop.checkout.discount') }}</dt>
                            <dd class="font-semibold text-emerald">
                                −{{
                                    formatMoney(
                                        cartContext.discountTotal,
                                        currency,
                                    )
                                }}
                            </dd>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <dt class="font-heading text-md font-bold text-ink">
                                {{ t('shop.checkout.total') }}
                            </dt>
                            <dd
                                class="font-heading text-xl font-extrabold text-ink"
                            >
                                {{ formatMoney(total, currency) }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </Container>
</template>
