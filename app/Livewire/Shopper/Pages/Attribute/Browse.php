<?php

declare(strict_types=1);

namespace App\Livewire\Shopper\Pages\Attribute;

use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Shopper\Core\Models\Attribute;
use Shopper\Livewire\Pages\Attribute\Browse as BaseBrowse;

final class Browse extends BaseBrowse
{
    public function table(Table $table): Table
    {
        return parent::table($table)->headerActions([
            Action::make('filterOrder')
                ->authorize('attributes.edit')
                ->label(__('backend.filter_order.attributes'))
                ->modalDescription(__('backend.filter_order.description'))
                ->fillForm(fn (): array => [
                    'attributes' => Attribute::query()->isFilterable()->get()
                        ->sort(fn (Attribute $a, Attribute $b): int => (($a->filter_position ?? PHP_INT_MAX) <=> ($b->filter_position ?? PHP_INT_MAX))
                            ?: strnatcasecmp($a->name, $b->name))
                        ->map(fn (Attribute $attribute): array => $attribute->only('id', 'name'))
                        ->values()->all(),
                ])
                ->schema([
                    Repeater::make('attributes')->hiddenLabel()->addable(false)->deletable(false)
                        ->reorderableWithButtons()->reorderableWithDragAndDrop()
                        ->itemLabel(fn (array $state): string => $state['name'] ?? '')
                        ->schema([Hidden::make('id')->required()->rule('integer')->distinct(), Hidden::make('name')]),
                ])
                ->action(function (array $data): void {
                    DB::transaction(function () use ($data): void {
                        foreach (array_values($data['attributes']) as $index => $attribute) {
                            Attribute::query()->isFilterable()->whereKey($attribute['id'])->update(['filter_position' => $index + 1]);
                        }
                    });
                }),
        ]);
    }

    #[On('attributes.import.finished')]
    public function refreshAfterImport(): void {}
}
