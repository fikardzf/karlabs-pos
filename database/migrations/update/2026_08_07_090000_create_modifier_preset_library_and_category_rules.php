<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if ( ! Schema::hasTable( 'nexopos_product_modifier_presets' ) ) {
            Schema::create( 'nexopos_product_modifier_presets', function ( Blueprint $table ): void {
                $table->id();
                $table->string( 'identifier', 120 )->unique();
                $table->string( 'name', 120 );
                $table->string( 'description', 255 )->nullable();
                $table->string( 'icon', 80 )->default( 'la-sliders-h' );
                $table->longText( 'groups' );
                $table->unsignedBigInteger( 'author_id' )->nullable()->index();
                $table->timestamps();
            } );
        }

        if ( ! Schema::hasTable( 'nexopos_product_modifier_category_rules' ) ) {
            Schema::create( 'nexopos_product_modifier_category_rules', function ( Blueprint $table ): void {
                $table->id();
                $table->unsignedBigInteger( 'category_id' )->unique();
                $table->string( 'preset_identifier', 120 )->index();
                $table->string( 'strategy', 20 )->default( 'replace' );
                $table->boolean( 'enabled' )->default( true );
                $table->unsignedBigInteger( 'author_id' )->nullable()->index();
                $table->timestamps();
            } );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists( 'nexopos_product_modifier_category_rules' );
        Schema::dropIfExists( 'nexopos_product_modifier_presets' );
    }
};
