<?php

namespace Tests\Unit;

use App\Services\TireSizeParser;
use Tests\TestCase;

class TireSizeParserTest extends TestCase
{
    public function test_parses_size_and_computes_volume(): void
    {
        $parser = new TireSizeParser();

        $dimensions = $parser->parse('80/90-14');

        $this->assertNotNull($dimensions);
        $this->assertEqualsWithDelta(80.0, $dimensions['width_mm'], 0.01);
        $this->assertEqualsWithDelta(90.0, $dimensions['aspect_ratio'], 0.01);
        $this->assertEqualsWithDelta(14.0, $dimensions['rim_inch'], 0.01);

        // Diameter luar = 14 x 25,4 + 2 x 80 x 90 / 100 = 499,6 mm.
        $this->assertEqualsWithDelta(499.6, $dimensions['outer_diameter_mm'], 0.01);

        // Volume silinder = pi x r^2 x lebar.
        $expectedVolume = pi() * (0.4996 / 2) ** 2 * 0.08;
        $this->assertEqualsWithDelta($expectedVolume, $dimensions['volume_m3'], 0.000001);
    }

    public function test_rejects_invalid_size(): void
    {
        $parser = new TireSizeParser();

        $this->assertNull($parser->parse('ban bagus'));
        $this->assertNull($parser->parse(null));
        $this->assertNull($parser->parse(''));
        $this->assertFalse($parser->isValid('80-14'));
    }
}
