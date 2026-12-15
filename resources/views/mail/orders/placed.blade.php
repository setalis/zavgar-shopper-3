<x-mail::message>
# {{ __('backend.order.mail.heading', ['number' => $order->number]) }}

{{ __('backend.order.mail.intro') }}

<x-mail::table>
| {{ __('backend.order.mail.product') }} | {{ __('backend.order.mail.quantity') }} | {{ __('backend.order.mail.total') }} |
| :--- | :---: | ---: |
@foreach ($items as $item)
| {{ $item->name }} | {{ $item->quantity }} | {{ shopper_money_format($item->total, $order->currency_code) }} |
@endforeach
</x-mail::table>

@if ($order->shipping_amount)
**{{ __('backend.order.mail.shipping') }}:** {{ shopper_money_format((int) $order->shipping_amount, $order->currency_code) }}

@elseif ($novaPoshta)
**{{ __('backend.order.mail.shipping') }}:** {{ __('backend.nova_poshta.carrier_tariff') }}

@endif
**{{ __('backend.order.mail.grand_total') }}:** {{ shopper_money_format((int) $order->price_amount, $order->currency_code) }}

@if ($shippingAddress)
**{{ __('backend.order.mail.shipping_address') }}:**
{{ $shippingAddress->first_name }} {{ $shippingAddress->last_name }},
{{ $shippingAddress->street_address }} {{ $shippingAddress->street_address_plus }},
{{ $shippingAddress->postal_code }} {{ $shippingAddress->city }}, {{ $shippingAddress->country_name }}
@endif

@if ($novaPoshta)
**{{ $novaPoshta->type->getLabel() }}:**
{{ $novaPoshta->city() }}, {{ $novaPoshta->destination() }}
@endif

{{ config('app.name') }}
</x-mail::message>
