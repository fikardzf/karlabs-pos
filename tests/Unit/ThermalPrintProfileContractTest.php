<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ThermalPrintProfileContractTest extends TestCase
{
    public function test_printing_settings_expose_restaurant_thermal_profiles(): void
    {
        $settings = file_get_contents(
            dirname( __DIR__, 2 ) . '/app/Settings/pos/printing.php'
        );

        $this->assertStringContainsString( 'ns_pos_receipt_paper_width', $settings );
        $this->assertStringContainsString( 'ns_pos_kitchen_paper_width', $settings );
        $this->assertStringContainsString( "'80' => __( 'Thermal 80 mm", $settings );
        $this->assertStringContainsString( 'ns_pos_kitchen_ticket_copies', $settings );
        $this->assertStringContainsString( 'ns_pos_kitchen_auto_print_new_orders', $settings );
    }

    public function test_receipt_uses_configurable_thermal_width_and_logo_visibility(): void
    {
        $receipt = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/views/pages/dashboard/orders/templates/_receipt.blade.php'
        );

        $this->assertStringContainsString( 'ns_pos_receipt_paper_width', $receipt );
        $this->assertStringContainsString( 'ns_pos_receipt_density', $receipt );
        $this->assertStringContainsString( 'ns_pos_receipt_show_logo', $receipt );
        $this->assertStringContainsString( '@page { size: {{ $receiptPaperWidth }}mm auto;', $receipt );
    }

    public function test_kitchen_ticket_is_price_free_work_order_with_copy_pages(): void
    {
        $ticket = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/views/pages/dashboard/orders/templates/kitchen-ticket.blade.php'
        );

        $this->assertStringContainsString( 'Kitchen / Barista Work Order', $ticket );
        $this->assertStringContainsString( 'ns_pos_kitchen_ticket_copies', $ticket );
        $this->assertStringContainsString( 'copy-separator', $ticket );
        $this->assertStringContainsString( 'NO PRICE', $ticket );
        $this->assertStringNotContainsString( 'currency->define', $ticket );
    }

    public function test_kitchen_display_supports_automatic_new_order_printing(): void
    {
        $component = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pages/dashboard/orders/ns-kitchen-display.vue'
        );
        $pos = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pages/dashboard/pos/ns-pos.vue'
        );

        $this->assertStringContainsString( 'autoPrintNewOrders', $component );
        $this->assertStringContainsString( 'autoPrintTickets', $component );
        $this->assertStringContainsString( 'karlabs-kitchen-autoprint-frame', $component );
        $this->assertStringContainsString( 'kitchenAutoPrintEnabled', $pos );
    }
}
