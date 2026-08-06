<template>
    <div class="karlabs-modifier-preset-popup ns-box shadow-xl flex flex-col overflow-hidden">
        <header class="karlabs-modifier-preset-popup-header ns-box-header border-b border-box-edge">
            <div>
                <p>{{ __( 'Coffee Shop Administration' ) }}</p>
                <h2>{{ __( 'Modifier Preset Library' ) }}</h2>
                <span>{{ __( 'Apply one consistent modifier template to selected products, one category, or the full product catalog.' ) }}</span>
            </div>
            <ns-close-button @click="close()"></ns-close-button>
        </header>

        <div v-if="loading" class="karlabs-modifier-preset-loading">
            <ns-spinner></ns-spinner>
            <span>{{ __( 'Loading modifier presets...' ) }}</span>
        </div>

        <div v-else class="karlabs-modifier-preset-popup-body">
            <section class="karlabs-modifier-preset-library">
                <div class="karlabs-modifier-preset-section-heading">
                    <div>
                        <h3>{{ __( 'Choose a preset' ) }}</h3>
                        <p>{{ __( 'Preset prices and defaults can still be edited per product after assignment.' ) }}</p>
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
                            <strong>{{ preset.name }}</strong>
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
                            <small>{{ __( 'Keep customized groups and append only preset groups that do not exist yet.' ) }}</small>
                        </span>
                    </label>
                </div>

                <div class="karlabs-modifier-preset-summary">
                    <span>{{ __( 'Ready to apply' ) }}</span>
                    <strong>{{ selectedPreset?.name || __( 'Choose a preset' ) }}</strong>
                    <small>{{ targetSummary }}</small>
                </div>

                <label v-if="target === 'all' || ( target === 'category' && strategy === 'replace' )" class="karlabs-modifier-preset-confirmation">
                    <input v-model="scopeConfirmed" type="checkbox">
                    <span>{{ __( 'I understand that this bulk action may replace existing modifier configuration.' ) }}</span>
                </label>
            </aside>
        </div>

        <footer class="karlabs-modifier-preset-popup-footer ns-box-footer border-t border-box-edge">
            <button type="button" class="karlabs-modifier-preset-cancel" @click="close()">
                {{ __( 'Cancel' ) }}
            </button>
            <button type="button" class="karlabs-modifier-preset-apply" :disabled="!canApply || applying" @click="applyPreset()">
                <ns-spinner v-if="applying" size="4" border="2"></ns-spinner>
                <template v-else>
                    <i class="las la-layer-group"></i>
                    <span>{{ __( 'Apply Preset' ) }}</span>
                </template>
            </button>
        </footer>
    </div>
</template>

<script lang="ts">
import { __ } from '~/libraries/lang';
import popupCloser from '~/libraries/popup-closer';
import { nsHttpClient, nsSnackBar } from '~/bootstrap';

interface ModifierPreset {
    identifier: string;
    name: string;
    description: string;
    icon: string;
    groups: Array<any>;
    group_count: number;
    option_count: number;
}

export default {
    name: 'ns-product-modifier-preset-popup',
    props: [ 'popup' ],
    data() {
        return {
            loading: true,
            applying: false,
            presets: [] as ModifierPreset[],
            categories: [] as Array<any>,
            selectedPresetIdentifier: '',
            selectedProductIds: [] as number[],
            target: 'category',
            categoryId: null as number | null,
            strategy: 'replace',
            scopeConfirmed: false,
        };
    },
    computed: {
        selectedPreset(): ModifierPreset | null {
            return this.presets.find( preset => preset.identifier === this.selectedPresetIdentifier ) || null;
        },
        targetSummary(): string {
            if ( this.target === 'selected' ) {
                return __( '{count} selected product(s)' ).replace( '{count}', String( this.selectedProductIds.length ) );
            }

            if ( this.target === 'category' ) {
                const category = this.categories.find( item => Number( item.id ) === Number( this.categoryId ) );
                return category?.name || __( 'No category selected' );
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

            if ( this.needsConfirmation && ! this.scopeConfirmed ) {
                return false;
            }

            return true;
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
        close() {
            this.popup.close();
        },
        loadData() {
            let presetsLoaded = false;
            let categoriesLoaded = false;

            const finish = () => {
                if ( presetsLoaded && categoriesLoaded ) {
                    this.loading = false;
                    this.selectedPresetIdentifier = this.presets[0]?.identifier || '';
                }
            };

            nsHttpClient.get( '/api/products/modifier-presets/library' ).subscribe( {
                next: result => {
                    this.presets = result?.data?.presets || [];
                    presetsLoaded = true;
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
                    categoriesLoaded = true;
                    finish();
                },
                error: error => {
                    this.loading = false;
                    nsSnackBar.error( error.message || __( 'Unable to load product categories.' ) );
                },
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
                    this.close();
                },
                error: error => {
                    this.applying = false;
                    nsSnackBar.error( error.message || __( 'The modifier preset could not be applied.' ) );
                },
            } );
        },
    },
};
</script>
