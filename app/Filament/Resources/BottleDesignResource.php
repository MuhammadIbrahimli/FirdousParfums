<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BottleDesignResource\Pages;
use App\Filament\Resources\BottleDesignResource\RelationManagers;
use App\Filament\Support\TranslatableFields;
use App\Models\BottleDesign;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BottleDesignResource extends Resource
{
    protected static ?string $model = BottleDesign::class;

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('Bottle design content'))
                    ->schema([
                        TranslatableFields::tabs([
                            [
                                'name' => 'name',
                                'label' => __('Name'),
                                'required' => true,
                                'maxLength' => 255,
                            ],
                            [
                                'name' => 'description',
                                'label' => __('Description'),
                                'type' => 'textarea',
                            ],
                        ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->formatStateUsing(fn (BottleDesign $record): ?string => TranslatableFields::translation($record, 'name'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableFields::applyJsonSearch($query, 'name', $search))
                    ->sortable(),
                TextColumn::make('variants_count')
                    ->label(__('Variants'))
                    ->counts('variants')
                    ->sortable(),
                TextColumn::make('images_count')
                    ->label(__('Product images'))
                    ->counts('images')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('Updated'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id');
    }

    /**
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [
            RelationManagers\VariantsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBottleDesigns::route('/'),
            'create' => Pages\CreateBottleDesign::route('/create'),
            'edit' => Pages\EditBottleDesign::route('/{record}/edit'),
        ];
    }
}
