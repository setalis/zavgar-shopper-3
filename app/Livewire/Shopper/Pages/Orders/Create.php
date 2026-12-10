<?php

declare(strict_types=1);

namespace App\Livewire\Shopper\Pages\Orders;

use App\Actions\Orders\CreateCustomerForOrder;
use App\Actions\Orders\CreateOrderForCustomer;
use App\Mail\OrderPlacedMail;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Shopper\Components\Form\AddressField;
use Shopper\Components\Form\PhoneInput;
use Shopper\Components\Section;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Address;
use Shopper\Livewire\Pages\AbstractPageComponent;
use Shopper\Traits\HandlesAuthorizationExceptions;

/**
 * @property-read Schema $form
 */
final class Create extends AbstractPageComponent implements HasActions, HasSchemas
{
    use HandlesAuthorizationExceptions;
    use InteractsWithActions;
    use InteractsWithSchemas;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array{subtotal: int, discount: int, tax: int, shipping: int, total: int, currency: string}|null */
    public ?array $totals = null;

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $deliveryRatesCache = [];

    public function mount(): void
    {
        $this->authorize('orders.create');

        $this->form->fill([
            'shipping_address' => ['country_id' => $this->defaultCountryId()],
            'billing_address' => ['country_id' => $this->defaultCountryId()],
            'billing_same_as_shipping' => true,
            'notify_customer' => true,
            'items' => [['quantity' => 1]],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        $this->customerSection(),
                        $this->itemsSection(),
                        $this->addressSection(),
                    ])
                    ->columnSpan(['lg' => 2]),
                Group::make()
                    ->schema([
                        $this->deliverySection(),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function calculateTotals(CreateOrderForCustomer $createOrder): void
    {
        $this->authorize('orders.create');

        $data = $this->form->getState();

        $this->totals = $this->withPrefixedErrors(
            fn (): array => $createOrder->preview(User::query()->findOrFail($data['customer_id']), $this->payload($data)),
        );
    }

    public function store(CreateOrderForCustomer $createOrder): void
    {
        $this->authorize('orders.create');

        $data = $this->form->getState();

        $order = $this->withPrefixedErrors(
            fn () => $createOrder->handle(User::query()->findOrFail($data['customer_id']), $this->payload($data)),
        );

        if ($data['notify_customer'] ?? false) {
            Mail::to($order->email)->send(new OrderPlacedMail($order));
        }

        Notification::make()
            ->title(__('backend.order.create.created', ['number' => $order->number]))
            ->success()
            ->send();

        $this->redirectRoute('shopper.orders.detail', ['order' => $order], navigate: true);
    }

    public function render(): View
    {
        return view('livewire.shopper.pages.orders.create')
            ->title(__('backend.order.create.title'));
    }

    private function customerSection(): Section
    {
        return Section::make(__('backend.order.create.customer'))
            ->compact()
            ->columns()
            ->schema([
                Select::make('customer_id')
                    ->label(__('backend.order.create.customer'))
                    ->searchable()
                    ->required()
                    ->live()
                    ->getSearchResultsUsing(fn (string $search): array => User::query()
                        ->scopes('customers')
                        ->where(fn (Builder $query): Builder => $query
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (User $user): array => [$user->id => $this->customerLabel($user)])
                        ->all())
                    ->getOptionLabelUsing(fn (mixed $value): ?string => ($user = User::query()->find($value)) ? $this->customerLabel($user) : null)
                    ->createOptionForm([
                        TextInput::make('first_name')
                            ->label(__('shopper::forms.label.first_name'))
                            ->required(),
                        TextInput::make('last_name')
                            ->label(__('shopper::forms.label.last_name'))
                            ->required(),
                        TextInput::make('email')
                            ->label(__('shopper::forms.label.email'))
                            ->email()
                            ->required()
                            ->unique(User::class, 'email'),
                        PhoneInput::make('phone_number'),
                    ])
                    ->createOptionUsing(fn (array $data): int => resolve(CreateCustomerForOrder::class)->handle($data)->id)
                    ->createOptionModalHeading(__('backend.order.create.new_customer'))
                    ->afterStateUpdated(function (mixed $state, Set $set, Get $get): void {
                        $customer = $state ? User::query()->find($state) : null;

                        $set('email', $customer?->email);
                        $set('address_id', null);
                        $set('shipping_address', [
                            'first_name' => $customer?->first_name,
                            'last_name' => $customer?->last_name,
                            'phone_number' => $customer?->phone_number,
                            'country_id' => $get('shipping_address.country_id') ?? $this->defaultCountryId(),
                        ]);
                        $this->totals = null;
                    }),
                TextInput::make('email')
                    ->label(__('shopper::forms.label.email'))
                    ->email()
                    ->required(),
            ]);
    }

    private function itemsSection(): Section
    {
        return Section::make(__('backend.order.create.items'))
            ->compact()
            ->schema([
                Repeater::make('items')
                    ->hiddenLabel()
                    ->minItems(1)
                    ->required()
                    ->columns(6)
                    ->addActionLabel(__('backend.order.create.add_item'))
                    ->live()
                    ->afterStateUpdated(fn () => $this->totals = null)
                    ->schema([
                        Select::make('purchasable')
                            ->label(__('backend.order.create.product'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->columnSpan(3)
                            ->getSearchResultsUsing(fn (string $search): array => $this->searchPurchasables($search))
                            ->getOptionLabelUsing(fn (mixed $value): ?string => ($model = resolve(CreateOrderForCustomer::class)->resolvePurchasable((string) $value))
                                ? $this->purchasableLabel($model)
                                : null)
                            ->helperText(fn (Get $get): ?string => $this->purchasableHint($get('purchasable'))),
                        TextInput::make('quantity')
                            ->label(__('backend.order.create.quantity'))
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->required()
                            ->live(onBlur: true),
                        TextInput::make('unit_price')
                            ->label(__('backend.order.create.custom_price'))
                            ->helperText(__('backend.order.create.custom_price_help'))
                            ->numeric()
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->columnSpan(2),
                    ]),
            ]);
    }

    private function addressSection(): Section
    {
        return Section::make(__('backend.order.create.addresses'))
            ->compact()
            ->schema([
                Select::make('address_id')
                    ->label(__('backend.order.create.saved_address'))
                    ->placeholder(__('backend.order.create.new_address'))
                    ->options(fn (Get $get): array => $get('customer_id')
                        ? Address::query()
                            ->where('user_id', $get('customer_id'))
                            ->get()
                            ->mapWithKeys(fn (Address $address): array => [
                                $address->id => collect([$address->full_name, $address->street_address, $address->city, $address->postal_code])->filter()->implode(', '),
                            ])
                            ->all()
                        : [])
                    ->visible(fn (Get $get): bool => filled($get('customer_id')))
                    ->live()
                    ->afterStateUpdated(function (mixed $state, Set $set): void {
                        $address = $state ? Address::query()->find($state) : null;

                        if ($address) {
                            $set('shipping_address', Arr::only($address->toArray(), [
                                'first_name', 'last_name', 'company_name', 'street_address', 'street_address_plus',
                                'postal_code', 'city', 'state', 'phone_number', 'country_id',
                            ]));
                        }

                        $set('shipping_option', null);
                        $this->totals = null;
                    }),
                Group::make()
                    ->columns()
                    ->schema($this->addressFields('shipping_address')),
                Toggle::make('save_address')
                    ->label(__('backend.order.create.save_address'))
                    ->visible(fn (Get $get): bool => blank($get('address_id'))),
                Toggle::make('billing_same_as_shipping')
                    ->label(__('backend.order.create.billing_same'))
                    ->live(),
                Group::make()
                    ->columns()
                    ->visible(fn (Get $get): bool => ! $get('billing_same_as_shipping'))
                    ->schema($this->addressFields('billing_address')),
            ]);
    }

    private function deliverySection(): Section
    {
        return Section::make(__('backend.order.create.delivery_payment'))
            ->compact()
            ->schema([
                Select::make('shipping_option')
                    ->label(__('backend.order.create.shipping'))
                    ->options(fn (Get $get): array => collect($this->deliveryRates($get))
                        ->mapWithKeys(fn (array $rate): array => [
                            (string) $rate['service_code'] => "{$rate['carrier_name']} — {$rate['service_name']} (".shopper_money_format((int) $rate['amount'], $rate['currency']).')',
                        ])
                        ->all())
                    ->required(fn (Get $get): bool => $this->deliveryRates($get) !== [])
                    ->helperText(fn (Get $get): ?string => blank($get('shipping_address.country_id')) ? __('backend.order.create.choose_country_first') : null)
                    ->live()
                    ->afterStateUpdated(fn () => $this->totals = null),
                Select::make('payment_method_id')
                    ->label(__('backend.order.create.payment'))
                    ->options(fn (Get $get): array => filled($get('shipping_address.country_id'))
                        ? collect(resolve(CreateOrderForCustomer::class)->paymentMethods((int) $get('shipping_address.country_id')))
                            ->mapWithKeys(fn (array $method): array => [$method['id'] => $method['title']])
                            ->all()
                        : [])
                    ->required(),
                TextInput::make('coupon_code')
                    ->label(__('backend.order.create.coupon'))
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn () => $this->totals = null),
                Textarea::make('notes')
                    ->label(__('backend.order.create.notes'))
                    ->rows(3),
                Toggle::make('notify_customer')
                    ->label(__('backend.order.create.notify_customer')),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    private function addressFields(string $prefix): array
    {
        return [
            TextInput::make("{$prefix}.first_name")
                ->label(__('shopper::forms.label.first_name'))
                ->required(),
            TextInput::make("{$prefix}.last_name")
                ->label(__('shopper::forms.label.last_name'))
                ->required(),
            TextInput::make("{$prefix}.company_name")
                ->label(__('shopper::forms.label.company_name'))
                ->columnSpanFull(),
            ...collect(AddressField::make($prefix))
                ->reject(fn ($field): bool => $field->getName() === "{$prefix}.postal_code")
                ->map(fn ($field) => $prefix === 'shipping_address' && $field->getName() === "{$prefix}.country_id"
                    ? $field->live()->afterStateUpdated(function (Set $set): void {
                        $set('shipping_option', null);
                        $set('payment_method_id', null);
                        $this->totals = null;
                    })
                    : $field)
                ->all(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function deliveryRates(Get $get): array
    {
        $address = (array) $get('shipping_address');
        $items = collect((array) $get('items'))
            ->filter(fn (mixed $item): bool => is_array($item) && filled($item['purchasable'] ?? null))
            ->map(fn (array $item): array => Arr::only($item, ['purchasable', 'quantity']))
            ->values()
            ->all();

        if (blank($address['country_id'] ?? null) || $items === []) {
            return [];
        }

        $key = md5(serialize([$address, $items]));

        return $this->deliveryRatesCache[$key] ??= resolve(CreateOrderForCustomer::class)->deliveryRates($address, $items);
    }

    /**
     * @return array<string, string>
     */
    private function searchPurchasables(string $search): array
    {
        $products = Product::query()
            ->where('type', '!=', ProductType::Variant)
            ->where(fn (Builder $query): Builder => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%"))
            ->limit(25)
            ->get()
            ->mapWithKeys(fn (Product $product): array => ["product:{$product->id}" => $this->purchasableLabel($product)]);

        $variants = ProductVariant::query()
            ->with('product')
            ->where(fn (Builder $query): Builder => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")
                ->orWhereHas('product', fn (Builder $query): Builder => $query->where('name', 'like', "%{$search}%")))
            ->limit(25)
            ->get()
            ->mapWithKeys(fn (ProductVariant $variant): array => ["variant:{$variant->id}" => $this->purchasableLabel($variant)]);

        return $products->merge($variants)->all();
    }

    private function purchasableLabel(Model $model): string
    {
        $name = $model instanceof ProductVariant
            ? $model->product?->name.' / '.$model->name
            : $model->name;

        return filled($model->sku) ? "{$name} ({$model->sku})" : (string) $name;
    }

    private function purchasableHint(mixed $key): ?string
    {
        $model = filled($key) ? resolve(CreateOrderForCustomer::class)->resolvePurchasable((string) $key) : null;

        if (! $model) {
            return null;
        }

        $price = $model->getPrice(shopper_currency());

        return __('backend.order.create.item_hint', [
            'price' => $price ? shopper_money_format((int) $price->amount) : '—',
            'stock' => $model->getStock(),
        ]);
    }

    private function defaultCountryId(): ?int
    {
        $countryId = shopper_setting('country_id');

        return filled($countryId) ? (int) $countryId : null;
    }

    private function customerLabel(User $user): string
    {
        return mb_trim("{$user->first_name} {$user->last_name}")." <{$user->email}>";
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        return [
            'email' => $data['email'],
            'shipping_address' => $data['shipping_address'],
            'billing_address' => $data['billing_same_as_shipping'] ? null : $data['billing_address'],
            'save_address' => blank($data['address_id'] ?? null) && ($data['save_address'] ?? false),
            'items' => $data['items'],
            'shipping_option' => $data['shipping_option'] ?? null,
            'payment_method_id' => $data['payment_method_id'] ?? null,
            'coupon_code' => $data['coupon_code'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    private function withPrefixedErrors(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors())->mapWithKeys(fn (array $messages, string $key): array => ["data.{$key}" => $messages])->all(),
            );
        }
    }
}
