<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageInterfaceText;
use App\Models\User;
use App\Support\Translation\InterfaceStrings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageInterfaceTextTest extends TestCase
{
    use RefreshDatabase;

    public function test_interface_text_can_be_edited_and_restored_without_touching_the_language_files(): void
    {
        $this->actingAs(User::factory()->create());
        $file = file_get_contents(InterfaceStrings::path('fr'));
        $id = md5('Send My Request');

        Livewire::test(ManageInterfaceText::class)
            ->call('switchLocale', 'fr')
            ->set('search', 'Send My Request')
            ->assertSet("edits.{$id}", 'Envoyer ma demande')
            ->set("edits.{$id}", 'Envoyer ma demande de voyage')
            ->call('save');

        $this->get('/fr/plan-safari')->assertSee('Envoyer ma demande de voyage');
        $this->get('/en/plan-safari')->assertSee('Send My Request');
        $this->assertSame($file, file_get_contents(InterfaceStrings::path('fr')));

        Livewire::test(ManageInterfaceText::class)
            ->call('switchLocale', 'fr')
            ->set('search', 'Send My Request')
            ->call('restore', $id);

        $this->get('/fr/plan-safari')->assertSee('Envoyer ma demande')->assertDontSee('Envoyer ma demande de voyage');
    }

    public function test_english_wording_can_be_adjusted_too(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageInterfaceText::class)
            ->call('switchLocale', 'en')
            ->set('search', 'Send My Request')
            ->set('edits.'.md5('Send My Request'), 'Send My Safari Request')
            ->call('save');

        $this->get('/en/plan-safari')->assertSee('Send My Safari Request');
    }
}
