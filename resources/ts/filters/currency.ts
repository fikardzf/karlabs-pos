import NumeralJS from "numeral";
import Vue from 'vue';
import currency from 'currency.js';

declare const ns;
declare const window;

const precision     =   ( new Array( parseInt( ns.currency.ns_currency_precision ) ) ).fill('').map( _ => 0 ).join('');

/**
 * Convert a number into a currency format.
 * @param value the value to convert
 * @param format amount format
 * @param locale locale
 * @returns string
 */
const nsCurrency    =   ( value, format = 'full', locale = 'en' ) => {
    let numeralFormat, currencySymbol;

    switch( ns.currency.ns_currency_prefered ) {
        case 'iso' :
            currencySymbol  =   ns.currency.ns_currency_iso;
        break;
        case 'symbol' :
            currencySymbol  =   ns.currency.ns_currency_symbol;
        break;
    }

    let newValue;

    if ( format === 'full' ) {
        const config            =   {
            decimal: ns.currency.ns_currency_decimal_separator,
            separator: ns.currency.ns_currency_thousand_separator,
            precision : parseInt( ns.currency.ns_currency_precision ),
            symbol: ''
        };
    
        newValue    =   currency( value, config ).format();
    } else {
        newValue    =   NumeralJS( value ).format( '0.0a' );
    }

    return `${ns.currency.ns_currency_position === 'before' ? currencySymbol : '' }${ newValue }${ns.currency.ns_currency_position === 'after' ? currencySymbol : '' }`;

}

/**
 * Format an amount using the configured separators and precision without
 * repeating the currency ISO code or symbol. Useful for dense POS lists.
 *
 * @param value amount to format
 * @param format amount format
 * @returns string
 */
const nsAmount = ( value, format = 'full' ) => {
    if ( format === 'full' ) {
        return currency( value, {
            decimal: ns.currency.ns_currency_decimal_separator,
            separator: ns.currency.ns_currency_thousand_separator,
            precision: parseInt( ns.currency.ns_currency_precision ),
            symbol: ''
        } ).format();
    }

    return NumeralJS( value ).format( '0.0a' );
}

const nsRawCurrency     =   ( value ) => {
    const numeralFormat = `0.000000000`;
    return parseFloat( NumeralJS( value ).format( numeralFormat ) );
}

/**
 * Will abbreviate an amount to return a short form.
 * @param value amount to abbreviate
 * @returns string
 */
const nsNumberAbbreviate    =   ( value ) => {
    return NumeralJS( value ).format( '0a' );
}

export { nsCurrency, nsAmount, nsRawCurrency, nsNumberAbbreviate };