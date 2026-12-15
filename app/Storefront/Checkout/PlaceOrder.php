<?php

declare(strict_types=1);

namespace App\Storefront\Checkout;

use App\CheckoutSession;
use App\Storefront\Cart\CartGateway;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Shopper\Cart\Actions\CreateOrderFromCartAction;
use Shopper\Cart\Exceptions\PriceChangedException;
use Shopper\Core\Models\Order;

final readonly class PlaceOrder
{
    public function __construct(
        private CartGateway $cart,
        private CreateOrderFromCartAction $createOrderFromCart,
    ) {}

    /**
     * @param  (Closure(): bool)|null  $honoursPayment
     */
    public function handle(?Closure $honoursPayment = null): Order
    {
        $checkout = session()->get(CheckoutSession::KEY);

        abort_unless(
            $checkout
            && data_get($checkout, 'shipping_option')
            && data_get($checkout, 'payment'),
            422,
            __('backend.order.session_incomplete'),
        );

        $cart = $this->cart->currentOrCreate();

        abort_if(
            $cart->customer_id !== null && $cart->customer_id !== Auth::id(),
            403,
        );

        if (Auth::check() && $cart->customer_id === null) {
            $cart->update(['customer_id' => Auth::id()]);
        }

        if (Auth::check() && blank($cart->email)) {
            $cart->update(['email' => Auth::user()?->email]);
        }

        if (! Auth::check()) {
            $guestEmail = data_get($checkout, 'email');

            abort_if(blank($guestEmail), 422, __('backend.order.session_incomplete'));

            $cart->update(['email' => $guestEmail]);
        }

        $paymentMethodId = data_get($checkout, 'payment.0.id');

        if (filled($paymentMethodId)) {
            $this->cart->setPaymentMethod($cart, (int) $paymentMethodId);
        }

        $lock = Cache::lock('checkout.create-order.'.$cart->id, 10);

        abort_unless($lock->get(), 409, __('backend.order.checkout_in_progress'));

        try {
            $order = DB::transaction(fn (): Order => $this->createOrderFromCart->execute(
                $cart,
                afterCreate: fn (Order $order) => $this->attachNovaPoshtaDelivery($order, $checkout),
                honoursPayment: $honoursPayment,
            ));

            CheckoutOrderAccess::remember($order);

            return $order;
        } catch (PriceChangedException $exception) {
            $this->cart->reprice($cart);

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  array<string, mixed>  $checkout
     */
    private function attachNovaPoshtaDelivery(Order $order, array $checkout): void
    {
        $delivery = data_get($checkout, 'nova_poshta');

        if (blank($delivery) || blank(data_get($checkout, 'shipping_option.0.nova_poshta_type'))) {
            return;
        }

        $order->mergeCasts(['metadata' => 'array']);

        $order->update([
            'metadata' => [
                ...($order->metadata ?? []),
                'nova_poshta' => $delivery,
            ],
        ]);
    }
}
