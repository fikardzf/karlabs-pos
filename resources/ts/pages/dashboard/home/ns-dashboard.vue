<template>
    <div class="karlabs-dashboard-shell">
        <section class="karlabs-dashboard-filter" aria-label="Sales date filter">
            <div class="karlabs-dashboard-filter-copy">
                <span class="karlabs-dashboard-filter-icon"><i class="las la-calendar-day"></i></span>
                <div>
                    <p class="karlabs-dashboard-filter-eyebrow">{{ __( 'Sales Overview' ) }}</p>
                    <h3 class="karlabs-dashboard-filter-title">{{ selectedDateLabel }}</h3>
                </div>
            </div>
            <div class="karlabs-dashboard-filter-controls">
                <button type="button" class="karlabs-dashboard-date-nav" @click="shiftDate(-1)" :aria-label="__( 'Previous day' )">
                    <i class="las la-chevron-left"></i>
                </button>
                <label class="karlabs-dashboard-date-field">
                    <i class="las la-calendar"></i>
                    <input
                        type="date"
                        v-model="draftDate"
                        :max="todayDate"
                        aria-label="Sales date" />
                </label>
                <button type="button" class="karlabs-dashboard-apply-button" @click="applyDate"><i class="las la-filter"></i> {{ __( 'Apply' ) }}</button>
                <button type="button" class="karlabs-dashboard-today-button" :class="{ 'is-active': isToday }" @click="resetToday">
                    {{ __( 'Today' ) }}
                </button>
                <button type="button" class="karlabs-dashboard-date-nav" :disabled="isToday" @click="shiftDate(1)" :aria-label="__( 'Next day' )">
                    <i class="las la-chevron-right"></i>
                </button>
            </div>
        </section>
        <slot></slot>
    </div>
</template>
<script lang="ts">
import { __ } from '~/libraries/lang';
import { nsCurrency, nsRawCurrency } from '~/filters/currency';

declare const nsComponents: any;

const formatLocalDateInput = ( date: Date ) => {
    const year = date.getFullYear();
    const month = String( date.getMonth() + 1 ).padStart( 2, '0' );
    const day = String( date.getDate() ).padStart( 2, '0' );

    return `${ year }-${ month }-${ day }`;
};

export default {
    name : 'ns-dashboard',
    data() {
        const todayDate = formatLocalDateInput( new Date() );

        return {
            report: {},
            todayDate,
            selectedDate: todayDate,
            draftDate: todayDate,
        }
    },
    components: {
        ...nsComponents
    },
    computed: {
        isToday() {
            return this.selectedDate === this.todayDate;
        },
        selectedDateLabel() {
            if ( this.isToday ) {
                return `${ __( 'Today' ) } · ${ this.formatReadableDate( this.selectedDate ) }`;
            }

            return this.formatReadableDate( this.selectedDate );
        }
    },
    mounted() {
        this.publishDate();
    },
    methods: {
        __,
        nsCurrency,
        nsRawCurrency,
        formatReadableDate( value ) {
            const [ year, month, day ] = value.split( '-' ).map( Number );
            const date = new Date( year, month - 1, day );

            return new Intl.DateTimeFormat( undefined, {
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            }).format( date );
        },
        shiftDate( amount ) {
            const [ year, month, day ] = this.selectedDate.split( '-' ).map( Number );
            const date = new Date( year, month - 1, day );
            date.setDate( date.getDate() + amount );
            const nextDate = formatLocalDateInput( date );

            if ( nextDate > this.todayDate ) {
                return;
            }

            this.selectedDate = nextDate;
            this.draftDate = nextDate;
            this.publishDate();
        },
        applyDate() {
            if ( ! this.draftDate ) {
                this.draftDate = this.todayDate;
            }

            if ( this.draftDate > this.todayDate ) {
                this.draftDate = this.todayDate;
            }

            this.selectedDate = this.draftDate;
            this.publishDate();
        },
        resetToday() {
            this.selectedDate = this.todayDate;
            this.draftDate = this.todayDate;
            this.publishDate();
        },
        publishDate() {
            if ( ! this.selectedDate ) {
                this.selectedDate = this.todayDate;
            }

            window[ 'karlabsDashboardDate' ] = this.selectedDate;
            window.dispatchEvent( new CustomEvent( 'karlabs-dashboard-date-changed', {
                detail: {
                    date: this.selectedDate,
                    isToday: this.isToday,
                    label: this.selectedDateLabel,
                }
            }) );
        },
    }
}
</script>
