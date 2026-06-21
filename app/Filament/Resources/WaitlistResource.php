<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WaitlistResource\Pages;
use App\Filament\Support\AdminOptions;
use App\Filament\Support\BulkEditActions;
use App\Filament\Support\TranslatableFields;
use App\Models\Waitlist;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WaitlistResource extends Resource
{
    protected static ?string $model = Waitlist::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('Demand');
    }

    public static function getModelLabel(): string
    {
        return __('Waitlist entry');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Waitlist');
    }

    public static function form(Form $form): Form
    {
        return $form;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('demand_frequency')
                    ->label(__('Requests'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('product.title')
                    ->label(__('Product'))
                    ->formatStateUsing(fn (Waitlist $record): ?string => $record->product
                        ? TranslatableFields::translation($record->product, 'title')
                        : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'product',
                        fn (Builder $query): Builder => TranslatableFields::applyJsonSearch($query, 'title', $search),
                    )),
                TextColumn::make('bottleVariant.design.name')
                    ->label(__('Bottle design'))
                    ->formatStateUsing(fn (Waitlist $record): ?string => $record->bottleVariant?->design
                        ? TranslatableFields::translation($record->bottleVariant->design, 'name')
                        : null),
                TextColumn::make('bottleVariant.volume_ml')
                    ->label(__('Requested volume'))
                    ->suffix(' ml')
                    ->sortable(),
                TextColumn::make('customer_phone')
                    ->label(__('Customer phone'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn ($state): string => AdminOptions::waitlistStatuses()[$state->value ?? $state] ?? (string) $state)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('Requested at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([])
            ->actions([])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkEditActions::make()
                        ->form([
                            BulkEditActions::optionalSelect('status', __('Status'), AdminOptions::waitlistStatuses()),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            if (! filled($data['status'] ?? null)) {
                                BulkEditActions::notifyNoChanges();

                                return;
                            }

                            foreach ($records as $record) {
                                $record->update(['status' => $data['status']]);
                            }

                            BulkEditActions::notifyUpdated($records->count());
                        }),
                ]),
            ])
            ->defaultSort('demand_frequency', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['product', 'bottleVariant.design'])
            ->select('waitlists.*')
            ->selectSub(function ($query): void {
                $query
                    ->from('waitlists as demand')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('demand.product_id', 'waitlists.product_id')
                    ->whereColumn('demand.bottle_variant_id', 'waitlists.bottle_variant_id');
            }, 'demand_frequency')
            ->orderByDesc('demand_frequency')
            ->latest('created_at');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canEditAny(): bool
    {
        return true;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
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
            'index' => Pages\ListWaitlists::route('/'),
        ];
    }
}
