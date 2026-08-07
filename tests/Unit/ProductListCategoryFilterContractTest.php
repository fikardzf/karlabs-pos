<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ProductListCategoryFilterContractTest extends TestCase
{
    public function test_product_crud_registers_category_filter_and_compact_rows(): void
    {
        $crud = file_get_contents( dirname( __DIR__, 2 ) . '/app/Crud/ProductCrud.php' );

        $this->assertStringContainsString( "nsProductCategoryFilter", $crud );
        $this->assertStringContainsString( "karlabs-product-row", $crud );
    }

    public function test_category_filter_targets_product_category_query(): void
    {
        $component = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/components/ns-product-category-filter.vue'
        );

        $this->assertStringContainsString( '/api/categories', $component );
        $this->assertStringContainsString( 'nexopos_products.category_id', $component );
        $this->assertStringContainsString( 'queryFiltersString', $component );
    }

    public function test_product_row_options_are_icon_only_and_accessible(): void
    {
        $row = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/components/ns-table-row.vue'
        );

        $this->assertStringContainsString( 'karlabs-row-actions-label', $row );
        $this->assertStringContainsString( 'isCompactProductRow', $row );
        $this->assertStringContainsString( ':aria-label', $row );
    }
}
