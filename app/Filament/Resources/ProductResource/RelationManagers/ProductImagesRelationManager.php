<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Filament\Support\TranslatableFields;
use App\Models\BottleDesign;
use App\Models\ProductImage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(2)
                    ->schema([
                        Select::make('bottle_design_id')
                            ->label(__('Bottle design'))
                            ->options(fn (): array => $this->bottleDesignOptions())
                            ->searchable()
                            ->preload()
                            ->required(),
                        Toggle::make('is_default')
                            ->label(__('Default image'))
                            ->helperText(__('Only one default image is kept per product.'))
                            ->default(false),
                    ]),
                FileUpload::make('image_path')
                    ->label(__('Image'))
                    ->image()
                    ->disk('public')
                    ->directory('product-images')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('image_path')
            ->columns([
                ImageColumn::make('image_path')
                    ->label(__('Image'))
                    ->disk('public')
                    ->square(),
                TextColumn::make('bottleDesign.name')
                    ->label(__('Bottle design'))
                    ->formatStateUsing(fn (ProductImage $record): ?string => $record->bottleDesign
                        ? TranslatableFields::translation($record->bottleDesign, 'name')
                        : null)
                    ->sortable(),
                TextColumn::make('image_path')
                    ->label(__('Path'))
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                IconColumn::make('is_default')
                    ->label(__('Default'))
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->after(fn (ProductImage $record): null => $this->clearOtherDefaultImages($record)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(fn (ProductImage $record): null => $this->clearOtherDefaultImages($record)),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private function bottleDesignOptions(): array
    {
        return BottleDesign::query()
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (BottleDesign $design): array => [
                $design->id => TranslatableFields::translation($design, 'name') ?? "#{$design->id}",
            ])
            ->all();
    }

    private function clearOtherDefaultImages(ProductImage $record): null
    {
        if (! $record->is_default) {
            return null;
        }

        $record
            ->product
            ?->images()
            ->whereKeyNot($record->getKey())
            ->update(['is_default' => false]);

        return null;
    }
}
