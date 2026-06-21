<?php

namespace App\Filament\Resources\BottleDesignResource\Pages;

use App\Filament\Resources\BottleDesignResource;
use App\Models\BottleDesign;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditBottleDesign extends EditRecord
{
    protected static string $resource = BottleDesignResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->modalDescription(fn (): ?string => BottleDesignResource::deleteConfirmationDescription(
                    $this->getRecord() instanceof BottleDesign ? $this->getRecord() : null,
                )),
        ];
    }
}
