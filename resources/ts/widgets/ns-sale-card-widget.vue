<template>
    <div class="card-widget widget-handle karlabs-dashboard-metric karlabs-dashboard-metric-sales">
        <div class="karlabs-dashboard-metric-head">
            <div>
                <p class="karlabs-dashboard-metric-label">{{ __( 'Sales' ) }}</p>
                <p class="karlabs-dashboard-metric-period">{{ periodLabel }}</p>
            </div>
            <div class="karlabs-dashboard-metric-actions">
                <span class="karlabs-dashboard-metric-icon"><i class="las la-chart-line"></i></span>
                <ns-close-button @click="$emit( 'onRemove' )"></ns-close-button>
            </div>
        </div>
        <h3 class="karlabs-dashboard-metric-value">{{ nsCurrency( report.day_paid_orders || 0, 'abbreviate' ) }}</h3>
        <div class="karlabs-dashboard-metric-foot">
            <span><i class="las la-receipt"></i> {{ report.day_paid_orders_count || 0 }} {{ __( 'Orders' ) }}</span>
            <span>{{ __( 'Avg Order' ) }}: {{ nsCurrency( report._average_paid_order_value || 0, 'abbreviate' ) }}</span>
        </div>
    </div>
</template>
<script>
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';
import { getDashboardDate, withDashboardDate } from '~/libraries/dashboard-date';

export default {
    name: 'ns-sale-card-widget',
    data() {
        return {
            report: {},
            selectedDate: getDashboardDate(),
            dateListener: null,
        }
    },
    computed: {
        periodLabel() {
            return this.report._is_today ? __( 'Today' ) : this.selectedDate;
        }
    },
    methods: {
        __,
        nsCurrency,
        loadReport() {
            nsHttpClient.get( withDashboardDate( '/api/dashboard/day', this.selectedDate ) )
                .subscribe({
                    next: report => this.report = report,
                    error: () => this.report = {},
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
