<script>
import { __ } from '~/libraries/lang';
import { nsSnackBar } from '~/bootstrap';

export default {
    name: 'ns-pos-kitchen-display-button',
    computed: {
        canAccessKitchen() {
            return POS.userCan( 'nexopos.manage.kitchen' );
        },
        kitchenUrl() {
            return POS.settings.getValue()?.urls?.kitchen_url || null;
        },
    },
    methods: {
        __,
        openKitchenDisplay() {
            if ( ! this.kitchenUrl ) {
                return nsSnackBar.error( __( 'Kitchen Display URL is unavailable.' ) );
            }

            const kitchenWindow = window.open( this.kitchenUrl, '_blank' );

            if ( kitchenWindow ) {
                kitchenWindow.opener = null;
                return;
            }

            document.location = this.kitchenUrl;
        },
    },
};
</script>

<template>
    <div v-if="canAccessKitchen" class="ns-button karlabs-pos-kitchen-button">
        <button
            type="button"
            @click="openKitchenDisplay()"
            class="rounded shadow flex-shrink-0 h-12 flex items-center px-2 py-1 text-sm"
            :title="__( 'Open Kitchen Display in a new tab' )">
            <span class="karlabs-pos-kitchen-live-dot" aria-hidden="true"></span>
            <i class="mr-1 text-xl las la-concierge-bell" aria-hidden="true"></i>
            <span>{{ __( 'Kitchen' ) }}</span>
        </button>
    </div>
</template>
