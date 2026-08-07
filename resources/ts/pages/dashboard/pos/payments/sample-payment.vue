<template>
    <div class="h-full w-full karlabs-pos-payment-method karlabs-payment-mode-standard karlabs-cash-calculator-recovered">
        <div class="karlabs-payment-summary-section" v-if="order">
            <div class="grid grid-cols-2 karlabs-payment-stats-grid karlabs-payment-stats-professional">
                <div id="details" class="flex justify-between items-center border elevation-surface info karlabs-payment-stat-card karlabs-payment-stat-total">
                    <span>{{ __( 'Total' ) }} :</span>
                    <span>{{ nsCurrency( order.total ) }}</span>
                </div>
                <div id="discount" @click="toggleDiscount()" class="cursor-pointer flex justify-between items-center border elevation-surface error karlabs-payment-stat-card karlabs-payment-stat-discount">
                    <span>{{ __( 'Discount' ) }} :</span>
                    <span>{{ nsCurrency( order.discount ) }}</span>
                </div>
                <div id="paid" class="flex justify-between items-center border elevation-surface success karlabs-payment-stat-card karlabs-payment-stat-paid">
                    <span>{{ __( 'Paid' ) }} :</span>
                    <span>{{ nsCurrency( order.tendered ) }}</span>
                </div>
                <div id="change" class="flex justify-between items-center border elevation-surface warning karlabs-payment-stat-card karlabs-payment-stat-change">
                    <span>{{ __( 'Change' ) }} :</span>
                    <span>{{ nsCurrency( order.change ) }}</span>
                </div>
                <div id="screen" class="col-span-2 flex justify-between items-center elevation-surface border karlabs-payment-stat-card karlabs-payment-stat-screen">
                    <span>{{ __( 'Screen' ) }} :</span>
                    <span>{{ nsCurrency( backValue / number ) }}</span>
                </div>
            </div>
        </div>

        <div class="karlabs-payment-keypad-section">
            <div class="karlabs-account-style-calculator karlabs-cash-calculator-grid">
                <div class="karlabs-account-style-numpad">
                    <div id="numpad" class="karlabs-payment-numpad">
                        <div
                            @click="inputValue( key )"
                            :key="index"
                            v-for="(key,index) of keys"
                            class="ns-numpad-key karlabs-amount-shortcut border flex items-center justify-center cursor-pointer">
                            <span v-if="key.value !== undefined">{{ key.value }}</span>
                            <i v-if="key.icon" class="las" :class="key.icon"></i>
                        </div>
                    </div>
                </div>

                <div class="karlabs-account-style-shortcuts karlabs-cash-shortcut-stack">
                    <button
                        v-for="(amount, index) of amountShortcuts"
                        :key="index"
                        type="button"
                        @click="increaseBy({ value : amount })"
                        class="ns-numpad-key karlabs-account-shortcut-button border flex items-center justify-center cursor-pointer">
                        <span>{{ formatShortcutAmount( amount ) }}</span>
                    </button>
                </div>

                <button
                    type="button"
                    @click="makeFullPayment()"
                    class="karlabs-account-action-button karlabs-full-payment-button bg-success-secondary border-success-tertiary text-white border flex items-center justify-center cursor-pointer">
                    <i class="las la-coins"></i>
                    <span>{{ __( 'Full Payment' ) }}</span>
                </button>

                <button
                    type="button"
                    @click="$emit( 'submit' )"
                    :disabled="order.tendered < order.total"
                    class="karlabs-account-action-button karlabs-inline-submit-button border flex items-center justify-center">
                    <i class="las la-cash-register"></i>
                    <span>{{ __( 'Submit Payment' ) }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
<script>
import { Popup } from '~/libraries/popup';
import nsPosDiscountPopupVue from '~/popups/ns-pos-discount-popup.vue';
import nsPosConfirmPopupVue from '~/popups/ns-pos-confirm-popup.vue';
import { __ } from '~/libraries/lang';
import { nsSnackBar } from '~/bootstrap';
import { nsCurrency } from '~/filters/currency';

export default {
    name: 'sample-payment',
    props: [ 'label', 'identifier' ],
    emits: [ 'submit' ],
    data() {
        return {
            backValue: '0',
            number: parseInt(
                1 + ( new Array( parseInt( ns.currency.ns_currency_precision ) ) )
                .fill('')
                .map( _ => 0 )
                .join('')
            ),
            order: null,
            settings: {},
            settingsSubscription: null,
            cursor: parseInt( ns.currency.ns_currency_precision ),
            orderSubscription: null,
            allSelected: true,
            keys: [
                ...([7,8,9].map( key => ({ identifier: key, value: key }))),
                ...([4,5,6].map( key => ({ identifier: key, value: key }))),
                ...([1,2,3].map( key => ({ identifier: key, value: key }))),
                ...[{ identifier: 'backspace', icon : 'la-backspace' },{ identifier: 0, value: 0 }, { identifier: 'next', icon: 'la-share' }],
            ]
        }
    },
    computed: {
        amountShortcuts() {
            if ( nsShortcuts.ns_pos_amount_shortcut !== null && nsShortcuts.ns_pos_amount_shortcut !== '' ) {
                return nsShortcuts.ns_pos_amount_shortcut
                    .split( '|' )
                    .map( amount => parseFloat( amount ) )
                    .filter( amount => ! Number.isNaN( amount ) );
            }

            return [ 5000, 10000, 20000, 50000, 100000 ];
        }
    },
    mounted() {
        this.orderSubscription  =   POS.order.subscribe( order => {
            this.order  =   order;
        });

        this.settingsSubscription   =   POS.settings.subscribe( settings => {
            this.settings   =   settings;
        })

        /**
         * will bind keyboard event listening
         */
        const numbers   =   ( new Array(10) ).fill('').map( ( v,i ) => i );

        nsHotPress
            .create( 'numpad-keys' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( numbers, ( event, value ) => { this.inputValue({ value: value }); })

        nsHotPress
            .create( 'numpad-backspace' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'backspace', () => this.inputValue({ identifier: 'backspace' }))

        nsHotPress
            .create( 'numpad-save' )
            .whenVisible([ '.is-popup' ])
            .whenPressed( 'enter', () => {
                /**
                 * if the actual amount on the screen is "0",
                 * and the key "enter" is pressed (we assume twice), we'll 
                 * emit the event "submit" to speed up the process.
                 */
                if ( this.backValue === '' ) {
                    this.$emit( 'submit' );
                    this.backValue  =   0;
                } else {
                    this.inputValue({ identifier: 'next' });
                }
            })
    },
    beforeDestroy() {
        nsHotPress.destroy( 'numpad-keys' );
        nsHotPress.destroy( 'numpad-backspace' );
        nsHotPress.destroy( 'numpad-save' );
    },
    unmounted() {
        this.orderSubscription.unsubscribe();
    },
    methods: {
        __,
        nsCurrency,
        formatShortcutAmount( amount ) {
            return Number( amount || 0 ).toLocaleString( 'id-ID', {
                maximumFractionDigits: 0,
                minimumFractionDigits: 0,
            } );
        },
        toggleDiscount() {
            if ( this.settings.cart_discount !== undefined && this.settings.cart_discount === true ) {
                Popup.show( nsPosDiscountPopupVue, {
                    reference : this.order,
                    type : 'cart',
                    onSubmit : ( response ) => {
                        POS.updateCart( this.order, response );
                    }
                });
            } else {
                return nsSnackBar.error( __( `You're not allowed to add a discount on the cart.` ) );
            }
        },
        makeFullPayment() {
            const order     =   POS.order.getValue();
            Popup.show( nsPosConfirmPopupVue, {
                title: __( 'Confirm Full Payment' ),
                message: __( 'A full payment will be made using {paymentType} for {total}' )
                    .replace( '{paymentType}', this.label )
                    .replace( '{total}', nsCurrency( this.order.total ) ),
                onAction: ( action ) => {
                    if ( action ) {
                        const order     =   POS.order.getValue();

                        /**
                         * to avoid inputing
                         * new amount when first payment fails.
                         */
                        if ( order.tendered < order.total ) {
                            POS.addPayment({
                                value: this.order.total - order.tendered,
                                identifier: this.identifier,
                                selected: false,
                                label: this.label,
                                readonly: false,
                            });
                        }

                        this.$emit( 'submit' );
                        this.backValue     =   '0';
                    }
                }
            })
        },
        increaseBy( key ) {
            let number    =   parseInt(
                1 + ( new Array( this.cursor ) )
                .fill('')
                .map( _ => 0 )
                .join('')
            );

            this.backValue      =   (( parseFloat( key.value ) * number ) + ( parseFloat( this.backValue ) || 0 ) ).toString();
            this.allSelected    =   false;
        },

        inputValue( key ) {
            if ( key.identifier === 'next' ) {
                POS.addPayment({
                    value: parseFloat( this.backValue / this.number ),
                    identifier: this.identifier,
                    selected: false,
                    label: this.label,
                    readonly: false,
                });
                this.backValue     =   '0';
            } else if ( key.identifier === 'backspace' ) {
                if ( this.allSelected ) {
                    this.backValue      =   '0';
                    this.allSelected    =   false;
                } else {
                    this.backValue      =   this.backValue.slice(0, -1);
                }
            } else if ( key.value.toString().match( /^\d+$/ ) ) {
                if ( this.allSelected ) {
                    this.backValue      =   key.value.toString();
                    this.allSelected    =   false;
                } else {
                    this.backValue      +=  key.value.toString();

                    if ( this.mode === 'percentage' ) {
                        this.backValue = this.backValue > 100 ? 100 : this.backValue;
                    }
                }
            }

            if ( ( this.backValue ) === "0" ) {
                this.backValue      =   '';
            }
        }
    }
}
</script>