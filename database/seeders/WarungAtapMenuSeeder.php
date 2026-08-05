<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductGallery;
use App\Models\ProductUnitQuantity;
use App\Models\Role;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WarungAtapMenuSeeder extends Seeder
{
    private const DATASET_PATH = 'database/data/warung-atap-menu.json';

    /**
     * Seed the complete Warung Atap testing menu.
     *
     * This seeder is idempotent: products are matched by deterministic SKU,
     * so running it again updates the dataset rather than creating duplicates.
     */
    public function run(): void
    {
        $dataset = $this->loadDataset();
        $authorId = $this->resolveAuthorId();
        [ $unitGroup, $unit ] = $this->resolveSellingUnit( $authorId );

        DB::transaction( function () use ( $dataset, $authorId, $unitGroup, $unit ) {
            foreach ( $dataset['categories'] as $categoryIndex => $categoryData ) {
                $category = ProductCategory::updateOrCreate(
                    [ 'name' => $categoryData['name'] ],
                    [
                        'author_id' => $authorId,
                        'description' => 'Warung Atap menu testing dataset.',
                        'parent_id' => null,
                        'displays_on_pos' => true,
                        'position' => $categoryIndex + 1,
                        'preview_url' => $categoryData['image'],
                    ]
                );

                foreach ( $categoryData['items'] as $itemIndex => $item ) {
                    $sequence = str_pad( (string) ( $itemIndex + 1 ), 3, '0', STR_PAD_LEFT );
                    $sku = sprintf( 'WA-%s-%s', $categoryData['code'], $sequence );
                    $barcode = sprintf( 'WARUNG-ATAP-%s-%s', $categoryData['code'], $sequence );
                    $price = (float) $item['price'];

                    $product = Product::updateOrCreate(
                        [ 'sku' => $sku ],
                        [
                            'name' => $item['name'],
                            'product_type' => 'product',
                            'type' => Product::TYPE_DEMATERIALIZED,
                            'status' => Product::STATUS_AVAILABLE,
                            'stock_management' => Product::STOCK_MANAGEMENT_DISABLED,
                            'barcode' => $barcode,
                            'barcode_type' => 'code128',
                            'description' => sprintf(
                                'Warung Atap testing menu — %s. Price: Rp%s.',
                                $categoryData['name'],
                                number_format( $price, 0, ',', '.' )
                            ),
                            'category_id' => $category->id,
                            'unit_group' => $unitGroup->id,
                            'tax_type' => null,
                            'tax_group_id' => null,
                            'tax_value' => 0,
                            'accurate_tracking' => false,
                            'auto_cogs' => false,
                            'on_expiration' => Product::EXPIRES_ALLOW_SALES,
                            'expires' => false,
                            'searchable' => true,
                            'pinned' => false,
                            'position' => $itemIndex + 1,
                            'author_id' => $authorId,
                        ]
                    );

                    ProductGallery::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'name' => 'Warung Atap category artwork',
                        ],
                        [
                            'media_id' => null,
                            'url' => $categoryData['image'],
                            'order' => 0,
                            'featured' => true,
                            'author_id' => $authorId,
                        ]
                    );

                    ProductUnitQuantity::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'unit_id' => $unit->id,
                        ],
                        [
                            'type' => 'product',
                            'barcode' => $barcode,
                            'quantity' => 0,
                            'low_quantity' => 0,
                            'stock_alert_enabled' => false,
                            'sale_price' => $price,
                            'sale_price_edit' => $price,
                            'sale_price_net' => $price,
                            'sale_price_gross' => $price,
                            'sale_price_tax' => 0,
                            'wholesale_price' => $price,
                            'wholesale_price_edit' => $price,
                            'wholesale_price_net' => $price,
                            'wholesale_price_gross' => $price,
                            'wholesale_price_tax' => 0,
                            'custom_price' => $price,
                            'custom_price_edit' => $price,
                            'custom_price_net' => $price,
                            'custom_price_gross' => $price,
                            'custom_price_tax' => 0,
                            'cogs' => 0,
                            'visible' => true,
                        ]
                    );
                }

                $category->total_items = count( $categoryData['items'] );
                $category->save();
            }
        } );

        $categoryCount = count( $dataset['categories'] );
        $productCount = collect( $dataset['categories'] )->sum(
            fn ( array $category ): int => count( $category['items'] )
        );

        $this->command?->info(
            sprintf( 'Warung Atap dataset ready: %d categories and %d menu items.', $categoryCount, $productCount )
        );
    }

    private function loadDataset(): array
    {
        $path = base_path( self::DATASET_PATH );

        if ( ! is_file( $path ) ) {
            throw new RuntimeException( sprintf( 'Warung Atap dataset file is missing: %s', $path ) );
        }

        $dataset = json_decode( file_get_contents( $path ), true, 512, JSON_THROW_ON_ERROR );

        if ( empty( $dataset['categories'] ) || ! is_array( $dataset['categories'] ) ) {
            throw new RuntimeException( 'Warung Atap dataset contains no categories.' );
        }

        return $dataset;
    }

    private function resolveAuthorId(): int
    {
        $admin = Role::namespace( 'admin' )->first()?->users()->orderBy( 'id' )->first();
        $user = $admin ?? User::query()->orderBy( 'id' )->first();

        if ( ! $user instanceof User ) {
            throw new RuntimeException(
                'WarungAtapMenuSeeder requires at least one user. Complete the KAR Labs POS installation first.'
            );
        }

        return (int) $user->id;
    }

    /**
     * @return array{0: UnitGroup, 1: Unit}
     */
    private function resolveSellingUnit( int $authorId ): array
    {
        $unit = Unit::query()->where( 'identifier', 'piece' )->first();

        if ( $unit instanceof Unit ) {
            return [ $unit->group, $unit ];
        }

        $unitGroup = UnitGroup::query()->where( 'name', 'Countable' )->first();

        if ( ! $unitGroup instanceof UnitGroup ) {
            $unitGroup = UnitGroup::create( [
                'name' => 'Countable',
                'author_id' => $authorId,
            ] );
        }

        $unit = Unit::create( [
            'name' => 'Piece',
            'value' => 1,
            'identifier' => 'piece',
            'base_unit' => true,
            'group_id' => $unitGroup->id,
            'author_id' => $authorId,
        ] );

        return [ $unitGroup, $unit ];
    }
}
