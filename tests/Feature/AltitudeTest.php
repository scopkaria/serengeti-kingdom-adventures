<?php

namespace Tests\Feature;

use App\Models\Mountain;
use App\Models\MountainRoute;
use App\Support\Altitude;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AltitudeTest extends TestCase
{
    use RefreshDatabase;

    public function test_metres_are_converted_to_feet_in_each_languages_number_style(): void
    {
        $this->assertSame(19341, Altitude::feet(5895));
        $this->assertSame('5,895 m / 19,341 ft', Altitude::both(5895, 'en'));
        $this->assertSame("5\u{202F}895 m / 19\u{202F}341 ft", Altitude::both(5895, 'fr'));
        $this->assertSame('5.895 m / 19.341 ft', Altitude::both(5895, 'de'));
    }

    public function test_heights_in_text_get_their_feet(): void
    {
        $this->assertSame('<p>Climb to the Lava Tower at 4,630 m (15,190 ft), then sleep at 3,960 m (12,992 ft).</p>',
            Altitude::annotate('<p>Climb to the Lava Tower at 4,630 m, then sleep at 3,960 m.</p>', 'en'));

        $this->assertSame('Entre 3.000–4.000 m (9.843–13.123 ft)', Altitude::annotate('Entre 3.000–4.000 m', 'es'));
        $this->assertSame("à 4\u{202F}630 m (15\u{202F}190 ft)", Altitude::annotate("à 4\u{202F}630 m", 'fr'));
    }

    public function test_heights_that_already_show_feet_and_other_measures_are_left_alone(): void
    {
        $unchanged = [
            '<span>5,895 m</span><span>19,341 ft</span>',
            '5,895 m / 19,341 ft',
            'A 25 m pool and a 62 km trail',
            '5,895 metres',
            '<img alt="Camp at 4,630 m" src="x.jpg">',
            '<script>var h = "4,630 m";</script>',
            '<svg><text>4,630 m</text></svg>',
        ];

        foreach ($unchanged as $html) {
            $this->assertSame($html, Altitude::annotate($html, 'en'));
        }
    }

    public function test_mountain_pages_show_heights_in_metres_and_feet(): void
    {
        $mountain = Mountain::factory()->create(['is_published' => true, 'elevation_m' => 5895, 'description' => ['en' => '<p>The crater rim is at 5,685 m.</p>']]);
        $route = MountainRoute::factory()->for($mountain)->create(['is_published' => true, 'summit_m' => 5895]);

        $this->get(route('mountains.show', $mountain->slug))
            ->assertOk()
            ->assertSee('5,685 m (18,652 ft)', false)
            ->assertSee('19,341 ft', false)
            ->assertDontSee('19,341 ft (', false);

        $this->get(route('mountains.routes.show', [$mountain->slug, $route->slug]))
            ->assertOk()
            ->assertSee('5,895 m (19,341 ft)', false);
    }
}
