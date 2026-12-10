<?php

namespace App\Filament\Resources\EmailCampaigns\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\EmailCampaigns\EmailCampaignResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmailCampaign extends CreateRecord
{
    use AttachesPendingMedia;

    protected static string $resource = EmailCampaignResource::class;

    /**
     * Saved as a draft; it is sent from the edit page, after a test email.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
