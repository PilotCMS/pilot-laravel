<?php

namespace Pilot\Laravel\Tests;

use Illuminate\Support\Facades\Blade;
use Pilot\Laravel\Support\RichText;

class RichTextTest extends TestCase
{
    public function test_native_html_is_returned_unchanged(): void
    {
        $html = '<h2>Montana</h2><p><a href="/plan">Plan a trip</a></p>';
        $this->assertSame($html, RichText::render($html));
    }

    public function test_documents_preserve_text_and_formatting_during_conversion(): void
    {
        $document = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'Montana', 'marks' => [['type' => 'bold']]],
        ]]]];
        $this->assertSame('<p><strong>Montana</strong></p>', RichText::render($document));
        $this->assertSame('', RichText::render(null));
    }

    public function test_the_blade_helper_preserves_native_html(): void
    {
        $html = Blade::render('{{ pilotRichText($content) }}', ['content' => '<p>Montana</p>']);
        $this->assertSame('<p>Montana</p>', $html);
    }

    public function test_headings_and_anchor_nodes_render_without_stopping(): void
    {
        $doc = ['content' => [['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [
            ['type' => 'anchor', 'attrs' => ['id' => 'map'], 'content' => [['type' => 'text', 'text' => 'Explore']]],
        ]]]];
        $this->assertSame("<h2 class='h2'><span id=\"map\">Explore</span></h2>", RichText::render($doc));
    }

    public function test_document_attributes_are_escaped_and_script_links_are_rejected(): void
    {
        $doc = ['content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)', 'id' => 'x" onclick="bad'], 'content' => [['type' => 'text', 'text' => 'Link']]],
        ]]]];
        $html = RichText::render($doc);
        $this->assertStringContainsString('href="#"', $html);
        $this->assertStringContainsString('id="x&quot; onclick=&quot;bad"', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }
}
