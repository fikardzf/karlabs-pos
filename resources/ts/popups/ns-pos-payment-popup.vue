<script lang="ts">
import { nsSnackBar } from '~/bootstrap';
import resolveIfQueued from "~/libraries/popup-resolver";
import { Popup } from '~/libraries/popup';
import { __ } from '~/libraries/lang';
import CashPayment from "~/pages/dashboard/pos/payments/cash-payment.vue";
import CreditCardPayment from "~/pages/dashboard/pos/payments/creditcard-payment.vue";
import BankPayment from '~/pages/dashboard/pos/payments/bank-payment.vue';
import AccountPayment from '~/pages/dashboard/pos/payments/account-payment.vue';
import nsPosLoadingPopupVue from './ns-pos-loading-popup.vue';
import samplePaymentVue from '~/pages/dashboard/pos/payments/sample-payment.vue';
import nsSelectPopupVue from './ns-select-popup.vue';
import { nsCurrency, nsRawCurrency } from '~/filters/currency';
import { ref } from 'vue';
import { nsConfirmPopup } from '~/components/components';
import { HttpStatusResponse } from '~/interfaces/http-status-response';
import { buildReceiptPreviewUrl, cloneCompletedOrder } from '~/libraries/receipt-preview';

declare const POS, nsHooks, nsCloseButton, nsButton, shallowRef;

export default {
    name: 'ns-pos-payment',
    props: [ 'popup' ],
    data() {
        return { 
            paymentTypesSubscription: null,
            paymentsType: [],
            activePayment: null,
            order: null,
            showPayment: false,
            orderSubscription: null,
            currentPaymentComponent: null,
            activePaymentSubscription: null,
            isSubmitting: false,
            completedOrder: null,
            completedOrderId: null,
            receiptPreviewUrl: null,
            receiptPrintStarted: false,
        } 
    },
    computed: {
        expectedPayment() {
            const minimalPaymentPercent     =   this.order.customer.group.minimal_credit_payment;
            return ( this.order.total * minimalPaymentPercent ) / 100;
        },
        usesCompactInlineSubmit() {
            const identifier = this.activePayment?.identifier;

            return Boolean( identifier )
                && ! [ 'account-payment', 'creditcard-payment' ].includes( identifier );
        },
        isCompactInlineSubmitReady() {
            return this.usesCompactInlineSubmit
                && this.order
                && this.order.tendered >= this.order.total;
        }
    },
    mounted() {
        this.orderSubscription          =   POS.order.subscribe( order => {
            this.order  =   ref( order );
        });

        this.activePaymentSubscription  =   POS.selectedPaymentType.subscribe( activePayment => {
            this.activePayment = activePayment;
            if ( activePayment !== null ) {
                this.loadPaymentComponent( activePayment );
            }
        });
        this.paymentTypesSubscription   =   POS.paymentsType.subscribe( paymentsType => {
            this.paymentsType   =   paymentsType;
            paymentsType.filter( payment => {
                if ( payment.selected ) {
                    POS.selectedPaymentType.next( payment );
                }
            });
        });

        nsHooks.doAction( 'ns-pos-payment-mounted', this );
    },
    unmounted() {
        this.activePaymentSubscription.unsubscribe();
        this.paymentTypesSubscription.unsubscribe();
        this.orderSubscription.unsubscribe();

        nsHooks.doAction( 'ns-pos-payment-destroyed', this );
    },    
    methods: {
        __, 
        nsCurrency,
        
        resolveIfQueued,

        loadPaymentComponent( payment ) {
            switch( payment.identifier ) {
                case 'cash-payment':
                    this.currentPaymentComponent    =   shallowRef( CashPayment );
                break;
                case 'creditcard-payment':
                    this.currentPaymentComponent    =   shallowRef( CreditCardPayment );
                break;
                case 'bank-payment':
                    this.currentPaymentComponent    =   shallowRef( BankPayment );
                break;
                case 'account-payment':
                    this.currentPaymentComponent    =   shallowRef( AccountPayment );
                break;
                default: 
                    this.currentPaymentComponent    =   shallowRef( samplePaymentVue );
                break;
            }
        },
        async selectPayment() {
            try {
                const result    =   await new Promise( ( resolve, reject ) => {
                    Popup.show( nsSelectPopupVue, {
                        label: __( 'Select Payment Gateway' ),
                        options: this.paymentsType.map( payment => {
                            return {
                                label: payment.label,
                                value: payment.identifier
                            }
                        }),
                        value: this.activePayment.identifier,
                        resolve, reject
                    })
                });

                this.select( this.paymentsType.filter( p => p.identifier === result[0].value )[0] );
            } catch( exception ) {
                // not necessary to throw an error.
            }
        },
        select( payment ) {
            this.showPayment    =   false;
            POS.setPaymentActive( payment );
        },
        closePopup() {
            this.popup.close();
            POS.selectedPaymentType.next( null );
        },
        deletePayment( payment ) {
            POS.removePayment( payment );
        },
        selectPaymentAsActive( event ) {
            this.select( this.paymentsType.filter( payment => payment.identifier === event.target.value )[0] );
        },
        // no payment is necessary here so we'll proceed
        async submiAsUnpaid() {
            return new Promise( ( resolve, reject ) => {
                Popup.show( nsConfirmPopup, {
                    title: __( 'Save As Unpaid' ),
                    message: __( 'Are you sure you want to save this order as unpaid?' ),
                    onAction: async ( action ) => {
                        if ( action ) {
                            let order = POS.order.getValue();
                            order.payment_status = 'unpaid';
                            order.payments = [];

                            POS.order.next( order );
                            POS.refreshCart();

                            // During the process it might be handing to display a loading popup
                            const loadingPopup = Popup.show( nsPosLoadingPopupVue );
                            
                            // We'll not attempt to submit the order.
                            try {
                                const submitPromise: HttpStatusResponse = await new Promise( ( resolve, reject ) => {
                                    POS.proceedSubmitting( order, resolve, reject );
                                });

                                const completedOrder = this.captureCompletedOrder( submitPromise.data.order );
                                const printStarted = POS.printOrderReceipt( completedOrder, 'silent' );
                                this.receiptPrintStarted = printStarted;

                                nsSnackBar.success(
                                    printStarted
                                        ? __( 'Unpaid order saved. Receipt printing has been started.' )
                                        : ( submitPromise.message || __( 'Unpaid order saved successfully.' ) )
                                );

                                loadingPopup.close();
                            } catch ( exception ) {
                                loadingPopup.close();
                                nsSnackBar.error( exception.message || __( 'An error occurred while saving the order as unpaid.' ) );
                            }
                        }
                    }
                })
            });
        },
        getPaymentLabel( payment ) {
            const foundPayment = this.paymentsType.filter( p => p.identifier === payment.identifier )[0];

            if ( foundPayment ) {
                return foundPayment.label;
            }

            return payment.identifier;
        },
        getCustomerName( order ) {
            const customer = order?.customer || {};
            const fullName = [ customer.first_name, customer.last_name ].filter( Boolean ).join( ' ' ).trim();

            return fullName || customer.name || customer.username || __( 'Walk-in customer' );
        },
        captureCompletedOrder( order ) {
            const snapshot = cloneCompletedOrder( order );
            const referenceId = snapshot?.id ?? order?.id ?? null;

            this.completedOrder = snapshot;
            this.completedOrderId = referenceId;
            this.receiptPreviewUrl = buildReceiptPreviewUrl(
                window[ 'systemUrls' ]?.sale_printing_url,
                referenceId
            );

            return snapshot;
        },
        getReceiptPreviewUrl( order = this.completedOrder ) {
            return this.receiptPreviewUrl || buildReceiptPreviewUrl(
                window[ 'systemUrls' ]?.sale_printing_url,
                order?.id ?? this.completedOrderId
            );
        },
        openReceiptPreview() {
            const url = this.getReceiptPreviewUrl();

            if ( ! url ) {
                return nsSnackBar.error( __( 'The receipt preview URL is unavailable.' ) );
            }

            const previewWindow = window.open( url, '_blank' );

            if ( previewWindow ) {
                previewWindow.opener = null;
            }
        },
        reprintReceipt() {
            const referenceId = this.completedOrderId ?? this.completedOrder?.id;

            if ( ! referenceId ) {
                return nsSnackBar.error( __( 'The completed order could not be found for reprinting.' ) );
            }

            POS.print.process( referenceId, 'sale', 'aloud' );
            this.receiptPrintStarted = true;
            nsSnackBar.success( __( 'Receipt reprint has been started.' ) );
        },
        startNewOrder() {
            this.completedOrder = null;
            this.completedOrderId = null;
            this.receiptPreviewUrl = null;
            this.receiptPrintStarted = false;
            this.closePopup();
            nsSnackBar.info( __( 'A new order is ready.' ), null, { duration: 3000 } );
        },
        getErrorMessage( error ) {
            return error?.response?.data?.message
                || error?.error?.message
                || error?.message
                || __( 'The transaction could not be completed. Please review the order and try again.' );
        },
        isConnectivityError( error ) {
            const status = error?.status || error?.response?.status;
            const message = this.getErrorMessage( error ).toLowerCase();

            return ! navigator.onLine
                || status === 0
                || [ 'network', 'connection', 'offline', 'timeout' ].some( keyword => message.includes( keyword ) );
        },
        showRecoveryPrompt( error, data ) {
            const connectivityIssue = this.isConnectivityError( error );
            Popup.show( nsConfirmPopup, {
                title: connectivityIssue ? __( 'Connection interrupted' ) : __( 'Transaction not completed' ),
                message: connectivityIssue
                    ? __( 'KAR Labs POS could not reach the server. Confirm the connection, then choose Yes to retry this same order.' )
                    : __( 'The order remains in the cart. Choose Yes to retry after reviewing the error message.' ),
                onAction: action => {
                    if ( action ) {
                        this.submitOrder( data );
                    }
                }
            });
        },
        async submitOrder( data = {}) {
            if ( this.isSubmitting ) {
                return nsSnackBar.info( __( 'The order is already being processed. Please wait.' ) );
            }

            if ( ! navigator.onLine ) {
                nsSnackBar.error( __( 'No internet connection. The order remains in the cart and has not been submitted.' ), __( 'OKAY' ), { duration: false } );
                return this.showRecoveryPrompt( { message: 'offline' }, data );
            }

            this.isSubmitting = true;
            const popup = Popup.show( nsPosLoadingPopupVue, {
                state: 'loading',
                title: __( 'Saving order' ),
                message: __( 'Validating stock, payments, and order details. Please do not close this window.' ),
            }, { closeOnOverlayClick: false } );

            try {
                const order = { ...POS.order.getValue(), ...data };
                const result: HttpStatusResponse = await POS.submitOrder( order );

                popup.params.state = 'success';
                popup.params.title = __( 'Order completed' );
                popup.params.message = result.message || __( 'The order was saved successfully.' );

                const completedOrder = this.captureCompletedOrder( result.data.order );
                const printStarted = POS.printOrderReceipt( completedOrder, 'silent' );
                this.receiptPrintStarted = printStarted;

                nsSnackBar.success(
                    printStarted
                        ? __( 'Order saved. Receipt printing has been started.' )
                        : ( result.message || __( 'Order saved successfully.' ) ),
                    null,
                    { duration: 5000 }
                );

                await new Promise( resolve => setTimeout( resolve, 650 ) );
                popup.close();
            } catch( error ) {
                popup.close();
                const message = this.getErrorMessage( error );
                nsSnackBar.error( message, __( 'OKAY' ), { duration: false } );
                this.showRecoveryPrompt( error, data );
            } finally {
                this.isSubmitting = false;
            }
        }
    }
}
</script>
<template>
    <div id="ns-payment-popup" class="w-screen h-screen p-3 sm:p-5 lg:p-8 flex overflow-hidden karlabs-pos-payment-popup" v-if="order">
        <div v-if="completedOrder" class="karlabs-post-transaction-overlay" role="dialog" aria-modal="true" aria-labelledby="karlabs-order-complete-title">
            <section class="karlabs-post-transaction-card">
                <div class="karlabs-post-transaction-icon" aria-hidden="true">
                    <i class="las la-check"></i>
                </div>
                <div class="text-center">
                    <p class="karlabs-post-transaction-eyebrow">{{ __( 'Transaction complete' ) }}</p>
                    <h2 id="karlabs-order-complete-title" class="karlabs-post-transaction-title">{{ completedOrder.code || __( 'Order saved' ) }}</h2>
                    <p class="karlabs-post-transaction-copy">{{ __( 'The cart has been cleared and KAR Labs POS is ready for the next customer.' ) }}</p>
                </div>
                <div class="karlabs-post-transaction-summary">
                    <div>
                        <span>{{ __( 'Customer' ) }}</span>
                        <strong>{{ getCustomerName( completedOrder ) }}</strong>
                    </div>
                    <div>
                        <span>{{ __( 'Total' ) }}</span>
                        <strong>{{ nsCurrency( completedOrder.total ) }}</strong>
                    </div>
                    <div>
                        <span>{{ __( 'Receipt' ) }}</span>
                        <strong :class="receiptPrintStarted ? 'text-success-primary' : 'text-fontcolor-soft'">
                            {{ receiptPrintStarted ? __( 'Print started' ) : __( 'Not printed automatically' ) }}
                        </strong>
                    </div>
                    <div>
                        <span>{{ __( 'Customer display' ) }}</span>
                        <strong class="text-success-primary">{{ __( 'Ready for next order' ) }}</strong>
                    </div>
                </div>
                <div class="karlabs-post-transaction-actions">
                    <button type="button" class="karlabs-post-action karlabs-post-action-secondary" @click="openReceiptPreview()">
                        <i class="las la-receipt"></i>
                        <span>{{ __( 'Preview receipt' ) }}</span>
                    </button>
                    <button type="button" class="karlabs-post-action karlabs-post-action-secondary" @click="reprintReceipt()">
                        <i class="las la-print"></i>
                        <span>{{ __( 'Reprint' ) }}</span>
                    </button>
                    <button type="button" class="karlabs-post-action karlabs-post-action-primary" @click="startNewOrder()">
                        <i class="las la-plus-circle"></i>
                        <span>{{ __( 'New order' ) }}</span>
                    </button>
                </div>
                <p class="karlabs-post-transaction-hint">{{ __( 'Choose New order to return to the product workspace.' ) }}</p>
            </section>
        </div>
        <div
            class="flex flex-col flex-auto lg:flex-row shadow-xl karlabs-pos-payment-shell"
            :class="{
                'karlabs-inline-payment-layout': usesCompactInlineSubmit,
                'karlabs-inline-payment-ready': isCompactInlineSubmitReady,
            }">
            <div class="w-full lg:w-56 lg:h-full flex justify-between px-2 lg:px-0 lg:block items-center lg:items-start">
                <h3 class="lg:hidden text-xl text-center my-4 font-bold lg:my-8">{{ __( 'Gateway' ) }} <span v-if="activePayment">: {{ activePayment.label }}</span></h3>
                <div class="h-16 hidden lg:block"></div>
                <ul class="hidden lg:block">
                    <li @click="select( payment )" v-for="payment of paymentsType" :class="payment.selected && ! showPayment ? 'ns-visible' : ''" :key="payment.identifier" class="cursor-pointer ns-payment-gateway py-2 px-3">{{ payment.label }}</li>
                    <li v-if="paymentsType.length > 0" @click="showPayment = true" :class="showPayment ? 'ns-visible' : ''" class="cursor-pointer py-2 px-3 ns-payment-list border-t mt-4 flex items-center justify-between">
                        <span>{{ __( 'Payment List' ) }}</span>
                        <span class="px-2 rounded-full h-8 w-8 flex items-center justify-center ns-label">{{ order.payments.length }}</span>
                    </li> 
                </ul>
                <ns-close-button class="lg:hidden" @click="closePopup()"></ns-close-button>
            </div>
            <div class="overflow-hidden flex flex-col flex-auto">
                <div class="flex flex-col flex-auto overflow-hidden">
                    <div class="h-12 hidden items-center justify-between lg:flex">
                        <div>
                            <h3 class="text-xl hidden lg:block text-center my-4 font-bold lg:my-8">{{ __( 'Gateway' ) }} <span class="hidden-md" v-if="activePayment">: {{ activePayment.label }}</span></h3>
                        </div>
                        <div class="px-2">
                            <ns-close-button @click="closePopup()"></ns-close-button>
                        </div>
                    </div>
                    <div class="flex flex-auto ns-payment-wrapper overflow-y-auto" v-if="! showPayment && activePayment">
                        <component 
                            @submit="submitOrder()" 
                            :label="activePayment.label" 
                            :identifier="activePayment.identifier" 
                            v-bind:is="currentPaymentComponent"></component>
                    </div>
                    <div class="flex flex-auto items-center justify-center bg-white" v-if="! activePayment">
                        <div>
                            <h3 class="font-bold text-center text-3xl">{{ __( 'Unable to Proceed') }}</h3>
                            <p class="text-center">{{  __( 'Your system doesn\'t have any valid Payment Type. Consider creating one and try again.' ) }}</p>
                        </div>
                    </div>
                    <div class="flex flex-auto ns-payment-wrapper overflow-y-auto p-2 flex-col" v-if="showPayment">
                        <h3 class="text-center font-bold py-2">{{ __( 'List Of Payments' ) }}</h3>
                        <ul class="flex-auto">
                            <li v-if="order.payments.length === 0" class="p-2 flex justify-center mb-2 items-center">
                                <h3 class="font-semibold">{{ __( 'No Payment added.' ) }}</h3>
                            </li>
                            <li :key="index" v-for="(payment,index) of order.payments" class="p-2 flex justify-between mb-2 items-center">
                                <span>{{ getPaymentLabel( payment ) }}</span>
                                <div class="flex items-center">
                                    <span>{{ nsCurrency( payment.value ) }}</span>
                                    <button v-if="! payment.id" @click="deletePayment( payment )" class="error rounded-full h-8 w-8 flex items-center justify-center ml-2">
                                        <i class="las la-trash-alt"></i>
                                    </button>
                                    <button v-if="payment.id" class="default rounded-full h-8 w-8 flex items-center justify-center ml-2">
                                        <i class="las la-lock"></i>
                                    </button>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
                <div v-if="activePayment" class="flex lg:hidden ns-payment-buttons">
                    <button @click="selectPayment()" class="flex items-center justify-center w-1/3 text-2xl flex-auto h-12 font-bold ns-payment-type-button">
                        <span class="text-sm">{{ __( 'Payment Type' ) }}</span>
                    </button>
                    <button v-if="order.tendered >= order.total" @click="submitOrder()" :disabled="isSubmitting" class="flex items-center justify-center w-1/3 text-2xl flex-auto h-12 ns-submit-button font-bold">
                        <span class="text-sm">{{ __( 'Submit Payment' ) }}</span>
                    </button>
                    <button v-if="order.tendered < order.total" @click="submitOrder({ payment_status: 'unpaid' })" :disabled="isSubmitting" class="flex items-center justify-center w-1/3 text-2xl flex-auto h-12 ns-layaway-button font-bold">
                        <span class="text-sm">{{ __( 'Layaway' ) }}</span>
                    </button>
                    <button @click="showPayment = true" class="w-1/3 flex ns-payment-button text-2xl flex-auto h-12 items-center justify-center font-bold">
                        <span class="text-sm mr-1">{{ __( 'Payment List' ) }}</span>
                        <span class="px-2 rounded-full h-6 w-6 text-xs flex items-center justify-center ns-label">{{ order.payments.length }}</span>
                    </button>
                </div>
                <div v-if="activePayment" class="flex-col sm:flex-row w-full ns-payment-footer justify-end p-2 hidden lg:flex">
                    <div class="flex justify-end">
                        <ns-button v-if="order.tendered >= order.total" @click="submitOrder()" :disabled="isSubmitting" :type="order.tendered >= order.total ? 'success' : 'info'">
                            <span ><i class="las la-cash-register"></i> {{ __( 'Submit Payment' ) }}</span>
                        </ns-button>
                        <div v-if="order.tendered < order.total" class="flex -mx-2">
                            <div class="px-2">
                                <ns-button v-if="order.tendered === 0" @click="submitOrder({ payment_status: 'unpaid' })" :disabled="isSubmitting" :type="order.tendered >= order.total ? 'success' : 'info'">
                                    <span><i class="las la-bookmark"></i> {{ __( 'Layaway' ) }} &mdash; {{ nsCurrency( expectedPayment ) }}</span>
                                </ns-button>                         
                                <ns-button v-if="order.tendered > 0" @click="submitOrder({ payment_status: 'unpaid' })" :disabled="isSubmitting" type="info">
                                    <span><i class="las la-save"></i> {{ __( 'Update' ) }}</span>
                                </ns-button>                         
                            </div>
                            <div class="px-2" v-if="order.tendered === 0">
                                <ns-button @click="submiAsUnpaid()" :type="'info'">
                                    <span><i class="las la-hands-helping"></i> {{ __( 'Save As Unpaid' ) }}</span>
                                </ns-button>                         
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
