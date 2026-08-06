<?php

namespace Tests\Unit;

use App\Services\ProductModifierService;
use PHPUnit\Framework\TestCase;

class ProductModifierPresetLibraryDatasetTest extends TestCase
{
    public function test_modifier_preset_library_is_valid_and_unique(): void
    {
        $path = dirname( __DIR__, 2 ) . '/database/data/product-modifier-presets.json';
        $dataset = json_decode( file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );
        $presets = collect( $dataset['presets'] ?? [] );

        $this->assertSame( '1.14.2', $dataset['version'] );
        $this->assertGreaterThanOrEqual( 4, $presets->count() );
        $this->assertSame(
            $presets->count(),
            $presets->pluck( 'identifier' )->unique()->count()
        );

        $presets->each( function ( array $preset ) {
            $this->assertNotEmpty( $preset['identifier'] );
            $this->assertNotEmpty( $preset['name'] );
            $groups = ProductModifierService::normalizeConfiguration( $preset['groups'] ?? [] );
            $this->assertNotEmpty( $groups );
            $this->assertTrue( collect( $groups )->every(
                fn ( array $group ): bool => ! empty( $group['identifier'] )
                    && ! empty( $group['options'] )
            ) );
        } );
    }

    public function test_size_sugar_extras_preset_contains_expected_groups(): void
    {
        $path = dirname( __DIR__, 2 ) . '/database/data/product-modifier-presets.json';
        $dataset = json_decode( file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );
        $preset = collect( $dataset['presets'] )->firstWhere( 'identifier', 'size-sugar-extras' );

        $this->assertIsArray( $preset );
        $this->assertSame(
            [ 'size', 'sugar-level', 'extras' ],
            collect( $preset['groups'] )->pluck( 'identifier' )->values()->all()
        );
    }
}
