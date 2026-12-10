<?php

namespace Tests\Feature;

use App\Support\Translation\InterfaceStrings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceTranslationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_interface_string_is_translated_into_every_language(): void
    {
        foreach (['fr', 'de', 'es'] as $locale) {
            $this->assertSame([], InterfaceStrings::missing($locale), "Untranslated interface text in lang/{$locale}.json");
        }
    }

    public function test_translations_keep_their_placeholders(): void
    {
        foreach (['fr', 'de', 'es'] as $locale) {
            foreach (InterfaceStrings::translations($locale) as $english => $translation) {
                preg_match_all('/:[a-z]+/', $english, $expected);
                preg_match_all('/:[a-z]+/', $translation, $actual);
                sort($expected[0]);
                sort($actual[0]);

                $this->assertSame($expected[0], $actual[0], "[{$locale}] placeholders differ for: {$english}");
            }
        }
    }

    public function test_pages_render_in_the_visitors_language(): void
    {
        $this->get('/fr/plan-safari')
            ->assertOk()
            ->assertSee('Planifier votre safari')
            ->assertSee('Envoyer ma demande')
            ->assertSee('Appel ou WhatsApp')
            ->assertDontSee('Send My Request');

        $this->get('/de/plan-safari')->assertOk()->assertSee('Anfrage senden');
        $this->get('/es/plan-safari')->assertOk()->assertSee('Enviar mi solicitud');
        $this->get('/en/plan-safari')->assertOk()->assertSee('Send My Request');
    }
}
