<template>
    <div class="karlabs-product-category-filter" :class="selectedCategory ? 'is-active' : ''">
        <i class="las la-filter" aria-hidden="true"></i>
        <select
            v-model="selectedCategory"
            :aria-label="__( 'Filter products by category' )"
            @change="applyFilter()"
        >
            <option value="">{{ __( 'All Categories' ) }}</option>
            <option v-for="category of categories" :key="category.id" :value="String( category.id )">
                {{ category.name }}
            </option>
        </select>
        <button
            v-if="selectedCategory"
            type="button"
            class="karlabs-product-category-filter-clear"
            :title="__( 'Clear category filter' )"
            :aria-label="__( 'Clear category filter' )"
            @click="clearFilter()"
        >
            <i class="las la-times"></i>
        </button>
        <i v-else class="las la-angle-down karlabs-product-category-filter-chevron" aria-hidden="true"></i>
    </div>
</template>

<script lang="ts">
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';

type ProductCategory = {
    id: number | string;
    name: string;
};

export default {
    name: 'nsProductCategoryFilter',
    emits: [ 'update', 'refresh' ],
    data() {
        return {
            categories: [] as ProductCategory[],
            selectedCategory: '',
            storageKey: 'karlabs.products.category-filter',
        };
    },
    mounted() {
        this.selectedCategory = window.sessionStorage.getItem( this.storageKey ) || '';
        this.loadCategories();
    },
    methods: {
        __,
        loadCategories() {
            nsHttpClient.get( '/api/categories' ).subscribe( {
                next: categories => {
                    this.categories = ( Array.isArray( categories ) ? categories : [] )
                        .filter( category => Number( category?.id || 0 ) > 0 )
                        .map( category => ({
                            id: category.id,
                            name: category.name || __( 'Unnamed Category' ),
                        }) )
                        .sort( ( first, second ) => first.name.localeCompare( second.name ) );

                    const exists = this.categories.some(
                        category => String( category.id ) === String( this.selectedCategory )
                    );

                    if ( this.selectedCategory && ! exists ) {
                        this.selectedCategory = '';
                        window.sessionStorage.removeItem( this.storageKey );
                    }

                    this.applyFilter( false );
                },
                error: error => {
                    nsSnackBar.error( error.message || __( 'Unable to load product categories.' ) );
                },
            } );
        },
        buildFilterString() {
            if ( ! this.selectedCategory ) {
                return '';
            }

            return '&queryFilters=' + encodeURIComponent( JSON.stringify( {
                'nexopos_products.category_id': Number( this.selectedCategory ),
            } ) );
        },
        applyFilter( remember = true ) {
            if ( remember ) {
                if ( this.selectedCategory ) {
                    window.sessionStorage.setItem( this.storageKey, this.selectedCategory );
                } else {
                    window.sessionStorage.removeItem( this.storageKey );
                }
            }

            this.$emit( 'update', {
                page: 1,
                queryFiltersString: this.buildFilterString(),
                withFilters: Boolean( this.selectedCategory ),
            } );
            this.$emit( 'refresh' );
        },
        clearFilter() {
            this.selectedCategory = '';
            this.applyFilter();
        },
    },
};
</script>
