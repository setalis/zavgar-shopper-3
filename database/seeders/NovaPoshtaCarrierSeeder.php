<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NovaPoshtaDeliveryType;
use Illuminate\Database\Seeder;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Zone;

final class NovaPoshtaCarrierSeeder extends Seeder
{
    public const string CARRIER_SLUG = 'nova-poshta';

    public function run(): void
    {
        $carrier = Carrier::query()->updateOrCreate(
            ['slug' => self::CARRIER_SLUG],
            [
                'name' => __('backend.nova_poshta.carrier', locale: 'uk'),
                'link_url' => 'https://novaposhta.ua',
                'is_enabled' => true,
                'driver' => null,
            ],
        );

        Zone::query()
            ->whereHas('countries', fn ($query) => $query->where('cca2', 'UA'))
            ->get()
            ->each(function (Zone $zone) use ($carrier): void {
                $zone->carriers()->syncWithoutDetaching([$carrier->id]);

                foreach (NovaPoshtaDeliveryType::cases() as $type) {
                    CarrierOption::query()->updateOrCreate(
                        [
                            'carrier_id' => $carrier->id,
                            'zone_id' => $zone->id,
                            'name' => __('backend.nova_poshta.types.'.$type->value, locale: 'uk'),
                        ],
                        [
                            'price' => 0,
                            'is_enabled' => true,
                            'metadata' => ['nova_poshta_type' => $type->value],
                        ],
                    );
                }
            });
    }
}
