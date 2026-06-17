<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Component;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Spatie\Translatable\HasTranslations;

class TranslatableFields
{
    public const DEFAULT_LOCALE = 'az';

    /**
     * @param  array<int, array{name: string, label: string, type?: 'text'|'textarea', required?: bool, maxLength?: int}>  $fields
     */
    public static function tabs(array $fields): Tabs
    {
        return Tabs::make(__('Translations'))
            ->tabs(array_map(
                static fn (string $locale): Tabs\Tab => Tabs\Tab::make(mb_strtoupper($locale))
                    ->schema(array_map(
                        static fn (array $field): Component => self::fieldForLocale($field, $locale),
                        $fields,
                    )),
                self::locales(),
            ))
            ->columnSpanFull();
    }

    /**
     * @return array<int, string>
     */
    public static function locales(): array
    {
        return array_values(config('translatable.locales', [self::DEFAULT_LOCALE, 'ru', 'en']));
    }

    public static function translation(Model $record, string $attribute, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        if (in_array(HasTranslations::class, class_uses_recursive($record), true)) {
            $translation = $record->getTranslation($attribute, $locale, false);

            if (filled($translation)) {
                return $translation;
            }

            $fallback = $record->getTranslation($attribute, self::DEFAULT_LOCALE, false);

            if (filled($fallback)) {
                return $fallback;
            }
        }

        $value = $record->getAttribute($attribute);

        if (is_array($value)) {
            return Arr::first(array_filter($value, filled(...)));
        }

        return filled($value) ? (string) $value : null;
    }

    public static function applyJsonSearch(Builder $query, string $attribute, string $search): Builder
    {
        return $query->where(function (Builder $query) use ($attribute, $search): void {
            foreach (self::locales() as $locale) {
                $query->orWhere("{$attribute}->{$locale}", 'like', "%{$search}%");
            }
        });
    }

    /**
     * @param  array{name: string, label: string, type?: 'text'|'textarea', required?: bool, maxLength?: int}  $field
     */
    private static function fieldForLocale(array $field, string $locale): Component
    {
        $component = ($field['type'] ?? 'text') === 'textarea'
            ? Textarea::make("{$field['name']}.{$locale}")->rows(4)
            : TextInput::make("{$field['name']}.{$locale}");

        $component
            ->label("{$field['label']} ({$locale})")
            ->required(($field['required'] ?? false) && $locale === self::DEFAULT_LOCALE);

        if (isset($field['maxLength'])) {
            $component->maxLength($field['maxLength']);
        }

        return $component;
    }
}
