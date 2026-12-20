<?php

declare(strict_types=1);

use App\Actions\GetCountriesByZone;
use App\Actions\ZoneSessionManager;
use App\Models\Product;
use App\Storefront\Cart\CartGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Shopper\Core\Models\Country;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Price;
use Shopper\Core\Models\Setting;
use Shopper\Core\Models\Zone;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $currency = Currency::query()->create([
        'name' => 'US Dollar',
        'code' => 'USD',
        'symbol' => '$',
        'format' => '$1,234.56',
    ]);

    Setting::query()->create([
        'key' => 'default_currency_id',
        'display_name' => 'Currency',
        'value' => $currency->id,
        'locked' => true,
    ]);

    Cache::forget(Setting::cacheKey('default_currency_id'));
    Cache::forget(Setting::cacheKey('default_currency'));

    $this->currency = $currency;
});

function pricedStandardProduct(Currency $currency, string $name = 'Studio Camera', string $slug = 'studio-camera'): Product
{
    $product = Product::factory()->standard()->create([
        'name' => $name,
        'slug' => $slug,
        'allow_backorder' => true,
    ]);

    Price::query()->create([
        'priceable_type' => 'product',
        'priceable_id' => $product->id,
        'amount' => 19900,
        'compare_amount' => null,
        'cost_amount' => null,
        'currency_id' => $currency->id,
    ]);

    return $product;
}

test('guests can add a priced product to the cart', function (): void {
    $product = pricedStandardProduct($this->currency);

    $this->from(route('shop.product', $product))
        ->post(route('shop.cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])
        ->assertRedirect(route('shop.product', $product))
        ->assertSessionHasNoErrors();

    $this->get(route('shop.cart'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('shop/cart')
            ->has('cart.lines', 1)
            ->where('cart.lines.0.purchasable.id', $product->id)
            ->where('cart.lines.0.quantity', 1)
            ->where('shop.cart_count', 1)
        );
});

test('cart quantity can be updated and the line can be removed', function (): void {
    $product = pricedStandardProduct($this->currency);

    $this->post(route('shop.cart.add'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect();

    $lineId = resolve(CartGateway::class)->current()?->lines->first()?->id;

    expect($lineId)->toBeInt();

    $this->patch(route('shop.cart.update', $lineId), [
        'quantity' => 3,
    ])->assertRedirect();

    $this->get(route('shop.cart'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('cart.lines', 1)
            ->where('cart.lines.0.quantity', 3)
            ->where('shop.cart_count', 3)
        );

    $this->delete(route('shop.cart.destroy', $lineId))->assertRedirect();

    $this->get(route('shop.cart'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('shop.cart_count', 0)
        );
});

test('clearing the cart removes every line', function (): void {
    $product = pricedStandardProduct($this->currency, 'Desk Lamp', 'desk-lamp');

    $this->post(route('shop.cart.add'), [
        'product_id' => $product->id,
        'quantity' => 2,
    ])->assertRedirect();

    $this->delete(route('shop.cart.clear'))->assertRedirect();

    $this->get(route('shop.cart'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('shop/cart')
            ->where('shop.cart_count', 0)
        );
});

test('changing the storefront zone reprices cart lines through CartManager', function (): void {
    $euro = Currency::query()->create([
        'name' => 'Euro',
        'code' => 'EUR',
        'symbol' => '€',
        'format' => '€1.234,56',
    ]);

    $ukraine = Zone::factory()->create([
        'name' => 'Ukraine',
        'currency_id' => $this->currency->id,
        'is_enabled' => true,
    ]);

    $germany = Zone::factory()->create([
        'name' => 'Germany',
        'currency_id' => $euro->id,
        'is_enabled' => true,
    ]);

    $ua = Country::factory()->create([
        'name' => 'Ukraine',
        'cca2' => 'UA',
        'cca3' => 'UKR',
    ]);

    $de = Country::factory()->create([
        'name' => 'Germany',
        'cca2' => 'DE',
        'cca3' => 'DEU',
    ]);

    $ukraine->countries()->attach($ua->id);
    $germany->countries()->attach($de->id);
    GetCountriesByZone::flush();

    $product = pricedStandardProduct($this->currency);

    Price::query()->create([
        'priceable_type' => 'product',
        'priceable_id' => $product->id,
        'amount' => 18500,
        'compare_amount' => null,
        'cost_amount' => null,
        'currency_id' => $euro->id,
    ]);

    ZoneSessionManager::setSessionForCountryCode('UA');

    $this->post(route('shop.cart.add'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect();

    $cart = resolve(CartGateway::class)->current();

    expect($cart)->not->toBeNull()
        ->and($cart->zone_id)->toBe($ukraine->id)
        ->and($cart->currency_code)->toBe('USD')
        ->and($cart->lines->first()?->unit_price_amount)->toBe(19900);

    $this->from(route('shop.cart'))
        ->patch(route('shop.zone.update'), ['country_code' => 'DE'])
        ->assertRedirect(route('shop.cart'))
        ->assertSessionHasNoErrors();

    $cart = resolve(CartGateway::class)->current()?->fresh(['lines']);

    expect($cart)->not->toBeNull()
        ->and($cart->zone_id)->toBe($germany->id)
        ->and($cart->currency_code)->toBe('EUR')
        ->and($cart->lines->first()?->unit_price_amount)->toBe(18500);
});
