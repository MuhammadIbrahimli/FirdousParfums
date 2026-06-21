<?php

namespace App\Filament\Support;

use App\Support\MediaUrl;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Columns\ImageColumn;
use Illuminate\Filesystem\FilesystemAdapter;

final class MediaFields
{
    public static function coverUpload(string $field): FileUpload
    {
        return self::configureUpload(
            FileUpload::make($field)
                ->image()
                ->imageEditor(),
        );
    }

    public static function configureUpload(FileUpload $upload): FileUpload
    {
        return $upload
            ->disk('public')
            ->visibility('public')
            ->fetchFileInformation(false)
            ->getUploadedFileUsing(static function (FileUpload $component, string $file, string|array|null $storedFileNames): ?array {
                /** @var FilesystemAdapter $storage */
                $storage = $component->getDisk();

                if (! $storage->exists($file)) {
                    return null;
                }

                $name = $component->isMultiple()
                    ? ($storedFileNames[$file] ?? null)
                    : $storedFileNames;

                return [
                    'name' => $name ?? basename($file),
                    'size' => 0,
                    'type' => null,
                    'url' => self::previewUrl($file),
                ];
            });
    }

    public static function imageColumn(string $field): ImageColumn
    {
        return ImageColumn::make($field)
            ->getStateUsing(static fn ($record): ?string => self::previewUrl($record->{$field} ?? null))
            ->square();
    }

    /**
     * Build a browser-ready URL that works regardless of APP_URL host mismatches.
     */
    public static function previewUrl(?string $path): ?string
    {
        $resolved = MediaUrl::resolve($path);

        if ($resolved === null) {
            return null;
        }

        if (str_starts_with($resolved, 'http://') || str_starts_with($resolved, 'https://')) {
            return $resolved;
        }

        if (app()->runningInConsole()) {
            return url($resolved);
        }

        return request()->getSchemeAndHttpHost().$resolved;
    }
}
