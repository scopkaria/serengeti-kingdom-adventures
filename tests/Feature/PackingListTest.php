<?php

namespace Tests\Feature;

use App\Filament\Pages\ManagePackingList;
use App\Mail\PackingGuide;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\PackingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PackingListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();
        Http::preventStrayRequests();
        $this->withoutDefer();
    }

    protected function uploadPdf(): void
    {
        Storage::disk('local')->put('downloads/guide.pdf', '%PDF-1.4 packing guide');
        Setting::set(PackingList::PDF_SETTING, 'downloads/guide.pdf');
    }

    public function test_the_page_lists_every_item_in_the_visitors_language(): void
    {
        $this->get('/en/kilimanjaro-packing-list')
            ->assertOk()
            ->assertSee('Kilimanjaro Packing List')
            ->assertSee('Waterproof hiking boots with ankle support')
            ->assertSee('Summit night: what you wear and carry')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('action="'.url('/en/kilimanjaro-packing-list/guide').'"', false);

        $this->get('/de/kilimanjaro-packing-list')
            ->assertOk()
            ->assertSee('Kilimandscharo-Packliste')
            ->assertSee('Wasserdichte Wanderschuhe mit Knöchelstütze')
            ->assertDontSee('Waterproof hiking boots with ankle support');
    }

    public function test_the_menu_shows_the_packing_list_with_a_free_pdf_badge(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('Packing List')
            ->assertSee('Free PDF')
            ->assertSee(url('/en/kilimanjaro-packing-list').'#free-guide', false);
    }

    public function test_leaving_a_name_and_email_sends_the_pdf_and_subscribes(): void
    {
        $this->uploadPdf();

        $response = $this->postJson('/fr/kilimanjaro-packing-list/guide', ['name' => 'Amélie Durand', 'email' => 'Amelie@Example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Le guide est en route vers amelie@example.com. Vous pouvez aussi le télécharger dès maintenant.']);

        $subscriber = Subscriber::sole();
        $this->assertSame(['amelie@example.com', 'Amélie Durand', 'fr', 'packing_list'], [$subscriber->email, $subscriber->name, $subscriber->locale, $subscriber->source]);

        Mail::assertSent(PackingGuide::class, fn (PackingGuide $mail) => $mail->hasTo('amelie@example.com')
            && $mail->locale === 'fr'
            && count($mail->attachments()) === 1);

        // The link works, and only while it is signed.
        $this->get($response->json('download_url'))->assertOk()->assertDownload(PackingList::PDF_NAME);
        $this->get('/fr/kilimanjaro-packing-list/guide.pdf')->assertForbidden();
    }

    public function test_an_existing_subscriber_gets_the_guide_without_a_second_record(): void
    {
        $this->uploadPdf();
        Subscriber::factory()->create(['email' => 'jane@example.com', 'source' => 'footer']);

        $this->postJson('/en/kilimanjaro-packing-list/guide', ['name' => 'Jane', 'email' => 'jane@example.com'])->assertOk();

        $this->assertSame('footer', Subscriber::sole()->source);
        Mail::assertSent(PackingGuide::class);
    }

    public function test_asking_again_with_the_same_email_gives_the_download_without_a_second_email(): void
    {
        $this->uploadPdf();

        $this->postJson('/en/kilimanjaro-packing-list/guide', ['name' => 'Jane Mwangi', 'email' => 'jane@example.com'])
            ->assertOk()
            ->assertJson(['returning' => false]);

        $this->postJson('/en/kilimanjaro-packing-list/guide', ['name' => 'Jane', 'email' => ' JANE@example.com '])
            ->assertOk()
            ->assertJson(['returning' => true, 'message' => 'Welcome back, Jane. Your guide is ready to download.'])
            ->assertJsonPath('download_url', fn (?string $url) => str_contains((string) $url, '/en/kilimanjaro-packing-list/guide.pdf'));

        $this->assertSame(1, Subscriber::count());
        $this->assertSame('Jane Mwangi', Subscriber::sole()->name);
        Mail::assertSent(PackingGuide::class, 1);
    }

    public function test_the_page_remembers_visitors_who_already_have_the_guide(): void
    {
        $this->get('/en/kilimanjaro-packing-list')
            ->assertOk()
            ->assertSee("localStorage.getItem('es_packing_guide')", false)
            ->assertSee('You already have the guide – download it again below.')
            ->assertSee('Use another email');
    }

    public function test_without_a_pdf_the_email_links_to_the_page_and_there_is_no_download(): void
    {
        $this->postJson('/en/kilimanjaro-packing-list/guide', ['name' => 'Jane', 'email' => 'jane@example.com'])
            ->assertOk()
            ->assertJson(['download_url' => null]);

        Mail::assertSent(PackingGuide::class, fn (PackingGuide $mail) => $mail->attachments() === [] && str_contains($mail->render(), url('/en/kilimanjaro-packing-list')));
    }

    public function test_robots_and_missing_names_are_turned_away(): void
    {
        $this->postJson('/en/kilimanjaro-packing-list/guide', ['name' => 'Bot', 'email' => 'bot@example.com', 'website' => 'spam'])->assertUnprocessable();
        $this->postJson('/en/kilimanjaro-packing-list/guide', ['email' => 'jane@example.com'])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('subscribers', 0);
        Mail::assertNothingSent();
    }

    public function test_the_pdf_is_uploaded_in_the_admin(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManagePackingList::class)
            ->set('data.pdf', UploadedFile::fake()->create('guide.pdf', 500, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(PackingList::hasPdf());
        $this->assertStringStartsWith('downloads/', Setting::get(PackingList::PDF_SETTING));
    }
}
