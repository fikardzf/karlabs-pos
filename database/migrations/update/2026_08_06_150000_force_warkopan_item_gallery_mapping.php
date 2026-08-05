<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $artworks = [
            'WA-WRK-001' => '/images/warung-atap/warkopan/es-teh.png',
            'WA-WRK-002' => '/images/warung-atap/warkopan/varian-nutrisari.png',
            'WA-WRK-003' => '/images/warung-atap/warkopan/susu-soda.png',
            'WA-WRK-004' => '/images/warung-atap/warkopan/goodday-freeze.png',
            'WA-WRK-005' => '/images/warung-atap/warkopan/goodday-cappuccino.png',
            'WA-WRK-006' => '/images/warung-atap/warkopan/teh-tarik.png',
            'WA-WRK-007' => '/images/warung-atap/warkopan/ovaltine.png',
            'WA-WRK-008' => '/images/warung-atap/warkopan/soda-badak.png',
            'WA-WRK-009' => '/images/warung-atap/warkopan/mineral.png',
        ];

        foreach ( $artworks as $sku => $url ) {
            $product = DB::table( 'nexopos_products' )
                ->where( 'sku', $sku )
                ->first([ 'id', 'author_id' ]);

            if ( ! $product ) {
                continue;
            }

            DB::table( 'nexopos_products_galleries' )
                ->where( 'product_id', $product->id )
                ->update([ 'featured' => false, 'updated_at' => now() ]);

            $existingFeatured = DB::table( 'nexopos_products_galleries' )
                ->where( 'product_id', $product->id )
                ->where( 'url', $url )
                ->first();

            if ( $existingFeatured ) {
                DB::table( 'nexopos_products_galleries' )
                    ->where( 'id', $existingFeatured->id )
                    ->update([
                        'name' => 'Warung Atap featured artwork',
                        'featured' => true,
                        'order' => 0,
                        'media_id' => null,
                        'updated_at' => now(),
                    ]);

                continue;
            }

            DB::table( 'nexopos_products_galleries' )->insert([
                'product_id' => $product->id,
                'name' => 'Warung Atap featured artwork',
                'media_id' => null,
                'url' => $url,
                'order' => 0,
                'featured' => true,
                'author_id' => $product->author_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep assets linked to avoid destructive rollback on production-like seeded data.
    }
};
