<?php

use PHPUnit\Framework\TestCase;

final class KitchenTouchScrollContractTest extends TestCase
{
    public function test_embedded_kitchen_cards_allow_vertical_touch_pan_and_scroll_chaining(): void
    {
        $css = file_get_contents(base_path('resources/css/_shared/_karlabs-brand.css'));

        $this->assertStringContainsString('KAR Labs POS v1.15.6 — Kitchen card touch-scroll chaining hotfix', $css);
        $this->assertStringContainsString('.karlabs-kitchen-items:not(.has-overflow)', $css);
        $this->assertStringContainsString('.karlabs-kitchen-items.has-overflow', $css);
        $this->assertStringContainsString('touch-action: pan-y !important;', $css);
        $this->assertStringContainsString('overscroll-behavior-y: auto !important;', $css);
    }
}
