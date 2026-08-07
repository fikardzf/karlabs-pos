<template>
    <div id="ns-best-cashiers" class="ns-box karlabs-dashboard-widget flex flex-auto flex-col overflow-hidden">
        <div class="karlabs-dashboard-widget-header">
            <div>
                <h5>{{ __( 'Best Cashiers' ) }}</h5>
                <p>{{ selectedDate }}</p>
            </div>
            <div class="karlabs-dashboard-widget-actions">
                <ns-icon-button class="widget-handle" className="la-expand-arrows-alt"></ns-icon-button>
                <ns-close-button @click="$emit( 'onRemove' )"></ns-close-button>
            </div>
        </div>
        <div class="karlabs-dashboard-list-body">
            <div v-if="! hasLoaded" class="karlabs-dashboard-empty-state">
                <ns-spinner size="10" border="3"></ns-spinner>
            </div>
            <div v-if="hasLoaded && cashiers.length === 0" class="karlabs-dashboard-empty-state">
                <i class="las la-cash-register"></i>
                <p>{{ __( 'No result to display.' ) }}</p>
            </div>
            <div v-for="(cashier, index) of cashiers" :key="cashier.id" class="karlabs-dashboard-ranking-row">
                <span class="karlabs-dashboard-rank">{{ index + 1 }}</span>
                <div class="karlabs-dashboard-ranking-main">
                    <strong>{{ cashierName( cashier ) }}</strong>
                    <small>{{ cashier.period_orders || 0 }} {{ __( 'Orders' ) }}</small>
                </div>
                <strong class="karlabs-dashboard-ranking-value">{{ nsCurrency( cashier.period_sales || 0 ) }}</strong>
            </div>
        </div>
    </div>
</template>
<script>
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';
import { getDashboardDate, withDashboardDate } from '~/libraries/dashboard-date';

export default {
    name: 'ns-best-cashiers',
    data() {
        return {
            cashiers: [],
            hasLoaded: false,
            selectedDate: getDashboardDate(),
            dateListener: null,
        }
    },
    methods: {
        __,
        nsCurrency,
        cashierName( cashier ) {
            const fullName = [ cashier.first_name, cashier.last_name ].filter( Boolean ).join( ' ' ).trim();
            return fullName || cashier.username || __( 'Cashier' );
        },
        loadReport() {
            this.hasLoaded = false;
            nsHttpClient.get( withDashboardDate( '/api/dashboard/best-cashiers', this.selectedDate ) )
                .subscribe({
                    next: cashiers => {
                        this.hasLoaded = true;
                        this.cashiers = cashiers;
                    },
                    error: () => {
                        this.hasLoaded = true;
                        this.cashiers = [];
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
