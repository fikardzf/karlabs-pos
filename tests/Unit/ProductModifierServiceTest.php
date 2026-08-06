<?php

namespace Tests\Unit;

use App\Services\ProductModifierService;
use PHPUnit\Framework\TestCase;

class ProductModifierServiceTest extends TestCase
{
    public function test_it_applies_defaults_and_uses_configured_prices(): void
    {
        $groups = [
            [
                'identifier' => 'size',
                'label' => 'Size',
                'type' => 'single',
                'required' => true,
                'min' => 1,
                'max' => 1,
                'options' => [
                    [ 'identifier' => 'regular', 'label' => 'Regular', 'price' => 0, 'default' => true ],
                    [ 'identifier' => 'large', 'label' => 'Large', 'price' => 5000, 'default' => false ],
                ],
            ],
            [
                'identifier' => 'extras',
                'label' => 'Extras',
                'type' => 'multiple',
                'required' => false,
                'min' => 0,
                'max' => 2,
                'options' => [
                    [ 'identifier' => 'extra-shot', 'label' => 'Extra Shot', 'price' => 5000 ],
                ],
            ],
        ];

        $result = ProductModifierService::normalizeSelection(
            groups: $groups,
            submittedModifiers: [
                [
                    'group_identifier' => 'extras',
                    'option_identifier' => 'extra-shot',
                    'price' => 1,
                ],
            ],
            kitchenNote: ' no straw '
        );

        $this->assertCount( 2, $result['modifiers'] );
        $this->assertSame( 5000.0, $result['modifier_total'] );
        $this->assertSame( 'Regular', $result['modifiers'][0]['option_label'] );
        $this->assertSame( 5000.0, $result['modifiers'][1]['price'] );
        $this->assertSame( 'no straw', $result['kitchen_note'] );
        $this->assertStringContainsString( 'extra-shot', $result['modifier_signature'] );
    }

    public function test_it_replaces_client_prices_with_server_configuration(): void
    {
        $groups = [
            [
                'identifier' => 'size',
                'label' => 'Size',
                'type' => 'single',
                'required' => true,
                'options' => [
                    [ 'identifier' => 'regular', 'label' => 'Regular', 'price' => 0 ],
                    [ 'identifier' => 'large', 'label' => 'Large', 'price' => 5000 ],
                ],
            ],
        ];

        $result = ProductModifierService::normalizeSelection( $groups, [
            [
                'group_identifier' => 'size',
                'option_identifier' => 'large',
                'price' => 999999,
            ],
        ] );

        $this->assertSame( 5000.0, $result['modifier_total'] );
        $this->assertSame( 5000.0, $result['modifiers'][0]['price'] );
    }

    public function test_it_normalizes_admin_builder_configuration(): void
    {
        $groups = ProductModifierService::normalizeConfiguration( [
            [
                'identifier' => ' Size ',
                'label' => 'Size',
                'type' => 'single',
                'required' => true,
                'min' => 0,
                'max' => 5,
                'options' => [
                    [ 'identifier' => 'Regular', 'label' => 'Regular', 'price' => 0, 'default' => true ],
                    [ 'identifier' => 'Large', 'label' => 'Large', 'price' => 5000, 'default' => false ],
                ],
            ],
            [
                'identifier' => 'extras',
                'label' => 'Extras',
                'type' => 'multiple',
                'required' => false,
                'min' => 0,
                'max' => 2,
                'options' => [
                    [ 'identifier' => 'extra-shot', 'label' => 'Extra Shot', 'price' => 5000 ],
                    [ 'identifier' => 'whipped-cream', 'label' => 'Whipped Cream', 'price' => 3000 ],
                ],
            ],
        ] );

        $this->assertSame( 'size', $groups[0]['identifier'] );
        $this->assertSame( 1, $groups[0]['min'] );
        $this->assertSame( 1, $groups[0]['max'] );
        $this->assertSame( 5000.0, $groups[0]['options'][1]['price'] );
        $this->assertSame( 2, $groups[1]['max'] );
    }

    public function test_it_rejects_duplicate_admin_builder_identifiers(): void
    {
        $this->expectException( \App\Exceptions\NotAllowedException::class );

        ProductModifierService::normalizeConfiguration( [
            [
                'identifier' => 'size',
                'label' => 'Size',
                'type' => 'single',
                'options' => [
                    [ 'identifier' => 'regular', 'label' => 'Regular', 'price' => 0 ],
                ],
            ],
            [
                'identifier' => 'size',
                'label' => 'Second Size',
                'type' => 'single',
                'options' => [
                    [ 'identifier' => 'large', 'label' => 'Large', 'price' => 5000 ],
                ],
            ],
        ] );
    }

    public function test_it_merges_presets_without_overwriting_existing_groups(): void
    {
        $existing = [
            [
                'identifier' => 'size',
                'label' => 'Custom Size',
                'type' => 'single',
                'required' => true,
                'options' => [
                    [ 'identifier' => 'regular', 'label' => 'Regular', 'price' => 0, 'default' => true ],
                    [ 'identifier' => 'jumbo', 'label' => 'Jumbo', 'price' => 8000, 'default' => false ],
                ],
            ],
        ];

        $preset = [
            [
                'identifier' => 'size',
                'label' => 'Preset Size',
                'type' => 'single',
                'required' => true,
                'options' => [
                    [ 'identifier' => 'regular', 'label' => 'Regular', 'price' => 0, 'default' => true ],
                    [ 'identifier' => 'large', 'label' => 'Large', 'price' => 5000, 'default' => false ],
                ],
            ],
            [
                'identifier' => 'sugar-level',
                'label' => 'Sugar Level',
                'type' => 'single',
                'required' => true,
                'options' => [
                    [ 'identifier' => 'normal', 'label' => 'Normal', 'price' => 0, 'default' => true ],
                    [ 'identifier' => 'no-sugar', 'label' => 'No Sugar', 'price' => 0, 'default' => false ],
                ],
            ],
        ];

        $merged = ProductModifierService::mergeConfigurations( $existing, $preset );

        $this->assertCount( 2, $merged );
        $this->assertSame( 'Custom Size', $merged[0]['label'] );
        $this->assertSame( 'jumbo', $merged[0]['options'][1]['identifier'] );
        $this->assertSame( 'sugar-level', $merged[1]['identifier'] );
    }

}
