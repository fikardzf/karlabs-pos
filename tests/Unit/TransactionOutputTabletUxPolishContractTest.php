<?php

namespace Tests\Unit;

use Tests\TestCase;

class TransactionOutputTabletUxPolishContractTest extends TestCase
{
    public function test_receipt_print_is_centered_on_wider_test_paper(): void
    {
        $css = file_get_contents(resource_path('css/_shared/_karlabs-brand.css'));

        $this->assertStringContainsString('KAR Labs POS v1.15.5', $css);
        $this->assertStringContainsString('justify-content: center !important', $css);
        $this->assertStringContainsString('flex: 0 0 var(--karlabs-receipt-width, 80mm) !important', $css);
    }

    public function test_kitchen_ticket_uses_centered_print_sheet_and_compact_note(): void
    {
        $template = file_get_contents(resource_path('views/pages/dashboard/orders/templates/kitchen-ticket.blade.php'));

        $this->assertStringContainsString('width: 100% !important', $template);
        $this->assertStringContainsString('margin-left: auto !important', $template);
        $this->assertStringContainsString('font-size: 10.5px', $template);
        $this->assertStringNotContainsString('html, body { width: {{ $paperWidth }}mm;', $template);
    }

    public function test_modifier_popup_reserves_a_visible_tablet_footer(): void
    {
        $component = file_get_contents(resource_path('ts/popups/ns-pos-product-modifier-popup.vue'));
        $css = file_get_contents(resource_path('css/_shared/_karlabs-brand.css'));

        $this->assertStringContainsString('karlabs-modifier-scroll-area', $component);
        $this->assertStringContainsString('karlabs-modifier-footer', $component);
        $this->assertStringContainsString('100dvh', $css);
        $this->assertStringContainsString('.karlabs-modifier-footer', $css);
    }

    public function test_tablet_cash_calculator_keeps_desktop_geometry(): void
    {
        $css = file_get_contents(resource_path('css/_shared/_karlabs-brand.css'));

        $this->assertStringContainsString('grid-template-columns: minmax(0, 1fr) clamp(8.75rem, 16.5%, 10rem) !important', $css);
        $this->assertStringContainsString('grid-template-rows: repeat(4, minmax(2.35rem, 1fr)) !important', $css);
    }
}
