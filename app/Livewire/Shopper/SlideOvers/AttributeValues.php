<?php

declare(strict_types=1);

namespace App\Livewire\Shopper\SlideOvers;

use Collator;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Table;
use Shopper\Core\Models\AttributeValue;
use Shopper\Livewire\SlideOvers\AttributeValues as BaseAttributeValues;

final class AttributeValues extends BaseAttributeValues
{
    public function table(Table $table): Table
    {
        return parent::table($table)
            ->reorderable('position')
            ->authorizeReorder(fn (): bool => shopper()->auth()->user()->can('attributes.edit'))
            ->reorderRecordsTriggerAction(fn (Action $action): Action => $action->button())
            ->pushHeaderActions([
                Action::make('sortValues')
                    ->authorize('attributes.edit')
                    ->label(__('backend.filter_order.sort'))
                    ->schema([
                        Select::make('order')->label(__('backend.filter_order.sort'))
                            ->options(__('backend.filter_order.options'))->required(),
                    ])
                    ->action(function (array $data): void {
                        $numeric = str_starts_with($data['order'], 'number');
                        $descending = str_ends_with($data['order'], 'desc');
                        $collator = new Collator(app()->getLocale());
                        $ids = $this->attribute->values()->orderBy('position')->get()
                            ->sortBy(fn (AttributeValue $value): string => $numeric
                                ? str_replace(',', '.', $value->value)
                                : $collator->getSortKey($value->value), $numeric ? SORT_NUMERIC : SORT_STRING, $descending)
                            ->modelKeys();

                        $this->reorderTable($ids);
                    }),
            ]);
    }
}
