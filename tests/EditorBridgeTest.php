<?php

namespace Pilot\Laravel\Tests;

class EditorBridgeTest extends TestCase
{
    public function test_it_forwards_the_panel_shortcut_from_an_embedded_preview(): void
    {
        $html = view('pilot::editor-bridge')->render();

        $this->assertStringContainsString("event.code !== 'Backslash'", $html);
        $this->assertStringContainsString("type: 'pilot-preview-toggle-panels'", $html);
    }

    public function test_it_patches_matching_text_fields_and_acknowledges_the_update(): void
    {
        $html = view('pilot::editor-bridge')->render();

        $this->assertStringContainsString('FIELD PATCH STORYBOARD', $html);
        $this->assertStringContainsString('element.textContent = nextValue', $html);
        $this->assertStringContainsString("type: 'pilot-preview-field-patched'", $html);
        $this->assertStringContainsString("matchMedia('(prefers-reduced-motion: reduce)')", $html);
    }
}
