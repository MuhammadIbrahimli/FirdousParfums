<?php

namespace App\Filament\Resources\BottleDesignResource\RelationManagers;

use App\Filament\Support\BulkEditActions;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Variants');
    }

    public function form(Form $form): Form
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
                            ->unique(
                                table: 'bottle_variants',
                                column: 'volume_ml',
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('bottle_design_id', $this->getOwnerRecord()->getKey()),
                            ),
                        TextInput::make('stock')
                            ->label(__('Stock'))
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(1000000)
                            ->default(0),
                    ]),
                Hidden::make('bottle_price')
                    ->default('0.00')
                    ->dehydrated(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('volume_ml')
            ->columns([
                TextColumn::make('volume_ml')
                    ->label(__('Volume (ml)'))
                    ->suffix(' ml')
                    ->sortable(),
                TextColumn::make('stock')
                    ->label(__('Stock'))
                    ->sortable(),
                IconColumn::make('is_in_stock')
                    ->label(__('In stock'))
                    ->boolean(),
            ])
            ->filters([])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('volume_ml');
    }
}
