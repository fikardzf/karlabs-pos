<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DATASET_PATH = 'database/data/warung-atap-menu.json';

    /**
     * Apply generated per-item artwork for Tea Selection, Cemilan,
     * Ngopi Serius, Milk Based, and Mengenyangkan products.
     */
    public function up(): void
    {
        $datasetPath = base_path( self::DATASET_PATH );

        if ( ! is_file( $datasetPath ) ) {
            return;
        }

        $dataset = json_decode( file_get_contents( $datasetPath ), true );

        if ( empty( $dataset['categories'] ) || ! is_array( $dataset['categories'] ) ) {
            return;
        }

        foreach ( $dataset['categories'] as $category ) {
            if ( empty( $category['code'] ) || empty( $category['items'] ) || ! is_array( $category['items'] ) ) {
                continue;
            }

            foreach ( $category['items'] as $index => $item ) {
                $image = $item['image'] ?? null;

                if ( ! is_string( $image ) || ! str_starts_with( $image, '/images/warung-atap/' ) ) {
                    continue;
                }

                $sequence = str_pad( (string) ( $index + 1 ), 3, '0', STR_PAD_LEFT );
                $sku = sprintf( 'WA-%s-%s', $category['code'], $sequence );

                $product = DB::table( 'nexopos_products' )
                    ->where( 'sku', $sku )
                    ->first( [ 'id', 'author_id' ] );

                if ( ! $product ) {
                    continue;
                }

                $gallery = DB::table( 'nexopos_products_galleries' )
                    ->where( 'product_id', $product->id )
                    ->orderByDesc( 'featured' )
                    ->orderBy( 'id' )
                    ->first();

                if ( $gallery ) {
                    DB::table( 'nexopos_products_galleries' )
                        ->where( 'id', $gallery->id )
                        ->update( [
                            'name' => 'Warung Atap featured artwork',
                            'url' => $image,
                            'featured' => true,
                            'order' => 0,
                            'media_id' => null,
                            'updated_at' => now(),
                        ] );
                } else {
                    DB::table( 'nexopos_products_galleries' )
                        ->insert( [
                            'product_id' => $product->id,
                            'name' => 'Warung Atap featured artwork',
                            'media_id' => null,
                            'url' => $image,
                            'order' => 0,
                            'featured' => true,
                            'author_id' => $product->author_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ] );
                }
            }
        }
    }

    public function down(): void
    {
        DB::table( 'nexopos_products_galleries' )
            ->whereIn( 'product_id', function ( $query ) {
                $query->select( 'id' )
                    ->from( 'nexopos_products' )
                    ->where( function ( $subQuery ) {
                        $subQuery->where( 'sku', 'like', 'WA-TEA-%' )
                            ->orWhere( 'sku', 'like', 'WA-CML-%' )
                            ->orWhere( 'sku', 'like', 'WA-KOP-%' )
                            ->orWhere( 'sku', 'like', 'WA-MLK-%' )
                            ->orWhere( 'sku', 'like', 'WA-MKN-%' );
                    } );
            } )
            ->where( function ( $query ) {
                $query->where( 'url', 'like', '/images/warung-atap/tea-selection/%' )
                    ->orWhere( 'url', 'like', '/images/warung-atap/cemilan/%' )
                    ->orWhere( 'url', 'like', '/images/warung-atap/ngopi-serius/%' )
                    ->orWhere( 'url', 'like', '/images/warung-atap/milk-based/%' )
                    ->orWhere( 'url', 'like', '/images/warung-atap/mengenyangkan/%' );
            } )
            ->delete();
    }
};
