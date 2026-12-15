<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\CheckoutSession;
use App\Enums\NovaPoshtaDeliveryType;

final class SaveNovaPoshtaDelivery
{
    /**
     * Validates the Nova Poshta selection, keeps it in the checkout session and
     * returns the address lines the cart and order address are built from.
     *
     * @param  array<string, mixed>  $input
     * @return array{street_address: string, street_address_plus: ?string, city: string, state: null}
     */
    public function handle(array $input, NovaPoshtaDeliveryType $type): array
    {
        $delivery = validator($input, $this->rules($type), [], $this->attributes())->validate()['np'];

        session()->put(CheckoutSession::NOVA_POSHTA, array_filter([
            'type' => $type->value,
            ...$delivery,
        ], filled(...)));

        return [
            'street_address' => $type->usesWarehouse()
                ? $delivery['warehouse_name']
                : $delivery['street_name'].', '.__('backend.nova_poshta.house', ['house' => $delivery['house']]),
            'street_address_plus' => filled($delivery['flat'] ?? null)
                ? __('backend.nova_poshta.flat', ['flat' => $delivery['flat']])
                : null,
            'city' => $delivery['city_name'],
            'state' => null,
        ];
    }

    public function forget(): void
    {
        session()->forget(CheckoutSession::NOVA_POSHTA);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(NovaPoshtaDeliveryType $type): array
    {
        $rules = [
            'np' => ['required', 'array'],
            'np.city_name' => ['required', 'string', 'max:255'],
        ];

        if ($type->usesWarehouse()) {
            return [
                ...$rules,
                'np.warehouse_name' => ['required', 'string', 'max:255'],
            ];
        }

        return [
            ...$rules,
            'np.street_name' => ['required', 'string', 'max:255'],
            'np.house' => ['required', 'string', 'max:20'],
            'np.flat' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'np.city_name' => __('backend.nova_poshta.fields.city'),
            'np.warehouse_name' => __('backend.nova_poshta.fields.warehouse'),
            'np.street_name' => __('backend.nova_poshta.fields.street'),
            'np.house' => __('backend.nova_poshta.fields.house'),
            'np.flat' => __('backend.nova_poshta.fields.flat'),
        ];
    }
}
