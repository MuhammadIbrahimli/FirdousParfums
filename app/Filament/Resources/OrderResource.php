<?php

namespace App\Filament\Resources;

use App\Enums\DeliveryMethod;
use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers;
use App\Filament\Support\AdminOptions;
use App\Filament\Support\BulkEditActions;
use App\Models\Order;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('Sales');
    }

    public static function getModelLabel(): string
    {
        return __('Order');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Orders');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('Order'))
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('order_number')
                                    ->label(__('Order number'))
                                    ->required()
                                    ->maxLength(32)
                                    ->unique(ignoreRecord: true),
                                TextInput::make('total_price')
                                    ->label(__('Total price'))
                                    ->required()
                                    ->numeric()
                                    ->prefix('AZN')
                                    ->minValue(0)
                                    ->maxValue(99999999.99)
                                    ->step('0.01')
                                    ->rule('decimal:0,2'),
                                Select::make('status')
                                    ->label(__('Production status'))
                                    ->options(AdminOptions::orderStatuses())
                                    ->required()
                                    ->helperText(__('Pipeline: new -> confirmed -> in_production -> ready_for_delivery -> dispatched -> completed -> cancelled.')),
                            ]),
                    ]),
                Section::make(__('Customer'))
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('customer_name')
                                    ->label(__('Customer name'))
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('customer_phone')
                                    ->label(__('Phone'))
                                    ->required()
                                    ->tel()
                                    ->maxLength(32),
                                TextInput::make('customer_email')
                                    ->label(__('Email'))
                                    ->email()
                                    ->maxLength(255),
                            ]),
                    ]),
                Section::make(__('Delivery'))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('delivery_method')
                                    ->label(__('Delivery method'))
                                    ->options(AdminOptions::deliveryMethods())
                                    ->required()
                                    ->live(),
                                TextInput::make('metro_station')
                                    ->label(__('Metro station'))
                                    ->required(fn (Get $get): bool => in_array($get('delivery_method'), [
                                        DeliveryMethod::BakuMetroInside->value,
                                        DeliveryMethod::BakuMetroOutside->value,
                                    ], true))
                                    ->maxLength(255),
                                DatePicker::make('delivery_date')
                                    ->label(__('Delivery date'))
                                    ->required(),
                                TextInput::make('delivery_slot')
                                    ->label(__('Delivery slot'))
                                    ->required()
                                    ->maxLength(32),
                            ]),
                        Textarea::make('delivery_address_notes')
                            ->label(__('Delivery address notes'))
                            ->required(fn (Get $get): bool => $get('delivery_method') === DeliveryMethod::BakuMetroOutside->value)
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('Payment'))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('payment_method')
                                    ->label(__('Payment method'))
                                    ->options(AdminOptions::paymentMethods())
                                    ->required(),
                                Select::make('payment_status')
                                    ->label(__('Payment status'))
                                    ->options(AdminOptions::paymentStatuses())
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label(__('Order number'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('customer_name')
                    ->label(__('Customer name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_phone')
                    ->label(__('Phone'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('delivery_method')
                    ->label(__('Delivery method'))
                    ->formatStateUsing(fn ($state): string => AdminOptions::deliveryMethods()[$state->value ?? $state] ?? (string) $state)
                    ->badge()
                    ->toggleable(),
                TextColumn::make('delivery_date')
                    ->label(__('Delivery date'))
                    ->date()
                    ->sortable(),
                TextColumn::make('delivery_slot')
                    ->label(__('Delivery slot'))
                    ->sortable(),
                TextColumn::make('total_price')
                    ->label(__('Total price'))
                    ->money('AZN')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn ($state): string => AdminOptions::orderStatusColor($state))
                    ->formatStateUsing(fn ($state): string => AdminOptions::orderStatuses()[$state->value ?? $state] ?? (string) $state)
                    ->sortable(),
                TextColumn::make('payment_status')
                    ->label(__('Payment status'))
                    ->badge()
                    ->color(fn ($state): string => AdminOptions::paymentStatusColor($state))
                    ->formatStateUsing(fn ($state): string => AdminOptions::paymentStatuses()[$state->value ?? $state] ?? (string) $state)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('Created'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(AdminOptions::orderStatuses()),
                SelectFilter::make('payment_status')
                    ->label(__('Payment status'))
                    ->options(AdminOptions::paymentStatuses()),
                SelectFilter::make('delivery_method')
                    ->label(__('Delivery method'))
                    ->options(AdminOptions::deliveryMethods()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkEditActions::make()
                        ->form([
                            BulkEditActions::optionalSelect('status', __('Production status'), AdminOptions::orderStatuses()),
                            BulkEditActions::optionalSelect('payment_status', __('Payment status'), AdminOptions::paymentStatuses()),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $hasStatus = filled($data['status'] ?? null);
                            $hasPaymentStatus = filled($data['payment_status'] ?? null);

                            if (! $hasStatus && ! $hasPaymentStatus) {
                                BulkEditActions::notifyNoChanges();

                                return;
                            }

                            foreach ($records as $record) {
                                $updates = [];

                                if ($hasStatus) {
                                    $updates['status'] = $data['status'];
                                }

                                if ($hasPaymentStatus) {
                                    $updates['payment_status'] = $data['payment_status'];
                                }

                                if ($updates !== []) {
                                    $record->update($updates);
                                }
                            }

                            BulkEditActions::notifyUpdated($records->count());
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
        return [
            RelationManagers\ItemsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
