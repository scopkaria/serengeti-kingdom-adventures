<?php

namespace Tests\Unit;

use App\Support\Distance;
use PHPUnit\Framework\TestCase;

class DistanceTest extends TestCase
{
    public function test_kilometres_get_miles_in_each_languages_number_style(): void
    {
        $this->assertSame('<p>A loop of about 28 km (17 mi), 6.7 km (4.2 mi) by bike.</p>', Distance::annotate('<p>A loop of about 28 km, 6.7 km by bike.</p>', 'en'));
        $this->assertSame('<p>1,200 km (746 mi)</p>', Distance::annotate('<p>1,200 km</p>', 'en'));
        $this->assertSame('<p>26,7 km (17 mi) à vélo</p>', Distance::annotate('<p>26,7 km à vélo</p>', 'fr'));
        $this->assertSame('<p>Rund 1.200 Kilometer (746 mi), 6,7 km (4,2 mi)</p>', Distance::annotate('<p>Rund 1.200 Kilometer, 6,7 km</p>', 'de'));
    }

    public function test_ranges_get_a_range_in_miles(): void
    {
        $this->assertSame('<p>5–7 km (3.1–4.3 mi)</p>', Distance::annotate('<p>5–7 km</p>', 'en'));
    }

    public function test_speeds_existing_miles_markup_and_drawings_are_left_alone(): void
    {
        $html = '<p>40 km/h, 21 km / 13 mi, 21 km (13 miles)</p><svg><text>7 km</text></svg><a title="9 km">x</a><script>let d = "5 km";</script>';

        $this->assertSame($html, Distance::annotate($html, 'en'));
    }

    public function test_miles_after_the_unit_split_by_markup_are_spotted(): void
    {
        $this->assertSame('<p><strong>21 km</strong> / 13 mi</p>', Distance::annotate('<p><strong>21 km</strong> / 13 mi</p>', 'en'));
    }
}
