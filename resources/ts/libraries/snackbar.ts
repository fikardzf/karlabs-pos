import { Observable } from 'rxjs';

declare const window:any;

export interface SnackBarOptions { duration: (number|boolean), type?: string };

export class SnackBar {
    // window.snackbarQueue will be used to stack the snackbars
    queue;

    constructor() {
        if ( window.snackbarQueue === undefined ) {
            window.snackbarQueue    =   [];
            this.queue              =   window.snackbarQueue;
        }
    }

    show( message, label, options: SnackBarOptions = { duration: 3000, type : 'info' }) {
        const { buttonNode, textNode, snackWrapper, sampleSnack }        =   this.__createSnack({ message, label, type : options.type });

        buttonNode.addEventListener( 'click', ( event ) => {
            sampleSnack.remove();
        });

        this.__startTimer( options.duration, sampleSnack );
    }


    error( message, label = null, options: SnackBarOptions = { duration: 3000, type : 'error' }) {
        return this.show( message, label, {...options, ...{ type : 'error' } } );
    }

    success( message, label = null, options: SnackBarOptions = { duration: 3000, type : 'success' }) {
        return this.show( message, label, {...options, ...{ type : 'success' } } );
    }

    info( message, label = null, options: SnackBarOptions = { duration: 3000, type : 'info' }) {
        return this.show( message, label, {...options, ...{ type : 'info' } } );
    }

    /**
     * 
     * @param {number} duration 
     * @param {HTMLDivElement} wrapper 
     */
    __startTimer( duration, wrapper ) {
        let timeout;
        const __startTimeOut    =   () => {
            if ( duration > 0 && duration !== false ) {
                timeout    =   setTimeout( () => {
                    wrapper.remove();
                }, duration );
            }
        };

        wrapper.addEventListener( 'mouseenter', () => {
            clearTimeout( timeout );
        });

        wrapper.addEventListener( 'mouseleave', () => {
            __startTimeOut();
        });

        __startTimeOut();
    }

    __createSnack({ message, label, type = 'info' }) {
        const snackWrapper          =   document.getElementById( 'snack-wrapper' ) || document.createElement( 'div' );
        const sampleSnack           =   document.createElement( 'div' );
        const iconNode              =   document.createElement( 'i' );
        const contentWrapper         =   document.createElement( 'div' );
        const textNode              =   document.createElement( 'p' );
        const buttonsWrapper        =   document.createElement( 'div' );
        const buttonNode            =   document.createElement( 'button' );
        
        let buttonThemeClass        =   '';
        let snackThemeClass         =   '';

        switch( type ) {
            case 'info': 
                buttonThemeClass    =   '';
                snackThemeClass     =   'info';
                iconNode.setAttribute( 'class', 'las la-info-circle' );
            break;
            case 'error': 
                buttonThemeClass    =   '';
                snackThemeClass     =   'error';
                iconNode.setAttribute( 'class', 'las la-exclamation-circle' );
            break;
            case 'success': 
                buttonThemeClass    =   '';
                snackThemeClass     =   'success';
                iconNode.setAttribute( 'class', 'las la-check-circle' );
            break;
        }
        
        textNode.textContent        =   typeof message === 'string' ? message : ( message?.message || String( message || '' ) );
        textNode.setAttribute( 'class', 'karlabs-snackbar-message' );
        iconNode.setAttribute( 'aria-hidden', 'true' );
        contentWrapper.setAttribute( 'class', 'karlabs-snackbar-content' );
        contentWrapper.appendChild( iconNode );
        contentWrapper.appendChild( textNode );

        /**
         * if there is not label
         * on the button, it's useless to add it
         */
        if ( label ) {
            buttonsWrapper.setAttribute( 'class', `ns-button default` )
            buttonNode.textContent      =   label;
            buttonNode.setAttribute( 'class', `px-3 py-2 shadow rounded uppercase ${buttonThemeClass}` );
            buttonsWrapper.appendChild( buttonNode );
        }

        sampleSnack.appendChild( contentWrapper );
        sampleSnack.appendChild( buttonsWrapper );
        sampleSnack.setAttribute( 'class', `karlabs-snackbar md:rounded ns-notice ${snackThemeClass}` );
        sampleSnack.setAttribute( 'role', type === 'error' ? 'alert' : 'status' );
        sampleSnack.setAttribute( 'aria-live', type === 'error' ? 'assertive' : 'polite' );
        
        snackWrapper.appendChild( sampleSnack );

        if ( document.getElementById( 'snack-wrapper' ) === null ) {
            snackWrapper.setAttribute( 'id', 'snack-wrapper' );
            snackWrapper.setAttribute( 'class', 'karlabs-snackbar-wrapper')

            document.body.appendChild( snackWrapper );
        }

        return { snackWrapper, sampleSnack, buttonsWrapper, buttonNode, textNode };
    }
}