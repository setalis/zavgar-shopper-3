<x-shopper::container class="py-5">
    <x-shopper::breadcrumb :back="route('shopper.orders.index')">
        <x-untitledui-chevron-left class="size-4 shrink-0 text-gray-300 dark:text-gray-600" aria-hidden="true" />
        <x-shopper::breadcrumb.link
            :link="route('shopper.orders.index')"
            :title="__('shopper::pages/orders.menu')"
        />
    </x-shopper::breadcrumb>

    <x-shopper::heading class="mt-6" :title="__('backend.order.create.title')" />

    <form wire:submit="store" class="mt-8 border-t border-gray-200 pt-10 dark:border-white/20">
        <div class="space-y-10">
            {{ $this->form }}

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="flex items-center justify-between gap-4">
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('backend.order.create.summary') }}
                    </h3>
                    <x-filament::button
                        type="button"
                        color="gray"
                        wire:click="calculateTotals"
                        wire:loading.attr="disabled"
                        wire:target="calculateTotals"
                    >
                        <x-shopper::loader wire:loading wire:target="calculateTotals" />
                        {{ __('backend.order.create.calculate') }}
                    </x-filament::button>
                </div>

                @if ($totals)
                    <dl class="mt-4 space-y-2 text-sm text-gray-600 dark:text-gray-300">
                        <div class="flex justify-between">
                            <dt>{{ __('backend.order.create.subtotal') }}</dt>
                            <dd>{{ shopper_money_format($totals['subtotal'], $totals['currency']) }}</dd>
                        </div>
                        @if ($totals['discount'] > 0)
                            <div class="flex justify-between">
                                <dt>{{ __('backend.order.create.discount') }}</dt>
                                <dd>-{{ shopper_money_format($totals['discount'], $totals['currency']) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <dt>{{ __('backend.order.create.shipping') }}</dt>
                            <dd>{{ shopper_money_format($totals['shipping'], $totals['currency']) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>{{ __('backend.order.create.tax') }}</dt>
                            <dd>{{ shopper_money_format($totals['tax'], $totals['currency']) }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-semibold text-gray-950 dark:border-white/10 dark:text-white">
                            <dt>{{ __('backend.order.create.total') }}</dt>
                            <dd>{{ shopper_money_format($totals['total'], $totals['currency']) }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('backend.order.create.summary_help') }}
                    </p>
                @endif
            </div>

            <div class="border-t border-gray-200 py-8 dark:border-white/10">
                <div class="flex justify-end">
                    <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="store">
                        <x-shopper::loader wire:loading wire:target="store" class="text-white" />
                        {{ __('backend.order.create.submit') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </form>

    <x-filament-actions::modals />
</x-shopper::container>
