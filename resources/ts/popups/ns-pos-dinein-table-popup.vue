<template>
    <div class="ns-box shadow-xl w-[92vw] sm:w-[30rem] karlabs-pos-popup karlabs-dinein-table-popup">
        <div class="p-3 flex ns-box-header justify-between border-b items-center">
            <div>
                <h3 class="font-semibold text-lg">{{ __( 'Assign Dine-In Table' ) }}</h3>
                <p class="text-sm text-fontcolor-soft">{{ __( 'Enter a table name or number before continuing.' ) }}</p>
            </div>
            <ns-close-button @click="cancel()"></ns-close-button>
        </div>
        <div class="ns-box-body p-4">
            <label class="block font-semibold mb-2" for="karlabs-dinein-table-reference">{{ __( 'Table Name / Number' ) }}</label>
            <div class="input-group border-2 rounded-lg" :class="hasError ? 'error' : 'info'">
                <input
                    id="karlabs-dinein-table-reference"
                    ref="tableReference"
                    v-model.trim="title"
                    @keyup.enter="submit()"
                    type="text"
                    maxlength="80"
                    :placeholder="__( 'Example: Table 05, Rooftop A, VIP 1' )"
                    class="outline-hidden rounded-lg p-3 w-full"
                    autocomplete="off">
            </div>
            <p v-if="hasError" class="mt-2 text-sm text-error-primary">{{ __( 'A table name or number is required for Dine In orders.' ) }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    v-for="preset of presets"
                    :key="preset"
                    type="button"
                    class="px-3 py-2 rounded-lg border ns-inset-button"
                    @click="usePreset( preset )">
                    {{ preset }}
                </button>
            </div>
        </div>
        <div class="ns-box-footer p-3 border-t flex justify-end gap-2">
            <button type="button" class="px-4 py-2 rounded-lg border ns-inset-button" @click="cancel()">{{ __( 'Cancel' ) }}</button>
            <button type="button" class="px-4 py-2 rounded-lg bg-success-secondary text-white font-semibold" @click="submit()">
                <i class="las la-check mr-1"></i>{{ __( 'Use Table' ) }}
            </button>
        </div>
    </div>
</template>
<script lang="ts">
import { __ } from '~/libraries/lang';
import popupCloser from '~/libraries/popup-closer';

export default {
    name: 'ns-pos-dinein-table-popup',
    props: [ 'popup' ],
    data() {
        return {
            title: '',
            hasError: false,
            presets: [],
        }
    },
    mounted() {
        this.title = this.popup.params.title || '';
        const configuredTables = POS.options.getValue()?.ns_pos_dinein_tables || '';
        this.presets = Array.isArray( configuredTables )
            ? configuredTables.filter( Boolean )
            : configuredTables.split( /\r?\n|,/ ).map( table => table.trim() ).filter( Boolean );
        this.popupCloser();
        this.$nextTick( () => {
            this.$refs.tableReference?.focus();
            this.$refs.tableReference?.select();
        });
    },
    methods: {
        __,
        popupCloser,
        usePreset( preset ) {
            this.title = preset;
            this.hasError = false;
        },
        submit() {
            const title = this.title.trim();

            if ( title.length === 0 ) {
                this.hasError = true;
                this.$refs.tableReference?.focus();
                return;
            }

            this.popup.close();
            this.popup.params.resolve({
                status: 'success',
                message: __( 'Dine-in table assigned.' ),
                title,
            });
        },
        cancel() {
            this.popup.close();
            this.popup.params.reject( new Error( __( 'Dine-in table assignment was cancelled.' ) ) );
        }
    }
}
</script>
