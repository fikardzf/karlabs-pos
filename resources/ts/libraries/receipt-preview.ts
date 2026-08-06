export type ReceiptReference = string | number | null | undefined;

export function cloneCompletedOrder<T>( order: T ): T {
    if ( order === null || order === undefined || typeof order !== 'object' ) {
        return order;
    }

    try {
        if ( typeof globalThis.structuredClone === 'function' ) {
            return globalThis.structuredClone( order );
        }
    } catch ( error ) {
        // Fall back to JSON cloning for plain API response objects.
    }

    try {
        return JSON.parse( JSON.stringify( order ) );
    } catch ( error ) {
        return Array.isArray( order )
            ? [ ...order ] as T
            : { ...order } as T;
    }
}

export function buildReceiptPreviewUrl(
    printingUrl: string | null | undefined,
    referenceId: ReceiptReference
): string | null {
    if ( ! printingUrl || referenceId === null || referenceId === undefined || referenceId === '' ) {
        return null;
    }

    return printingUrl
        .replace( /\{reference_id\}|\{id\}/g, encodeURIComponent( String( referenceId ) ) )
        .replace( /([?&])autoprint=[^&#]*/g, '$1' )
        .replace( /([?&])dash-visibility=[^&#]*/g, '$1' )
        .replace( /\?&/g, '?' )
        .replace( /&&+/g, '&' )
        .replace( /[?&](?=#|$)/g, '' );
}
