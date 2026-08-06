import { Popup } from '~/libraries/popup';
import nsPosProductModifierPopup from '~/popups/ns-pos-product-modifier-popup.vue';
import type { ProductModifierGroup, ProductModifierResult } from '~/interfaces/product-modifier';

interface ModifierProductData extends ProductModifierResult {
    base_unit_price: number;
    mode: 'custom';
    unit_price: number;
    price_gross: number;
    price_net: number;
    $quantities: () => any;
}

declare const POS: any;

export function decodeModifierGroups( value: ProductModifierGroup[] | string | null | undefined ): ProductModifierGroup[] {
    if ( typeof value === 'string' ) {
        try {
            const decoded = JSON.parse( value );
            return Array.isArray( decoded ) ? decoded : [];
        } catch ( error ) {
            return [];
        }
    }

    return Array.isArray( value ) ? value : [];
}

export function productSupportsModifiers( product: any ): boolean {
    const original = typeof product?.$original === 'function' ? product.$original() : product;
    return decodeModifierGroups( original?.modifier_groups ).length > 0;
}

export async function requestProductModifiers(
    product: any,
    data: any,
    isEditing = false
): Promise<ModifierProductData | Record<string, never>> {
    const original = typeof product?.$original === 'function' ? product.$original() : product;
    const groups = decodeModifierGroups( original?.modifier_groups );

    if ( groups.length === 0 ) {
        return {};
    }

    const quantities = typeof data?.$quantities === 'function'
        ? data.$quantities()
        : ( typeof product?.$quantities === 'function' ? product.$quantities() : null );

    if ( ! quantities ) {
        return {};
    }

    const configuredBasePrice = Number( product?.base_unit_price || data?.base_unit_price || 0 );
    const basePrice = configuredBasePrice > 0
        ? configuredBasePrice
        : Number( POS.getSalePrice( quantities ) || product?.unit_price || 0 );

    const selection = await new Promise<ProductModifierResult>( ( resolve, reject ) => {
        Popup.show( nsPosProductModifierPopup, {
            resolve,
            reject,
            groups,
            productName: original?.name || product?.name,
            basePrice,
            existingModifiers: product?.modifiers || [],
            kitchenNote: product?.kitchen_note || '',
            isEditing,
        } );
    } );

    const finalPrice = basePrice + Number( selection.modifier_total || 0 );
    const customQuantities = {
        ...quantities,
        custom_price: finalPrice,
        custom_price_edit: finalPrice,
        custom_price_gross: finalPrice,
        custom_price_net: finalPrice,
        custom_price_tax: 0,
    };

    return {
        ...selection,
        base_unit_price: basePrice,
        mode: 'custom',
        unit_price: finalPrice,
        price_gross: finalPrice,
        price_net: finalPrice,
        $quantities: () => customQuantities,
    };
}

export class ProductModifierPromise {
    constructor(
        protected product: any
    ) {
        // ...
    }

    async run( data: any ): Promise<ModifierProductData | Record<string, never>> {
        return requestProductModifiers( this.product, data, false );
    }
}
