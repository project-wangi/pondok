<?php

namespace App\Filament\Resources\SiteSettings\Pages;

use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Models\SiteSetting;
use Filament\Resources\Pages\EditRecord;

class EditSiteSetting extends EditRecord
{
    protected static string $resource = SiteSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $defaults = (new SiteSetting)->attributesToArray();

        foreach ([
            'foundation_name_ar', 'school_name_ma_ar', 'school_name_mts_ar', 'location_ar', 'sign_place_ar',
            'predikat_mumtaz_min', 'predikat_jayyid_jiddan_min', 'predikat_jayyid_min',
            'predikat_maqbul_min', 'predikat_dhoif_min', 'predikat_manqul_min',
        ] as $key) {
            $data[$key] ??= $defaults[$key] ?? null;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
