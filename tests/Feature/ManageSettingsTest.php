<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Livewire\MediaLibraryPicker;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManageSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_can_be_saved(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->fillForm(['contact_phone' => '+255 111 222 333'])
            ->call('save');

        $this->assertSame('+255 111 222 333', Setting::get('contact_phone'));
    }

    public function test_a_logo_uploaded_through_the_picker_becomes_the_site_logo(): void
    {
        Storage::fake('public');

        $this->actingAs(User::factory()->create());

        $branding = Setting::branding();

        Livewire::test(MediaLibraryPicker::class, [
            'targetType' => Setting::class,
            'targetId' => $branding->id,
            'targetCollection' => 'logo',
        ])
            ->set('uploads', [UploadedFile::fake()->image('logo.png')])
            ->call('confirm');

        $this->assertCount(1, $branding->fresh()->getMedia('logo'));
        $this->assertNotEmpty(Setting::logoUrl());
    }
}
