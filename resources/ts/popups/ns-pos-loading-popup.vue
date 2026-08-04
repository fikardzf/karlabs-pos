<template>
    <div class="karlabs-pos-transaction-feedback" :class="`is-${state}`" role="status" aria-live="polite">
        <div class="karlabs-pos-transaction-feedback-icon">
            <ns-spinner v-if="state === 'loading'"></ns-spinner>
            <i v-else-if="state === 'success'" class="las la-check-circle"></i>
            <i v-else class="las la-exclamation-triangle"></i>
        </div>
        <div class="karlabs-pos-transaction-feedback-copy">
            <h3>{{ title }}</h3>
            <p>{{ message }}</p>
        </div>
    </div>
</template>
<script>
export default {
    name : "ns-pos-loading-popup",
    props: [ 'popup' ],
    computed: {
        state() {
            return this.popup?.params?.state || 'loading';
        },
        title() {
            if ( this.popup?.params?.title ) {
                return this.popup.params.title;
            }

            if ( this.state === 'success' ) {
                return __( 'Order saved successfully' );
            }

            if ( this.state === 'error' ) {
                return __( 'Unable to complete the transaction' );
            }

            return __( 'Processing transaction' );
        },
        message() {
            if ( this.popup?.params?.message ) {
                return this.popup.params.message;
            }

            if ( this.state === 'success' ) {
                return __( 'The transaction is complete and the workspace is ready for the next order.' );
            }

            if ( this.state === 'error' ) {
                return __( 'Review the message and retry when you are ready.' );
            }

            return __( 'Please keep this window open while KAR Labs POS saves the order.' );
        },
    }
}
</script>
