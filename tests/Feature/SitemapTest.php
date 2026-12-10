<?php

namespace Tests\Feature;

use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use XSLTProcessor;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_links_to_its_stylesheet(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<?xml-stylesheet type="text/xsl" href="'.route('sitemap.stylesheet').'"?>', false);
    }

    public function test_stylesheet_renders_the_sitemap_as_a_readable_page(): void
    {
        $stylesheet = $this->get('/sitemap.xsl')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/xsl; charset=UTF-8')
            ->getContent();

        $xsl = new DOMDocument;
        $this->assertTrue($xsl->loadXML($stylesheet));

        $sitemap = new DOMDocument;
        $sitemap->loadXML($this->get('/sitemap.xml')->getContent());

        $processor = new XSLTProcessor;
        $processor->importStylesheet($xsl);
        $html = $processor->transformToXml($sitemap);

        $this->assertStringContainsString('XML Sitemap', $html);
        $this->assertStringContainsString('href="'.route('tours.index').'"', $html);
    }
}
