<x-shopper::container class="py-5">
    <x-shopper::heading :title="__('shopper::pages/orders.menu')">
        <x-slot name="action">
            @can('orders.create')
                <x-filament::button
                    tag="a"
                    :href="route('shopper.orders.create')"
                    wire:navigate
                >
                    {{ __('backend.order.create.title') }}
                </x-filament::button>
            @endcan
        </x-slot>
    </x-shopper::heading>

    <div class="mt-8 space-y-4">
        {{ shopper()->getRenderHook(\Shopper\View\OrderRenderHook::INDEX_TABLE_BEFORE) }}

        {{ $this->table }}

        {{ shopper()->getRenderHook(\Shopper\View\OrderRenderHook::INDEX_TABLE_AFTER) }}
    </div>

    <x-shopper::learn-more :name="__('shopper::pages/orders.menu')" link="orders" />
</x-shopper::container>
