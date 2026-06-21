<?php

namespace App\Console\Commands;

use App\Models\Note;
use Database\Seeders\Support\NoteTranslations;
use Illuminate\Console\Command;

class SyncNoteTranslationsCommand extends Command
{
    protected $signature = 'notes:sync-translations';

    protected $description = 'Sync note display names from the translation dictionary';

    public function handle(): int
    {
        $dictionary = NoteTranslations::all();
        $updated = 0;
        $missing = [];

        Note::query()
            ->orderBy('slug')
            ->each(function (Note $note) use ($dictionary, &$updated, &$missing): void {
                if (! isset($dictionary[$note->slug])) {
                    $missing[] = $note->slug;

                    return;
                }

                $note->update(['name' => $dictionary[$note->slug]]);
                $updated++;
            });

        $this->info("Updated {$updated} notes.");

        if ($missing !== []) {
            $this->warn('Missing dictionary entries: '.implode(', ', $missing));
        }

        return self::SUCCESS;
    }
}
