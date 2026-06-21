<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BottleVariantResource\Pages;
use App\Filament\Support\BulkEditActions;
use App\Filament\Support\TranslatableFields;
use App\Models\BottleVariant;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BottleVariantResource extends Resource
{
    protected static ?string $model = BottleVariant::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?int $navigationSort = 35;

    public static function getNavigationGroup(): ?string
    {
        return __('Catalog');
    }

    public static function getModelLabel(): string
    {
        return __('Bottle variant');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Bottle variants');
    }

    public static function getNavigationLabel(): string
    {
        return __('Bottle variants');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(2)
                    ->schema([
                        TextInput::make('volume_ml')
                            ->label(__('Volume (ml)'))
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(1000)
                            ->disabled(),
                        TextInput::make('stock')
                            ->label(__('Stock'))
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(1000000),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('design.name')
                    ->label(__('Bottle design'))
                    ->formatStateUsing(fn (BottleVariant $record): ?string => $record->design
                        ? TranslatableFields::translation($record->design, 'name')
                        : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'design',
                        fn (Builder $query): Builder => TranslatableFields::applyJsonSearch($query, 'name', $search),
                    ))
                    ->sortable(),
                TextColumn::make('volume_ml')
                    ->label(__('Volume (ml)'))
                    ->suffix(' ml')
                    ->sortable(),
                TextColumn::make('stock')
                    ->label(__('Stock'))
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= 5 => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                IconColumn::make('is_in_stock')
                    ->label(__('In stock'))
                    ->boolean(),
            ])
            ->filters([
                Filter::make('low_stock')
                    ->label(__('Low stock (≤ 5)'))
                    ->query(fn (Builder $query): Builder => $query->where('stock', '<=', 5)),
                Filter::make('out_of_stock')
                    ->label(__('Out of stock'))
                    ->query(fn (Builder $query): Builder => $query->where('stock', 0)),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkEditActions::make()
                        ->form([
                            ...BulkEditActions::stockAdjustmentSchema(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            if (! BulkEditActions::hasStockAdjustment($data['stock_mode'] ?? null)) {
                                BulkEditActions::notifyNoChanges();

                                return;
                            }

                            foreach ($records as $record) {
                                $updates = [];

                                if (BulkEditActions::hasStockAdjustment($data['stock_mode'] ?? null)) {
                                    $updates['stock'] = BulkEditActions::applyStockAdjustment(
                                        $record->stock,
                                        $data['stock_mode'],
                                        isset($data['stock_value']) ? (int) $data['stock_value'] : null,
                                    );
                                }

                                if ($updates !== []) {
                                    $record->update($updates);
                                }
                            }

                            BulkEditActions::notifyUpdated($records->count());
                        }),
                ]),
            ])
            ->defaultSort('stock');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('design');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBottleVariants::route('/'),
            'edit' => Pages\EditBottleVariant::route('/{record}/edit'),
        ];
    }
}
