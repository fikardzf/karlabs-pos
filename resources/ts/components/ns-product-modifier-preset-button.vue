<template>
    <button
        type="button"
        class="karlabs-modifier-preset-header-button flex justify-center items-center rounded-full text-sm h-10 px-3 ns-crud-button border outline-hidden"
        @click="openLibrary()"
    >
        <i class="las la-layer-group mr-1"></i>
        <span>{{ __( 'Modifier Presets' ) }}</span>
        <span v-if="selectedProductIds.length" class="karlabs-modifier-preset-selected-count">
            {{ selectedProductIds.length }}
        </span>
    </button>
</template>

<script lang="ts">
import { __ } from '~/libraries/lang';
import { Popup } from '~/libraries/popup';
import nsProductModifierPresetPopup from '~/popups/ns-product-modifier-preset-popup.vue';

export default {
    name: 'nsProductModifierPresetButton',
    props: [ 'selectedSubject' ],
    emits: [ 'refresh' ],
    data() {
        return {
            selectedEntriesSubscription: null,
            selectedProductIds: [] as number[],
        };
    },
    mounted() {
        if ( this.selectedSubject?.subscribe ) {
            this.selectedEntriesSubscription = this.selectedSubject.subscribe( entries => {
                this.selectedProductIds = ( Array.isArray( entries ) ? entries : [] )
                    .map( entry => Number( entry?.$id ?? entry?.id ?? 0 ) )
                    .filter( id => id > 0 );
            } );
        }
    },
    unmounted() {
        this.selectedEntriesSubscription?.unsubscribe?.();
    },
    methods: {
        __,
        openLibrary() {
            Popup.show( nsProductModifierPresetPopup, {
                selectedProductIds: [ ...this.selectedProductIds ],
                onApplied: () => this.$emit( 'refresh' ),
            } );
        },
    },
};
</script>
