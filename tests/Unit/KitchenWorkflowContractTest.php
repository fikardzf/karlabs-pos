<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class KitchenWorkflowContractTest extends TestCase
{
    public function test_order_model_exposes_served_status_and_kitchen_timestamps(): void
    {
        $model = file_get_contents( dirname( __DIR__, 2 ) . '/app/Models/Order.php' );

        $this->assertStringContainsString( "PROCESSING_SERVED = 'served'", $model );
        $this->assertStringContainsString( "'kitchen_received_at' => 'datetime'", $model );
        $this->assertStringContainsString( "'kitchen_completed_at' => 'datetime'", $model );
    }

    public function test_kitchen_routes_and_permission_are_registered(): void
    {
        $webRoutes = file_get_contents( dirname( __DIR__, 2 ) . '/routes/web/orders.php' );
        $apiRoutes = file_get_contents( dirname( __DIR__, 2 ) . '/routes/api/orders.php' );
        $permissions = file_get_contents( dirname( __DIR__, 2 ) . '/database/permissions/orders.php' );

        $this->assertStringContainsString( '/orders/kitchen', $webRoutes );
        $this->assertStringContainsString( 'orders/kitchen/board', $apiRoutes );
        $this->assertStringContainsString( 'orders/{order}/kitchen/status', $apiRoutes );
        $this->assertStringContainsString( 'nexopos.manage.kitchen', $permissions );
    }

    public function test_kitchen_display_contains_required_workflow_actions(): void
    {
        $component = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pages/dashboard/orders/ns-kitchen-display.vue'
        );

        $this->assertStringContainsString( 'Start Preparing', $component );
        $this->assertStringContainsString( 'Mark Ready', $component );
        $this->assertStringContainsString( 'Mark Served', $component );
        $this->assertStringContainsString( 'Complete Order', $component );
        $this->assertStringContainsString( 'Kitchen ticket', $component );
        $this->assertStringContainsString( 'playNewOrderSound', $component );

        $pendingOrders = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/popups/ns-pos-pending-orders.vue'
        );
        $this->assertStringContainsString( "order.process_status === 'served'", $pendingOrders );
    }

    public function test_migration_adds_kitchen_timing_columns_and_role(): void
    {
        $migration = file_get_contents(
            dirname( __DIR__, 2 ) . '/database/migrations/update/2026_08_07_110000_add_kitchen_workflow_and_permissions.php'
        );

        $this->assertStringContainsString( 'kitchen_started_at', $migration );
        $this->assertStringContainsString( 'kitchen_ready_at', $migration );
        $this->assertStringContainsString( 'kitchen_served_at', $migration );
        $this->assertStringContainsString( 'karlabs.kitchen.staff', $migration );
    }
}
