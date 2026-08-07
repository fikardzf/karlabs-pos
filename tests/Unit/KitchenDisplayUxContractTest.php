<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class KitchenDisplayUxContractTest extends TestCase
{
    public function test_pos_exposes_embedded_kitchen_urls_and_orders_button_switches_workspace(): void
    {
        $controller = file_get_contents(
            dirname( __DIR__, 2 ) . '/app/Http/Controllers/Dashboard/OrdersController.php'
        );
        $pos = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pages/dashboard/pos/ns-pos.vue'
        );
        $posInit = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pos-init.ts'
        );
        $ordersButton = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pages/dashboard/pos/header-buttons/ns-pos-pending-orders-button.vue'
        );

        $this->assertStringContainsString( "'kitchen_board_url'", $controller );
        $this->assertStringContainsString( "'kitchen_status_url_template'", $controller );
        $this->assertStringContainsString( "'kitchen_ticket_url_template'", $controller );
        $this->assertStringContainsString( 'karlabs-pos-view-slider', $pos );
        $this->assertStringContainsString( '<ns-kitchen-display', $pos );
        $this->assertStringContainsString( "'karlabs:pos-workspace'", $ordersButton );
        $this->assertStringContainsString( "view: 'kitchen'", $ordersButton );
        $this->assertStringNotContainsString( 'nsPosKitchenDisplayButton,', $posInit );
    }

    public function test_kitchen_cards_use_scrollable_menu_area_for_more_than_five_items(): void
    {
        $component = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pages/dashboard/orders/ns-kitchen-display.vue'
        );
        $css = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/css/_shared/_karlabs-brand.css'
        );

        $this->assertStringContainsString( "order.products.length > 5", $component );
        $this->assertStringContainsString( 'karlabs-kitchen-item-count', $component );
        $this->assertStringContainsString( 'height: 23.5rem', $css );
        $this->assertStringContainsString( 'overflow-y: auto', $css );
        $this->assertStringContainsString( 'height: 37rem', $css );
        $this->assertStringContainsString( 'is-embedded', $component );
        $this->assertStringContainsString( 'height: 16.1rem', $css );
    }

    public function test_pos_header_uses_dashboard_green_identity(): void
    {
        $css = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/css/_shared/_karlabs-brand.css'
        );

        $this->assertStringContainsString(
            '.karlabs-pos-workspace .karlabs-pos-header-actions .ns-button.default > button',
            $css
        );
        $this->assertStringContainsString( 'background: var(--karlabs-green) !important', $css );
    }
}
