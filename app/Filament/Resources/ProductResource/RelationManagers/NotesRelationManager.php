<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Filament\Support\AdminOptions;
use App\Filament\Support\BulkEditActions;
use App\Filament\Support\TranslatableFields;
use App\Models\Note;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Notes');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('type')
                    ->label(__('Pyramid layer'))
                    ->options(AdminOptions::noteTypes())
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (Note $record): string => TranslatableFields::translation($record, 'name') ?? $record->slug)
            ->columns([
                TextColumn::make('name')
                    ->label(__('Note'))
                    ->formatStateUsing(fn (Note $record): ?string => TranslatableFields::translation($record, 'name'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableFields::applyJsonSearch($query, 'name', $search)),
                TextColumn::make('slug')
                    ->label(__('Slug'))
                    ->searchable(),
                TextColumn::make('pivot.type')
                    ->label(__('Pyramid layer'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => $state ? (AdminOptions::noteTypes()[$state] ?? $state) : null)
                    ->sortable(),
            ])
            ->filters([])
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->label(__('Attach note'))
                    ->recordTitle(fn (Note $record): string => TranslatableFields::translation($record, 'name') ?? $record->slug)
                    ->recordSelectSearchColumns(['slug'])
                    ->preloadRecordSelect()
                    ->form(fn (Tables\Actions\AttachAction $action): array => [
                        $action->getRecordSelect()
                            ->label(__('Note'))
                            ->hiddenLabel(false),
                        Select::make('type')
                            ->label(__('Pyramid layer'))
                            ->options(AdminOptions::noteTypes())
                            ->required(),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->form([
                        Select::make('type')
                            ->label(__('Pyramid layer'))
                            ->options(AdminOptions::noteTypes())
                            ->required(),
                    ]),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    BulkEditActions::make('bulkEditType')
                        ->label(__('Change pyramid layer'))
                        ->modalHeading(__('Change pyramid layer'))
                        ->form([
                            Select::make('type')
                                ->label(__('Pyramid layer'))
                                ->options(AdminOptions::noteTypes())
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            foreach ($records as $record) {
                                $record->pivot->update(['type' => $data['type']]);
                            }

                            BulkEditActions::notifyUpdated($records->count());
                        }),
                    Tables\Actions\DetachBulkAction::make(),
                ]),
            ]);
    }
}
