<?php

declare(strict_types=1);

use App\Actions\GetCountriesByZone;
use App\Livewire\Shopper\Pages\Orders\Create;
use App\Mail\OrderPlacedMail;
use App\Models\Product;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Shopper\Core\Enum\DiscountApplyTo;
use Shopper\Core\Enum\DiscountEligibility;
use Shopper\Core\Enum\DiscountRequirement;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Country;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Order;
use Shopper\Core\Models\PaymentMethod;
use Shopper\Core\Models\Price;
use Shopper\Core\Models\Setting;
use Shopper\Core\Models\Zone;
use Shopper\Database\Seeders\AuthTableSeeder;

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

    $this->seed(AuthTableSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(config('shopper.admin.roles.admin'));

    $this->customer = User::factory()->create([
        'first_name' => 'Olena',
        'last_name' => 'Koval',
        'email' => 'olena@example.com',
    ]);
    $this->customer->assignRole(config('shopper.admin.roles.user'));

    $this->product = Product::factory()->standard()->create([
        'name' => 'Studio Camera',
        'slug' => 'studio-camera',
        'allow_backorder' => false,
    ]);

    Price::query()->create([
        'priceable_type' => 'product',
        'priceable_id' => $this->product->id,
        'amount' => 19900,
        'currency_id' => $currency->id,
    ]);

    $inventory = Inventory::factory()->create(['is_default' => true, 'code' => 'admin-order-wh']);
    $this->product->mutateStock($inventory->id, 5);

    $zone = Zone::factory()->create(['name' => 'Ukraine', 'currency_id' => $currency->id, 'is_enabled' => true]);
    $this->country = Country::factory()->create(['name' => 'Ukraine', 'cca2' => 'UA', 'cca3' => 'UKR']);
    $zone->countries()->attach($this->country->id);

    $this->paymentMethod = PaymentMethod::factory()->create([
        'title' => 'Cash on delivery',
        'slug' => 'cod',
        'driver' => 'manual',
        'is_enabled' => true,
    ]);
    $zone->paymentMethods()->attach($this->paymentMethod->id);

    $carrier = Carrier::factory()->create(['name' => 'Manual Post', 'slug' => 'manual-post', 'is_enabled' => true, 'driver' => null]);
    $zone->carriers()->attach($carrier->id);

    $this->shippingOption = CarrierOption::factory()->create([
        'name' => 'Standard delivery',
        'price' => 500,
        'carrier_id' => $carrier->id,
        'zone_id' => $zone->id,
        'is_enabled' => true,
    ]);

    GetCountriesByZone::flush();
    Cache::forget("zone.country.{$this->country->id}");
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function adminOrderFormData(array $overrides = []): array
{
    return [
        'customer_id' => test()->customer->id,
        'email' => test()->customer->email,
        'shipping_address' => [
            'first_name' => 'Olena',
            'last_name' => 'Koval',
            'street_address' => 'Khreshchatyk 1',
            'city' => 'Kyiv',
            'country_id' => (string) test()->country->id,
            'phone_number' => '+380955807707',
        ],
        'billing_same_as_shipping' => true,
        'items' => [
            'line-1' => ['purchasable' => 'product:'.test()->product->id, 'quantity' => 2, 'unit_price' => null],
        ],
        'shipping_option' => (string) (test()->shippingOption->public_id ?? test()->shippingOption->id),
        'payment_method_id' => test()->paymentMethod->id,
        'notify_customer' => false,
        ...$overrides,
    ];
}

test('users without the orders.create permission cannot open the page', function (): void {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Create::class)
        ->assertForbidden();
});

test('the store country is preselected and can be changed', function (): void {
    Setting::query()->create([
        'key' => 'country_id',
        'display_name' => 'Country',
        'value' => $this->country->id,
        'locked' => true,
    ]);
    Cache::forget(Setting::cacheKey('country_id'));

    $otherCountry = Country::factory()->create(['name' => 'Poland', 'cca2' => 'PL', 'cca3' => 'POL']);

    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->assertSet('data.shipping_address.country_id', $this->country->id)
        ->set('data.customer_id', $this->customer->id)
        ->assertSet('data.shipping_address.country_id', $this->country->id)
        ->set('data.shipping_address.country_id', $otherCountry->id)
        ->assertSet('data.shipping_address.country_id', $otherCountry->id);
});

test('admins can create an order for the selected customer', function (): void {
    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->assertFormFieldDoesNotExist('shipping_address.postal_code')
        ->set('data', adminOrderFormData(['notes' => 'Call before delivery']))
        ->call('store')
        ->assertHasNoErrors();

    $order = Order::query()->with(['items', 'shippingAddress', 'billingAddress'])->sole();

    expect($order->customer_id)->toBe($this->customer->id)
        ->and($order->email)->toBe('olena@example.com')
        ->and($order->payment_method_id)->toBe($this->paymentMethod->id)
        ->and($order->shipping_option_id)->toBe($this->shippingOption->id)
        ->and((int) $order->shipping_amount)->toBe(500)
        ->and((int) $order->price_amount)->toBe(2 * 19900 + 500)
        ->and($order->notes)->toBe('Call before delivery')
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->quantity)->toBe(2)
        ->and($order->shippingAddress->city)->toBe('Kyiv')
        ->and($order->billingAddress->street_address)->toBe('Khreshchatyk 1')
        ->and($this->product->fresh()->getStock())->toBe(3);
});

test('a custom unit price overrides the catalog price', function (): void {
    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->set('data', adminOrderFormData([
            'items' => ['line-1' => ['purchasable' => 'product:'.$this->product->id, 'quantity' => 1, 'unit_price' => '150.50']],
        ]))
        ->call('store')
        ->assertHasNoErrors();

    $order = Order::query()->with('items')->sole();

    expect($order->items->first()->unit_price_amount)->toBe(15050)
        ->and((int) $order->price_amount)->toBe(15050 + 500);
});

test('a valid coupon code discounts the order', function (): void {
    Discount::factory()->forOrder()->create([
        'code' => 'ADMIN10',
        'is_active' => true,
        'type' => DiscountType::Percentage,
        'value' => 10,
        'min_required' => DiscountRequirement::None->value,
        'eligibility' => DiscountEligibility::Everyone->value,
        'apply_to' => DiscountApplyTo::Order->value,
        'start_at' => now()->subHour(),
        'end_at' => now()->addMonth(),
    ]);

    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->set('data', adminOrderFormData(['coupon_code' => 'ADMIN10']))
        ->call('store')
        ->assertHasNoErrors();

    $order = Order::query()->sole();

    expect($order->discount_code)->toBe('ADMIN10')
        ->and((int) $order->price_amount)->toBeLessThan(2 * 19900 + 500);
});

test('an unknown coupon code is rejected and no order is created', function (): void {
    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->set('data', adminOrderFormData(['coupon_code' => 'NOPE']))
        ->call('store')
        ->assertHasErrors(['data.coupon_code']);

    expect(Order::query()->count())->toBe(0);
});

test('ordering more than the available stock fails without creating an order', function (): void {
    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->set('data', adminOrderFormData([
            'items' => ['line-1' => ['purchasable' => 'product:'.$this->product->id, 'quantity' => 10, 'unit_price' => null]],
        ]))
        ->call('store')
        ->assertHasErrors(['data.items']);

    expect(Order::query()->count())->toBe(0)
        ->and($this->product->fresh()->getStock())->toBe(5);
});

test('a new customer can be created from the order form', function (): void {
    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->assertSeeHtml('wire:partial="action-modals"')
        ->callAction(TestAction::make('createOption')->schemaComponent('customer_id'), data: [
            'first_name' => 'Taras',
            'last_name' => 'Shevchenko',
            'email' => 'taras@example.com',
        ])
        ->assertHasNoActionErrors()
        ->assertSet('data.customer_id', fn (mixed $id): bool => (int) $id === User::query()->where('email', 'taras@example.com')->value('id'));

    $customer = User::query()->where('email', 'taras@example.com')->sole();

    expect($customer->hasRole(config('shopper.admin.roles.user')))->toBeTrue()
        ->and(User::query()->scopes('customers')->where('id', $customer->id)->exists())->toBeTrue();
});

test('the customer is emailed only when notification is requested', function (bool $notify): void {
    Mail::fake();

    Livewire::actingAs($this->admin)
        ->test(Create::class)
        ->set('data', adminOrderFormData(['notify_customer' => $notify]))
        ->call('store')
        ->assertHasNoErrors();

    $notify
        ? Mail::assertQueued(OrderPlacedMail::class, fn (OrderPlacedMail $mail): bool => $mail->hasTo('olena@example.com'))
        : Mail::assertNothingQueued();
})->with([
    'notify' => true,
    'silent' => false,
]);
