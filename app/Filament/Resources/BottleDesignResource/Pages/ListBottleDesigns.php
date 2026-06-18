<?php

namespace App\Filament\Resources\BottleDesignResource\Pages;

use App\Filament\Resources\BottleDesignResource;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListBottleDesigns extends ListRecords
{
    protected static string $resource = BottleDesignResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
