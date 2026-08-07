<?php

namespace App\Services;

use App\Exceptions\NotAllowedException;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductModifierCategoryRule;
use App\Models\ProductModifierPreset;
use App\Models\ProductUnitQuantity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductModifierService
{
    public function __construct(
        protected Options $optionsService
    ) {
        // ...
    }


    /**
     * Return the complete modifier preset library. Built-in presets remain
     * file-backed while administrator-created presets are stored in the database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPresetLibrary(): array
    {
        return collect( [
            ...$this->getBuiltInPresetLibrary(),
            ...$this->getCustomPresetLibrary(),
        ] )
            ->sortBy( fn ( array $preset ): string => sprintf(
                '%s-%s',
                $preset['source'] === 'built-in' ? '0' : '1',
                mb_strtolower( $preset['name'] )
            ) )
            ->values()
            ->all();
    }

    /**
     * Return the built-in JSON preset library.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBuiltInPresetLibrary(): array
    {
        $path = base_path( 'database/data/product-modifier-presets.json' );

        if ( ! is_file( $path ) ) {
            throw new NotAllowedException( __( 'The modifier preset library could not be found.' ) );
        }

        $dataset = json_decode( file_get_contents( $path ), true );
        $presets = is_array( $dataset['presets'] ?? null ) ? $dataset['presets'] : [];

        return collect( $presets )
            ->filter( fn ( mixed $preset ): bool => is_array( $preset ) )
            ->map( fn ( array $preset ): array => $this->formatPreset( $preset, 'built-in' ) )
            ->values()
            ->all();
    }

    /**
     * Return administrator-created presets.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCustomPresetLibrary(): array
    {
        if ( ! Schema::hasTable( 'nexopos_product_modifier_presets' ) ) {
            return [];
        }

        return ProductModifierPreset::query()
            ->orderBy( 'name' )
            ->get()
            ->map( fn ( ProductModifierPreset $preset ): array => $this->formatPreset( [
                'id' => $preset->id,
                'identifier' => $preset->identifier,
                'name' => $preset->name,
                'description' => $preset->description,
                'icon' => $preset->icon,
                'groups' => $preset->groups,
                'created_at' => optional( $preset->created_at )->toISOString(),
                'updated_at' => optional( $preset->updated_at )->toISOString(),
            ], 'custom' ) )
            ->values()
            ->all();
    }

    /**
     * Find a preset using its identifier.
     *
     * @return array<string, mixed>
     */
    public function findPreset( string $identifier ): array
    {
        $identifier = Str::slug( $identifier );
        $preset = collect( $this->getPresetLibrary() )
            ->firstWhere( 'identifier', $identifier );

        if ( ! is_array( $preset ) ) {
            throw new NotAllowedException( __( 'The selected modifier preset is not available.' ) );
        }

        return $preset;
    }

    /**
     * Create or update one administrator preset.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function saveCustomPreset( array $data, ?ProductModifierPreset $preset = null ): array
    {
        if ( ! Schema::hasTable( 'nexopos_product_modifier_presets' ) ) {
            throw new NotAllowedException( __( 'Run the latest database migration before creating custom modifier presets.' ) );
        }

        $name = trim( (string) ( $data['name'] ?? '' ) );
        $identifier = Str::slug( (string) ( $data['identifier'] ?? $name ) );

        if ( $name === '' || $identifier === '' ) {
            throw new NotAllowedException( __( 'A custom modifier preset requires a name and identifier.' ) );
        }

        if ( collect( $this->getBuiltInPresetLibrary() )->contains( 'identifier', $identifier ) ) {
            throw new NotAllowedException( __( 'This identifier is reserved by a built-in modifier preset.' ) );
        }

        $duplicate = ProductModifierPreset::query()
            ->where( 'identifier', $identifier )
            ->when( $preset, fn ( $query ) => $query->where( 'id', '!=', $preset->id ) )
            ->exists();

        if ( $duplicate ) {
            throw new NotAllowedException( __( 'Another custom modifier preset already uses this identifier.' ) );
        }

        $groups = self::normalizeConfiguration( $data['groups'] ?? [] );

        if ( $groups === [] ) {
            throw new NotAllowedException( __( 'Add at least one modifier group before saving the preset.' ) );
        }

        $previousIdentifier = $preset?->identifier;
        $preset ??= new ProductModifierPreset;
        $preset->name = mb_substr( $name, 0, 120 );
        $preset->identifier = $identifier;
        $preset->description = mb_substr( trim( (string) ( $data['description'] ?? '' ) ), 0, 255 );
        $preset->icon = mb_substr( trim( (string) ( $data['icon'] ?? 'la-sliders-h' ) ) ?: 'la-sliders-h', 0, 80 );
        $preset->groups = $groups;
        $preset->author_id = $preset->author_id ?: Auth::id();
        $preset->save();

        if (
            $previousIdentifier
            && $previousIdentifier !== $preset->identifier
            && Schema::hasTable( 'nexopos_product_modifier_category_rules' )
        ) {
            ProductModifierCategoryRule::query()
                ->where( 'preset_identifier', $previousIdentifier )
                ->update( [ 'preset_identifier' => $preset->identifier ] );
        }

        return $this->formatPreset( [
            'id' => $preset->id,
            'identifier' => $preset->identifier,
            'name' => $preset->name,
            'description' => $preset->description,
            'icon' => $preset->icon,
            'groups' => $preset->groups,
            'created_at' => optional( $preset->created_at )->toISOString(),
            'updated_at' => optional( $preset->updated_at )->toISOString(),
        ], 'custom' );
    }

    public function deleteCustomPreset( ProductModifierPreset $preset ): void
    {
        if ( Schema::hasTable( 'nexopos_product_modifier_category_rules' ) ) {
            ProductModifierCategoryRule::query()
                ->where( 'preset_identifier', $preset->identifier )
                ->delete();
        }

        $preset->delete();
    }

    /**
     * Return configured category auto-assignment rules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategoryRules(): array
    {
        if ( ! Schema::hasTable( 'nexopos_product_modifier_category_rules' ) ) {
            return [];
        }

        $presets = collect( $this->getPresetLibrary() )->keyBy( 'identifier' );

        return ProductModifierCategoryRule::query()
            ->with( 'category:id,name' )
            ->orderBy( 'category_id' )
            ->get()
            ->map( function ( ProductModifierCategoryRule $rule ) use ( $presets ): array {
                $preset = $presets->get( $rule->preset_identifier );

                return [
                    'id' => $rule->id,
                    'category_id' => $rule->category_id,
                    'category_name' => $rule->category?->name,
                    'preset_identifier' => $rule->preset_identifier,
                    'preset_name' => is_array( $preset ) ? $preset['name'] : __( 'Unavailable preset' ),
                    'strategy' => $rule->strategy === 'merge' ? 'merge' : 'replace',
                    'enabled' => (bool) $rule->enabled,
                ];
            } )
            ->values()
            ->all();
    }

    /**
     * Create or replace the automatic preset rule for a product category.
     *
     * @return array<string, mixed>
     */
    public function saveCategoryRule(
        int $categoryId,
        string $presetIdentifier,
        string $strategy = 'replace',
        bool $enabled = true
    ): array {
        if ( ! Schema::hasTable( 'nexopos_product_modifier_category_rules' ) ) {
            throw new NotAllowedException( __( 'Run the latest database migration before configuring category rules.' ) );
        }

        $category = ProductCategory::find( $categoryId );

        if ( ! $category instanceof ProductCategory ) {
            throw new NotAllowedException( __( 'The selected product category is unavailable.' ) );
        }

        $preset = $this->findPreset( $presetIdentifier );
        $strategy = $strategy === 'merge' ? 'merge' : 'replace';

        $rule = ProductModifierCategoryRule::query()->updateOrCreate(
            [ 'category_id' => $category->id ],
            [
                'preset_identifier' => $preset['identifier'],
                'strategy' => $strategy,
                'enabled' => $enabled,
                'author_id' => Auth::id(),
            ]
        );

        return [
            'id' => $rule->id,
            'category_id' => $category->id,
            'category_name' => $category->name,
            'preset_identifier' => $preset['identifier'],
            'preset_name' => $preset['name'],
            'strategy' => $strategy,
            'enabled' => (bool) $rule->enabled,
        ];
    }

    public function deleteCategoryRule( int $categoryId ): void
    {
        if ( Schema::hasTable( 'nexopos_product_modifier_category_rules' ) ) {
            ProductModifierCategoryRule::query()
                ->where( 'category_id', $categoryId )
                ->delete();
        }
    }

    /**
     * Automatically apply a category default to a newly-created simple product.
     */
    public function applyCategoryRule( Product $product ): bool
    {
        if (
            $product->product_type !== 'product'
            || $product->type === Product::TYPE_GROUPED
            || ! Schema::hasTable( 'nexopos_product_modifier_category_rules' )
            || ! Schema::hasColumn( 'nexopos_products', 'modifier_groups' )
        ) {
            return false;
        }

        $rule = ProductModifierCategoryRule::query()
            ->where( 'category_id', $product->category_id )
            ->where( 'enabled', true )
            ->first();

        if ( ! $rule instanceof ProductModifierCategoryRule ) {
            return false;
        }

        $preset = $this->findPreset( $rule->preset_identifier );
        $current = self::normalizeConfiguration( $product->modifier_groups ?? [] );
        $next = $rule->strategy === 'merge'
            ? self::mergeConfigurations( $current, $preset['groups'] )
            : $preset['groups'];

        if ( json_encode( $current ) === json_encode( $next ) ) {
            return false;
        }

        DB::table( 'nexopos_products' )
            ->where( 'id', $product->id )
            ->update( [
                'modifier_groups' => json_encode( $next, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
                'updated_at' => now(),
            ] );

        $product->modifier_groups = $next;

        return true;
    }

    /**
     * @param  array<string, mixed>  $preset
     * @return array<string, mixed>
     */
    private function formatPreset( array $preset, string $source ): array
    {
        $identifier = Str::slug( (string) ( $preset['identifier'] ?? $preset['name'] ?? '' ) );
        $name = trim( (string) ( $preset['name'] ?? '' ) );

        if ( $identifier === '' || $name === '' ) {
            throw new NotAllowedException( __( 'Every modifier preset requires a name and identifier.' ) );
        }

        $groups = self::normalizeConfiguration( $preset['groups'] ?? [] );

        return [
            'id' => isset( $preset['id'] ) ? (int) $preset['id'] : null,
            'identifier' => $identifier,
            'name' => mb_substr( $name, 0, 120 ),
            'description' => mb_substr( trim( (string) ( $preset['description'] ?? '' ) ), 0, 255 ),
            'icon' => trim( (string) ( $preset['icon'] ?? 'la-sliders-h' ) ) ?: 'la-sliders-h',
            'groups' => $groups,
            'group_count' => count( $groups ),
            'option_count' => collect( $groups )->sum( fn ( array $group ): int => count( $group['options'] ?? [] ) ),
            'source' => $source,
            'editable' => $source === 'custom',
            'created_at' => $preset['created_at'] ?? null,
            'updated_at' => $preset['updated_at'] ?? null,
        ];
    }

    /**
     * Merge a preset with an existing configuration without replacing groups
     * that are already customized on the product.
     *
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<int, array<string, mixed>>  $preset
     * @return array<int, array<string, mixed>>
     */
    public static function mergeConfigurations( array $existing, array $preset ): array
    {
        $existing = self::normalizeConfiguration( $existing );
        $preset = self::normalizeConfiguration( $preset );
        $existingIdentifiers = collect( $existing )
            ->pluck( 'identifier' )
            ->filter()
            ->values()
            ->all();

        foreach ( $preset as $group ) {
            if ( ! in_array( $group['identifier'], $existingIdentifiers, true ) ) {
                $existing[] = $group;
                $existingIdentifiers[] = $group['identifier'];
            }
        }

        return array_values( $existing );
    }

    /**
     * Assign a preset to selected products, a category, or every simple product.
     *
     * @param  array<int, int|string>  $productIds
     * @return array<string, mixed>
     */
    public function bulkAssignPreset(
        string $presetIdentifier,
        string $target,
        array $productIds = [],
        ?int $categoryId = null,
        string $strategy = 'replace'
    ): array {
        $preset = $this->findPreset( $presetIdentifier );
        $strategy = $strategy === 'merge' ? 'merge' : 'replace';
        $query = Product::query()
            ->where( 'product_type', 'product' )
            ->where( 'type', '!=', Product::TYPE_GROUPED );

        if ( $target === 'selected' ) {
            $ids = collect( $productIds )
                ->map( fn ( mixed $id ): int => (int) $id )
                ->filter( fn ( int $id ): bool => $id > 0 )
                ->unique()
                ->values();

            if ( $ids->isEmpty() ) {
                throw new NotAllowedException( __( 'Select at least one product before applying the modifier preset.' ) );
            }

            $query->whereIn( 'id', $ids->all() );
        } elseif ( $target === 'category' ) {
            if ( ! $categoryId || $categoryId <= 0 ) {
                throw new NotAllowedException( __( 'Select a category before applying the modifier preset.' ) );
            }

            $query->where( 'category_id', $categoryId );
        } elseif ( $target !== 'all' ) {
            throw new NotAllowedException( __( 'The selected bulk assignment target is invalid.' ) );
        }

        $matched = (clone $query)->count();

        if ( $matched === 0 ) {
            return [
                'status' => 'info',
                'message' => __( 'No eligible products matched the selected assignment target.' ),
                'data' => [
                    'preset' => $preset,
                    'matched' => 0,
                    'updated' => 0,
                    'unchanged' => 0,
                    'strategy' => $strategy,
                ],
            ];
        }

        $updated = 0;
        $unchanged = 0;

        DB::transaction( function () use ( $query, $preset, $strategy, &$updated, &$unchanged ) {
            $query->select( [ 'id', 'modifier_groups' ] )
                ->orderBy( 'id' )
                ->chunkById( 100, function ( $products ) use ( $preset, $strategy, &$updated, &$unchanged ) {
                    foreach ( $products as $product ) {
                        $current = self::normalizeConfiguration( $product->modifier_groups ?? [] );
                        $next = $strategy === 'merge'
                            ? self::mergeConfigurations( $current, $preset['groups'] )
                            : $preset['groups'];

                        if ( json_encode( $current ) === json_encode( $next ) ) {
                            $unchanged++;
                            continue;
                        }

                        DB::table( 'nexopos_products' )
                            ->where( 'id', $product->id )
                            ->update( [
                                'modifier_groups' => json_encode( $next, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
                                'updated_at' => now(),
                            ] );
                        $updated++;
                    }
                } );
        } );

        return [
            'status' => 'success',
            'message' => sprintf(
                __( 'Modifier preset "%s" was applied to %d product(s).' ),
                $preset['name'],
                $updated
            ),
            'data' => [
                'preset' => $preset,
                'matched' => $matched,
                'updated' => $updated,
                'unchanged' => $unchanged,
                'strategy' => $strategy,
            ],
        ];
    }

    /**
     * Normalize and validate product modifier configuration submitted by the admin builder.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function normalizeConfiguration( mixed $groups ): array
    {
        if ( is_string( $groups ) ) {
            $groups = json_decode( $groups, true );
        }

        if ( $groups === null || $groups === '' ) {
            return [];
        }

        if ( ! is_array( $groups ) ) {
            throw new NotAllowedException( __( 'The modifier configuration must be a valid list of groups.' ) );
        }

        $normalizedGroups = [];
        $groupIdentifiers = [];

        foreach ( array_values( $groups ) as $groupIndex => $group ) {
            if ( ! is_array( $group ) ) {
                throw new NotAllowedException( __( 'Each modifier group must be a valid object.' ) );
            }

            $label = trim( (string) ( $group['label'] ?? '' ) );
            $identifier = Str::slug( (string) ( $group['identifier'] ?? $label ) );
            $type = ( $group['type'] ?? 'single' ) === 'multiple' ? 'multiple' : 'single';

            if ( $label === '' ) {
                throw new NotAllowedException(
                    sprintf( __( 'Modifier group %d requires a label.' ), $groupIndex + 1 )
                );
            }

            if ( $identifier === '' ) {
                throw new NotAllowedException(
                    sprintf( __( 'Modifier group "%s" requires a valid identifier.' ), $label )
                );
            }

            if ( in_array( $identifier, $groupIdentifiers, true ) ) {
                throw new NotAllowedException(
                    sprintf( __( 'The modifier group identifier "%s" is used more than once.' ), $identifier )
                );
            }

            $rawOptions = $group['options'] ?? [];

            if ( ! is_array( $rawOptions ) || count( $rawOptions ) === 0 ) {
                throw new NotAllowedException(
                    sprintf( __( 'Modifier group "%s" must contain at least one option.' ), $label )
                );
            }

            if ( count( $rawOptions ) > 50 ) {
                throw new NotAllowedException(
                    sprintf( __( 'Modifier group "%s" cannot contain more than 50 options.' ), $label )
                );
            }

            $normalizedOptions = [];
            $optionIdentifiers = [];
            $defaultCount = 0;

            foreach ( array_values( $rawOptions ) as $optionIndex => $option ) {
                if ( ! is_array( $option ) ) {
                    throw new NotAllowedException(
                        sprintf( __( 'Option %d in "%s" is invalid.' ), $optionIndex + 1, $label )
                    );
                }

                $optionLabel = trim( (string) ( $option['label'] ?? '' ) );
                $optionIdentifier = Str::slug( (string) ( $option['identifier'] ?? $optionLabel ) );

                if ( $optionLabel === '' ) {
                    throw new NotAllowedException(
                        sprintf( __( 'Option %d in "%s" requires a label.' ), $optionIndex + 1, $label )
                    );
                }

                if ( $optionIdentifier === '' ) {
                    throw new NotAllowedException(
                        sprintf( __( 'Option "%s" requires a valid identifier.' ), $optionLabel )
                    );
                }

                if ( in_array( $optionIdentifier, $optionIdentifiers, true ) ) {
                    throw new NotAllowedException(
                        sprintf( __( 'The option identifier "%s" is duplicated in "%s".' ), $optionIdentifier, $label )
                    );
                }

                $price = round( (float) ( $option['price'] ?? 0 ), 5 );
                $isDefault = (bool) ( $option['default'] ?? false );
                $defaultCount += $isDefault ? 1 : 0;
                $optionIdentifiers[] = $optionIdentifier;

                $normalizedOptions[] = [
                    'identifier' => $optionIdentifier,
                    'label' => mb_substr( $optionLabel, 0, 80 ),
                    'price' => $price,
                    'default' => $isDefault,
                ];
            }

            $required = (bool) ( $group['required'] ?? false );
            $optionCount = count( $normalizedOptions );

            if ( $type === 'single' ) {
                $minimum = $required ? 1 : max( 0, min( 1, (int) ( $group['min'] ?? 0 ) ) );
                $maximum = 1;

                if ( $defaultCount > 1 ) {
                    throw new NotAllowedException(
                        sprintf( __( 'Single-choice group "%s" can only have one default option.' ), $label )
                    );
                }
            } else {
                $minimum = max( 0, min( $optionCount, (int) ( $group['min'] ?? ( $required ? 1 : 0 ) ) ) );
                $maximum = max( 1, min( $optionCount, (int) ( $group['max'] ?? $optionCount ) ) );

                if ( $minimum > $maximum ) {
                    throw new NotAllowedException(
                        sprintf( __( 'The minimum selection for "%s" cannot exceed its maximum.' ), $label )
                    );
                }

                if ( $defaultCount > $maximum ) {
                    throw new NotAllowedException(
                        sprintf( __( 'The default options for "%s" exceed the maximum selection limit.' ), $label )
                    );
                }
            }

            $groupIdentifiers[] = $identifier;
            $normalizedGroups[] = [
                'identifier' => $identifier,
                'label' => mb_substr( $label, 0, 80 ),
                'type' => $type,
                'required' => $required,
                'min' => $minimum,
                'max' => $maximum,
                'options' => $normalizedOptions,
            ];
        }

        if ( count( $normalizedGroups ) > 20 ) {
            throw new NotAllowedException( __( 'A product cannot contain more than 20 modifier groups.' ) );
        }

        return $normalizedGroups;
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     * @param  array<int, array<string, mixed>>  $submittedModifiers
     * @return array{modifiers: array<int, array<string, mixed>>, modifier_total: float, modifier_signature: string, kitchen_note: ?string}
     */
    public static function normalizeSelection( array $groups, array $submittedModifiers, ?string $kitchenNote = null ): array
    {
        $submittedByGroup = collect( $submittedModifiers )
            ->filter( fn ( mixed $modifier ): bool => is_array( $modifier ) )
            ->groupBy( fn ( array $modifier ): string => (string) ( $modifier['group_identifier'] ?? '' ) );

        $normalizedModifiers = [];

        foreach ( $groups as $group ) {
            $groupIdentifier = (string) ( $group['identifier'] ?? '' );

            if ( $groupIdentifier === '' ) {
                continue;
            }

            $options = collect( $group['options'] ?? [] )
                ->filter( fn ( mixed $option ): bool => is_array( $option ) && filled( $option['identifier'] ?? null ) )
                ->keyBy( fn ( array $option ): string => (string) $option['identifier'] );

            $selectedIdentifiers = $submittedByGroup
                ->get( $groupIdentifier, collect() )
                ->map( fn ( array $modifier ): string => (string) ( $modifier['option_identifier'] ?? '' ) )
                ->filter()
                ->unique()
                ->values();

            if ( $selectedIdentifiers->isEmpty() ) {
                $selectedIdentifiers = $options
                    ->filter( fn ( array $option ): bool => (bool) ( $option['default'] ?? false ) )
                    ->keys()
                    ->values();
            }

            $maximum = max( 1, (int) ( $group['max'] ?? ( ( $group['type'] ?? 'single' ) === 'multiple' ? $options->count() : 1 ) ) );
            $minimum = max( 0, (int) ( $group['min'] ?? ( (bool) ( $group['required'] ?? false ) ? 1 : 0 ) ) );

            if ( $selectedIdentifiers->count() < $minimum ) {
                throw new NotAllowedException(
                    sprintf( __( 'Please select at least %d option for %s.' ), $minimum, (string) ( $group['label'] ?? $groupIdentifier ) )
                );
            }

            if ( $selectedIdentifiers->count() > $maximum ) {
                throw new NotAllowedException(
                    sprintf( __( 'You can select up to %d options for %s.' ), $maximum, (string) ( $group['label'] ?? $groupIdentifier ) )
                );
            }

            foreach ( $selectedIdentifiers as $optionIdentifier ) {
                $option = $options->get( $optionIdentifier );

                if ( ! is_array( $option ) ) {
                    throw new NotAllowedException(
                        sprintf( __( 'The selected option for %s is not available.' ), (string) ( $group['label'] ?? $groupIdentifier ) )
                    );
                }

                $normalizedModifiers[] = [
                    'group_identifier' => $groupIdentifier,
                    'group_label' => (string) ( $group['label'] ?? $groupIdentifier ),
                    'option_identifier' => (string) $option['identifier'],
                    'option_label' => (string) ( $option['label'] ?? $option['identifier'] ),
                    'price' => round( (float) ( $option['price'] ?? 0 ), 5 ),
                ];
            }
        }

        $note = trim( (string) $kitchenNote );
        $note = $note === '' ? null : mb_substr( $note, 0, 190 );
        $modifierTotal = round( collect( $normalizedModifiers )->sum( 'price' ), 5 );
        $signature = json_encode( [
            'modifiers' => collect( $normalizedModifiers )
                ->map( fn ( array $modifier ): array => [
                    'group' => $modifier['group_identifier'],
                    'option' => $modifier['option_identifier'],
                ] )
                ->values()
                ->all(),
            'note' => $note,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

        return [
            'modifiers' => $normalizedModifiers,
            'modifier_total' => $modifierTotal,
            'modifier_signature' => $signature ?: '',
            'kitchen_note' => $note,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawProduct
     * @return array<string, mixed>
     */
    public function normalizeOrderProduct( Product $product, ProductUnitQuantity $unitQuantity, array $rawProduct ): array
    {
        $groups = $this->decodeGroups( $product->modifier_groups );

        if ( $groups === [] ) {
            return $rawProduct;
        }

        $submittedModifiers = $rawProduct['modifiers'] ?? [];

        if ( is_string( $submittedModifiers ) ) {
            $submittedModifiers = json_decode( $submittedModifiers, true ) ?: [];
        }

        $selection = self::normalizeSelection(
            groups: $groups,
            submittedModifiers: is_array( $submittedModifiers ) ? $submittedModifiers : [],
            kitchenNote: $rawProduct['kitchen_note'] ?? null
        );

        $basePrice = $this->resolveBasePrice( $unitQuantity );
        $finalPrice = round( $basePrice + $selection['modifier_total'], 5 );

        return [
            ...$rawProduct,
            ...$selection,
            'base_unit_price' => $basePrice,
            'mode' => 'custom',
            'unit_price' => $finalPrice,
            'price_gross' => 0,
            'price_net' => 0,
            'tax_value' => 0,
            'total_price' => 0,
            'total_price_gross' => 0,
            'total_price_net' => 0,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decodeGroups( mixed $groups ): array
    {
        if ( is_string( $groups ) ) {
            $groups = json_decode( $groups, true );
        }

        return is_array( $groups ) ? array_values( $groups ) : [];
    }

    private function resolveBasePrice( ProductUnitQuantity $unitQuantity ): float
    {
        if ( $this->optionsService->get( 'ns_pos_vat' ) === 'disabled' ) {
            return round( (float) $unitQuantity->sale_price, 5 );
        }

        if ( $this->optionsService->get( 'ns_pos_prefered_price' ) === 'gross_prices' ) {
            return round( (float) $unitQuantity->sale_price_gross, 5 );
        }

        return round( (float) $unitQuantity->sale_price_net, 5 );
    }
}
