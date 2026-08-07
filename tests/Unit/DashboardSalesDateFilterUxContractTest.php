<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DashboardSalesDateFilterUxContractTest extends TestCase
{
    public function test_dashboard_date_filter_contract_is_present(): void
    {
        $root = dirname( __DIR__, 2 );
        $dashboard = file_get_contents( $root . '/resources/ts/pages/dashboard/home/ns-dashboard.vue' );
        $controller = file_get_contents( $root . '/app/Http/Controllers/DashboardController.php' );
        $salesWidget = file_get_contents( $root . '/resources/ts/widgets/ns-sale-card-widget.vue' );
        $ordersWidget = file_get_contents( $root . '/resources/ts/widgets/ns-orders-summary.vue' );
        $dragzone = file_get_contents( $root . '/resources/ts/components/ns-dragzone.vue' );
        $css = file_get_contents( $root . '/resources/css/_shared/_karlabs-brand.css' );

        self::assertStringContainsString( 'karlabs-dashboard-date-changed', $dashboard );
        self::assertStringContainsString( 'karlabs-dashboard-apply-button', $dashboard );
        self::assertStringContainsString( 'resolveDashboardDateRange', $controller );
        self::assertStringContainsString( "query( 'date' )", $controller );
        self::assertStringContainsString( 'withDashboardDate', $salesWidget );
        self::assertStringContainsString( '/api/dashboard/recent-orders', $ordersWidget );
        self::assertStringContainsString( 'xl:w-1/3', $dragzone );
        self::assertStringContainsString( 'KAR Labs POS v1.15.7', $css );
    }
}
