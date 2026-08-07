<template>
    <div id="ns-orders-summary" class="ns-box karlabs-dashboard-widget flex flex-auto flex-col overflow-hidden">
        <div class="karlabs-dashboard-widget-header">
            <div>
                <h5>{{ __( 'Orders' ) }}</h5>
                <p>{{ selectedDate }}</p>
            </div>
            <div class="karlabs-dashboard-widget-actions">
                <ns-icon-button class="widget-handle" className="la-expand-arrows-alt"></ns-icon-button>
                <ns-close-button @click="$emit( 'onRemove' )"></ns-close-button>
            </div>
        </div>
        <div class="karlabs-dashboard-orders-body ns-scrollbar">
            <div v-if="! hasLoaded" class="karlabs-dashboard-empty-state">
                <ns-spinner size="10" border="3"></ns-spinner>
            </div>
            <div v-if="hasLoaded && orders.length === 0" class="karlabs-dashboard-empty-state">
                <i class="las la-receipt"></i>
                <p>{{ __( 'No result to display.' ) }}</p>
            </div>
            <div v-for="order of orders" :key="order.id" class="karlabs-dashboard-order-row">
                <div class="karlabs-dashboard-order-main">
                    <div class="karlabs-dashboard-order-code">#{{ order.code }}</div>
                    <div class="karlabs-dashboard-order-meta">
                        <span><i class="lar la-user-circle"></i> {{ order.user?.username || '-' }}</span>
                        <span><i class="las la-clock"></i> {{ order.created_at }}</span>
                    </div>
                </div>
                <div class="karlabs-dashboard-order-side">
                    <strong>{{ nsCurrency( order.total ) }}</strong>
                    <span :class="order.payment_status === 'paid' ? 'is-paid' : 'is-unpaid'">{{ order.payment_status }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';
import { getDashboardDate, withDashboardDate } from '~/libraries/dashboard-date';

export default {
    name: 'ns-orders-summary',
    data() {
        return {
            orders: [],
            hasLoaded: false,
            selectedDate: getDashboardDate(),
            dateListener: null,
        }
    },
    methods: {
        __,
        nsCurrency,
        loadReport() {
            this.hasLoaded = false;
            nsHttpClient.get( withDashboardDate( '/api/dashboard/recent-orders', this.selectedDate ) )
                .subscribe({
                    next: orders => {
                        this.orders = orders;
                        this.hasLoaded = true;
                    },
                    error: () => {
                        this.orders = [];
                        this.hasLoaded = true;
                    }
                });
        }
    },
    mounted() {
        this.dateListener = event => {
            this.selectedDate = event.detail.date;
            this.loadReport();
        };
        window.addEventListener( 'karlabs-dashboard-date-changed', this.dateListener );
        this.loadReport();
    },
    unmounted() {
        window.removeEventListener( 'karlabs-dashboard-date-changed', this.dateListener );
    }
}
</script>
