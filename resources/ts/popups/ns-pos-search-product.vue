<template>
    <div id="product-search" class="ns-box shadow-lg w-95vw h-95vh md:h-[60vh] md:w-half flex flex-col overflow-hidden karlabs-pos-search-popup" role="dialog" aria-modal="true" :aria-label="__( 'Search product' )">
        <div class="p-2 border-b ns-box-header flex justify-between items-center">
            <div>
                <h3 class="text-fontcolor font-semibold">{{ __( 'Search Product' ) }}</h3>
                <p class="text-xs text-soft-secondary">{{ __( 'Type a name or SKU. Use arrow keys to select, then press Enter.' ) }}</p>
            </div>
            <div>
                <ns-close-button @click="popup.close()"></ns-close-button>
            </div>
        </div>
        <div class="flex-auto overflow-hidden flex flex-col">
            <div class="p-2 border-b ns-box-body">
                <div class="flex input-group info border-2 rounded overflow-hidden">
                    <input @keydown="handleSearchKeydown" v-model="searchValue" ref="searchField" type="text" autocomplete="off" :aria-label="__( 'Product name or SKU' )" :aria-controls="'karlabs-product-search-results'" :aria-activedescendant="activeProduct ? 'karlabs-search-product-' + activeProduct.id : undefined" class="p-2 outline-hidden flex-auto text-font">
                    <button type="button" @click="search()" class="px-3" :aria-label="__( 'Search products' )"><i class="las la-search" aria-hidden="true"></i><span class="ml-1">{{ __( 'Search' ) }}</span></button>
                </div>
            </div>
            <div class="overflow-y-auto ns-scrollbar flex-auto relative">
                <ul id="karlabs-product-search-results" class="ns-vertical-menu" role="listbox" :aria-label="__( 'Product search results' )">
                    <li v-for="( product, index ) of products" :id="'karlabs-search-product-' + product.id" :key="product.id" @click="addToCart( product )" @mouseenter="activeIndex = index" role="option" :aria-selected="activeIndex === index" :class="activeIndex === index ? 'karlabs-pos-search-result-active' : ''" class="cursor-pointer p-2 flex justify-between border-b karlabs-pos-search-result">
                        <div class="">
                            <h2 class="text-fontcolor">{{ product.name }}</h2>
                            <small class="text-soft-secondary text-xs">{{ product.category.name }}</small>
                        </div>
                        <div></div>
                    </li>
                </ul>
                <ul v-if="products.length === 0">
                    <li class="text-fontcolor text-center p-2">{{ __( 'There is nothing to display. Have you started the search ?' ) }}</li>
                </ul>
                <div v-if="isLoading" class="absolute h-full w-full flex items-center justify-center z-10 top-0" style="background: rgb(187 203 214 / 29%)">
                    <ns-spinner></ns-spinner>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import popupCloser from "~/libraries/popup-closer";
import popupResolver from '~/libraries/popup-resolver';
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';
import nsPosConfirmPopupVue from './ns-pos-confirm-popup.vue';
export default {
    name: 'ns-pos-search-product',
    props: [ 'popup' ],
    data() {
        return {
            searchValue: '',
            products: [],
            isLoading: false,
            debounce: null,
            activeIndex: -1,
        }
    },
    computed: {
        activeProduct() {
            return this.products[ this.activeIndex ] || null;
        }
    },
    watch:{
        searchValue() {
            this.activeIndex = -1;
            clearTimeout( this.debounce );
            this.debounce   =   setTimeout( () => {
                this.search();
            }, 500 );
        }
    },
    mounted() {
        this.$refs.searchField.focus();

        /**
         * hotkey can't catch esc if
         * the focus is on the field.
         */
        this.popupCloser();
    },
    methods: {
        __,
        
        popupCloser,
        popupResolver,

        handleSearchKeydown( event ) {
            if ( event.key === 'Escape' ) {
                event.preventDefault();
                return this.popupResolver( false );
            }
            if ( event.key === 'ArrowDown' ) {
                event.preventDefault();
                this.activeIndex = Math.min( this.activeIndex + 1, this.products.length - 1 );
                return;
            }
            if ( event.key === 'ArrowUp' ) {
                event.preventDefault();
                this.activeIndex = Math.max( this.activeIndex - 1, 0 );
                return;
            }
            if ( event.key === 'Enter' ) {
                event.preventDefault();
                return this.activeProduct ? this.addToCart( this.activeProduct ) : this.search();
            }
        },
        addToCart( product ) {
            this.popup.close();

            if ( parseInt( product.accurate_tracking ) === 1 ) {
                return Popup.show( nsPosConfirmPopupVue, {
                    title: __( 'Unable to add the product' ),
                    message: __( 'The product "{product}" can\'t be added from a search field, as "Accurate Tracking" is enabled. Would you like to learn more ?' ).replace( '{product}', product.name ),
                    onAction: ( action ) => {
                        if ( action ) {
                            window.open( 'https://my.nexopos.com/en/documentation/troubleshooting/accurate-tracking', '_blank' );
                        }
                    }
                });
            }

            POS.addToCart( product );
        },

        search() {
            this.isLoading  =   true;
            nsHttpClient.post( '/api/products/search', { search: this.searchValue })
                .subscribe({
                    next: result => {
                        this.isLoading  =   false;
                        this.products   =   result;
                        this.activeIndex = this.products.length > 0 ? 0 : -1;

                        if ( this.products.length === 1 ) {
                            this.addToCart( this.products[0] );
                        }

                        if ( this.products.length === 0 ) {
                            return nsSnackBar.info( __( 'No result to result match the search value provided.' ) );
                        }
                    },
                    error: ( error ) => {
                        this.isLoading  =   false;
                        nsSnackBar.error( error.message );
                    } 
                })
        }
    }
}
</script>