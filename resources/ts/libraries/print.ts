declare const nsHooks;
declare const nsSnackBar;
declare const __;

export default class Print {
    private urls;
    private options;
    private printingURL     =   {
        'refund'    :   'refund_printing_url',
        'sale'      :   'sale_printing_url',
        'payment'   :   'payment_printing_url',
        'z-report'  :   'z_report_printing_url',
    }

    constructor({ urls, options }) {
        this.urls       =   urls;
        this.options    =   options;
    }

    setCustomPrintingUrl( documentType, url ) {
        this.printingURL[ documentType ] = url;
    }

    processRegularPrinting( reference_id, documentType, mode = 'aloud' ) {
        const item  =   document.querySelector( '#printing-section' );

        if ( item ) {
            item.remove();
        }

        const printingUrl = this.urls[ this.printingURL[ documentType ] ];

        if ( ! printingUrl ) {
            nsSnackBar.error( __( 'The printing URL is unavailable for this document.' ) );
            return false;
        }

        const url               =   printingUrl.replace( '{reference_id}', reference_id );
        const printSection      =   document.createElement( 'iframe' );

        printSection.id         =   'printing-section';
        printSection.className  =   'hidden';
        printSection.src        =   url;
        printSection.title      =   __( 'Receipt printing' );

        printSection.addEventListener( 'load', () => {
            if ( mode !== 'silent' ) {
                nsSnackBar.success( __( 'The print dialog has been opened.' ) );
            }
        }, { once: true } );

        printSection.addEventListener( 'error', () => {
            nsSnackBar.error( __( 'The receipt could not be loaded for printing. You can retry from the completed order screen.' ) );
        }, { once: true } );

        document.body.appendChild( printSection );
        
        setTimeout( () => {
            document.querySelector( '#printing-section' )?.remove();
        }, 10000 );

        return true;
    }

    process( reference_id, document, mode = 'aloud' ) {
        switch( this.options.ns_pos_printing_gateway ) {
            case 'default' : return this.processRegularPrinting( reference_id, document, mode );
            default: return this.processCustomPrinting( reference_id, this.options.ns_pos_printing_gateway, document, mode );
        }
    }

    processCustomPrinting( reference_id, gateway, document, mode = 'aloud' ) {
        const params    =   { printed: false, reference_id, gateway, document, mode };
        const result =  nsHooks.applyFilters( 'ns-custom-print', {
            params,
            promise: () => new Promise( ( resolve, reject ) => {
                reject({
                    status: 'error',
                    message: __( `The selected print gateway doesn't support this type of printing.`, 'NsPrintAdapter' )
                });
            }),
        });

        result.promise().then( result => {
            nsSnackBar.success( result.message );
        }).catch( exception => {
            nsSnackBar.error( exception.message || __( `An unexpected error occurred while printing.` ) );
        });

        return true;
    }
}
