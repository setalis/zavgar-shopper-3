<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shop;

use App\Actions\Checkout\BuildShippingPackages;
use App\Actions\Checkout\FetchDeliveryRates;
use App\Actions\Checkout\FetchPaymentMethods;
use App\Actions\Checkout\SaveNovaPoshtaDelivery;
use App\Actions\CreateOrder;
use App\Actions\LocalizeCatalog;
use App\Actions\ZoneSessionManager;
use App\CheckoutSession;
use App\Concerns\PasswordValidationRules;
use App\Enums\NovaPoshtaDeliveryType;
use App\Http\Controllers\Controller;
use App\Storefront\Cart\CartGateway;
use App\Storefront\Checkout\ResolveCheckoutCustomer;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Shopper\Cart\Exceptions\InsufficientStockException;
use Shopper\Cart\Exceptions\PaymentSessionCollectedException;
use Shopper\Cart\Exceptions\PriceChangedException;
use Shopper\Cart\Exceptions\QuantityRuleViolationException;
use Shopper\Cart\Models\Cart;
use Shopper\Core\Enum\AddressType;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Exceptions\PaymentProviderUnavailableException;
use Shopper\Core\Models\Order;
use Shopper\Payment\Enum\TransactionStatus;
use Shopper\Payment\Enum\TransactionType;
use Shopper\Payment\Facades\Payment;
use Shopper\Payment\Models\PaymentTransaction;
use Shopper\Payment\Services\PaymentProcessingService;
use Stripe\StripeClient;
use Throwable;

final class CheckoutController extends Controller
{
    use PasswordValidationRules;

    public function __construct(
        private CartGateway $cart,
    ) {}

    public function index(Request $request, LocalizeCatalog $localizeCatalog): RedirectResponse|Response
    {
        $cart = $this->cart->current();

        if (! $cart || $cart->lines->isEmpty()) {
            return redirect()->route('shop.cart');
        }

        $context = $this->cart->totals($cart);
        $cart->load(['lines.purchasable.media']);
        $localizeCatalog->cart($cart);

        $checkoutCartId = session()->get('checkout_cart_id');

        if ($checkoutCartId !== null && $checkoutCartId !== $cart->id) {
            session()->forget([CheckoutSession::KEY, 'stripe_payment', 'stripe_intent_id', 'checkout_cart_id']);
        }

        session()->put('checkout_cart_id', $cart->id);

        $checkout = session()->get(CheckoutSession::KEY, []);
        $shippingAddress = data_get($checkout, 'shipping_address');
        $shippingOption = data_get($checkout, 'shipping_option.0');
        $payment = data_get($checkout, 'payment.0');

        $deliveryOptions = [];

        if ($shippingAddress) {
            $packages = resolve(BuildShippingPackages::class)->handle();
            $deliveryOptions = resolve(FetchDeliveryRates::class)->handle($shippingAddress, $packages);
        }

        $paymentOptions = [];

        if ($countryId = data_get($shippingAddress, 'country_id')) {
            $paymentOptions = resolve(FetchPaymentMethods::class)->handle($countryId);
        }

        $maxStep = match (true) {
            (bool) $shippingOption => 3,
            (bool) $shippingAddress => 2,
            default => 1,
        };

        $requestedStep = (int) $request->integer('step', $maxStep);
        $step = min(max($requestedStep, 1), $maxStep);

        $stripeData = session()->get('stripe_payment');

        return Inertia::render('shop/checkout', [
            'cart' => $cart,
            'cartContext' => $context,
            'savedAddresses' => Auth::user()?->addresses()->with('country')->get() ?? [],
            'isGuest' => ! Auth::check(),
            'checkoutEmail' => Auth::user()?->email ?? data_get($checkout, 'email'),
            'checkoutEmailExists' => (bool) session('checkout_email_exists', false),
            'shippingAddress' => $shippingAddress,
            'deliveryOptions' => $deliveryOptions,
            'selectedDeliveryOption' => $shippingOption['id'] ?? null,
            'novaPoshta' => data_get($checkout, 'nova_poshta'),
            'paymentOptions' => $paymentOptions,
            'selectedPaymentMethod' => $payment['id'] ?? null,
            'step' => $step,
            'stripeData' => $stripeData ? [
                'client_secret' => $stripeData['client_secret'],
                'publishable_key' => $stripeData['publishable_key'],
                'return_url' => route('shop.checkout.stripe-return'),
            ] : null,
        ]);
    }

    public function saveShippingAddress(Request $request, ResolveCheckoutCustomer $resolveCustomer): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:20'],
            ...$this->addressRules(required: false),
            ...$this->guestRules(),
        ]);

        if (! Auth::check()) {
            $wantsAccount = (bool) ($data['create_account'] ?? false);
            $continuesAsGuest = (bool) ($data['continue_as_guest'] ?? false);

            if (($wantsAccount || ! $continuesAsGuest) && $resolveCustomer->emailBelongsToExistingUser($data['email'])) {
                redirect()->setIntendedUrl(route('shop.checkout.index'));

                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->with('checkout_email_exists', true);
            }
        }

        $resolveCustomer->handle($data);

        $data = Arr::only($data, [
            'first_name', 'last_name', 'street_address', 'street_address_plus',
            'city', 'state', 'phone_number',
        ]);

        $data['country_id'] = ZoneSessionManager::getSession()?->countryId;

        session()->put(CheckoutSession::SHIPPING_ADDRESS, $data);
        session()->forget(CheckoutSession::SHIPPING_OPTION);

        return redirect()->route('shop.checkout.index');
    }

    public function saveShippingOption(Request $request, SaveNovaPoshtaDelivery $saveNovaPoshtaDelivery): RedirectResponse
    {
        $data = $request->validate([
            'service_code' => ['required'],
        ]);

        $shippingAddress = session()->get(CheckoutSession::SHIPPING_ADDRESS);

        if (! $shippingAddress) {
            return redirect()->route('shop.checkout.index');
        }

        $packages = resolve(BuildShippingPackages::class)->handle();
        $deliveryOptions = resolve(FetchDeliveryRates::class)->handle($shippingAddress, $packages);

        $selected = collect($deliveryOptions)
            ->first(fn (array $option): bool => (string) $option['service_code'] === (string) $data['service_code']);

        if (! $selected) {
            return back()->withErrors(['service_code' => __('backend.checkout.option_unavailable')]);
        }

        $novaPoshtaType = NovaPoshtaDeliveryType::tryFrom((string) $selected['nova_poshta_type']);

        if ($novaPoshtaType) {
            $address = $saveNovaPoshtaDelivery->handle($request->all(), $novaPoshtaType);
        } else {
            $request->mergeIfMissing(Arr::only($shippingAddress, array_keys($this->addressRules())));
            $address = $request->validate($this->addressRules());
            $saveNovaPoshtaDelivery->forget();
        }

        $shippingAddress = [...$shippingAddress, ...$address];

        session()->put(CheckoutSession::SHIPPING_ADDRESS, $shippingAddress);
        session()->forget(CheckoutSession::SHIPPING_OPTION);
        session()->push(CheckoutSession::SHIPPING_OPTION, [
            'id' => $selected['service_code'],
            'name' => $selected['service_name'],
            'price' => (int) $selected['amount'],
            'service_code' => $selected['service_code'],
            'carrier_code' => $selected['carrier_code'],
            'currency' => $selected['currency'],
            'estimated_days' => $selected['estimated_days'],
            'nova_poshta_type' => $novaPoshtaType?->value,
        ]);

        if ($cart = $this->cart->current()) {
            $error = $this->mutateCheckoutCart(function () use ($cart, $shippingAddress, $selected): void {
                $this->cart->addAddress($cart, AddressType::Shipping, [
                    'first_name' => $shippingAddress['first_name'],
                    'last_name' => $shippingAddress['last_name'],
                    'address_1' => $shippingAddress['street_address'],
                    'address_2' => $shippingAddress['street_address_plus'] ?? null,
                    'postal_code' => '',
                    'city' => $shippingAddress['city'],
                    'state' => $shippingAddress['state'] ?? null,
                    'phone' => $shippingAddress['phone_number'] ?? null,
                    'country_id' => $shippingAddress['country_id'] ?? null,
                ]);

                $this->cart->setShippingMethod(
                    $cart,
                    $selected['carrier_code'].':'.$selected['service_code'],
                    (int) $selected['amount'],
                    $selected['service_name'],
                );
            });

            if ($error) {
                return $error;
            }

            $this->forgetReleasedPaymentClientSession($cart);
        }

        return redirect()->route('shop.checkout.index');
    }

    /**
     * Save payment method selection. If Stripe driver, create PaymentIntent (no order created yet).
     * Order is created only after Stripe confirmPayment succeeds (stripeReturn) or COD placeOrder.
     */
    public function preparePayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_method_id' => ['required', 'integer'],
        ]);

        [$selectedMethod, $error] = $this->resolveSelectedMethod($data['payment_method_id']);

        if ($error) {
            return $error;
        }

        session()->forget(CheckoutSession::PAYMENT);
        session()->push(CheckoutSession::PAYMENT, $selectedMethod);

        $cart = $this->cart->current();

        if ($cart) {
            $error = $this->mutateCheckoutCart(fn () => $this->cart->setPaymentMethod($cart, (int) $selectedMethod['id']));

            if ($error) {
                return $error;
            }
        }

        if (($selectedMethod['driver'] ?? null) !== 'stripe') {
            if ($cart) {
                $error = $this->mutateCheckoutCart(fn () => $this->cart->releasePaymentSession($cart));

                if ($error) {
                    return $error;
                }
            }

            session()->forget(['stripe_payment', 'stripe_intent_id']);

            return redirect()->route('shop.checkout.index', ['step' => 3]);
        }

        if (! $cart || $cart->lines->isEmpty()) {
            return redirect()->route('shop.cart');
        }

        $error = $this->mutateCheckoutCart(fn () => $this->cart->releasePaymentSession($cart));

        if ($error) {
            return $error;
        }

        $context = $this->cart->totals($cart);
        $amount = $context->total;

        try {
            $result = Payment::driver('stripe')->initiatePayment(
                amount: $amount,
                currency: $cart->currency_code,
                context: [
                    'metadata' => [
                        'cart_id' => $cart->id,
                        'customer_id' => Auth::id() ?? 0,
                    ],
                ],
            );
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['payment' => __('backend.checkout.payment_prepare_failed')]);
        }

        if (! $result->success || ! $result->clientSecret) {
            return back()->withErrors(['payment' => $result->message ?? __('backend.checkout.payment_preparation_failed')]);
        }

        $intentId = explode('_secret_', $result->clientSecret)[0] ?? null;

        session()->put('stripe_payment', [
            'client_secret' => $result->clientSecret,
            'publishable_key' => $result->data['publishable_key']
                ?? config('shopper.stripe.publishable_key'),
        ]);
        session()->put('stripe_intent_id', $intentId);

        $this->cart->setPaymentSession($cart, [
            'driver' => 'stripe',
            'reference' => $intentId,
            'client_secret' => $result->clientSecret,
            'amount' => $amount,
            'tax_inclusive' => $context->taxInclusive,
        ]);

        return redirect()->route('shop.checkout.index', ['step' => 3]);
    }

    /**
     * COD path: places the order immediately. Stripe path uses stripeReturn instead.
     */
    public function placeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_method_id' => ['required', 'integer'],
        ]);

        [$selectedMethod, $error] = $this->resolveSelectedMethod($data['payment_method_id']);

        if ($error) {
            return $error;
        }

        if (($selectedMethod['driver'] ?? null) === 'stripe') {
            return back()->withErrors(['payment' => __('backend.checkout.use_stripe_form')]);
        }

        session()->forget(CheckoutSession::PAYMENT);
        session()->push(CheckoutSession::PAYMENT, $selectedMethod);

        try {
            $order = resolve(CreateOrder::class)->handle();
            $result = resolve(PaymentProcessingService::class)->initiate($order);

            session()->forget(CheckoutSession::KEY);

            if (! $result->success) {
                return redirect()
                    ->route('shop.checkout.success', ['order' => $order->id])
                    ->with('error', $result->message ?? __('backend.checkout.payment_initiation_failed'));
            }

            if ($result->redirectUrl) {
                return redirect()->away($result->redirectUrl);
            }

            return redirect()->route('shop.checkout.success', ['order' => $order->id]);
        } catch (PriceChangedException) {
            return redirect()->route('shop.cart')
                ->withErrors(['cart' => __('shopper-cart::exceptions.price_changed')]);
        } catch (LockTimeoutException) {
            return back()->withErrors(['order' => __('backend.order.checkout_in_progress')]);
        } catch (InsufficientStockException|PaymentProviderUnavailableException|PaymentSessionCollectedException|QuantityRuleViolationException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['order' => __('backend.checkout.order_error')]);
        }
    }

    /**
     * Stripe redirects here after confirmPayment. Verify intent succeeded, then create order.
     */
    public function stripeReturn(Request $request): RedirectResponse
    {
        $intentId = (string) $request->query('payment_intent', '');
        $redirectStatus = (string) $request->query('redirect_status', '');
        $sessionIntentId = session()->get('stripe_intent_id');

        if ($intentId === '' || $intentId !== $sessionIntentId) {
            return redirect()->route('shop.checkout.index')
                ->withErrors(['payment' => __('backend.checkout.invalid_session')]);
        }

        $lock = Cache::lock('stripe.return.'.$intentId, 15);

        try {
            $lock->block(10);
        } catch (LockTimeoutException) {
            return redirect()->route('shop.checkout.index')
                ->withErrors(['payment' => __('backend.checkout.payment_processing')]);
        }

        try {
            return $this->finalizeStripeReturn($intentId, $redirectStatus);
        } finally {
            $lock->release();
        }
    }

    private function finalizeStripeReturn(string $intentId, string $redirectStatus): RedirectResponse
    {
        $existingTransaction = PaymentTransaction::query()
            ->where('reference', $intentId)
            ->first();

        if ($existingTransaction) {
            session()->forget(['stripe_payment', 'stripe_intent_id', CheckoutSession::KEY, 'checkout_cart_id']);

            return redirect()->route('shop.checkout.success', ['order' => $existingTransaction->order_id]);
        }

        $intentStatus = $this->fetchStripeIntent($intentId);

        if (! in_array($intentStatus, ['succeeded', 'requires_capture', 'processing'], true)) {
            session()->forget(['stripe_payment', 'stripe_intent_id']);

            return redirect()->route('shop.checkout.index', ['step' => 3])
                ->withErrors(['payment' => __('backend.checkout.payment_not_completed').' ('.($redirectStatus ?: 'unknown').')']);
        }

        try {
            $order = DB::transaction(function () use ($intentId, $intentStatus): Order {
                $order = resolve(CreateOrder::class)->handle(fn (): bool => true);
                $this->attachStripeIntentToOrder($order, $intentId, $intentStatus);

                return $order;
            });
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('shop.cart')->withErrors(['order' => __('backend.checkout.order_creation_failed')]);
        }

        session()->forget(['stripe_payment', 'stripe_intent_id', CheckoutSession::KEY, 'checkout_cart_id']);
        $this->cart->forget();

        return redirect()->route('shop.checkout.success', ['order' => $order->id]);
    }

    /**
     * @param  callable(): mixed  $mutation
     */
    private function mutateCheckoutCart(callable $mutation): ?RedirectResponse
    {
        try {
            $mutation();
        } catch (LockTimeoutException) {
            return back()->withErrors(['order' => __('backend.order.checkout_in_progress')]);
        } catch (PaymentProviderUnavailableException|PaymentSessionCollectedException $exception) {
            return back()->withErrors(['order' => $exception->getMessage()]);
        }

        return null;
    }

    private function forgetReleasedPaymentClientSession(Cart $cart): void
    {
        if ($cart->payment_session === null) {
            session()->forget(['stripe_payment', 'stripe_intent_id']);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function addressRules(bool $required = true): array
    {
        return [
            'street_address' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'street_address_plus' => ['nullable', 'string', 'max:255'],
            'city' => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function guestRules(): array
    {
        if (Auth::check()) {
            return [];
        }

        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'create_account' => ['nullable', 'boolean'],
            'continue_as_guest' => ['nullable', 'boolean'],
            'password' => ['exclude_unless:create_account,true', ...$this->passwordRules()],
            'password_confirmation' => ['exclude_unless:create_account,true', 'string'],
        ];
    }

    /**
     * @return array{0: array<string, mixed>|null, 1: RedirectResponse|null}
     */
    private function resolveSelectedMethod(int $paymentMethodId): array
    {
        $shippingAddress = session()->get(CheckoutSession::SHIPPING_ADDRESS);
        $countryId = data_get($shippingAddress, 'country_id');

        if (! $countryId) {
            return [null, redirect()->route('shop.checkout.index')];
        }

        $paymentOptions = resolve(FetchPaymentMethods::class)->handle($countryId);
        $selected = collect($paymentOptions)
            ->first(fn (array $method): bool => $method['id'] === $paymentMethodId);

        if (! $selected) {
            return [null, back()->withErrors(['payment_method_id' => __('backend.checkout.payment_method_unavailable')])];
        }

        return [$selected, null];
    }

    private function attachStripeIntentToOrder(Order $order, string $intentId, ?string $status): void
    {
        $secret = (string) config('shopper.stripe.secret_key');

        if ($secret !== '') {
            try {
                (new StripeClient($secret))->paymentIntents->update($intentId, [
                    'metadata' => ['order_id' => $order->id, 'order_number' => $order->number],
                ]);
            } catch (Throwable) {
                // Non-blocking
            }
        }

        $paymentStatus = match ($status) {
            'succeeded' => PaymentStatus::Paid,
            'requires_capture' => PaymentStatus::Authorized,
            default => PaymentStatus::Pending,
        };

        $order->update(['payment_status' => $paymentStatus]);

        $transactionStatus = match ($status) {
            'succeeded' => TransactionStatus::Success,
            default => TransactionStatus::Pending,
        };

        $transactionType = match ($status) {
            'succeeded' => TransactionType::Capture,
            'requires_capture' => TransactionType::Authorize,
            default => TransactionType::Initiate,
        };

        PaymentTransaction::query()->updateOrCreate(
            [
                'order_id' => $order->id,
                'reference' => $intentId,
            ],
            [
                'payment_method_id' => $order->payment_method_id,
                'driver' => 'stripe',
                'type' => $transactionType,
                'amount' => $order->price_amount,
                'currency_code' => $order->currency_code,
                'status' => $transactionStatus,
                'metadata' => ['stripe_status' => $status],
            ],
        );
    }

    private function fetchStripeIntent(string $intentId): ?string
    {
        $secret = (string) config('shopper.stripe.secret_key');

        if ($secret === '') {
            return null;
        }

        try {
            return (new StripeClient($secret))
                ->paymentIntents
                ->retrieve($intentId)
                ->status;
        } catch (Throwable) {
            return null;
        }
    }
}
