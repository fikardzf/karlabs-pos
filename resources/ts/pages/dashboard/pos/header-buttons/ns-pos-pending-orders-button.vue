<script>
import { __ } from '~/libraries/lang';
import { Popup } from '~/libraries/popup';
import nsPosPendingOrdersPopup from '~/popups/ns-pos-pending-orders-popup.vue';

export default {
    name: 'ns-pos-pending-orders-button',
    computed: {
        canAccessKitchen() {
            return POS.userCan( 'nexopos.manage.kitchen' );
        },
    },
    data() {
        return {
            active: false,
        };
    },
    mounted() {
        window.addEventListener( 'karlabs:pos-view-changed', this.handleViewChanged );
    },
    unmounted() {
        window.removeEventListener( 'karlabs:pos-view-changed', this.handleViewChanged );
    },
    methods: {
        __,
        handleViewChanged( event ) {
            this.active = event?.detail?.view === 'kitchen';
        },
        openKitchenWorkspace() {
            if ( ! this.canAccessKitchen ) {
                return Popup.show( nsPosPendingOrdersPopup );
            }

            window.dispatchEvent( new CustomEvent( 'karlabs:pos-workspace', {
                detail: {
                    view: 'kitchen',
                },
            } ) );
        },
    },
};
</script>

<template>
    <div class="ns-button default karlabs-pos-orders-workspace-button" :class="{ 'is-active': active }">
        <button
            type="button"
            @click="openKitchenWorkspace()"
            class="rounded shadow flex-shrink-0 h-12 flex items-center px-2 py-1 text-sm"
            :title="__( 'Open Kitchen & Barista Display inside POS' )">
            <i class="mr-1 text-xl las la-list-ul" aria-hidden="true"></i>
            <span>{{ __( 'Orders' ) }}</span>
        </button>
    </div>
</template>
