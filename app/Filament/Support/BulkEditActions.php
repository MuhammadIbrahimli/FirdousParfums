<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Support\Str;

class BulkEditActions
{
    public static function make(string $name = 'bulkEdit'): BulkAction
    {
        return BulkAction::make($name)
            ->label(__('Bulk edit'))
            ->icon('heroicon-o-pencil-square')
            ->modalHeading(__('Bulk edit'))
            ->modalDescription(__('Leave fields empty to keep their current values.'))
            ->modalSubmitActionLabel(__('Apply to selected'))
            ->deselectRecordsAfterCompletion();
    }

    public static function optionalBooleanSelect(string $name, string $label): Select
    {
        return Select::make($name)
            ->label($label)
            ->options([
                '' => __('Do not change'),
                '1' => __('Yes'),
                '0' => __('No'),
            ]);
    }

    public static function optionalSelect(string $name, string $label, array $options): Select
    {
        return Select::make($name)
            ->label($label)
            ->options(['' => __('Do not change'), ...$options]);
    }

    /**
     * @return array<int, Select|TextInput>
     */
    public static function priceAdjustmentSchema(string $fieldPrefix, string $label): array
    {
        return [
            Select::make("{$fieldPrefix}_mode")
                ->label($label)
                ->options([
                    '' => __('Do not change'),
                    'set' => __('Set to'),
                    'increase_percent' => __('Increase by %'),
                    'decrease_percent' => __('Decrease by %'),
                    'increase_fixed' => __('Increase by amount'),
                    'decrease_fixed' => __('Decrease by amount'),
                ])
                ->live(),
            TextInput::make("{$fieldPrefix}_value")
                ->label(__('Value'))
                ->numeric()
                ->minValue(0)
                ->step('0.01')
                ->visible(fn (Get $get): bool => filled($get("{$fieldPrefix}_mode")))
                ->required(fn (Get $get): bool => filled($get("{$fieldPrefix}_mode"))),
        ];
    }

    /**
     * @return array<int, Select|TextInput>
     */
    public static function stockAdjustmentSchema(): array
    {
        return [
            Select::make('stock_mode')
                ->label(__('Stock'))
                ->options([
                    '' => __('Do not change'),
                    'set' => __('Set to'),
                    'add' => __('Add'),
                    'subtract' => __('Subtract'),
                    'zero' => __('Set to zero'),
                ])
                ->live(),
            TextInput::make('stock_value')
                ->label(__('Units'))
                ->integer()
                ->minValue(0)
                ->visible(fn (Get $get): bool => in_array($get('stock_mode'), ['set', 'add', 'subtract'], true))
                ->required(fn (Get $get): bool => in_array($get('stock_mode'), ['set', 'add', 'subtract'], true)),
        ];
    }

    /**
     * @return array<int, Select|TagsInput>
     */
    public static function tagsAdjustmentSchema(): array
    {
        return [
            Select::make('tags_mode')
                ->label(__('Quiz tags'))
                ->options([
                    '' => __('Do not change'),
                    'add' => __('Add tags'),
                    'remove' => __('Remove tags'),
                    'replace' => __('Replace all tags'),
                ])
                ->live(),
            TagsInput::make('tags')
                ->label(__('Tags'))
                ->placeholder(__('Add tag'))
                ->visible(fn (Get $get): bool => filled($get('tags_mode')))
                ->required(fn (Get $get): bool => filled($get('tags_mode')))
                ->nestedRecursiveRules(['string', 'max:64', 'regex:/^[a-z0-9_-]+$/'])
                ->dehydrateStateUsing(static fn (?array $state): array => array_values(array_unique(array_filter(array_map(
                    static fn (string $tag): string => Str::lower(trim($tag)),
                    $state ?? [],
                ))))),
        ];
    }

    public static function applyPriceAdjustment(string $current, string $mode, float $value): string
    {
        $current = (float) $current;

        return match ($mode) {
            'set' => number_format($value, 2, '.', ''),
            'increase_percent' => number_format($current * (1 + $value / 100), 2, '.', ''),
            'decrease_percent' => number_format(max(0, $current * (1 - $value / 100)), 2, '.', ''),
            'increase_fixed' => number_format($current + $value, 2, '.', ''),
            'decrease_fixed' => number_format(max(0, $current - $value), 2, '.', ''),
            default => number_format($current, 2, '.', ''),
        };
    }

    public static function applyStockAdjustment(int $current, string $mode, ?int $value): int
    {
        return match ($mode) {
            'set' => max(0, $value ?? 0),
            'add' => $current + max(0, $value ?? 0),
            'subtract' => max(0, $current - max(0, $value ?? 0)),
            'zero' => 0,
            default => $current,
        };
    }

    /**
     * @param  array<int, string>|null  $current
     * @param  array<int, string>  $tags
     * @return array<int, string>
     */
    public static function applyTagsAdjustment(?array $current, string $mode, array $tags): array
    {
        $current = $current ?? [];

        return match ($mode) {
            'add' => array_values(array_unique([...$current, ...$tags])),
            'remove' => array_values(array_diff($current, $tags)),
            'replace' => $tags,
            default => $current,
        };
    }

    public static function hasPriceAdjustment(?string $mode): bool
    {
        return filled($mode);
    }

    public static function hasStockAdjustment(?string $mode): bool
    {
        return filled($mode);
    }

    public static function notifyUpdated(int $count): void
    {
        Notification::make()
            ->title(__('Updated :count records', ['count' => $count]))
            ->success()
            ->send();
    }

    public static function notifyNoChanges(): void
    {
        Notification::make()
            ->title(__('No changes selected'))
            ->warning()
            ->send();
    }
}
