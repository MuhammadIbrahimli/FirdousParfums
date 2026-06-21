<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BottleDesignResource\Pages;
use App\Filament\Resources\BottleDesignResource\RelationManagers;
use App\Filament\Support\TranslatableFields;
use App\Models\BottleDesign;
use App\Models\BottleVariant;
use App\Models\OrderItem;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class BottleDesignResource extends Resource
{
    protected static ?string $model = BottleDesign::class;

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 30;

    public static function getNavigationGroup(): ?string
    {
        return __('Catalog');
    }

    public static function getModelLabel(): string
    {
        return __('Bottle design');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Bottle designs');
    }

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
                static::makeDeleteAction(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    static::makeDeleteBulkAction(),
                ]),
            ])
            ->defaultSort('id');
    }

    public static function makeDeleteAction(): Tables\Actions\DeleteAction
    {
        return Tables\Actions\DeleteAction::make()
            ->modalDescription(fn (BottleDesign $record): ?string => static::deleteConfirmationDescription($record));
    }

    public static function makeDeleteBulkAction(): Tables\Actions\DeleteBulkAction
    {
        return Tables\Actions\DeleteBulkAction::make()
            ->modalDescription(fn (EloquentCollection $records): ?string => static::deleteConfirmationDescription($records));
    }

    public static function deleteConfirmationDescription(BottleDesign|EloquentCollection|null $target = null): ?string
    {
        $designs = match (true) {
            $target instanceof BottleDesign => collect([$target]),
            $target instanceof EloquentCollection => $target,
            default => null,
        };

        $orderItemsCount = static::orderItemsCountForDesigns($designs);

        if ($orderItemsCount === 0) {
            return null;
        }

        return trans_choice(
            'This bottle design is referenced by :count past order line. Deleting it removes its variants and product images; order history is kept via snapshots, but the variant link on those lines will be cleared.|This bottle design is referenced by :count past order lines. Deleting it removes its variants and product images; order history is kept via snapshots, but the variant links on those lines will be cleared.',
            $orderItemsCount,
            ['count' => $orderItemsCount],
        );
    }

    /**
     * @param  Collection<int, BottleDesign>|null  $designs
     */
    public static function orderItemsCountForDesigns(?Collection $designs = null): int
    {
        $variantIdsQuery = BottleVariant::query()->select('id');

        if ($designs !== null) {
            $variantIdsQuery->whereIn('bottle_design_id', $designs->pluck('id'));
        }

        return OrderItem::query()
            ->whereIn('bottle_variant_id', $variantIdsQuery)
            ->count();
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
