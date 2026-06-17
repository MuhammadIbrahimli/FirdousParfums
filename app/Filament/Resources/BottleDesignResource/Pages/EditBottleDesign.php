<?php

namespace App\Filament\Resources\BottleDesignResource\Pages;

use App\Filament\Resources\BottleDesignResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBottleDesign extends EditRecord
{
    protected static string $resource = BottleDesignResource::class;

    /**
     * @return array<int, \Filament\Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
