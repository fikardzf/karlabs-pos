<template>
    <div class="ns-box shadow w-[94vw] max-w-4xl max-h-[92vh] overflow-hidden flex flex-col karlabs-modifier-popup">
        <header class="flex items-center justify-between gap-3 px-4 py-3 border-b ns-box-header karlabs-modifier-header">
            <div class="min-w-0">
                <p class="text-xs uppercase tracking-wide text-fontcolor-soft">{{ __( 'Customize Item' ) }}</p>
                <h2 class="text-xl font-bold text-fontcolor truncate">{{ productName }}</h2>
            </div>
            <ns-close-button @click="closePopup()"></ns-close-button>
        </header>

        <div class="flex-auto overflow-y-auto karlabs-modifier-body karlabs-modifier-scroll-area">
            <div class="grid grid-cols-1 lg:grid-cols-[1fr_18rem] min-h-full karlabs-modifier-layout">
                <div class="p-4 space-y-4 karlabs-modifier-options-pane">
                    <section v-for="group of groups" :key="group.identifier" class="karlabs-modifier-group">
                        <div class="flex items-center justify-between gap-3 mb-2">
                            <div>
                                <h3 class="font-semibold text-fontcolor">{{ group.label }}</h3>
                                <p class="text-xs text-fontcolor-soft">
                                    {{ group.type === 'multiple'
                                        ? __( 'Choose up to {count}' ).replace( '{count}', String( group.max || group.options.length ) )
                                        : __( 'Choose one option' ) }}
                                </p>
                            </div>
                            <span v-if="group.required" class="karlabs-modifier-required">{{ __( 'Required' ) }}</span>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                            <button
                                v-for="option of group.options"
                                :key="option.identifier"
                                type="button"
                                @click="toggleOption( group, option )"
                                :class="isSelected( group, option ) ? 'karlabs-modifier-option-active' : ''"
                                class="karlabs-modifier-option"
                            >
                                <span class="font-semibold leading-tight">{{ option.label }}</span>
                                <span class="text-xs" :class="option.price > 0 ? 'text-success-primary' : 'text-fontcolor-soft'">
                                    {{ option.price > 0 ? '+' + nsAmount( option.price ) : __( 'Included' ) }}
                                </span>
                            </button>
                        </div>
                    </section>

                    <section class="karlabs-modifier-group">
                        <div class="mb-2">
                            <h3 class="font-semibold text-fontcolor">{{ __( 'Kitchen / Barista Note' ) }}</h3>
                            <p class="text-xs text-fontcolor-soft">{{ __( 'Optional instruction for this item.' ) }}</p>
                        </div>
                        <textarea
                            v-model="kitchenNote"
                            maxlength="190"
                            rows="3"
                            :placeholder="__( 'Example: separate ice, no straw, sauce on the side' )"
                            class="w-full border rounded-lg p-3 outline-hidden elevation-surface text-fontcolor"
                        ></textarea>
                        <p class="text-xs text-right text-fontcolor-soft mt-1">{{ kitchenNote.length }}/190</p>
                    </section>
                </div>

                <aside class="border-t lg:border-t-0 lg:border-l p-4 karlabs-modifier-summary">
                    <p class="text-xs uppercase tracking-wide text-fontcolor-soft mb-2">{{ __( 'Item Summary' ) }}</p>
                    <h3 class="font-bold text-fontcolor mb-3">{{ productName }}</h3>

                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-fontcolor-soft">{{ __( 'Base Price' ) }}</span>
                            <strong>{{ nsAmount( basePrice ) }}</strong>
                        </div>
                        <div v-for="modifier of selectedModifiers" :key="modifier.group_identifier + '-' + modifier.option_identifier" class="flex justify-between gap-3">
                            <span class="text-fontcolor-soft truncate">{{ modifier.option_label }}</span>
                            <strong>{{ modifier.price > 0 ? '+' + nsAmount( modifier.price ) : '—' }}</strong>
                        </div>
                        <div class="border-t pt-2 flex justify-between gap-3">
                            <span class="font-semibold">{{ __( 'Modifier Total' ) }}</span>
                            <strong>{{ nsAmount( modifierTotal ) }}</strong>
                        </div>
                        <div class="karlabs-modifier-final-price flex justify-between gap-3">
                            <span>{{ __( 'Final Unit Price' ) }}</span>
                            <strong>{{ nsAmount( finalPrice ) }}</strong>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        <footer class="flex items-center justify-between gap-3 p-3 border-t ns-box-footer karlabs-modifier-footer">
            <button type="button" @click="closePopup()" class="karlabs-modifier-cancel">
                {{ __( 'Cancel' ) }}
            </button>
            <button type="button" @click="confirmSelection()" class="karlabs-modifier-confirm">
                <i class="las la-check-circle"></i>
                <span>{{ isEditing ? __( 'Update Item' ) : __( 'Add Item' ) }}</span>
                <strong>{{ nsAmount( finalPrice ) }}</strong>
            </button>
        </footer>
    </div>
</template>

<script lang="ts">
import { nsSnackBar } from '~/bootstrap';
import { nsAmount } from '~/filters/currency';
import { __ } from '~/libraries/lang';
import popupCloser from '~/libraries/popup-closer';
import type {
    ProductModifierGroup,
    ProductModifierOption,
    ProductModifierSelection,
} from '~/interfaces/product-modifier';

export default {
    name: 'ns-pos-product-modifier-popup',
    props: [ 'popup' ],
    data() {
        return {
            groups: [] as ProductModifierGroup[],
            selections: {} as Record<string, string | string[]>,
            kitchenNote: '',
            basePrice: 0,
            productName: '',
            isEditing: false,
        };
    },
    computed: {
        selectedModifiers(): ProductModifierSelection[] {
            const result: ProductModifierSelection[] = [];

            this.groups.forEach( ( group: ProductModifierGroup ) => {
                group.options.forEach( ( option: ProductModifierOption ) => {
                    if ( this.isSelected( group, option ) ) {
                        result.push({
                            group_identifier: group.identifier,
                            group_label: group.label,
                            option_identifier: option.identifier,
                            option_label: option.label,
                            price: Number( option.price || 0 ),
                        });
                    }
                });
            });

            return result;
        },
        modifierTotal(): number {
            return this.selectedModifiers.reduce( ( total, modifier ) => total + Number( modifier.price || 0 ), 0 );
        },
        finalPrice(): number {
            return Number( this.basePrice || 0 ) + this.modifierTotal;
        },
    },
    mounted() {
        const rawGroups = this.popup.params.groups || [];
        this.groups = typeof rawGroups === 'string' ? JSON.parse( rawGroups || '[]' ) : rawGroups;
        this.basePrice = Number( this.popup.params.basePrice || 0 );
        this.productName = this.popup.params.productName || __( 'Product' );
        this.kitchenNote = this.popup.params.kitchenNote || '';
        this.isEditing = Boolean( this.popup.params.isEditing );

        const existingModifiers: ProductModifierSelection[] = this.popup.params.existingModifiers || [];

        this.groups.forEach( ( group: ProductModifierGroup ) => {
            const existing = existingModifiers
                .filter( modifier => modifier.group_identifier === group.identifier )
                .map( modifier => modifier.option_identifier );
            const defaults = group.options
                .filter( option => option.default )
                .map( option => option.identifier );
            const selected = existing.length > 0 ? existing : defaults;

            this.selections[ group.identifier ] = group.type === 'multiple'
                ? selected
                : ( selected[0] || '' );
        });

        this.popupCloser();
    },
    methods: {
        __,
        nsAmount,
        popupCloser,
        closePopup() {
            this.popup.params.reject( false );
            this.popup.close();
        },
        isSelected( group: ProductModifierGroup, option: ProductModifierOption ): boolean {
            const selected = this.selections[ group.identifier ];

            return Array.isArray( selected )
                ? selected.includes( option.identifier )
                : selected === option.identifier;
        },
        toggleOption( group: ProductModifierGroup, option: ProductModifierOption ) {
            if ( group.type === 'single' ) {
                this.selections[ group.identifier ] = option.identifier;
                return;
            }

            const selected = Array.isArray( this.selections[ group.identifier ] )
                ? [ ...( this.selections[ group.identifier ] as string[] ) ]
                : [];
            const index = selected.indexOf( option.identifier );

            if ( index >= 0 ) {
                selected.splice( index, 1 );
                this.selections[ group.identifier ] = selected;
                return;
            }

            const maximum = Number( group.max || group.options.length );

            if ( selected.length >= maximum ) {
                return nsSnackBar.info(
                    __( 'You can select up to {count} options for {group}.' )
                        .replace( '{count}', String( maximum ) )
                        .replace( '{group}', group.label )
                );
            }

            selected.push( option.identifier );
            this.selections[ group.identifier ] = selected;
        },
        confirmSelection() {
            for ( const group of this.groups ) {
                const selected = this.selections[ group.identifier ];
                const count = Array.isArray( selected ) ? selected.length : ( selected ? 1 : 0 );
                const minimum = Number( group.min ?? ( group.required ? 1 : 0 ) );

                if ( count < minimum ) {
                    return nsSnackBar.error(
                        __( 'Please complete the required option: {group}.' ).replace( '{group}', group.label )
                    );
                }
            }

            const note = this.kitchenNote.trim() || null;
            const signature = JSON.stringify({
                modifiers: this.selectedModifiers.map( modifier => ({
                    group: modifier.group_identifier,
                    option: modifier.option_identifier,
                }) ),
                note,
            });

            this.popup.params.resolve({
                modifiers: this.selectedModifiers,
                modifier_total: this.modifierTotal,
                modifier_signature: signature,
                kitchen_note: note,
            });
            this.popup.close();
        },
    },
};
</script>
