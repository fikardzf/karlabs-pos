<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ModifierPresetAdminWorkflowContractTest extends TestCase
{
    public function test_custom_preset_and_category_rule_schema_is_included(): void
    {
        $migration = file_get_contents(
            dirname( __DIR__, 2 ) . '/database/migrations/update/2026_08_07_090000_create_modifier_preset_library_and_category_rules.php'
        );

        $this->assertStringContainsString( 'nexopos_product_modifier_presets', $migration );
        $this->assertStringContainsString( 'nexopos_product_modifier_category_rules', $migration );
        $this->assertStringContainsString( 'preset_identifier', $migration );
        $this->assertStringContainsString( 'category_id', $migration );
    }

    public function test_modifier_admin_api_exposes_crud_and_category_rules(): void
    {
        $routes = file_get_contents( dirname( __DIR__, 2 ) . '/routes/api/products.php' );

        $this->assertStringContainsString( "products/modifier-presets',", $routes );
        $this->assertStringContainsString( 'updateModifierPreset', $routes );
        $this->assertStringContainsString( 'deleteModifierPreset', $routes );
        $this->assertStringContainsString( 'modifier-presets/category-rules', $routes );
        $this->assertStringContainsString( 'saveModifierCategoryRule', $routes );
    }

    public function test_permission_manager_uses_grouped_compact_workspace(): void
    {
        $component = file_get_contents(
            dirname( __DIR__, 2 ) . '/resources/ts/pages/dashboard/ns-permissions.vue'
        );

        $this->assertStringContainsString( 'karlabs-permission-groups', $component );
        $this->assertStringContainsString( 'filteredPermissionGroups', $component );
        $this->assertStringContainsString( 'toggleGroupPermissions', $component );
        $this->assertStringContainsString( 'karlabs-permission-matrix-scroll', $component );
    }
}
