<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Filament\Support\TranslatableFields;
use App\Models\OrderItem;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Order items');
    }

    public function form(Form $form): Form
    {
        return $form;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('product.title')
                    ->label(__('Product'))
                    ->formatStateUsing(fn (OrderItem $record): ?string => $record->product
                        ? TranslatableFields::translation($record->product, 'title')
                        : null),
                TextColumn::make('bottleVariant.design.name')
                    ->label(__('Bottle design'))
                    ->formatStateUsing(fn (OrderItem $record): ?string => $record->bottleVariant?->design
                        ? TranslatableFields::translation($record->bottleVariant->design, 'name')
                        : null),
                TextColumn::make('bottleVariant.volume_ml')
                    ->label(__('Volume'))
                    ->suffix(' ml'),
                TextColumn::make('quantity')
                    ->label(__('Quantity')),
                TextColumn::make('price_at_purchase')
                    ->label(__('Unit price'))
                    ->money('AZN'),
                TextColumn::make('configuration_snapshot')
                    ->label(__('Configuration snapshot'))
                    ->formatStateUsing(static fn (?array $state): string => $state
                        ? (json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '')
                        : '')
                    ->limit(80)
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
