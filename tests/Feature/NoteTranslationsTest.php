<?php

namespace Tests\Feature;

use Database\Seeders\Support\NoteTranslations;
use Tests\TestCase;

class NoteTranslationsTest extends TestCase
{
    /** @var array<int, string> */
    private array $latinRussianSlugs = [
        'iso_e_super',
    ];

    public function test_all_fragrance_note_slugs_have_complete_translations(): void
    {
        $dictionary = NoteTranslations::all();
        $slugs = [];

        foreach (require database_path('seeders/data/fragrances.php') as $fragrance) {
            foreach (['top', 'heart', 'base'] as $layer) {
                foreach ($fragrance[$layer] as $slug) {
                    $slugs[$slug] = true;
                }
            }
        }

        foreach (array_keys($slugs) as $slug) {
            $this->assertArrayHasKey($slug, $dictionary, "Missing translation for note slug [{$slug}].");

            foreach (['az', 'ru', 'en'] as $locale) {
                $value = $dictionary[$slug][$locale] ?? '';
                $this->assertNotSame('', $value, "Empty {$locale} translation for [{$slug}].");
            }

            $this->assertDoesNotMatchRegularExpression(
                '/[А-Яа-яЁё]/u',
                $dictionary[$slug]['az'],
                "Azerbaijani translation for [{$slug}] must not contain Cyrillic characters.",
            );

            if (! in_array($slug, $this->latinRussianSlugs, true)) {
                $this->assertMatchesRegularExpression(
                    '/[А-Яа-яЁё]/u',
                    $dictionary[$slug]['ru'],
                    "Russian translation for [{$slug}] should be in Cyrillic.",
                );
            }
        }
    }
}
