<?php

namespace App\Filament\Widgets;

use App\Filament\Support\TranslatableFields;
use App\Models\BottleVariant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LowStockVariantsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return __('Low stock bottle variants');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => BottleVariant::query()
                ->with('design')
                ->where('stock', '<=', 5)
                ->orderBy('stock')
                ->orderBy('volume_ml'))
            ->columns([
                TextColumn::make('design.name')
                    ->label(__('Bottle design'))
                    ->formatStateUsing(fn (BottleVariant $record): ?string => $record->design
                        ? TranslatableFields::translation($record->design, 'name')
                        : null),
                TextColumn::make('volume_ml')
                    ->label(__('Volume (ml)'))
                    ->suffix(' ml')
                    ->sortable(),
                TextColumn::make('stock')
                    ->label(__('Stock'))
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= 2 => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading(__('All bottle variants are sufficiently stocked'))
            ->emptyStateDescription(__('Variants with five or fewer units will appear here.'));
    }
}
