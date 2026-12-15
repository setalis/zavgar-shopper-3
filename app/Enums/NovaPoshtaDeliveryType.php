<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

enum NovaPoshtaDeliveryType: string implements HasLabel
{
    case Warehouse = 'warehouse';
    case Postomat = 'postomat';
    case Courier = 'courier';

    public function getLabel(): string|Htmlable|null
    {
        return match ($this) {
            self::Warehouse => __('backend.nova_poshta.types.warehouse'),
            self::Postomat => __('backend.nova_poshta.types.postomat'),
            self::Courier => __('backend.nova_poshta.types.courier'),
        };
    }

    public function usesWarehouse(): bool
    {
        return $this !== self::Courier;
    }
}
