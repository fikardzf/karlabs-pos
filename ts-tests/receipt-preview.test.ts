import { describe, expect, test } from '@jest/globals';
import { buildReceiptPreviewUrl, cloneCompletedOrder } from '../resources/ts/libraries/receipt-preview';

describe( 'Receipt preview helpers', () => {
    test( 'builds a reusable preview URL from the receipt template', () => {
        const url = buildReceiptPreviewUrl(
            'https://pos.test/dashboard/orders/receipt/{reference_id}?autoprint=true&dash-visibility=disabled',
            42
        );

        expect( url ).toBe( 'https://pos.test/dashboard/orders/receipt/42' );
    } );

    test( 'supports the alternate id placeholder', () => {
        const url = buildReceiptPreviewUrl(
            'https://pos.test/dashboard/orders/receipt/{id}?dash-visibility=disabled&autoprint=true',
            'ORD-7'
        );

        expect( url ).toBe( 'https://pos.test/dashboard/orders/receipt/ORD-7' );
    } );

    test( 'keeps a completed order snapshot independent from later mutations', () => {
        const original = {
            id: 18,
            customer: {
                first_name: 'Customer Test',
            },
        };
        const snapshot = cloneCompletedOrder( original );

        original.id = null;
        original.customer.first_name = 'Walk-in';

        expect( snapshot.id ).toBe( 18 );
        expect( snapshot.customer.first_name ).toBe( 'Customer Test' );
    } );
} );
