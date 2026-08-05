<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class WarungAtapMenuDatasetTest extends TestCase
{
    public function test_warung_atap_dataset_is_complete_and_uses_idr_prices(): void
    {
        $path = dirname( __DIR__, 2 ) . '/database/data/warung-atap-menu.json';
        $dataset = json_decode( file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );

        $this->assertSame( 'IDR', $dataset['currency'] );
        $this->assertCount( 6, $dataset['categories'] );
        $this->assertTrue( collect( $dataset['categories'] )->every(
            fn ( array $category ): bool => isset( $category['image'] )
                && str_starts_with( $category['image'], '/images/warung-atap/' )
        ) );

        $items = collect( $dataset['categories'] )->flatMap( fn ( array $category ) => $category['items'] );

        $this->assertCount( 44, $items );
        $this->assertSame( 6000, $items->firstWhere( 'name', 'Es Teh' )['price'] );
        $this->assertSame( 22000, $items->firstWhere( 'name', 'Nasi Ayam Pop' )['price'] );
        $this->assertTrue( $items->every(
            fn ( array $item ): bool => is_int( $item['price'] ) && $item['price'] >= 5000
        ) );
    }
}
