<?php

namespace Tests\Feature;

use App\Filament\Resources\Downloads\Pages\CreateDownload;
use App\Models\Download;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\ResourceAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ResourcesPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Http::preventStrayRequests();
        $this->withoutDefer();
    }

    protected function logo(): Download
    {
        $download = Download::factory()->create(['title' => ['en' => 'Main Logo', 'fr' => 'Logo principal'], 'category' => 'logos', 'external_url' => null]);
        $download->addMedia(UploadedFile::fake()->image('logo.png', 800, 400))->toMediaCollection('file');

        return $download->refresh();
    }

    public function test_the_page_lists_what_can_be_downloaded_in_the_visitors_language(): void
    {
        $logo = $this->logo();
        Download::factory()->create(['title' => 'Safari Film', 'category' => 'videos']);
        Download::factory()->unpublished()->create(['title' => 'Draft Brochure']);
        Download::factory()->create(['title' => 'Nothing Attached', 'external_url' => null]);

        $this->get('/en/resources')
            ->assertOk()
            ->assertSee('Main Logo')
            ->assertSee('PNG ·')
            ->assertSee('Safari Film')
            ->assertDontSee('Draft Brochure')
            ->assertDontSee('Nothing Attached')
            ->assertSee('<link rel="canonical" href="'.url('/en/resources').'"', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('action="'.url('/en/resources/unlock').'"', false)
            ->assertSee('href="'.url("/en/resources/{$logo->id}/download").'"', false);

        // The logo's own preview is made from the image file and is public.
        $this->assertTrue($logo->file()->hasGeneratedConversion('thumb'));
        Storage::disk('local')->assertExists($logo->file()->getPathRelativeToRoot());

        $this->get('/fr/resources')
            ->assertOk()
            ->assertSee('Logo principal')
            ->assertSee('Logos, photos et vidéos à télécharger')
            ->assertDontSee('Main Logo');
    }

    public function test_a_download_without_subscribing_goes_back_to_the_form(): void
    {
        $logo = $this->logo();

        $this->get("/en/resources/{$logo->id}/download")
            ->assertRedirect(url('/en/resources?download='.$logo->id).'#unlock');

        $this->assertSame(0, $logo->refresh()->download_count);
    }

    public function test_subscribing_opens_every_download(): void
    {
        $logo = $this->logo();
        $film = Download::factory()->create(['external_url' => 'https://vimeo.com/123456']);

        $this->postJson('/fr/resources/unlock', ['name' => 'Amélie Durand', 'email' => 'Amelie@Example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Merci, Amélie. Tous les téléchargements vous sont désormais ouverts.'])
            ->assertCookie(ResourceAccess::COOKIE);

        $subscriber = Subscriber::sole();
        $this->assertSame(['amelie@example.com', 'fr', 'resources'], [$subscriber->email, $subscriber->locale, $subscriber->source]);

        $this->withCookie(ResourceAccess::COOKIE, (string) $subscriber->id);

        $this->get("/fr/resources/{$logo->id}/download")->assertOk()->assertDownload('logo.png');
        $this->get("/fr/resources/{$film->id}/download")->assertRedirect('https://vimeo.com/123456');

        $this->assertSame(1, $logo->refresh()->download_count);
    }

    public function test_existing_subscribers_keep_their_record_and_lose_access_when_they_unsubscribe(): void
    {
        $logo = $this->logo();
        $subscriber = Subscriber::factory()->create(['email' => 'jane@example.com', 'source' => 'footer']);

        $this->postJson('/en/resources/unlock', ['name' => 'Jane', 'email' => 'jane@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'Welcome back, Jane. Every download is open to you.']);

        $this->assertSame('footer', Subscriber::sole()->source);

        $subscriber->unsubscribe();

        $this->withCookie(ResourceAccess::COOKIE, (string) $subscriber->id)
            ->get("/en/resources/{$logo->id}/download")
            ->assertRedirect();
    }

    public function test_robots_and_missing_names_are_turned_away(): void
    {
        $this->postJson('/en/resources/unlock', ['name' => 'Bot', 'email' => 'bot@example.com', 'website' => 'spam'])->assertUnprocessable();
        $this->postJson('/en/resources/unlock', ['email' => 'jane@example.com'])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('subscribers', 0);
    }

    public function test_unpublished_downloads_cannot_be_downloaded(): void
    {
        $download = Download::factory()->unpublished()->create();
        $subscriber = Subscriber::factory()->create();

        $this->withCookie(ResourceAccess::COOKIE, (string) $subscriber->id)
            ->get("/en/resources/{$download->id}/download")
            ->assertNotFound();
    }

    public function test_visitors_get_the_file_in_their_language_or_else_in_english(): void
    {
        $brochure = Download::factory()->create(['title' => 'Safari Brochure', 'category' => 'brochures', 'external_url' => null]);
        $brochure->addMedia(UploadedFile::fake()->create('brochure.pdf', 200, 'application/pdf'))->toMediaCollection('file');
        $brochure->addMedia(UploadedFile::fake()->create('Brochure safaris.pdf', 200, 'application/pdf'))->toMediaCollection('file_fr');
        $this->withCookie(ResourceAccess::COOKIE, (string) Subscriber::factory()->create()->id);

        $this->get("/fr/resources/{$brochure->id}/download")->assertOk()->assertDownload('Brochure-safaris.pdf');
        $this->get("/en/resources/{$brochure->id}/download")->assertOk()->assertDownload('brochure.pdf');
        $this->get("/de/resources/{$brochure->id}/download")->assertOk()->assertDownload('brochure.pdf');
    }

    public function test_the_page_is_in_the_about_menu_and_the_sitemap(): void
    {
        $this->get('/en')->assertOk()->assertSee('Browse the media kit')->assertSee(url('/en/resources'), false);

        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/fr/resources'), false);
    }

    public function test_a_resource_is_added_in_the_admin(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateDownload::class)
            ->fillForm(['title' => 'Brand Video', 'category' => 'videos', 'external_url' => 'https://www.youtube.com/watch?v=abc123'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('Brand Video', Download::sole()->getTranslation('title', 'en'));
    }
}
