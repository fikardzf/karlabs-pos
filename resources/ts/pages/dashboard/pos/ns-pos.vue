<template>
    <div class="h-full flex-auto flex flex-col karlabs-pos-workspace" id="pos-container">
        <div v-if="!isOnline" class="karlabs-pos-connectivity-banner" role="alert">
            <i class="las la-wifi"></i>
            <div>
                <strong>{{ __( 'Connection interrupted' ) }}</strong>
                <span>{{ __( 'You can review the cart, but order submission will resume after the connection is restored.' ) }}</span>
            </div>
        </div>

        <div class="karlabs-pos-productivity-bar" role="region" :aria-label="__( 'POS keyboard shortcuts' )">
            <div class="karlabs-pos-productivity-copy">
                <i class="las la-keyboard" aria-hidden="true"></i>
                <span>{{ __( 'Cashier shortcuts' ) }}</span>
            </div>
            <div class="karlabs-pos-shortcut-chips" v-if="showShortcutGuide">
                <span v-for="item of shortcutItems" :key="item.key" class="karlabs-pos-shortcut-chip">
                    <span>{{ item.label }}</span><kbd>{{ item.shortcut }}</kbd>
                </span>
            </div>
            <button type="button" class="karlabs-pos-shortcut-toggle" @click="showShortcutGuide = ! showShortcutGuide" :aria-expanded="showShortcutGuide" :aria-label="__( 'Toggle keyboard shortcut guide' )">
                <span>{{ showShortcutGuide ? __( 'Hide' ) : __( 'Shortcuts' ) }}</span><kbd>?</kbd>
            </button>
        </div>

        <div class="flex overflow-hidden flex-shrink-0 px-2 pt-2 karlabs-pos-header-actions">
            <div class="-mx-2 flex overflow-x-auto pb-1">
                <div class="header-buttons flex px-2 flex-shrink-0" :key="index" v-for="(component,index) of buttons">
                    <component :is="component"></component>
                </div>
            </div>
        </div>

        <div class="karlabs-pos-workspace-stage">
            <div class="karlabs-pos-view-slider" :class="{ 'show-kitchen': workspaceMode === 'kitchen' }">
                <section class="karlabs-pos-view karlabs-pos-view-cashier" aria-label="Cashier workspace">
                    <div class="flex-auto overflow-hidden flex p-2 karlabs-pos-main">
                        <div class="flex flex-auto overflow-hidden -m-2 karlabs-pos-split">
                            <div :class="visibleSection === 'both' ? 'w-1/2' : 'w-full'" class="flex overflow-hidden p-2 karlabs-pos-panel karlabs-pos-cart-panel" v-if="[ 'both', 'cart' ].includes( visibleSection )">
                                <ns-pos-cart></ns-pos-cart>
                            </div>
                            <div :class="visibleSection === 'both' ? 'w-1/2' : 'w-full'" class="p-2 flex overflow-hidden karlabs-pos-panel karlabs-pos-grid-panel" v-if="[ 'both', 'grid' ].includes( visibleSection )">
                                <ns-pos-grid></ns-pos-grid>
                            </div>
                        </div>
                    </div>

                    <nav v-if="visibleSection !== 'both'" class="karlabs-pos-touch-dock" :aria-label="__( 'POS workspace sections' )">
                        <button type="button" @click="switchWorkspace( 'cart' )" :aria-current="visibleSection === 'cart' ? 'page' : undefined" :class="visibleSection === 'cart' ? 'is-active' : ''">
                            <i class="las la-shopping-basket" aria-hidden="true"></i>
                            <span>{{ __( 'Cart' ) }}</span>
                        </button>
                        <button type="button" @click="switchWorkspace( 'grid' )" :aria-current="visibleSection === 'grid' ? 'page' : undefined" :class="visibleSection === 'grid' ? 'is-active' : ''">
                            <i class="las la-th-large" aria-hidden="true"></i>
                            <span>{{ __( 'Products' ) }}</span>
                        </button>
                    </nav>
                </section>

                <section class="karlabs-pos-view karlabs-pos-view-kitchen" aria-label="Kitchen and Barista Display">
                    <div class="karlabs-pos-embedded-kitchen-scroll">
                        <ns-kitchen-display
                            v-if="workspaceMode === 'kitchen' && kitchenAvailable"
                            :board-url="kitchenUrls.board"
                            :status-url-template="kitchenUrls.status"
                            :ticket-url-template="kitchenUrls.ticket"
                            :poll-interval="8000"
                            :auto-print-new-orders="kitchenAutoPrintEnabled"
                            :embedded="true"
                            @close="showCashierWorkspace()">
                        </ns-kitchen-display>

                        <div v-else class="karlabs-pos-kitchen-unavailable">
                            <i class="las la-exclamation-triangle" aria-hidden="true"></i>
                            <strong>{{ __( 'Kitchen Display is unavailable.' ) }}</strong>
                            <span>{{ __( 'Confirm the current role has Kitchen permission and reload POS.' ) }}</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>

<script>
import nsPosCart from './ns-pos-cart.vue';
import nsPosGrid from './ns-pos-grid.vue';
import nsKitchenDisplay from '../orders/ns-kitchen-display.vue';
import { __ } from '~/libraries/lang';
import switchTo from '~/libraries/pos-section-switch';

export default {
    name: 'ns-pos',
    computed: {
        buttons() {
            return POS.header.buttons;
        },
        shortcutItems() {
            const labels = {
                ns_pos_keyboard_quick_search: __( 'Quick search' ),
                ns_pos_keyboard_customers: __( 'Customer' ),
                ns_pos_keyboard_pay: __( 'Pay' ),
                ns_pos_keyboard_hold_order: __( 'Hold' ),
                ns_pos_keyboard_shipping: __( 'Shipping' ),
                ns_pos_keyboard_note: __( 'Note' ),
            };

            return Object.keys( labels )
                .map( key => ({ key, label: labels[key], shortcut: this.formatShortcut( nsShortcuts?.[ key ] ) }) )
                .filter( item => item.shortcut );
        },
        kitchenUrls() {
            const urls = this.posSettings?.urls || POS.settings.getValue()?.urls || {};

            return {
                board: urls.kitchen_board_url || '',
                status: urls.kitchen_status_url_template || '',
                ticket: urls.kitchen_ticket_url_template || '',
            };
        },
        kitchenAvailable() {
            return POS.userCan( 'nexopos.manage.kitchen' )
                && Boolean( this.kitchenUrls.board )
                && Boolean( this.kitchenUrls.status )
                && Boolean( this.kitchenUrls.ticket );
        },
        kitchenAutoPrintEnabled() {
            return this.posSettings?.ns_pos_kitchen_auto_print_new_orders === 'yes';
        },
    },
    mounted() {
        window.addEventListener( 'online', this.handleConnectivityChange );
        window.addEventListener( 'offline', this.handleConnectivityChange );
        window.addEventListener( 'keydown', this.handleGlobalKeyboard );
        window.addEventListener( 'karlabs:pos-workspace', this.handleWorkspaceRequest );
        this.isOnline = navigator.onLine;
        this.visibleSectionSubscriber   =   POS.visibleSection.subscribe( section => {
            this.visibleSection    =   section;
        });
        this.settingsSubscriber = POS.settings.subscribe( settings => {
            this.posSettings = settings || {};
        });

        this.notifyWorkspaceChanged();

        /**
         * Assuming all vue component
         * has been loaded
         */
        const loader    =   document.getElementById( 'loader' );
        loader.classList.remove( 'fade-in-entrance' );
        loader.classList.add( 'fade-out-exit' );
        
        setTimeout( () => {
            loader.remove();
            POS.reset();
        }, 500 ); 
        
    },
    unmounted() {
        window.removeEventListener( 'online', this.handleConnectivityChange );
        window.removeEventListener( 'offline', this.handleConnectivityChange );
        window.removeEventListener( 'keydown', this.handleGlobalKeyboard );
        window.removeEventListener( 'karlabs:pos-workspace', this.handleWorkspaceRequest );
        this.visibleSectionSubscriber?.unsubscribe();
        this.settingsSubscriber?.unsubscribe();
    },
    methods: {
        __,
        formatShortcut( shortcut ) {
            if ( ! shortcut ) return '';
            if ( Array.isArray( shortcut ) ) return shortcut.join( ' + ' ).toUpperCase();
            return String( shortcut ).split( '|' ).join( ' + ' ).toUpperCase();
        },
        handleGlobalKeyboard( event ) {
            const target = event.target;
            const isTyping = target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement || target?.isContentEditable;
            if ( ! isTyping && event.key === '?' ) {
                event.preventDefault();
                this.showShortcutGuide = ! this.showShortcutGuide;
            }
        },
        handleWorkspaceRequest( event ) {
            const requestedView = event?.detail?.view;

            if ( requestedView === 'kitchen' && this.kitchenAvailable ) {
                this.workspaceMode = 'kitchen';
                this.notifyWorkspaceChanged();
            } else if ( requestedView === 'pos' ) {
                this.showCashierWorkspace();
            }
        },
        showCashierWorkspace() {
            this.workspaceMode = 'pos';
            this.notifyWorkspaceChanged();
        },
        notifyWorkspaceChanged() {
            window.dispatchEvent( new CustomEvent( 'karlabs:pos-view-changed', {
                detail: {
                    view: this.workspaceMode,
                },
            } ) );
        },
        switchWorkspace( section ) {
            switchTo( section );
        },
        handleConnectivityChange() {
            const wasOnline = this.isOnline;
            this.isOnline = navigator.onLine;

            if ( ! wasOnline && this.isOnline && window.nsSnackBar ) {
                window.nsSnackBar.success( __( 'Connection restored. You can safely continue the transaction.' ) );
            }
        },
    },
    data() {
        return {
            isOnline: navigator.onLine,
            showShortcutGuide: false,
            visibleSection: null,
            visibleSectionSubscriber: null,
            settingsSubscriber: null,
            posSettings: {},
            workspaceMode: 'pos',
        };
    },
    components: {
        nsPosCart,
        nsPosGrid,
        nsKitchenDisplay,
    },
};
</script>
