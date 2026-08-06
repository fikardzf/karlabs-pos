<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if ( Schema::hasTable( 'nexopos_products' ) && ! Schema::hasColumn( 'nexopos_products', 'modifier_groups' ) ) {
            Schema::table( 'nexopos_products', function ( Blueprint $table ): void {
                $table->longText( 'modifier_groups' )->nullable()->after( 'description' );
            } );
        }

        if ( Schema::hasTable( 'nexopos_orders_products' ) ) {
            Schema::table( 'nexopos_orders_products', function ( Blueprint $table ): void {
                if ( ! Schema::hasColumn( 'nexopos_orders_products', 'modifiers' ) ) {
                    $table->longText( 'modifiers' )->nullable()->after( 'unit_name' );
                }

                if ( ! Schema::hasColumn( 'nexopos_orders_products', 'modifier_signature' ) ) {
                    $table->text( 'modifier_signature' )->nullable()->after( 'modifiers' );
                }

                if ( ! Schema::hasColumn( 'nexopos_orders_products', 'modifier_total' ) ) {
                    $table->decimal( 'modifier_total', 18, 5 )->default( 0 )->after( 'modifier_signature' );
                }

                if ( ! Schema::hasColumn( 'nexopos_orders_products', 'base_unit_price' ) ) {
                    $table->decimal( 'base_unit_price', 18, 5 )->default( 0 )->after( 'modifier_total' );
                }

                if ( ! Schema::hasColumn( 'nexopos_orders_products', 'kitchen_note' ) ) {
                    $table->string( 'kitchen_note', 190 )->nullable()->after( 'base_unit_price' );
                }
            } );
        }

        $datasetPath = database_path( 'data/warung-atap-modifiers.json' );

        if ( ! is_file( $datasetPath ) || ! Schema::hasTable( 'nexopos_products' ) ) {
            return;
        }

        $dataset = json_decode( file_get_contents( $datasetPath ), true );

        foreach ( $dataset['products'] ?? [] as $sku => $configuration ) {
            DB::table( 'nexopos_products' )
                ->where( 'sku', $sku )
                ->update( [
                    'modifier_groups' => json_encode( $configuration['groups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
                    'updated_at' => now(),
                ] );
        }
    }

    public function down(): void
    {
        if ( Schema::hasTable( 'nexopos_products' ) && Schema::hasColumn( 'nexopos_products', 'modifier_groups' ) ) {
            Schema::table( 'nexopos_products', function ( Blueprint $table ): void {
                $table->dropColumn( 'modifier_groups' );
            } );
        }

        if ( Schema::hasTable( 'nexopos_orders_products' ) ) {
            $columns = collect( [
                'modifiers',
                'modifier_signature',
                'modifier_total',
                'base_unit_price',
                'kitchen_note',
            ] )->filter( fn ( string $column ): bool => Schema::hasColumn( 'nexopos_orders_products', $column ) )->all();

            if ( $columns !== [] ) {
                Schema::table( 'nexopos_orders_products', function ( Blueprint $table ) use ( $columns ): void {
                    $table->dropColumn( $columns );
                } );
            }
        }
    }
};
