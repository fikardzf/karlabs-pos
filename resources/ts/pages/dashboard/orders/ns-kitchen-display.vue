<template>
    <section class="karlabs-kitchen-display" :class="{ 'is-embedded': embedded }">
        <header class="karlabs-kitchen-header">
            <div>
                <p class="karlabs-kitchen-eyebrow">{{ __( 'KAR Labs POS Operations' ) }}</p>
                <h1>{{ __( 'Kitchen & Barista Display' ) }}</h1>
                <p>{{ __( 'Track every order from queue to served without leaving the preparation screen.' ) }}</p>
            </div>
            <div class="karlabs-kitchen-header-actions">
                <button v-if="embedded" type="button" class="karlabs-kitchen-back-to-pos" @click="$emit( 'close' )" :title="__( 'Return to cashier workspace' )">
                    <i class="las la-cash-register" aria-hidden="true"></i>
                    <span>{{ __( 'Back to POS' ) }}</span>
                </button>
                <button type="button" class="karlabs-kitchen-icon-button" :class="{ active: soundEnabled }" @click="toggleSound()" :title="soundEnabled ? __( 'Sound on' ) : __( 'Sound off' )">
                    <i class="las" :class="soundEnabled ? 'la-volume-up' : 'la-volume-mute'"></i>
                </button>
                <button type="button" class="karlabs-kitchen-icon-button" :class="{ active: autoRefresh }" @click="toggleAutoRefresh()" :title="autoRefresh ? __( 'Auto refresh on' ) : __( 'Auto refresh paused' )">
                    <i class="las" :class="autoRefresh ? 'la-sync' : 'la-pause'"></i>
                </button>
                <button type="button" class="karlabs-kitchen-icon-button" @click="refreshBoard( false )" :disabled="loading" :title="__( 'Refresh now' )">
                    <i class="las la-redo-alt" :class="{ 'la-spin': loading }"></i>
                </button>
                <button type="button" class="karlabs-kitchen-icon-button" @click="toggleFullscreen()" :title="__( 'Fullscreen' )">
                    <i class="las la-expand"></i>
                </button>
            </div>
        </header>

        <div class="karlabs-kitchen-toolbar">
            <nav class="karlabs-kitchen-status-tabs" aria-label="Kitchen order status filters">
                <button
                    v-for="tab of statusTabs"
                    :key="tab.identifier"
                    type="button"
                    :class="[ 'karlabs-kitchen-status-tab', `status-${tab.identifier}`, { active: statusFilter === tab.identifier } ]"
                    @click="setStatusFilter( tab.identifier )">
                    <span>{{ tab.label }}</span>
                    <strong>{{ counts[ tab.identifier ] || 0 }}</strong>
                </button>
            </nav>

            <div class="karlabs-kitchen-filters">
                <div class="karlabs-kitchen-search">
                    <i class="las la-search"></i>
                    <input v-model.trim="search" type="search" :placeholder="__( 'Search order, table, or customer' )" @keyup.enter="refreshBoard( false )">
                    <button v-if="search" type="button" @click="clearSearch()"><i class="las la-times"></i></button>
                </div>
                <select v-model="typeFilter" @change="refreshBoard( false )">
                    <option value="all">{{ __( 'All order types' ) }}</option>
                    <option value="dinein">{{ __( 'Dine In' ) }}</option>
                    <option value="takeaway">{{ __( 'Take Away' ) }}</option>
                    <option value="delivery">{{ __( 'Delivery' ) }}</option>
                </select>
            </div>
        </div>

        <div class="karlabs-kitchen-meta-row">
            <span>
                <i class="las la-circle" :class="autoRefresh ? 'text-success-primary' : 'text-warning-primary'"></i>
                {{ autoRefresh ? __( 'Live board' ) : __( 'Auto refresh paused' ) }}
            </span>
            <span>{{ __( 'Last refreshed' ) }}: {{ refreshedLabel }}</span>
            <span>{{ __( 'Late threshold' ) }}: 10 {{ __( 'minutes' ) }}</span>
        </div>

        <div v-if="loading && orders.length === 0" class="karlabs-kitchen-state">
            <i class="las la-spinner la-spin"></i>
            <h3>{{ __( 'Loading kitchen queue' ) }}</h3>
        </div>

        <div v-else-if="orders.length === 0" class="karlabs-kitchen-state karlabs-kitchen-state-empty">
            <i class="las la-mug-hot"></i>
            <h3>{{ __( 'No active preparation orders' ) }}</h3>
            <p>{{ __( 'New orders will appear here automatically.' ) }}</p>
        </div>

        <div v-else class="karlabs-kitchen-grid">
            <article
                v-for="order of orders"
                :key="order.id"
                :class="[ 'karlabs-kitchen-card', `status-${order.process_status}`, urgencyClass( order ) ]">
                <div class="karlabs-kitchen-card-accent"></div>
                <header class="karlabs-kitchen-card-header">
                    <div>
                        <div class="karlabs-kitchen-order-code">{{ order.code }}</div>
                        <h2>{{ order.title || order.type_label }}</h2>
                        <div class="karlabs-kitchen-order-context">
                            <span><i class="las" :class="orderTypeIcon( order.type )"></i>{{ order.type_label }}</span>
                            <span><i class="las la-user"></i>{{ order.customer_name }}</span>
                        </div>
                    </div>
                    <div class="karlabs-kitchen-timer" :class="urgencyClass( order )">
                        <small>{{ __( 'Elapsed' ) }}</small>
                        <strong>{{ formatDuration( liveElapsed( order ) ) }}</strong>
                        <span>{{ stageLabel( order.process_status ) }}</span>
                    </div>
                </header>

                <div class="karlabs-kitchen-card-subheader">
                    <span :class="[ 'karlabs-kitchen-stage-pill', `status-${order.process_status}` ]">
                        {{ statusLabel( order.process_status ) }}
                    </span>
                    <span :class="[ 'karlabs-kitchen-payment-pill', `payment-${order.payment_status}` ]">
                        {{ paymentLabel( order.payment_status ) }}
                    </span>
                    <span class="karlabs-kitchen-cashier"><i class="las la-cash-register"></i>{{ order.cashier_name }}</span>
                    <span class="karlabs-kitchen-item-count"><i class="las la-list-ul"></i>{{ order.products.length }} {{ order.products.length === 1 ? __( 'item' ) : __( 'items' ) }}</span>
                </div>

                <div
                    class="karlabs-kitchen-items"
                    :class="{ 'has-overflow': order.products.length > 5 }"
                    :tabindex="order.products.length > 5 ? 0 : undefined"
                    :aria-label="order.products.length > 5 ? __( 'Order menu list. Scroll to view more items.' ) : __( 'Order menu list.' )">
                    <div v-for="product of order.products" :key="product.id" class="karlabs-kitchen-item">
                        <div class="karlabs-kitchen-item-quantity">{{ formatQuantity( product.quantity ) }}×</div>
                        <div class="karlabs-kitchen-item-detail">
                            <h3>{{ product.name }}</h3>
                            <div v-if="product.modifiers && product.modifiers.length" class="karlabs-kitchen-modifiers">
                                <span v-for="(modifier, index) of product.modifiers" :key="`${product.id}-${index}`">
                                    <strong>{{ modifier.group_label }}</strong>: {{ modifier.option_label }}
                                </span>
                            </div>
                            <div v-if="product.kitchen_note" class="karlabs-kitchen-note">
                                <i class="las la-exclamation-circle"></i>
                                <span>{{ product.kitchen_note }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <footer class="karlabs-kitchen-card-footer">
                    <button type="button" class="karlabs-kitchen-secondary-action" @click="printTicket( order )">
                        <i class="las la-print"></i>
                        <span>{{ __( 'Kitchen ticket' ) }}</span>
                    </button>

                    <button
                        v-if="order.process_status !== 'served'"
                        type="button"
                        class="karlabs-kitchen-primary-action"
                        :class="`status-${nextStatus( order.process_status )}`"
                        :disabled="order.updating"
                        @click="advanceOrder( order )">
                        <i class="las" :class="order.updating ? 'la-spinner la-spin' : nextActionIcon( order.process_status )"></i>
                        <span>{{ nextActionLabel( order.process_status ) }}</span>
                    </button>

                    <button
                        v-else
                        type="button"
                        class="karlabs-kitchen-primary-action status-completed"
                        :disabled="order.updating || ! order.can_complete"
                        @click="updateStatus( order, 'completed' )">
                        <i class="las" :class="order.updating ? 'la-spinner la-spin' : 'la-check-circle'"></i>
                        <span>{{ order.can_complete ? __( 'Complete Order' ) : __( 'Awaiting Payment' ) }}</span>
                    </button>
                </footer>
            </article>
        </div>
    </section>
</template>

<script lang="ts">
import { __ } from '~/libraries/lang';
import { nsSnackBar } from '~/bootstrap';

declare const nsHttpClient;

export default {
    name: 'ns-kitchen-display',
    props: {
        boardUrl: {
            type: String,
            required: true,
        },
        statusUrlTemplate: {
            type: String,
            required: true,
        },
        ticketUrlTemplate: {
            type: String,
            required: true,
        },
        pollInterval: {
            type: Number,
            default: 8000,
        },
        embedded: {
            type: Boolean,
            default: false,
        },
        autoPrintNewOrders: {
            type: Boolean,
            default: false,
        },
    },
    data() {
        return {
            orders: [] as any[],
            counts: {
                all: 0,
                pending: 0,
                ongoing: 0,
                ready: 0,
                served: 0,
            },
            statusFilter: 'all',
            typeFilter: 'all',
            search: '',
            loading: false,
            autoRefresh: true,
            soundEnabled: localStorage.getItem( 'karlabs-kitchen-sound' ) === 'on',
            refreshedAt: null as Date | null,
            knownOrderIds: [] as number[],
            seenOrderIds: [] as number[],
            autoPrintedOrderIds: [] as number[],
            initialLoadComplete: false,
            clockTick: Date.now(),
            pollTimer: null as ReturnType<typeof setInterval> | null,
            clockTimer: null as ReturnType<typeof setInterval> | null,
            searchTimer: null as ReturnType<typeof setTimeout> | null,
        };
    },
    computed: {
        statusTabs() {
            return [
                { identifier: 'all', label: __( 'All Active' ) },
                { identifier: 'pending', label: __( 'Pending' ) },
                { identifier: 'ongoing', label: __( 'Preparing' ) },
                { identifier: 'ready', label: __( 'Ready' ) },
                { identifier: 'served', label: __( 'Served' ) },
            ];
        },
        refreshedLabel() {
            if ( ! this.refreshedAt ) {
                return '—';
            }

            return this.refreshedAt.toLocaleTimeString( [], { hour: '2-digit', minute: '2-digit', second: '2-digit' } );
        },
    },
    watch: {
        search() {
            if ( this.searchTimer ) {
                clearTimeout( this.searchTimer );
            }

            this.searchTimer = setTimeout( () => this.refreshBoard( true ), 350 );
        },
    },
    mounted() {
        this.refreshBoard( true );
        this.clockTimer = setInterval( () => {
            this.clockTick = Date.now();
        }, 1000 );
        this.restartPolling();
    },
    unmounted() {
        if ( this.pollTimer ) clearInterval( this.pollTimer );
        if ( this.clockTimer ) clearInterval( this.clockTimer );
        if ( this.searchTimer ) clearTimeout( this.searchTimer );
    },
    methods: {
        __,
        restartPolling() {
            if ( this.pollTimer ) {
                clearInterval( this.pollTimer );
            }

            if ( this.autoRefresh ) {
                this.pollTimer = setInterval( () => this.refreshBoard( true ), Math.max( 4000, this.pollInterval ) );
            }
        },
        toggleAutoRefresh() {
            this.autoRefresh = ! this.autoRefresh;
            this.restartPolling();
            nsSnackBar.info( this.autoRefresh ? __( 'Kitchen board auto refresh enabled.' ) : __( 'Kitchen board auto refresh paused.' ) );
        },
        setStatusFilter( status: string ) {
            this.statusFilter = status;
            this.refreshBoard( false );
        },
        clearSearch() {
            this.search = '';
            this.refreshBoard( false );
        },
        refreshBoard( silent = true ) {
            if ( this.loading ) {
                return;
            }

            this.loading = true;
            const params = new URLSearchParams();
            params.set( 'status', this.statusFilter );
            params.set( 'type', this.typeFilter );
            if ( this.search ) params.set( 'search', this.search );

            nsHttpClient.get( `${this.boardUrl}?${params.toString()}` ).subscribe( {
                next: response => {
                    const payload = response?.data || response;
                    const nextOrders = Array.isArray( payload?.orders ) ? payload.orders : [];
                    const nextIds = nextOrders.map( order => Number( order.id ) );

                    const isUnfilteredLiveBoard = this.statusFilter === 'all'
                        && this.typeFilter === 'all'
                        && this.search === '';
                    const newlyDetectedIds = this.initialLoadComplete && isUnfilteredLiveBoard
                        ? nextIds.filter( id => ! this.seenOrderIds.includes( id ) )
                        : [];

                    if ( silent && newlyDetectedIds.length > 0 && this.soundEnabled ) {
                        this.playNewOrderSound();
                    }

                    if ( newlyDetectedIds.length > 0 && this.autoPrintNewOrders ) {
                        this.autoPrintTickets( newlyDetectedIds );
                    }

                    this.orders = nextOrders.map( order => ( { ...order, updating: false } ) );
                    this.counts = { ...this.counts, ...( payload?.counts || {} ) };
                    this.knownOrderIds = nextIds;
                    this.seenOrderIds = Array.from( new Set( [ ...this.seenOrderIds, ...nextIds ] ) );
                    this.initialLoadComplete = true;
                    this.refreshedAt = payload?.refreshed_at ? new Date( payload.refreshed_at ) : new Date();
                    this.loading = false;
                },
                error: error => {
                    this.loading = false;
                    if ( ! silent ) {
                        nsSnackBar.error( error?.message || __( 'Unable to refresh the kitchen board.' ) );
                    }
                },
                complete: () => {
                    this.loading = false;
                },
            } );
        },
        advanceOrder( order ) {
            this.updateStatus( order, this.nextStatus( order.process_status ) );
        },
        updateStatus( order, processStatus: string ) {
            if ( ! processStatus || order.updating ) {
                return;
            }

            order.updating = true;
            const url = this.statusUrlTemplate.replace( '{id}', String( order.id ) );

            nsHttpClient.post( url, { process_status: processStatus } ).subscribe( {
                next: response => {
                    const updatedOrder = response?.data?.order;

                    if ( processStatus === 'completed' ) {
                        this.orders = this.orders.filter( current => current.id !== order.id );
                    } else if ( updatedOrder ) {
                        const index = this.orders.findIndex( current => current.id === order.id );
                        if ( index >= 0 ) this.orders.splice( index, 1, { ...updatedOrder, updating: false } );
                    }

                    nsSnackBar.success( response?.message || __( 'Kitchen status updated.' ) );
                    this.refreshBoard( true );
                },
                error: error => {
                    order.updating = false;
                    nsSnackBar.error( error?.message || __( 'Unable to update the kitchen status.' ) );
                },
            } );
        },
        nextStatus( status: string ) {
            return {
                pending: 'ongoing',
                ongoing: 'ready',
                ready: 'served',
            }[ status ] || '';
        },
        nextActionLabel( status: string ) {
            return {
                pending: __( 'Start Preparing' ),
                ongoing: __( 'Mark Ready' ),
                ready: __( 'Mark Served' ),
            }[ status ] || __( 'Update' );
        },
        nextActionIcon( status: string ) {
            return {
                pending: 'la-fire-alt',
                ongoing: 'la-bell',
                ready: 'la-concierge-bell',
            }[ status ] || 'la-arrow-right';
        },
        statusLabel( status: string ) {
            return {
                pending: __( 'Pending' ),
                ongoing: __( 'Preparing' ),
                ready: __( 'Ready' ),
                served: __( 'Served' ),
                completed: __( 'Completed' ),
            }[ status ] || status;
        },
        stageLabel( status: string ) {
            return {
                pending: __( 'Waiting' ),
                ongoing: __( 'In preparation' ),
                ready: __( 'Waiting pickup' ),
                served: __( 'Delivered to guest' ),
            }[ status ] || status;
        },
        paymentLabel( status: string ) {
            return {
                paid: __( 'Paid' ),
                unpaid: __( 'Unpaid' ),
                partially_paid: __( 'Partially paid' ),
            }[ status ] || String( status || '' ).replace( /_/g, ' ' );
        },
        orderTypeIcon( type: string ) {
            return {
                dinein: 'la-chair',
                takeaway: 'la-shopping-bag',
                delivery: 'la-motorcycle',
            }[ type ] || 'la-receipt';
        },
        formatQuantity( quantity: number ) {
            return Number.isInteger( Number( quantity ) ) ? String( Number( quantity ) ) : Number( quantity ).toFixed( 2 ).replace( /0+$/, '' ).replace( /\.$/, '' );
        },
        liveElapsed( order ) {
            this.clockTick;
            const received = order.received_at ? new Date( order.received_at ).getTime() : Date.now();
            return Math.max( 0, Math.floor( ( Date.now() - received ) / 1000 ) );
        },
        formatDuration( totalSeconds: number ) {
            const hours = Math.floor( totalSeconds / 3600 );
            const minutes = Math.floor( ( totalSeconds % 3600 ) / 60 );
            const seconds = totalSeconds % 60;

            if ( hours > 0 ) {
                return `${String( hours ).padStart( 2, '0' )}:${String( minutes ).padStart( 2, '0' )}:${String( seconds ).padStart( 2, '0' )}`;
            }

            return `${String( minutes ).padStart( 2, '0' )}:${String( seconds ).padStart( 2, '0' )}`;
        },
        urgencyClass( order ) {
            const elapsed = this.liveElapsed( order );
            if ( elapsed >= 1200 ) return 'urgency-critical';
            if ( elapsed >= 600 ) return 'urgency-warning';
            return 'urgency-normal';
        },
        printTicket( order ) {
            const url = this.ticketUrlTemplate.replace( '{id}', String( order.id ) );
            const popup = window.open( url, '_blank', 'noopener,noreferrer' );
            if ( popup ) popup.opener = null;
        },
        autoPrintTickets( orderIds: number[] ) {
            orderIds
                .filter( id => ! this.autoPrintedOrderIds.includes( id ) )
                .forEach( ( id, index ) => {
                    this.autoPrintedOrderIds.push( id );

                    window.setTimeout( () => {
                        const existing = document.getElementById( `karlabs-kitchen-autoprint-${id}` );
                        existing?.remove();

                        const iframe = document.createElement( 'iframe' );
                        iframe.id = `karlabs-kitchen-autoprint-${id}`;
                        iframe.className = 'karlabs-kitchen-autoprint-frame';
                        iframe.setAttribute( 'aria-hidden', 'true' );
                        iframe.src = this.ticketUrlTemplate.replace( '{id}', String( id ) );
                        document.body.appendChild( iframe );

                        window.setTimeout( () => iframe.remove(), 15000 );
                    }, index * 1400 );
                } );
        },
        toggleSound() {
            this.soundEnabled = ! this.soundEnabled;
            localStorage.setItem( 'karlabs-kitchen-sound', this.soundEnabled ? 'on' : 'off' );

            if ( this.soundEnabled ) {
                this.playNewOrderSound();
            }
        },
        playNewOrderSound() {
            try {
                const AudioContextClass = window.AudioContext || ( window as any ).webkitAudioContext;
                const context = new AudioContextClass();
                const oscillator = context.createOscillator();
                const gain = context.createGain();
                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime( 760, context.currentTime );
                oscillator.frequency.setValueAtTime( 920, context.currentTime + 0.12 );
                gain.gain.setValueAtTime( 0.0001, context.currentTime );
                gain.gain.exponentialRampToValueAtTime( 0.18, context.currentTime + 0.02 );
                gain.gain.exponentialRampToValueAtTime( 0.0001, context.currentTime + 0.35 );
                oscillator.connect( gain );
                gain.connect( context.destination );
                oscillator.start();
                oscillator.stop( context.currentTime + 0.36 );
            } catch ( error ) {
                // Browser audio may be blocked until the user interacts with the page.
            }
        },
        toggleFullscreen() {
            const element = document.querySelector( '.karlabs-kitchen-display' ) as HTMLElement;

            if ( ! document.fullscreenElement ) {
                element?.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        },
    },
};
</script>
