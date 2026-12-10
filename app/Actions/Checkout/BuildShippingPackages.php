<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use Illuminate\Database\Eloquent\Model;
use Shopper\Cart\Models\Cart;
use Shopper\Cart\Models\CartLine;
use Shopper\Shipping\DataTransferObjects\Package;

final class BuildShippingPackages
{
    /**
     * @return array<int, Package>
     */
    public function handle(?Cart $cart = null): array
    {
        $cart ??= cartSession();
        $cart->load('lines.purchasable');

        return $this->forItems(
            $cart->lines
                ->map(fn (CartLine $line): array => ['purchasable' => $line->purchasable, 'quantity' => $line->quantity])
                ->all(),
        );
    }

    /**
     * @param  array<int, array{purchasable: ?Model, quantity: int}>  $items
     * @return array<int, Package>
     */
    public function forItems(array $items): array
    {
        $packages = [];

        foreach ($items as $item) {
            $model = $item['purchasable'];

            if (! $model) {
                continue;
            }

            for ($i = 0; $i < $item['quantity']; $i++) {
                $packages[] = new Package(
                    length: (float) ($model->depth_value ?? 10.0),
                    width: (float) ($model->width_value ?? 10.0),
                    height: (float) ($model->height_value ?? 10.0),
                    weight: (float) ($model->weight_value ?? 1.0),
                );
            }
        }

        return $packages ?: [new Package(length: 10.0, width: 10.0, height: 10.0, weight: 1.0)];
    }
}
