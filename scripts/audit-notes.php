<?php

use App\Models\Note;
use Database\Seeders\Support\NoteTranslations;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$dictionary = NoteTranslations::all();
$slugs = [];

foreach (require __DIR__.'/../database/seeders/data/fragrances.php' as $fragrance) {
    foreach (['top', 'heart', 'base'] as $layer) {
        foreach ($fragrance[$layer] as $slug) {
            $slugs[$slug] = true;
        }
    }
}

$cyrillic = '/[А-Яа-яЁёӘәÖöÜüĞğŞşÇçİı]/u';
$latinAz = '/[A-Za-z]/';

echo "=== Missing from dictionary ===\n";
foreach (array_keys($slugs) as $slug) {
    if (! isset($dictionary[$slug])) {
        echo "$slug\n";
    }
}

echo "\n=== Dictionary entries with script issues ===\n";
foreach ($dictionary as $slug => $names) {
    foreach (['az', 'ru', 'en'] as $locale) {
        $value = $names[$locale] ?? '';
        if ($locale === 'az' && preg_match('/[А-Яа-яЁё]/u', $value)) {
            echo "$slug [$locale] cyrillic in az: $value\n";
        }
        if ($locale === 'en' && preg_match('/[А-Яа-яЁё]/u', $value)) {
            echo "$slug [$locale] cyrillic in en: $value\n";
        }
        if ($locale === 'ru' && $value !== '' && ! preg_match('/[А-Яа-яЁё]/u', $value) && preg_match('/[a-zA-Z]/', $value)) {
            echo "$slug [$locale] latin-only ru: $value\n";
        }
    }
}

echo "\n=== DB notes with issues ===\n";
foreach (Note::query()->orderBy('slug')->get() as $note) {
    $name = $note->getTranslations('name');
    foreach (['az', 'ru', 'en'] as $locale) {
        $value = $name[$locale] ?? '';
        if ($value === '') {
            echo "{$note->slug} [$locale] EMPTY\n";
        }
        if ($locale === 'az' && preg_match('/[А-Яа-яЁё]/u', $value)) {
            echo "{$note->slug} [$locale] cyrillic in az: $value\n";
        }
    }
}
