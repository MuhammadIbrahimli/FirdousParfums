<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Filament\Support\BulkEditActions;
use App\Filament\Support\MediaFields;
use App\Filament\Support\TranslatableFields;
use App\Models\BottleDesign;
use App\Models\Product;
use App\Models\ProductImage;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ProductImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Product images');
    }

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
                            ->nullable()
                            ->helperText(__('Optional. Link this photo to a bottle design on the product page.')),
                        Toggle::make('is_default')
                            ->label(__('Default image'))
                            ->helperText(__('Only one default image is kept per product.'))
                            ->default(false),
                    ]),
                MediaFields::configureUpload(
                    FileUpload::make('image_path')
                        ->label(__('Image'))
                        ->image()
                        ->directory('product-images')
                        ->maxSize(5120)
                        ->required(),
                )
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('image_path')
            ->description(fn (): string => __('Up to :max photos per product.', ['max' => Product::MAX_IMAGES]))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                MediaFields::imageColumn('image_path')
                    ->label(__('Image')),
                TextColumn::make('bottleDesign.name')
                    ->label(__('Bottle design'))
                    ->formatStateUsing(fn (ProductImage $record): ?string => $record->bottleDesign
                        ? TranslatableFields::translation($record->bottleDesign, 'name')
                        : null)
                    ->placeholder(__('Gallery photo'))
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
                    ->visible(fn (): bool => $this->imageCount() < Product::MAX_IMAGES)
                    ->mutateFormDataUsing(fn (array $data): array => $this->prepareImageData($data))
                    ->after(fn (ProductImage $record): null => $this->clearOtherDefaultImages($record)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(fn (ProductImage $record): null => $this->clearOtherDefaultImages($record)),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkEditActions::make()
                        ->form([
                            Select::make('bottle_design_id')
                                ->label(__('Bottle design'))
                                ->options(fn (): array => $this->bottleDesignOptions())
                                ->searchable()
                                ->preload()
                                ->placeholder(__('Do not change')),
                            BulkEditActions::optionalBooleanSelect('is_default', __('Default image'))
                                ->helperText(__('If several images are set as default, only the first selected row keeps the flag.')),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $hasDesign = filled($data['bottle_design_id'] ?? null);
                            $hasDefault = filled($data['is_default'] ?? null);

                            if (! $hasDesign && ! $hasDefault) {
                                BulkEditActions::notifyNoChanges();

                                return;
                            }

                            $defaultAssigned = false;

                            foreach ($records as $record) {
                                $updates = [];

                                if ($hasDesign) {
                                    $updates['bottle_design_id'] = $data['bottle_design_id'];
                                }

                                if ($hasDefault) {
                                    if ($data['is_default'] === '1') {
                                        $updates['is_default'] = ! $defaultAssigned;

                                        if ($updates['is_default']) {
                                            $defaultAssigned = true;
                                        }
                                    } else {
                                        $updates['is_default'] = false;
                                    }
                                }

                                if ($updates !== []) {
                                    $record->update($updates);
                                }

                                if ($record->is_default) {
                                    $this->clearOtherDefaultImages($record);
                                }
                            }

                            BulkEditActions::notifyUpdated($records->count());
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareImageData(array $data): array
    {
        if ($this->imageCount() >= Product::MAX_IMAGES) {
            throw ValidationException::withMessages([
                'image_path' => __('A product can have at most :max photos.', ['max' => Product::MAX_IMAGES]),
            ]);
        }

        $data['sort_order'] = (int) ($this->getOwnerRecord()->images()->max('sort_order') ?? -1) + 1;

        return $data;
    }

    private function imageCount(): int
    {
        return $this->getOwnerRecord()->images()->count();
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
