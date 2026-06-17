<?php

namespace App\Filament\Resources\BottleDesignResource\RelationManagers;

use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(3)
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
                        TextInput::make('bottle_price')
                            ->label(__('Bottle price'))
                            ->required()
                            ->numeric()
                            ->prefix('AZN')
                            ->minValue(0)
                            ->maxValue(999999.99)
                            ->step('0.01')
                            ->rule('decimal:0,2'),
                        TextInput::make('stock')
                            ->label(__('Stock'))
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(1000000)
                            ->default(0),
                    ]),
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
                TextColumn::make('bottle_price')
                    ->label(__('Bottle price'))
                    ->money('AZN')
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
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('volume_ml');
    }
}
