<?php

namespace App\Filament\Admin\Resources\IklanUnggulan\Pages;

use App\Filament\Admin\Resources\IklanUnggulan\IklanUnggulanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageIklanUnggulan extends ManageRecords
{
    protected static string $resource = IklanUnggulanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah iklan unggulan')];
    }
}
