<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Checkout\BuildShippingPackages;
use App\Actions\Checkout\FetchDeliveryRates;
use App\Actions\Checkout\FetchPaymentMethods;
use App\Actions\Checkout\ResolveZoneForCountry;
use App\Models\Channel;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Shopper\Cart\Actions\CreateOrderFromCartAction;
use Shopper\Cart\CartManager;
use Shopper\Cart\Discounts\DiscountValidator;
use Shopper\Cart\Exceptions\DiscountLimitReachedException;
use Shopper\Cart\Exceptions\InsufficientStockException;
use Shopper\Cart\Exceptions\InvalidDiscountException;
use Shopper\Cart\Exceptions\MissingPriceException;
use Shopper\Cart\Exceptions\PriceChangedException;
use Shopper\Cart\Exceptions\PromotionUnavailableException;
use Shopper\Cart\Exceptions\QuantityRuleViolationException;
use Shopper\Cart\Models\Cart;
use Shopper\Core\Enum\AddressType;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Exceptions\CampaignBudgetExceededException;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\Zone;

/**
 * @phpstan-type AddressData array{first_name: string, last_name: string, company_name?: ?string, street_address: string, street_address_plus?: ?string, postal_code?: ?string, city: string, state?: ?string, phone_number?: ?string, country_id: int|string}
 * @phpstan-type ItemData array{purchasable: string, quantity: int|string, unit_price?: float|int|string|null}
 * @phpstan-type OrderData array{email?: ?string, shipping_address: AddressData, billing_address?: ?AddressData, save_address?: bool, items: array<array-key, ItemData>, shipping_option?: ?string, payment_method_id?: int|string|null, coupon_code?: ?string, notes?: ?string}
 */
final readonly class CreateOrderForCustomer
{
    public function __construct(
        private CartManager $cartManager,
        private CreateOrderFromCartAction $createOrderFromCart,
        private DiscountValidator $discountValidator,
        private BuildShippingPackages $buildShippingPackages,
        private FetchDeliveryRates $fetchDeliveryRates,
        private FetchPaymentMethods $fetchPaymentMethods,
        private ResolveZoneForCountry $resolveZoneForCountry,
    ) {}

    /**
     * @param  OrderData  $data
     *
     * @throws ValidationException
     */
    public function handle(User $customer, array $data): Order
    {
        return $this->translateFailures(fn (): Order => DB::transaction(function () use ($customer, $data): Order {
            $order = $this->createOrderFromCart->execute($this->buildCart($customer, $data));

            if (filled($data['notes'] ?? null)) {
                $order->update(['notes' => $data['notes']]);
            }

            if ($data['save_address'] ?? false) {
                $customer->addresses()->create([
                    ...$this->addressAttributes($data['shipping_address']),
                    'type' => AddressType::Shipping,
                ]);
            }

            return $order;
        }));
    }

    /**
     * Build the cart in a rolled back transaction to quote the exact totals the order would get.
     *
     * @param  OrderData  $data
     * @return array{subtotal: int, discount: int, tax: int, shipping: int, total: int, currency: string}
     *
     * @throws ValidationException
     */
    public function preview(User $customer, array $data): array
    {
        DB::beginTransaction();

        try {
            return $this->translateFailures(function () use ($customer, $data): array {
                $cart = $this->buildCart($customer, $data);
                $context = $this->cartManager->calculate($cart);

                return [
                    'subtotal' => $context->subtotal,
                    'discount' => $context->discountTotal,
                    'tax' => $context->taxTotal,
                    'shipping' => $context->shippingTotal,
                    'total' => $context->total,
                    'currency' => $cart->currency_code,
                ];
            });
        } finally {
            DB::rollBack();
        }
    }

    /**
     * @param  AddressData  $shippingAddress
     * @return array<int, array<string, mixed>>
     */
    public function deliveryRates(array $shippingAddress, array $items): array
    {
        $packages = $this->buildShippingPackages->forItems(
            collect($items)
                ->filter(fn (array $item): bool => filled($item['purchasable'] ?? null))
                ->map(fn (array $item): array => [
                    'purchasable' => $this->resolvePurchasable((string) $item['purchasable']),
                    'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                ])
                ->values()
                ->all(),
        );

        return $this->fetchDeliveryRates->handle($this->withIntegerCountry($shippingAddress), $packages);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paymentMethods(int $countryId): array
    {
        return $this->fetchPaymentMethods->handle($countryId);
    }

    public function resolvePurchasable(string $key): ?Model
    {
        [$type, $id] = array_pad(explode(':', $key, 2), 2, null);

        return match ($type) {
            'product' => Product::query()->where('type', '!=', ProductType::Variant)->find($id),
            'variant' => ProductVariant::query()->find($id),
            default => null,
        };
    }

    /**
     * @param  OrderData  $data
     */
    private function buildCart(User $customer, array $data): Cart
    {
        $zone = $this->resolveZone((int) $data['shipping_address']['country_id']);

        $cart = Cart::create([
            'customer_id' => $customer->id,
            'email' => $data['email'] ?? $customer->email,
            'currency_code' => $zone->currency_code,
            'channel_id' => Channel::query()->scopes('default')->value('id'),
            'zone_id' => $zone->id,
        ]);

        foreach ($data['items'] as $index => $item) {
            $purchasable = $this->resolvePurchasable($item['purchasable'])
                ?? throw ValidationException::withMessages([
                    "items.{$index}.purchasable" => __('backend.order.create.product_unavailable'),
                ]);

            $line = $this->cartManager->add($cart, $purchasable, (int) $item['quantity']);

            if (filled($item['unit_price'] ?? null)) {
                $decimals = currency_decimals($cart->currency_code);

                $this->cartManager->setLinePrice(
                    $cart,
                    $line->id,
                    (int) round(round((float) $item['unit_price'], $decimals) * (10 ** $decimals)),
                );
            }
        }

        $billingAddress = $data['billing_address'] ?? null;

        $this->cartManager->addAddress($cart, AddressType::Shipping, $this->cartAddressAttributes($data['shipping_address']));
        $this->cartManager->addAddress($cart, AddressType::Billing, $this->cartAddressAttributes($billingAddress ?: $data['shipping_address']));

        if (filled($data['shipping_option'] ?? null)) {
            $this->applyShipping($cart, $data['shipping_address'], (string) $data['shipping_option']);
        }

        if (filled($data['payment_method_id'] ?? null)) {
            $this->applyPaymentMethod($cart, (int) $data['shipping_address']['country_id'], (int) $data['payment_method_id']);
        }

        if (filled($data['coupon_code'] ?? null)) {
            $this->applyCoupon($cart, mb_trim((string) $data['coupon_code']));
        }

        return $cart;
    }

    private function resolveZone(int $countryId): Zone
    {
        return $this->resolveZoneForCountry->handle($countryId)
            ?? throw ValidationException::withMessages([
                'shipping_address.country_id' => __('backend.order.create.country_not_served'),
            ]);
    }

    /**
     * @param  AddressData  $shippingAddress
     */
    private function applyShipping(Cart $cart, array $shippingAddress, string $serviceCode): void
    {
        $selected = collect($this->fetchDeliveryRates->handle($this->withIntegerCountry($shippingAddress), $this->buildShippingPackages->handle($cart)))
            ->first(fn (array $option): bool => (string) $option['service_code'] === $serviceCode)
            ?? throw ValidationException::withMessages([
                'shipping_option' => __('backend.checkout.option_unavailable'),
            ]);

        $this->cartManager->setShippingMethod(
            $cart,
            $selected['carrier_code'].':'.$selected['service_code'],
            (int) $selected['amount'],
            $selected['service_name'],
        );
    }

    private function applyPaymentMethod(Cart $cart, int $countryId, int $paymentMethodId): void
    {
        $available = collect($this->fetchPaymentMethods->handle($countryId))
            ->contains(fn (array $method): bool => $method['id'] === $paymentMethodId);

        if (! $available) {
            throw ValidationException::withMessages([
                'payment_method_id' => __('backend.order.create.payment_unavailable'),
            ]);
        }

        $this->cartManager->setPaymentMethod($cart, $paymentMethodId);
    }

    private function applyCoupon(Cart $cart, string $code): void
    {
        $this->cartManager->applyCoupon($cart, $code);

        $result = $this->discountValidator->validate(
            Discount::query()->where('code', $code)->firstOrFail(),
            $this->cartManager->calculate($cart),
        );

        if (! $result->valid) {
            throw ValidationException::withMessages([
                'coupon_code' => $result->failureReason ?? __('shopper-cart::exceptions.discount_not_found'),
            ]);
        }
    }

    /**
     * @param  AddressData  $address
     * @return AddressData
     */
    private function withIntegerCountry(array $address): array
    {
        return [...$address, 'country_id' => filled($address['country_id'] ?? null) ? (int) $address['country_id'] : null];
    }

    /**
     * @param  AddressData  $address
     * @return array<string, mixed>
     */
    private function cartAddressAttributes(array $address): array
    {
        return [
            'first_name' => $address['first_name'],
            'last_name' => $address['last_name'],
            'company' => $address['company_name'] ?? null,
            'address_1' => $address['street_address'],
            'address_2' => $address['street_address_plus'] ?? null,
            'postal_code' => $address['postal_code'] ?? '',
            'city' => $address['city'],
            'state' => $address['state'] ?? null,
            'phone' => $address['phone_number'] ?? null,
            'country_id' => (int) $address['country_id'],
        ];
    }

    /**
     * @param  AddressData  $address
     * @return array<string, mixed>
     */
    private function addressAttributes(array $address): array
    {
        return [
            'first_name' => $address['first_name'],
            'last_name' => $address['last_name'],
            'company_name' => $address['company_name'] ?? null,
            'street_address' => $address['street_address'],
            'street_address_plus' => $address['street_address_plus'] ?? null,
            'postal_code' => $address['postal_code'] ?? '',
            'city' => $address['city'],
            'state' => $address['state'] ?? null,
            'phone_number' => $address['phone_number'] ?? null,
            'country_id' => (int) $address['country_id'],
        ];
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     *
     * @throws ValidationException
     */
    private function translateFailures(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (InvalidDiscountException|PromotionUnavailableException|DiscountLimitReachedException|CampaignBudgetExceededException $exception) {
            throw ValidationException::withMessages(['coupon_code' => $exception->getMessage()]);
        } catch (InsufficientStockException|MissingPriceException|QuantityRuleViolationException|PriceChangedException $exception) {
            throw ValidationException::withMessages(['items' => $exception->getMessage()]);
        }
    }
}
