<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DashboardRealSalesConsistencyContractTest extends TestCase
{
    public function test_dashboard_sales_are_derived_from_actual_order_rows(): void
    {
        $root = dirname( __DIR__, 2 );
        $controller = file_get_contents( $root . '/app/Http/Controllers/DashboardController.php' );
        $customers = file_get_contents( $root . '/resources/ts/widgets/ns-best-customers.vue' );
        $cashiers = file_get_contents( $root . '/resources/ts/widgets/ns-best-cashiers.vue' );
        $sales = file_get_contents( $root . '/resources/ts/widgets/ns-sale-card-widget.vue' );

        self::assertStringContainsString( 'buildDashboardDayPayload', $controller );
        self::assertStringContainsString( 'getOrdersForRange', $controller );
        self::assertStringContainsString( 'sumOrderTotals', $controller );
        self::assertStringContainsString( "'_sales_source' => 'orders'", $controller );

        self::assertStringNotContainsString( "withSum( [", $controller );
        self::assertStringNotContainsString( "SUM(total) as period_sales", $controller );

        self::assertStringContainsString( 'period_orders', $customers );
        self::assertStringContainsString( 'period_orders', $cashiers );
        self::assertStringContainsString( 'Avg Order', $sales );
    }
}
