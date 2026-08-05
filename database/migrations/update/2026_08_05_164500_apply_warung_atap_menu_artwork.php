<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Apply the supplied Warung Atap artwork to the existing testing dataset.
     * The migration is intentionally idempotent and becomes a no-op when the
     * dataset has not been seeded yet.
     */
    public function up(): void
    {
        $categories = [
            'WRK' => [ 'name' => 'Warkopan', 'image' => '/images/warung-atap/warkopan.jpg' ],
            'TEA' => [ 'name' => 'Tea Selection', 'image' => '/images/warung-atap/tea-selection.jpg' ],
            'CML' => [ 'name' => 'Cemilan', 'image' => '/images/warung-atap/cemilan.jpg' ],
            'KOP' => [ 'name' => 'Ngopi Serius', 'image' => '/images/warung-atap/ngopi-serius.jpg' ],
            'MLK' => [ 'name' => 'Milk Based', 'image' => '/images/warung-atap/milk-based.jpg' ],
            'MKN' => [ 'name' => 'Mengenyangkan', 'image' => '/images/warung-atap/mengenyangkan.jpg' ],
        ];

        foreach ( $categories as $code => $category ) {
            DB::table( 'nexopos_products_categories' )
                ->where( 'name', $category['name'] )
                ->update( [
                    'preview_url' => $category['image'],
                    'updated_at' => now(),
                ] );

            $products = DB::table( 'nexopos_products' )
                ->where( 'sku', 'like', sprintf( 'WA-%s-%%', $code ) )
                ->get( [ 'id', 'author_id' ] );

            foreach ( $products as $product ) {
                DB::table( 'nexopos_products_galleries' )->updateOrInsert(
                    [
                        'product_id' => $product->id,
                        'name' => 'Warung Atap category artwork',
                    ],
                    [
                        'media_id' => null,
                        'url' => $category['image'],
                        'order' => 0,
                        'featured' => true,
                        'author_id' => $product->author_id,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        DB::table( 'nexopos_products_galleries' )
            ->where( 'name', 'Warung Atap category artwork' )
            ->delete();

        DB::table( 'nexopos_products_categories' )
            ->whereIn( 'name', [
                'Warkopan',
                'Tea Selection',
                'Cemilan',
                'Ngopi Serius',
                'Milk Based',
                'Mengenyangkan',
            ] )
            ->where( 'preview_url', 'like', '/images/warung-atap/%' )
            ->update( [
                'preview_url' => null,
                'updated_at' => now(),
            ] );
    }
};
