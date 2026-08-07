<template>
    <div id="ns-best-customers" class="ns-box karlabs-dashboard-widget flex flex-auto flex-col overflow-hidden">
        <div class="karlabs-dashboard-widget-header">
            <div>
                <h5>{{ __( 'Best Customers' ) }}</h5>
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
            <div v-if="hasLoaded && customers.length === 0" class="karlabs-dashboard-empty-state">
                <i class="las la-user-clock"></i>
                <p>{{ __( 'No result to display.' ) }}</p>
            </div>
            <div v-for="(customer, index) of customers" :key="customer.id" class="karlabs-dashboard-ranking-row">
                <span class="karlabs-dashboard-rank">{{ index + 1 }}</span>
                <div class="karlabs-dashboard-ranking-main">
                    <strong>{{ customerName( customer ) }}</strong>
                    <small>{{ customer.period_orders || 0 }} {{ __( 'Orders' ) }}</small>
                </div>
                <strong class="karlabs-dashboard-ranking-value">{{ nsCurrency( customer.period_sales || 0 ) }}</strong>
            </div>
        </div>
    </div>
</template>
<script>
import { __ } from '~/libraries/lang';
import { nsCurrency } from '~/filters/currency';
import { getDashboardDate, withDashboardDate } from '~/libraries/dashboard-date';

export default {
    data() {
        return {
            customers: [],
            hasLoaded: false,
            selectedDate: getDashboardDate(),
            dateListener: null,
        }
    },
    methods: {
        __,
        nsCurrency,
        customerName( customer ) {
            const fullName = [ customer.first_name, customer.last_name ].filter( Boolean ).join( ' ' ).trim();
            return fullName || customer.username || __( 'Customer' );
        },
        loadReport() {
            this.hasLoaded = false;
            nsHttpClient.get( withDashboardDate( '/api/dashboard/best-customers', this.selectedDate ) )
                .subscribe({
                    next: customers => {
                        this.hasLoaded = true;
                        this.customers = customers;
                    },
                    error: () => {
                        this.hasLoaded = true;
                        this.customers = [];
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
