<?php

namespace Pilot\Laravel\Tests;

class ContentLinkTest extends TestCase
{
    public function test_links_normalize_native_and_nested_values(): void
    {
        $this->assertSame('/cities/helena', pilotLink(['url' => ['href' => 'cities/helena', 'target' => '_blank']]));
        $this->assertSame('_blank', pilotLinkTarget(['url' => ['href' => 'cities/helena', 'target' => '_blank']]));
        $this->assertSame('#', pilotLink(null));
        $this->assertSame('_self', pilotLinkTarget('/plan'));
    }

    public function test_tracking_preserves_existing_queries_and_fragments(): void
    {
        $this->assertSame('/plan?region=west&utm_medium=button#details', pilotLink('plan?region=west#details', ['utm_medium' => 'button']));
        $this->assertSame('mailto:hello@example.com', pilotLink('mailto:hello@example.com', ['utm_medium' => 'button']));
        $this->assertSame('#map', pilotLink('#map', ['utm_medium' => 'button']));
        $this->assertSame('https://example.com/?a=2#map', pilotLink('https://example.com/?a=1#map', ['a' => 2]));
    }
}
