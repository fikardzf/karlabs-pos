<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class CoffeeShopModifierPresetDatasetTest extends TestCase
{
    public function test_warung_atap_modifier_presets_cover_the_customizable_menu(): void
    {
        $path = dirname( __DIR__, 2 ) . '/database/data/warung-atap-modifiers.json';
        $dataset = json_decode( file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );
        $products = collect( $dataset['products'] );

        $this->assertSame( '1.14.0', $dataset['version'] );
        $this->assertCount( 41, $products );
        $this->assertTrue( $products->keys()->every(
            fn ( string $sku ): bool => str_starts_with( $sku, 'WA-' )
        ) );
        $this->assertTrue( $products->every(
            fn ( array $product ): bool => ! empty( $product['groups'] )
                && collect( $product['groups'] )->every(
                    fn ( array $group ): bool => ! empty( $group['identifier'] )
                        && ! empty( $group['options'] )
                )
        ) );
    }
}
