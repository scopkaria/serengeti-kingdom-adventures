<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageBlogPage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManageBlogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_hero_content_can_be_saved_and_shows_on_the_blog_page(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageBlogPage::class)
            ->assertFormSet(['blog_hero_heading' => ManageBlogPage::defaults()['blog_hero_heading']])
            ->fillForm([
                'blog_hero_heading' => 'Stories From the Serengeti',
                'blog_hero_text' => 'Written by our guides in the field.',
                'blog_seo_title' => 'Custom Blog Title',
            ])
            ->call('save');

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('Stories From the Serengeti')
            ->assertSee('Written by our guides in the field.')
            ->assertSee('<title>Custom Blog Title', false);
    }

    public function test_the_uploaded_hero_photo_shows_on_the_blog_page(): void
    {
        Storage::fake('public');

        $media = Setting::branding()->addMedia(UploadedFile::fake()->image('blog.jpg'))->toMediaCollection('blog_hero', 'public');

        $this->get(route('blog.index'))->assertOk()->assertSee($media->getUrl('hero'), false);
    }
}
