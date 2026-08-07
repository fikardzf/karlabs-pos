<template>
    <div class="card-widget widget-handle karlabs-dashboard-metric karlabs-dashboard-metric-expense">
        <div class="karlabs-dashboard-metric-head">
            <div>
                <p class="karlabs-dashboard-metric-label">{{ __( 'Expenses' ) }}</p>
                <p class="karlabs-dashboard-metric-period">{{ periodLabel }}</p>
            </div>
            <div class="karlabs-dashboard-metric-actions">
                <span class="karlabs-dashboard-metric-icon"><i class="las la-wallet"></i></span>
                <ns-close-button @click="$emit( 'onRemove' )"></ns-close-button>
            </div>
        </div>
        <h3 class="karlabs-dashboard-metric-value">{{ nsCurrency( report.day_expenses || 0, 'abbreviate' ) }}</h3>
        <div class="karlabs-dashboard-metric-foot">
            <span><i class="las la-calendar-check"></i> {{ periodLabel }}</span>
            <span>{{ __( 'Total' ) }}: {{ nsCurrency( report.total_expenses || 0, 'abbreviate' ) }}</span>
        </div>
    </div>
</template>
<script>
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';
import { getDashboardDate, withDashboardDate } from '~/libraries/dashboard-date';

export default {
    name: 'ns-expense-card-widget',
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
