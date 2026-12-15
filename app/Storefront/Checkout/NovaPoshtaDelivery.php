<?php

declare(strict_types=1);

namespace App\Storefront\Checkout;

use App\Enums\NovaPoshtaDeliveryType;
use Shopper\Core\Models\Order;

final readonly class NovaPoshtaDelivery
{
    /**
     * @param  array<string, string>  $details
     */
    public function __construct(
        public NovaPoshtaDeliveryType $type,
        public array $details,
    ) {}

    /**
     * The core Order model does not cast metadata, so the raw JSON is decoded here.
     */
    public static function fromOrder(Order $order): ?self
    {
        $metadata = $order->getAttributes()['metadata'] ?? null;
        $metadata = is_string($metadata) ? json_decode($metadata, true) : $metadata;
        $details = is_array($metadata) ? ($metadata['nova_poshta'] ?? null) : null;

        if (! is_array($details)) {
            return null;
        }

        $type = NovaPoshtaDeliveryType::tryFrom((string) ($details['type'] ?? ''));

        return $type ? new self($type, $details) : null;
    }

    public function city(): string
    {
        return $this->details['city_name'] ?? '';
    }

    public function destination(): string
    {
        if ($this->type->usesWarehouse()) {
            return $this->details['warehouse_name'] ?? '';
        }

        return collect([
            $this->details['street_name'] ?? null,
            filled($this->details['house'] ?? null) ? __('backend.nova_poshta.house', ['house' => $this->details['house']]) : null,
            filled($this->details['flat'] ?? null) ? __('backend.nova_poshta.flat', ['flat' => $this->details['flat']]) : null,
        ])->filter()->implode(', ');
    }
}
