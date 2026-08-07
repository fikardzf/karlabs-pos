<template>
    <div class="karlabs-modifier-preset-popup karlabs-modifier-admin-library ns-box shadow-xl flex flex-col overflow-hidden">
        <header class="karlabs-modifier-preset-popup-header ns-box-header border-b border-box-edge">
            <div>
                <p>{{ __( 'Coffee Shop Administration' ) }}</p>
                <h2>{{ __( 'Modifier Preset Library' ) }}</h2>
                <span>{{ __( 'Assign templates, build reusable presets, and automate defaults for newly-created products.' ) }}</span>
            </div>
            <ns-close-button @click="close()"></ns-close-button>
        </header>

        <nav class="karlabs-modifier-admin-tabs" aria-label="Modifier preset sections">
            <button type="button" :class="activeTab === 'assign' ? 'is-active' : ''" @click="activeTab = 'assign'">
                <i class="las la-layer-group"></i>
                <span>{{ __( 'Assign Preset' ) }}</span>
            </button>
            <button type="button" :class="activeTab === 'custom' ? 'is-active' : ''" @click="activeTab = 'custom'">
                <i class="las la-tools"></i>
                <span>{{ __( 'Custom Presets' ) }}</span>
                <small>{{ customPresets.length }}</small>
            </button>
            <button type="button" :class="activeTab === 'rules' ? 'is-active' : ''" @click="activeTab = 'rules'">
                <i class="las la-magic"></i>
                <span>{{ __( 'Category Rules' ) }}</span>
                <small>{{ enabledRuleCount }}</small>
            </button>
        </nav>

        <div v-if="loading" class="karlabs-modifier-preset-loading">
            <ns-spinner></ns-spinner>
            <span>{{ __( 'Loading modifier administration tools...' ) }}</span>
        </div>

        <template v-else>
            <div v-if="activeTab === 'assign'" class="karlabs-modifier-preset-popup-body">
                <section class="karlabs-modifier-preset-library">
                    <div class="karlabs-modifier-preset-section-heading">
                        <div>
                            <h3>{{ __( 'Choose a preset' ) }}</h3>
                            <p>{{ __( 'Built-in and administrator presets can be applied using the same workflow.' ) }}</p>
                        </div>
                        <span>{{ presets.length }} {{ __( 'templates' ) }}</span>
                    </div>

                    <div class="karlabs-modifier-preset-grid">
                        <button
                            v-for="preset of presets"
                            :key="preset.identifier"
                            type="button"
                            class="karlabs-modifier-preset-card"
                            :class="selectedPresetIdentifier === preset.identifier ? 'is-selected' : ''"
                            @click="selectedPresetIdentifier = preset.identifier"
                        >
                            <span class="karlabs-modifier-preset-card-icon">
                                <i class="las" :class="preset.icon || 'la-sliders-h'"></i>
                            </span>
                            <span class="karlabs-modifier-preset-card-content">
                                <span class="karlabs-preset-source-line">
                                    <strong>{{ preset.name }}</strong>
                                    <em :class="preset.source === 'custom' ? 'is-custom' : ''">
                                        {{ preset.source === 'custom' ? __( 'Custom' ) : __( 'Built-in' ) }}
                                    </em>
                                </span>
                                <small>{{ preset.description }}</small>
                                <span class="karlabs-modifier-preset-meta">
                                    {{ preset.group_count }} {{ __( 'groups' ) }} · {{ preset.option_count }} {{ __( 'options' ) }}
                                </span>
                            </span>
                            <i v-if="selectedPresetIdentifier === preset.identifier" class="las la-check-circle karlabs-modifier-preset-check"></i>
                        </button>
                    </div>

                    <div v-if="selectedPreset" class="karlabs-modifier-preset-preview">
                        <div class="karlabs-modifier-preset-preview-heading">
                            <strong>{{ selectedPreset.name }}</strong>
                            <span>{{ __( 'Included groups' ) }}</span>
                        </div>
                        <div class="karlabs-modifier-preset-preview-groups">
                            <div v-for="group of selectedPreset.groups" :key="group.identifier">
                                <strong>{{ group.label }}</strong>
                                <span>{{ group.options.map( option => option.label ).join( ', ' ) }}</span>
                            </div>
                        </div>
                    </div>
                </section>

                <aside class="karlabs-modifier-preset-assignment">
                    <div class="karlabs-modifier-preset-section-heading">
                        <div>
                            <h3>{{ __( 'Assignment target' ) }}</h3>
                            <p>{{ __( 'Choose where the selected preset should be applied.' ) }}</p>
                        </div>
                    </div>

                    <div class="karlabs-modifier-target-list">
                        <label :class="target === 'selected' ? 'is-selected' : ''" :aria-disabled="selectedProductIds.length === 0">
                            <input v-model="target" type="radio" value="selected" :disabled="selectedProductIds.length === 0">
                            <span>
                                <strong>{{ __( 'Selected products' ) }}</strong>
                                <small v-if="selectedProductIds.length">{{ selectedProductIds.length }} {{ __( 'products selected in the table' ) }}</small>
                                <small v-else>{{ __( 'Select products in the table before opening this library.' ) }}</small>
                            </span>
                        </label>
                        <label :class="target === 'category' ? 'is-selected' : ''">
                            <input v-model="target" type="radio" value="category">
                            <span>
                                <strong>{{ __( 'One category' ) }}</strong>
                                <small>{{ __( 'Apply to every eligible product inside a category.' ) }}</small>
                            </span>
                        </label>
                        <label :class="target === 'all' ? 'is-selected' : ''">
                            <input v-model="target" type="radio" value="all">
                            <span>
                                <strong>{{ __( 'All products' ) }}</strong>
                                <small>{{ __( 'Apply to every simple product in the catalog.' ) }}</small>
                            </span>
                        </label>
                    </div>

                    <label v-if="target === 'category'" class="karlabs-modifier-preset-field">
                        <span>{{ __( 'Product category' ) }}</span>
                        <select v-model.number="categoryId">
                            <option :value="null">{{ __( 'Choose a category' ) }}</option>
                            <option v-for="category of categories" :key="category.id" :value="category.id">
                                {{ category.name }}
                            </option>
                        </select>
                    </label>

                    <div class="karlabs-modifier-preset-section-heading karlabs-modifier-strategy-heading">
                        <div>
                            <h3>{{ __( 'Assignment strategy' ) }}</h3>
                            <p>{{ __( 'Decide how existing product-specific configuration should be handled.' ) }}</p>
                        </div>
                    </div>

                    <div class="karlabs-modifier-strategy-list">
                        <label :class="strategy === 'replace' ? 'is-selected' : ''">
                            <input v-model="strategy" type="radio" value="replace">
                            <span>
                                <strong>{{ __( 'Replace existing configuration' ) }}</strong>
                                <small>{{ __( 'Every matched product will use exactly this preset.' ) }}</small>
                            </span>
                        </label>
                        <label :class="strategy === 'merge' ? 'is-selected' : ''">
                            <input v-model="strategy" type="radio" value="merge">
                            <span>
                                <strong>{{ __( 'Add missing groups only' ) }}</strong>
                                <small>{{ __( 'Keep customized groups and append groups that do not exist yet.' ) }}</small>
                            </span>
                        </label>
                    </div>

                    <div class="karlabs-modifier-preset-summary">
                        <span>{{ __( 'Ready to apply' ) }}</span>
                        <strong>{{ selectedPreset ? selectedPreset.name : __( 'Choose a preset' ) }}</strong>
                        <small>{{ targetSummary }}</small>
                    </div>

                    <label v-if="needsConfirmation" class="karlabs-modifier-preset-confirmation">
                        <input v-model="scopeConfirmed" type="checkbox">
                        <span>{{ __( 'I understand that this bulk action may replace existing modifier configuration.' ) }}</span>
                    </label>
                </aside>
            </div>

            <div v-if="activeTab === 'custom'" class="karlabs-custom-preset-workspace">
                <aside class="karlabs-custom-preset-sidebar">
                    <div class="karlabs-custom-preset-sidebar-heading">
                        <div>
                            <strong>{{ __( 'Reusable presets' ) }}</strong>
                            <span>{{ __( 'Created by your administration team' ) }}</span>
                        </div>
                        <button type="button" @click="startNewPreset()" :title="__( 'New preset' )">
                            <i class="las la-plus"></i>
                        </button>
                    </div>

                    <button
                        v-for="preset of customPresets"
                        :key="preset.id"
                        type="button"
                        class="karlabs-custom-preset-list-item"
                        :class="customForm.id === preset.id ? 'is-active' : ''"
                        @click="editCustomPreset( preset )"
                    >
                        <i class="las" :class="preset.icon || 'la-sliders-h'"></i>
                        <span>
                            <strong>{{ preset.name }}</strong>
                            <small>{{ preset.group_count }} {{ __( 'groups' ) }} · {{ preset.option_count }} {{ __( 'options' ) }}</small>
                        </span>
                    </button>

                    <div v-if="customPresets.length === 0" class="karlabs-custom-preset-empty-list">
                        <i class="las la-layer-group"></i>
                        <strong>{{ __( 'No custom presets yet' ) }}</strong>
                        <span>{{ __( 'Create one reusable configuration for your menu categories.' ) }}</span>
                    </div>
                </aside>

                <main class="karlabs-custom-preset-editor">
                    <header class="karlabs-custom-preset-editor-heading">
                        <div>
                            <p>{{ customForm.id ? __( 'Edit custom preset' ) : __( 'Create custom preset' ) }}</p>
                            <h3>{{ customForm.name || __( 'Untitled Modifier Preset' ) }}</h3>
                        </div>
                        <div class="karlabs-custom-preset-editor-actions">
                            <button v-if="customForm.id" type="button" class="danger" :disabled="deletingPreset" @click="deleteCustomPreset()">
                                <i class="las la-trash-alt"></i>
                                <span>{{ __( 'Delete' ) }}</span>
                            </button>
                            <button type="button" class="primary" :disabled="!canSaveCustom || savingPreset" @click="saveCustomPreset()">
                                <ns-spinner v-if="savingPreset" size="4" border="2"></ns-spinner>
                                <template v-else>
                                    <i class="las la-save"></i>
                                    <span>{{ customForm.id ? __( 'Save Changes' ) : __( 'Create Preset' ) }}</span>
                                </template>
                            </button>
                        </div>
                    </header>

                    <div class="karlabs-custom-preset-fields">
                        <label>
                            <span>{{ __( 'Preset Name' ) }}</span>
                            <input v-model="customForm.name" type="text" maxlength="120" @input="syncCustomIdentifier()" placeholder="Coffee Signature Drinks">
                        </label>
                        <label>
                            <span>{{ __( 'Identifier' ) }}</span>
                            <input v-model="customForm.identifier" type="text" maxlength="120" @input="customIdentifierTouched = true" @blur="customForm.identifier = slugify( customForm.identifier )" placeholder="coffee-signature-drinks">
                        </label>
                        <label>
                            <span>{{ __( 'Icon Class' ) }}</span>
                            <input v-model="customForm.icon" type="text" maxlength="80" placeholder="la-mug-hot">
                        </label>
                        <label class="is-wide">
                            <span>{{ __( 'Description' ) }}</span>
                            <input v-model="customForm.description" type="text" maxlength="255" :placeholder="__( 'Explain where this preset should be used.' )">
                        </label>
                    </div>

                    <div class="karlabs-custom-preset-builder-scroll">
                        <ns-product-modifier-builder
                            v-model="customForm.groups"
                            @validity="handleBuilderValidity"
                        ></ns-product-modifier-builder>
                    </div>
                </main>
            </div>

            <div v-if="activeTab === 'rules'" class="karlabs-category-rule-workspace">
                <header class="karlabs-category-rule-heading">
                    <div>
                        <p>{{ __( 'Automatic product setup' ) }}</p>
                        <h3>{{ __( 'Category Auto-Assignment Rules' ) }}</h3>
                        <span>{{ __( 'When a new simple product is created, KAR Labs POS can automatically attach the category default modifier preset.' ) }}</span>
                    </div>
                    <div class="karlabs-category-rule-summary">
                        <strong>{{ enabledRuleCount }}</strong>
                        <span>{{ __( 'active rules' ) }}</span>
                    </div>
                </header>

                <div class="karlabs-category-rule-table">
                    <div class="karlabs-category-rule-table-head">
                        <span>{{ __( 'Category' ) }}</span>
                        <span>{{ __( 'Default preset' ) }}</span>
                        <span>{{ __( 'Strategy' ) }}</span>
                        <span>{{ __( 'Enabled' ) }}</span>
                        <span>{{ __( 'Actions' ) }}</span>
                    </div>
                    <div v-for="row of ruleRows" :key="row.category_id" class="karlabs-category-rule-row">
                        <div class="karlabs-category-rule-category">
                            <i class="las la-folder"></i>
                            <span>
                                <strong>{{ row.category_name }}</strong>
                                <small v-if="row.id">{{ __( 'Rule configured' ) }}</small>
                                <small v-else>{{ __( 'No automatic preset' ) }}</small>
                            </span>
                        </div>
                        <select v-model="row.preset_identifier">
                            <option value="">{{ __( 'No default preset' ) }}</option>
                            <option v-for="preset of presets" :key="preset.identifier" :value="preset.identifier">
                                {{ preset.name }}{{ preset.source === 'custom' ? ' · ' + __( 'Custom' ) : '' }}
                            </option>
                        </select>
                        <select v-model="row.strategy" :disabled="!row.preset_identifier">
                            <option value="replace">{{ __( 'Replace' ) }}</option>
                            <option value="merge">{{ __( 'Add missing groups' ) }}</option>
                        </select>
                        <label class="karlabs-category-rule-toggle">
                            <input v-model="row.enabled" type="checkbox" :disabled="!row.preset_identifier">
                            <span>{{ row.enabled ? __( 'On' ) : __( 'Off' ) }}</span>
                        </label>
                        <div class="karlabs-category-rule-actions">
                            <button type="button" class="save" :disabled="!row.preset_identifier || savingRuleCategoryId === row.category_id" @click="saveCategoryRule( row )">
                                <i class="las la-save"></i>
                                <span>{{ __( 'Save' ) }}</span>
                            </button>
                            <button v-if="row.id" type="button" class="remove" :disabled="savingRuleCategoryId === row.category_id" @click="removeCategoryRule( row )">
                                <i class="las la-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <footer class="karlabs-modifier-preset-popup-footer ns-box-footer border-t border-box-edge">
            <div class="karlabs-modifier-footer-context">
                <strong v-if="activeTab === 'assign'">{{ __( 'Bulk assignment' ) }}</strong>
                <strong v-else-if="activeTab === 'custom'">{{ __( 'Custom preset administration' ) }}</strong>
                <strong v-else>{{ __( 'New product automation' ) }}</strong>
                <span v-if="activeTab === 'rules'">{{ __( 'Rules affect newly-created products only.' ) }}</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" class="karlabs-modifier-preset-cancel" @click="close()">
                    {{ __( 'Close' ) }}
                </button>
                <button v-if="activeTab === 'assign'" type="button" class="karlabs-modifier-preset-apply" :disabled="!canApply || applying" @click="applyPreset()">
                    <ns-spinner v-if="applying" size="4" border="2"></ns-spinner>
                    <template v-else>
                        <i class="las la-layer-group"></i>
                        <span>{{ __( 'Apply Preset' ) }}</span>
                    </template>
                </button>
            </div>
        </footer>
    </div>
</template>

<script lang="ts">
import { __ } from '~/libraries/lang';
import popupCloser from '~/libraries/popup-closer';
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import nsProductModifierBuilder from '~/pages/dashboard/products/ns-product-modifier-builder.vue';

interface ModifierPreset {
    id: number | null;
    identifier: string;
    name: string;
    description: string;
    icon: string;
    groups: Array<any>;
    group_count: number;
    option_count: number;
    source: 'built-in' | 'custom';
    editable: boolean;
}

interface CategoryRuleRow {
    id: number | null;
    category_id: number;
    category_name: string;
    preset_identifier: string;
    strategy: 'replace' | 'merge';
    enabled: boolean;
}

export default {
    name: 'ns-product-modifier-preset-popup',
    components: {
        nsProductModifierBuilder,
    },
    props: [ 'popup' ],
    data() {
        return {
            activeTab: 'assign',
            loading: true,
            applying: false,
            savingPreset: false,
            deletingPreset: false,
            savingRuleCategoryId: null as number | null,
            presets: [] as ModifierPreset[],
            categories: [] as Array<any>,
            rules: [] as Array<any>,
            ruleRows: [] as CategoryRuleRow[],
            selectedPresetIdentifier: '',
            selectedProductIds: [] as number[],
            target: 'category',
            categoryId: null as number | null,
            strategy: 'replace',
            scopeConfirmed: false,
            customIdentifierTouched: false,
            customBuilderValid: false,
            customBuilderIssues: [] as string[],
            customForm: {
                id: null as number | null,
                name: '',
                identifier: '',
                description: '',
                icon: 'la-sliders-h',
                groups: [] as Array<any>,
            },
        };
    },
    computed: {
        selectedPreset(): ModifierPreset | null {
            return this.presets.find( preset => preset.identifier === this.selectedPresetIdentifier ) || null;
        },
        customPresets(): ModifierPreset[] {
            return this.presets.filter( preset => preset.source === 'custom' );
        },
        enabledRuleCount(): number {
            return this.ruleRows.filter( row => row.id && row.enabled ).length;
        },
        targetSummary(): string {
            if ( this.target === 'selected' ) {
                return __( '{count} selected product(s)' ).replace( '{count}', String( this.selectedProductIds.length ) );
            }

            if ( this.target === 'category' ) {
                const category = this.categories.find( item => Number( item.id ) === Number( this.categoryId ) );
                return category ? category.name : __( 'No category selected' );
            }

            return __( 'Every eligible simple product' );
        },
        needsConfirmation(): boolean {
            return this.target === 'all' || ( this.target === 'category' && this.strategy === 'replace' );
        },
        canApply(): boolean {
            if ( ! this.selectedPreset ) {
                return false;
            }

            if ( this.target === 'selected' && this.selectedProductIds.length === 0 ) {
                return false;
            }

            if ( this.target === 'category' && ! this.categoryId ) {
                return false;
            }

            return ! this.needsConfirmation || this.scopeConfirmed;
        },
        canSaveCustom(): boolean {
            return Boolean(
                this.customForm.name.trim()
                && this.slugify( this.customForm.identifier || this.customForm.name )
                && this.customForm.groups.length
                && this.customBuilderValid
            );
        },
    },
    mounted() {
        this.popupCloser();
        this.selectedProductIds = ( this.popup.params.selectedProductIds || [] )
            .map( id => Number( id ) )
            .filter( id => id > 0 );
        this.target = this.selectedProductIds.length ? 'selected' : 'category';
        this.loadData();
    },
    watch: {
        target() {
            this.scopeConfirmed = false;
        },
        strategy() {
            this.scopeConfirmed = false;
        },
    },
    methods: {
        __,
        popupCloser,
        slugify( value: unknown ): string {
            return String( value || '' )
                .normalize( 'NFKD' )
                .replace( /[\u0300-\u036f]/g, '' )
                .toLowerCase()
                .trim()
                .replace( /[^a-z0-9]+/g, '-' )
                .replace( /^-+|-+$/g, '' );
        },
        close() {
            this.popup.close();
        },
        loadData() {
            this.loading = true;
            let completed = 0;
            const finish = () => {
                completed += 1;
                if ( completed === 3 ) {
                    this.loading = false;
                    this.selectedPresetIdentifier = this.selectedPresetIdentifier || this.presets[0]?.identifier || '';
                    this.buildRuleRows();
                    if ( ! this.customForm.id && ! this.customForm.name ) {
                        this.startNewPreset();
                    }
                }
            };

            nsHttpClient.get( '/api/products/modifier-presets/library' ).subscribe( {
                next: result => {
                    this.presets = result?.data?.presets || [];
                    finish();
                },
                error: error => {
                    this.loading = false;
                    nsSnackBar.error( error.message || __( 'Unable to load modifier presets.' ) );
                },
            } );

            nsHttpClient.get( '/api/categories' ).subscribe( {
                next: categories => {
                    this.categories = Array.isArray( categories ) ? categories : [];
                    finish();
                },
                error: error => {
                    this.loading = false;
                    nsSnackBar.error( error.message || __( 'Unable to load product categories.' ) );
                },
            } );

            nsHttpClient.get( '/api/products/modifier-presets/category-rules' ).subscribe( {
                next: result => {
                    this.rules = result?.data?.rules || [];
                    finish();
                },
                error: error => {
                    this.loading = false;
                    nsSnackBar.error( error.message || __( 'Unable to load category rules.' ) );
                },
            } );
        },
        buildRuleRows() {
            const ruleMap = new Map( this.rules.map( rule => [ Number( rule.category_id ), rule ] ) );
            this.ruleRows = this.categories.map( category => {
                const rule = ruleMap.get( Number( category.id ) );
                return {
                    id: rule?.id || null,
                    category_id: Number( category.id ),
                    category_name: category.name,
                    preset_identifier: rule?.preset_identifier || '',
                    strategy: rule?.strategy === 'merge' ? 'merge' : 'replace',
                    enabled: rule ? Boolean( rule.enabled ) : true,
                } as CategoryRuleRow;
            } );
        },
        applyPreset() {
            if ( ! this.canApply || this.applying ) {
                return;
            }

            this.applying = true;
            nsHttpClient.post( '/api/products/modifier-presets/bulk-assign', {
                preset: this.selectedPresetIdentifier,
                target: this.target,
                strategy: this.strategy,
                product_ids: this.selectedProductIds,
                category_id: this.categoryId,
            } ).subscribe( {
                next: result => {
                    this.applying = false;
                    nsSnackBar.success( result.message || __( 'The modifier preset has been applied.' ) );
                    this.popup.params.onApplied?.( result );
                },
                error: error => {
                    this.applying = false;
                    nsSnackBar.error( error.message || __( 'The modifier preset could not be applied.' ) );
                },
            } );
        },
        startNewPreset() {
            this.customForm = {
                id: null,
                name: '',
                identifier: '',
                description: '',
                icon: 'la-sliders-h',
                groups: [],
            };
            this.customIdentifierTouched = false;
            this.customBuilderValid = false;
            this.customBuilderIssues = [];
        },
        editCustomPreset( preset: ModifierPreset ) {
            this.customForm = {
                id: preset.id,
                name: preset.name,
                identifier: preset.identifier,
                description: preset.description || '',
                icon: preset.icon || 'la-sliders-h',
                groups: JSON.parse( JSON.stringify( preset.groups || [] ) ),
            };
            this.customIdentifierTouched = true;
        },
        syncCustomIdentifier() {
            if ( ! this.customIdentifierTouched || ! this.customForm.identifier ) {
                this.customForm.identifier = this.slugify( this.customForm.name );
            }
        },
        handleBuilderValidity( state: { valid: boolean; issues: string[] } ) {
            this.customBuilderValid = Boolean( state?.valid );
            this.customBuilderIssues = state?.issues || [];
        },
        saveCustomPreset() {
            if ( ! this.canSaveCustom || this.savingPreset ) {
                return;
            }

            this.savingPreset = true;
            const payload = {
                name: this.customForm.name,
                identifier: this.slugify( this.customForm.identifier || this.customForm.name ),
                description: this.customForm.description,
                icon: this.customForm.icon || 'la-sliders-h',
                groups: this.customForm.groups,
            };
            const request = this.customForm.id
                ? nsHttpClient.put( `/api/products/modifier-presets/${this.customForm.id}`, payload )
                : nsHttpClient.post( '/api/products/modifier-presets', payload );

            request.subscribe( {
                next: result => {
                    this.savingPreset = false;
                    const saved = result?.data?.preset;
                    nsSnackBar.success( result.message || __( 'The custom modifier preset has been saved.' ) );
                    this.refreshPresetLibrary( saved?.id );
                },
                error: error => {
                    this.savingPreset = false;
                    nsSnackBar.error( error.message || __( 'The custom modifier preset could not be saved.' ) );
                },
            } );
        },
        deleteCustomPreset() {
            if ( ! this.customForm.id || this.deletingPreset ) {
                return;
            }

            if ( ! window.confirm( __( 'Delete this custom preset? Category rules using it will also be removed.' ) ) ) {
                return;
            }

            this.deletingPreset = true;
            nsHttpClient.delete( `/api/products/modifier-presets/${this.customForm.id}` ).subscribe( {
                next: result => {
                    this.deletingPreset = false;
                    nsSnackBar.success( result.message || __( 'The custom modifier preset has been deleted.' ) );
                    this.startNewPreset();
                    this.loadData();
                },
                error: error => {
                    this.deletingPreset = false;
                    nsSnackBar.error( error.message || __( 'The custom modifier preset could not be deleted.' ) );
                },
            } );
        },
        refreshPresetLibrary( presetId: number | null = null ) {
            nsHttpClient.get( '/api/products/modifier-presets/library' ).subscribe( {
                next: result => {
                    this.presets = result?.data?.presets || [];
                    const saved = this.presets.find( preset => Number( preset.id ) === Number( presetId ) );
                    if ( saved ) {
                        this.editCustomPreset( saved );
                    }
                    this.selectedPresetIdentifier = this.selectedPresetIdentifier || this.presets[0]?.identifier || '';
                    nsHttpClient.get( '/api/products/modifier-presets/category-rules' ).subscribe( {
                        next: ruleResult => {
                            this.rules = ruleResult?.data?.rules || [];
                            this.buildRuleRows();
                        },
                    } );
                },
                error: error => nsSnackBar.error( error.message || __( 'Unable to refresh modifier presets.' ) ),
            } );
        },
        saveCategoryRule( row: CategoryRuleRow ) {
            if ( ! row.preset_identifier || this.savingRuleCategoryId ) {
                return;
            }

            this.savingRuleCategoryId = row.category_id;
            nsHttpClient.post( '/api/products/modifier-presets/category-rules', {
                category_id: row.category_id,
                preset_identifier: row.preset_identifier,
                strategy: row.strategy,
                enabled: row.enabled,
            } ).subscribe( {
                next: result => {
                    this.savingRuleCategoryId = null;
                    const saved = result?.data?.rule;
                    row.id = saved?.id || row.id;
                    nsSnackBar.success( result.message || __( 'The category rule has been saved.' ) );
                },
                error: error => {
                    this.savingRuleCategoryId = null;
                    nsSnackBar.error( error.message || __( 'The category rule could not be saved.' ) );
                },
            } );
        },
        removeCategoryRule( row: CategoryRuleRow ) {
            if ( ! row.id || this.savingRuleCategoryId ) {
                return;
            }

            this.savingRuleCategoryId = row.category_id;
            nsHttpClient.delete( `/api/products/modifier-presets/category-rules/${row.category_id}` ).subscribe( {
                next: result => {
                    this.savingRuleCategoryId = null;
                    row.id = null;
                    row.preset_identifier = '';
                    row.strategy = 'replace';
                    row.enabled = true;
                    nsSnackBar.success( result.message || __( 'The category rule has been removed.' ) );
                },
                error: error => {
                    this.savingRuleCategoryId = null;
                    nsSnackBar.error( error.message || __( 'The category rule could not be removed.' ) );
                },
            } );
        },
    },
};
</script>
