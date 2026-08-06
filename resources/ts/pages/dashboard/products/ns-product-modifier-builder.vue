<template>
    <section class="karlabs-modifier-builder text-fontcolor">
        <header class="karlabs-modifier-builder-header">
            <div>
                <p class="karlabs-modifier-builder-eyebrow">{{ __( 'Coffee Shop Configuration' ) }}</p>
                <h2>{{ __( 'Product Modifiers & Variants' ) }}</h2>
                <p>
                    {{ __( 'Configure selectable options, price adjustments, defaults, and selection limits for this product.' ) }}
                </p>
            </div>
            <div class="karlabs-modifier-builder-counter">
                <strong>{{ groups.length }}</strong>
                <span>{{ __( 'Groups' ) }}</span>
            </div>
        </header>

        <div class="karlabs-modifier-builder-toolbar">
            <button type="button" class="karlabs-modifier-builder-primary" @click="addGroup()">
                <i class="las la-plus-circle"></i>
                <span>{{ __( 'Add Modifier Group' ) }}</span>
            </button>
            <div class="karlabs-modifier-preset-list">
                <span>{{ __( 'Quick presets:' ) }}</span>
                <button type="button" @click="addPreset( 'serving' )">{{ __( 'Hot / Iced' ) }}</button>
                <button type="button" @click="addPreset( 'size' )">{{ __( 'Size' ) }}</button>
                <button type="button" @click="addPreset( 'sugar' )">{{ __( 'Sugar Level' ) }}</button>
                <button type="button" @click="addPreset( 'extras' )">{{ __( 'Extras' ) }}</button>
            </div>
            <button v-if="groups.length" type="button" class="karlabs-modifier-builder-danger" @click="clearGroups()">
                <i class="las la-trash-alt"></i>
                <span>{{ __( 'Clear All' ) }}</span>
            </button>
        </div>

        <div v-if="issues.length" class="karlabs-modifier-builder-alert" role="alert">
            <div>
                <i class="las la-exclamation-triangle"></i>
            </div>
            <div>
                <strong>{{ __( 'Review this modifier configuration before saving.' ) }}</strong>
                <ul>
                    <li v-for="issue of issues" :key="issue">{{ issue }}</li>
                </ul>
            </div>
        </div>

        <div v-if="groups.length === 0" class="karlabs-modifier-builder-empty">
            <div class="karlabs-modifier-builder-empty-icon">
                <i class="las la-sliders-h"></i>
            </div>
            <h3>{{ __( 'No modifier groups configured' ) }}</h3>
            <p>{{ __( 'Products without modifier groups are added directly to the cart without a customization popup.' ) }}</p>
            <button type="button" class="karlabs-modifier-builder-primary" @click="addPreset( 'serving' )">
                {{ __( 'Start with Hot / Iced' ) }}
            </button>
        </div>

        <div v-else class="karlabs-modifier-builder-groups">
            <article v-for="( group, groupIndex ) of groups" :key="group._key" class="karlabs-modifier-admin-group">
                <header class="karlabs-modifier-admin-group-header">
                    <div class="karlabs-modifier-admin-order">{{ groupIndex + 1 }}</div>
                    <div class="min-w-0 flex-auto">
                        <strong>{{ group.label || __( 'Unnamed Modifier Group' ) }}</strong>
                        <span>{{ group.identifier || __( 'identifier-required' ) }}</span>
                    </div>
                    <div class="karlabs-modifier-admin-actions">
                        <button type="button" :disabled="groupIndex === 0" @click="moveGroup( groupIndex, -1 )" :title="__( 'Move up' )">
                            <i class="las la-arrow-up"></i>
                        </button>
                        <button type="button" :disabled="groupIndex === groups.length - 1" @click="moveGroup( groupIndex, 1 )" :title="__( 'Move down' )">
                            <i class="las la-arrow-down"></i>
                        </button>
                        <button type="button" @click="duplicateGroup( groupIndex )" :title="__( 'Duplicate group' )">
                            <i class="las la-copy"></i>
                        </button>
                        <button type="button" class="danger" @click="removeGroup( groupIndex )" :title="__( 'Remove group' )">
                            <i class="las la-trash-alt"></i>
                        </button>
                    </div>
                </header>

                <div class="karlabs-modifier-admin-group-body">
                    <div class="karlabs-modifier-admin-grid">
                        <label class="karlabs-modifier-admin-field">
                            <span>{{ __( 'Group Label' ) }}</span>
                            <input :value="group.label" type="text" maxlength="80" @input="updateGroupLabel( group, $event )" :placeholder="__( 'Example: Size' )">
                        </label>
                        <label class="karlabs-modifier-admin-field">
                            <span>{{ __( 'Identifier' ) }}</span>
                            <input v-model="group.identifier" type="text" maxlength="80" @blur="group.identifier = slugify( group.identifier )" placeholder="size">
                        </label>
                        <label class="karlabs-modifier-admin-field">
                            <span>{{ __( 'Selection Type' ) }}</span>
                            <select v-model="group.type" @change="handleTypeChanged( group )">
                                <option value="single">{{ __( 'Single Choice' ) }}</option>
                                <option value="multiple">{{ __( 'Multiple Choice' ) }}</option>
                            </select>
                        </label>
                        <label class="karlabs-modifier-admin-switch-field">
                            <input v-model="group.required" type="checkbox" @change="handleRequiredChanged( group )">
                            <span>
                                <strong>{{ __( 'Required Selection' ) }}</strong>
                                <small>{{ __( 'Cashier must complete this group before adding the item.' ) }}</small>
                            </span>
                        </label>
                    </div>

                    <div class="karlabs-modifier-limit-row">
                        <div>
                            <strong>{{ __( 'Selection Limits' ) }}</strong>
                            <span>{{ group.type === 'single' ? __( 'Single choice always allows a maximum of one option.' ) : __( 'Set how many options the cashier can select.' ) }}</span>
                        </div>
                        <label>
                            <span>{{ __( 'Minimum' ) }}</span>
                            <input v-model.number="group.min" type="number" min="0" :max="group.type === 'single' ? 1 : group.options.length" @change="normalizeLimits( group )">
                        </label>
                        <label>
                            <span>{{ __( 'Maximum' ) }}</span>
                            <input v-model.number="group.max" type="number" min="1" :max="Math.max( 1, group.options.length )" :disabled="group.type === 'single'" @change="normalizeLimits( group )">
                        </label>
                    </div>

                    <div class="karlabs-modifier-options-header">
                        <div>
                            <strong>{{ __( 'Options' ) }}</strong>
                            <span>{{ __( 'Price is an adjustment added to the product base price. Use 0 for included options.' ) }}</span>
                        </div>
                        <button type="button" @click="addOption( group )">
                            <i class="las la-plus"></i>
                            <span>{{ __( 'Add Option' ) }}</span>
                        </button>
                    </div>

                    <div class="karlabs-modifier-option-table">
                        <div class="karlabs-modifier-option-table-head">
                            <span>{{ __( 'Option Label' ) }}</span>
                            <span>{{ __( 'Identifier' ) }}</span>
                            <span>{{ __( 'Price Adjustment' ) }}</span>
                            <span>{{ __( 'Default' ) }}</span>
                            <span>{{ __( 'Actions' ) }}</span>
                        </div>
                        <div v-for="( option, optionIndex ) of group.options" :key="option._key" class="karlabs-modifier-option-row">
                            <input :value="option.label" type="text" maxlength="80" @input="updateOptionLabel( option, $event )" :placeholder="__( 'Example: Large' )">
                            <input v-model="option.identifier" type="text" maxlength="80" @blur="option.identifier = slugify( option.identifier )" placeholder="large">
                            <div class="karlabs-modifier-price-input">
                                <span>Rp</span>
                                <input v-model.number="option.price" type="number" step="500" inputmode="decimal">
                            </div>
                            <label class="karlabs-modifier-default-control">
                                <input
                                    :type="group.type === 'single' ? 'radio' : 'checkbox'"
                                    :name="'modifier-default-' + group._key"
                                    :checked="Boolean( option.default )"
                                    @change="setDefaultOption( group, option, $event )"
                                >
                                <span>{{ option.default ? __( 'Default' ) : __( 'No' ) }}</span>
                            </label>
                            <div class="karlabs-modifier-option-actions">
                                <button type="button" :disabled="optionIndex === 0" @click="moveOption( group, optionIndex, -1 )"><i class="las la-arrow-up"></i></button>
                                <button type="button" :disabled="optionIndex === group.options.length - 1" @click="moveOption( group, optionIndex, 1 )"><i class="las la-arrow-down"></i></button>
                                <button type="button" class="danger" :disabled="group.options.length === 1" @click="removeOption( group, optionIndex )"><i class="las la-times"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <footer v-if="groups.length" class="karlabs-modifier-builder-summary">
            <div>
                <span>{{ __( 'Configured groups' ) }}</span>
                <strong>{{ groups.length }}</strong>
            </div>
            <div>
                <span>{{ __( 'Total options' ) }}</span>
                <strong>{{ totalOptions }}</strong>
            </div>
            <div>
                <span>{{ __( 'Required groups' ) }}</span>
                <strong>{{ requiredGroups }}</strong>
            </div>
            <div :class="issues.length ? 'has-errors' : 'is-valid'">
                <span>{{ __( 'Configuration' ) }}</span>
                <strong>{{ issues.length ? __( 'Needs review' ) : __( 'Ready to save' ) }}</strong>
            </div>
        </footer>
    </section>
</template>

<script lang="ts">
import { __ } from '~/libraries/lang';
import type { ProductModifierGroup, ProductModifierOption } from '~/interfaces/product-modifier';

type BuilderOption = ProductModifierOption & { _key: string };
type BuilderGroup = Omit<ProductModifierGroup, 'options'> & { _key: string; options: BuilderOption[] };

export default {
    name: 'ns-product-modifier-builder',
    props: {
        modelValue: {
            type: [ Array, String ],
            default: () => [],
        },
    },
    emits: [ 'update:modelValue', 'validity' ],
    data() {
        return {
            groups: [] as BuilderGroup[],
            syncingFromParent: false,
            sequence: 0,
        };
    },
    computed: {
        totalOptions(): number {
            return this.groups.reduce( ( total, group ) => total + group.options.length, 0 );
        },
        requiredGroups(): number {
            return this.groups.filter( group => group.required ).length;
        },
        issues(): string[] {
            const issues: string[] = [];
            const groupIdentifiers = new Set<string>();

            this.groups.forEach( ( group, groupIndex ) => {
                const title = group.label || __( 'Group {number}' ).replace( '{number}', String( groupIndex + 1 ) );
                const identifier = this.slugify( group.identifier );

                if ( ! group.label.trim() ) {
                    issues.push( __( '{group}: group label is required.' ).replace( '{group}', title ) );
                }

                if ( ! identifier ) {
                    issues.push( __( '{group}: identifier is required.' ).replace( '{group}', title ) );
                } else if ( groupIdentifiers.has( identifier ) ) {
                    issues.push( __( '{group}: group identifier must be unique.' ).replace( '{group}', title ) );
                }

                groupIdentifiers.add( identifier );

                if ( group.options.length === 0 ) {
                    issues.push( __( '{group}: add at least one option.' ).replace( '{group}', title ) );
                }

                if ( Number( group.min ) > Number( group.max ) ) {
                    issues.push( __( '{group}: minimum cannot exceed maximum.' ).replace( '{group}', title ) );
                }

                if ( Number( group.max ) > group.options.length ) {
                    issues.push( __( '{group}: maximum cannot exceed the option count.' ).replace( '{group}', title ) );
                }

                const optionIdentifiers = new Set<string>();
                const defaultCount = group.options.filter( option => option.default ).length;

                if ( group.type === 'single' && defaultCount > 1 ) {
                    issues.push( __( '{group}: single-choice groups can only have one default.' ).replace( '{group}', title ) );
                }

                if ( defaultCount > Number( group.max ) ) {
                    issues.push( __( '{group}: default options exceed the maximum selection.' ).replace( '{group}', title ) );
                }

                group.options.forEach( ( option, optionIndex ) => {
                    const optionTitle = option.label || __( 'Option {number}' ).replace( '{number}', String( optionIndex + 1 ) );
                    const optionIdentifier = this.slugify( option.identifier );

                    if ( ! option.label.trim() ) {
                        issues.push( __( '{group} / {option}: option label is required.' )
                            .replace( '{group}', title )
                            .replace( '{option}', optionTitle ) );
                    }

                    if ( ! optionIdentifier ) {
                        issues.push( __( '{group} / {option}: identifier is required.' )
                            .replace( '{group}', title )
                            .replace( '{option}', optionTitle ) );
                    } else if ( optionIdentifiers.has( optionIdentifier ) ) {
                        issues.push( __( '{group}: option identifiers must be unique.' ).replace( '{group}', title ) );
                    }

                    optionIdentifiers.add( optionIdentifier );
                });
            });

            return [ ...new Set( issues ) ];
        },
    },
    watch: {
        modelValue: {
            immediate: true,
            deep: true,
            handler( value ) {
                const incoming = this.parseGroups( value );
                const current = this.serializeGroups();

                if ( JSON.stringify( incoming ) === JSON.stringify( current ) ) {
                    return;
                }

                this.syncingFromParent = true;
                this.groups = incoming.map( group => this.hydrateGroup( group ) );
                this.$nextTick( () => {
                    this.syncingFromParent = false;
                    this.emitValidity();
                });
            },
        },
        groups: {
            deep: true,
            handler() {
                if ( this.syncingFromParent ) {
                    return;
                }

                this.$emit( 'update:modelValue', this.serializeGroups() );
                this.emitValidity();
            },
        },
    },
    methods: {
        __,
        nextKey( prefix: string ): string {
            this.sequence += 1;
            return `${prefix}-${Date.now()}-${this.sequence}`;
        },
        slugify( value: unknown ): string {
            return String( value || '' )
                .normalize( 'NFKD' )
                .replace( /[\u0300-\u036f]/g, '' )
                .toLowerCase()
                .trim()
                .replace( /[^a-z0-9]+/g, '-' )
                .replace( /^-+|-+$/g, '' );
        },
        parseGroups( value: unknown ): ProductModifierGroup[] {
            if ( typeof value === 'string' ) {
                try {
                    value = JSON.parse( value || '[]' );
                } catch ( error ) {
                    return [];
                }
            }

            return Array.isArray( value ) ? value : [];
        },
        hydrateGroup( group: ProductModifierGroup ): BuilderGroup {
            const type = group.type === 'multiple' ? 'multiple' : 'single';
            const options = Array.isArray( group.options ) && group.options.length
                ? group.options.map( option => this.hydrateOption( option ) )
                : [ this.makeOption( __( 'Standard' ), 0, true ) ];

            return {
                _key: this.nextKey( 'group' ),
                label: String( group.label || '' ),
                identifier: this.slugify( group.identifier || group.label ),
                type,
                required: Boolean( group.required ),
                min: Number( group.min ?? ( group.required ? 1 : 0 ) ),
                max: type === 'single' ? 1 : Number( group.max ?? options.length ),
                options,
            };
        },
        hydrateOption( option: ProductModifierOption ): BuilderOption {
            return {
                _key: this.nextKey( 'option' ),
                label: String( option.label || '' ),
                identifier: this.slugify( option.identifier || option.label ),
                price: Number( option.price || 0 ),
                default: Boolean( option.default ),
            };
        },
        makeOption( label = '', price = 0, isDefault = false ): BuilderOption {
            return {
                _key: this.nextKey( 'option' ),
                label,
                identifier: this.slugify( label ),
                price,
                default: isDefault,
            };
        },
        makeGroup( label = __( 'New Modifier Group' ), type: 'single' | 'multiple' = 'single' ): BuilderGroup {
            const firstOption = this.makeOption( __( 'Standard' ), 0, true );

            return {
                _key: this.nextKey( 'group' ),
                label,
                identifier: this.createUniqueGroupIdentifier( this.slugify( label ) || 'modifier-group' ),
                type,
                required: type === 'single',
                min: type === 'single' ? 1 : 0,
                max: 1,
                options: [ firstOption ],
            };
        },
        createUniqueGroupIdentifier( base: string ): string {
            const existing = new Set( this.groups.map( group => this.slugify( group.identifier ) ) );
            let identifier = base;
            let suffix = 2;

            while ( existing.has( identifier ) ) {
                identifier = `${base}-${suffix}`;
                suffix += 1;
            }

            return identifier;
        },
        serializeGroups(): ProductModifierGroup[] {
            return this.groups.map( group => ({
                identifier: this.slugify( group.identifier || group.label ),
                label: String( group.label || '' ).trim(),
                type: group.type === 'multiple' ? 'multiple' : 'single',
                required: Boolean( group.required ),
                min: Number( group.min || 0 ),
                max: group.type === 'single' ? 1 : Number( group.max || 1 ),
                options: group.options.map( option => ({
                    identifier: this.slugify( option.identifier || option.label ),
                    label: String( option.label || '' ).trim(),
                    price: Number( option.price || 0 ),
                    default: Boolean( option.default ),
                }) ),
            }) );
        },
        emitValidity() {
            this.$emit( 'validity', {
                valid: this.issues.length === 0,
                issues: this.issues,
            });
        },
        addGroup() {
            this.groups.push( this.makeGroup() );
        },
        removeGroup( index: number ) {
            if ( window.confirm( __( 'Remove this modifier group?' ) ) ) {
                this.groups.splice( index, 1 );
            }
        },
        duplicateGroup( index: number ) {
            const duplicate = this.hydrateGroup( JSON.parse( JSON.stringify( this.serializeGroups()[ index ] ) ) );
            duplicate.label = `${duplicate.label} ${__( 'Copy' )}`;
            duplicate.identifier = this.createUniqueGroupIdentifier( this.slugify( duplicate.label ) );
            this.groups.splice( index + 1, 0, duplicate );
        },
        moveGroup( index: number, direction: number ) {
            const target = index + direction;

            if ( target < 0 || target >= this.groups.length ) {
                return;
            }

            const [ group ] = this.groups.splice( index, 1 );
            this.groups.splice( target, 0, group );
        },
        addOption( group: BuilderGroup ) {
            const option = this.makeOption( __( 'New Option' ), 0, false );
            option.identifier = this.createUniqueOptionIdentifier( group, 'new-option' );
            group.options.push( option );
            this.normalizeLimits( group );
        },
        removeOption( group: BuilderGroup, index: number ) {
            if ( group.options.length <= 1 ) {
                return;
            }

            group.options.splice( index, 1 );
            this.normalizeLimits( group );
        },
        moveOption( group: BuilderGroup, index: number, direction: number ) {
            const target = index + direction;

            if ( target < 0 || target >= group.options.length ) {
                return;
            }

            const [ option ] = group.options.splice( index, 1 );
            group.options.splice( target, 0, option );
        },
        createUniqueOptionIdentifier( group: BuilderGroup, base: string ): string {
            const existing = new Set( group.options.map( option => this.slugify( option.identifier ) ) );
            let identifier = base;
            let suffix = 2;

            while ( existing.has( identifier ) ) {
                identifier = `${base}-${suffix}`;
                suffix += 1;
            }

            return identifier;
        },
        updateGroupLabel( group: BuilderGroup, event: Event ) {
            const oldAutoIdentifier = this.slugify( group.label );
            const value = ( event.target as HTMLInputElement ).value;
            group.label = value;

            if ( ! group.identifier || group.identifier === oldAutoIdentifier ) {
                group.identifier = this.createUniqueGroupIdentifier( this.slugify( value ) || 'modifier-group' );
            }
        },
        updateOptionLabel( option: BuilderOption, event: Event ) {
            const oldAutoIdentifier = this.slugify( option.label );
            const value = ( event.target as HTMLInputElement ).value;
            option.label = value;

            if ( ! option.identifier || option.identifier === oldAutoIdentifier ) {
                option.identifier = this.slugify( value );
            }
        },
        handleTypeChanged( group: BuilderGroup ) {
            if ( group.type === 'single' ) {
                group.max = 1;
                group.min = group.required ? 1 : Math.min( Number( group.min || 0 ), 1 );
                let defaultFound = false;
                group.options.forEach( option => {
                    if ( option.default && ! defaultFound ) {
                        defaultFound = true;
                    } else if ( option.default ) {
                        option.default = false;
                    }
                });
            } else {
                group.max = Math.max( 1, Math.min( group.options.length, Number( group.max || group.options.length ) ) );
            }
        },
        handleRequiredChanged( group: BuilderGroup ) {
            if ( group.required && Number( group.min ) === 0 ) {
                group.min = 1;
            }

            if ( ! group.required && group.type === 'single' ) {
                group.min = 0;
            }

            this.normalizeLimits( group );
        },
        normalizeLimits( group: BuilderGroup ) {
            if ( group.type === 'single' ) {
                group.max = 1;
                group.min = Math.max( group.required ? 1 : 0, Math.min( 1, Number( group.min || 0 ) ) );
                return;
            }

            group.max = Math.max( 1, Math.min( group.options.length, Number( group.max || group.options.length ) ) );
            group.min = Math.max( group.required ? 1 : 0, Math.min( group.max, Number( group.min || 0 ) ) );
        },
        setDefaultOption( group: BuilderGroup, selectedOption: BuilderOption, event: Event ) {
            const checked = ( event.target as HTMLInputElement ).checked;

            if ( group.type === 'single' ) {
                group.options.forEach( option => option.default = option._key === selectedOption._key );
                return;
            }

            selectedOption.default = checked;
        },
        clearGroups() {
            if ( window.confirm( __( 'Clear every modifier group for this product?' ) ) ) {
                this.groups.splice( 0 );
            }
        },
        addPreset( preset: string ) {
            const factories: Record<string, () => BuilderGroup> = {
                serving: () => this.createPresetGroup( 'Serving', 'single', true, 1, 1, [
                    [ 'Hot', 0, true ],
                    [ 'Iced', 0, false ],
                ] ),
                size: () => this.createPresetGroup( 'Size', 'single', true, 1, 1, [
                    [ 'Regular', 0, true ],
                    [ 'Large', 5000, false ],
                ] ),
                sugar: () => this.createPresetGroup( 'Sugar Level', 'single', true, 1, 1, [
                    [ 'Normal', 0, true ],
                    [ 'Less Sugar', 0, false ],
                    [ 'No Sugar', 0, false ],
                ] ),
                extras: () => this.createPresetGroup( 'Extras', 'multiple', false, 0, 3, [
                    [ 'Extra Shot', 5000, false ],
                    [ 'Whipped Cream', 3000, false ],
                    [ 'Extra Syrup', 3000, false ],
                ] ),
            };

            if ( factories[ preset ] ) {
                this.groups.push( factories[ preset ]() );
            }
        },
        createPresetGroup(
            label: string,
            type: 'single' | 'multiple',
            required: boolean,
            min: number,
            max: number,
            options: Array<[string, number, boolean]>
        ): BuilderGroup {
            return {
                _key: this.nextKey( 'group' ),
                label,
                identifier: this.createUniqueGroupIdentifier( this.slugify( label ) ),
                type,
                required,
                min,
                max: type === 'single' ? 1 : Math.min( max, options.length ),
                options: options.map( option => this.makeOption( option[0], option[1], option[2] ) ),
            };
        },
    },
};
</script>
