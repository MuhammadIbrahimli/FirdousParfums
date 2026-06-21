<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Filament\Support\BulkEditActions;
use App\Filament\Support\TranslatableFields;
use App\Models\Product;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-beaker';

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('Catalog');
    }

    public static function getModelLabel(): string
    {
        return __('Product');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Products');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('Product content'))
                    ->schema([
                        TranslatableFields::tabs([
                            [
                                'name' => 'title',
                                'label' => __('Title'),
                                'required' => true,
                                'maxLength' => 255,
                            ],
                            [
                                'name' => 'description',
                                'label' => __('Description'),
                                'type' => 'textarea',
                                'required' => true,
                            ],
                        ]),
                    ]),
                Section::make(__('Catalog settings'))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('slug')
                                    ->label(__('Slug'))
                                    ->required()
                                    ->alphaDash()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),
                                TextInput::make('oil_price_per_ml')
                                    ->label(__('Oil price per ml'))
                                    ->required()
                                    ->numeric()
                                    ->prefix('AZN')
                                    ->minValue(0)
                                    ->maxValue(999999.99)
                                    ->step('0.01')
                                    ->rule('decimal:0,2'),
                                Toggle::make('is_active')
                                    ->label(__('Active'))
                                    ->default(true)
                                    ->required(),
                            ]),
                        TagsInput::make('tags')
                            ->label(__('Quiz tags'))
                            ->helperText(__('Stored as a normalized lowercase JSON array for the quiz engine.'))
                            ->placeholder(__('Add tag'))
                            ->nestedRecursiveRules(['string', 'max:64', 'regex:/^[a-z0-9_-]+$/'])
                            ->dehydrateStateUsing(static fn (?array $state): array => array_values(array_unique(array_filter(array_map(
                                static fn (string $tag): string => Str::lower(trim($tag)),
                                $state ?? [],
                            )))))
                            ->columnSpanFull(),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->formatStateUsing(fn (Product $record): ?string => TranslatableFields::translation($record, 'title'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableFields::applyJsonSearch($query, 'title', $search))
                    ->sortable(),
                TextColumn::make('slug')
                    ->label(__('Slug'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('oil_price_per_ml')
                    ->label(__('Oil / ml'))
                    ->money('AZN')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('tags')
                    ->label(__('Tags'))
                    ->badge()
                    ->separator(',')
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label(__('Updated'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('Active')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkEditActions::make()
                        ->form([
                            BulkEditActions::optionalBooleanSelect('is_active', __('Active')),
                            ...BulkEditActions::priceAdjustmentSchema('oil_price_per_ml', __('Oil price per ml')),
                            ...BulkEditActions::tagsAdjustmentSchema(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $hasActive = filled($data['is_active'] ?? null);
                            $hasPrice = BulkEditActions::hasPriceAdjustment($data['oil_price_per_ml_mode'] ?? null);
                            $hasTags = filled($data['tags_mode'] ?? null);

                            if (! $hasActive && ! $hasPrice && ! $hasTags) {
                                BulkEditActions::notifyNoChanges();

                                return;
                            }

                            foreach ($records as $record) {
                                $updates = [];

                                if ($hasActive) {
                                    $updates['is_active'] = $data['is_active'] === '1';
                                }

                                if ($hasPrice) {
                                    $updates['oil_price_per_ml'] = BulkEditActions::applyPriceAdjustment(
                                        (string) $record->oil_price_per_ml,
                                        $data['oil_price_per_ml_mode'],
                                        (float) $data['oil_price_per_ml_value'],
                                    );
                                }

                                if ($hasTags && ($data['tags'] ?? []) !== []) {
                                    $updates['tags'] = BulkEditActions::applyTagsAdjustment(
                                        $record->tags,
                                        $data['tags_mode'],
                                        $data['tags'],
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
            ->defaultSort('slug');
    }

    /**
     * @return array<class-string>
     */
    public static function getRelations(): array
    {
        return [
            RelationManagers\NotesRelationManager::class,
            RelationManagers\ProductImagesRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
