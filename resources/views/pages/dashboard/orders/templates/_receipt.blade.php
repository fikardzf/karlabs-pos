<?php
use App\Models\Order;
use App\Classes\Hook;
use Illuminate\Support\Facades\View;

$prefered_price     =   $order->settings?->where( 'key', 'ns_pos_prefered_price' )->first()?->value;
$pos_vat            =   $order->settings?->where( 'key', 'ns_pos_vat' )->first()?->value;
$storeName          =   ns()->option->get( 'ns_store_name' );
$storeLogo          =   ns()->option->get( 'ns_invoice_receipt_logo' );
$cashierName        =   trim( collect([ $order->author?->first_name ?? null, $order->author?->last_name ?? null ])->filter()->implode(' ') ) ?: ( $order->author?->username ?? '—' );
$customerName       =   trim( collect([ $order->customer?->first_name ?? null, $order->customer?->last_name ?? null ])->filter()->implode(' ') ) ?: ( $order->customer?->name ?? $order->customer?->username ?? __( 'Walk-in customer' ) );
$receiptDate        =   $order->created_at instanceof \Carbon\CarbonInterface ? $order->created_at->format('d/m/Y H:i') : $order->created_at;
$receiptPaperWidth  =   in_array( (string) ns()->option->get( 'ns_pos_receipt_paper_width', '80' ), [ '58', '80' ], true )
    ? (string) ns()->option->get( 'ns_pos_receipt_paper_width', '80' )
    : '80';
$receiptDensity     =   in_array( (string) ns()->option->get( 'ns_pos_receipt_density', 'standard' ), [ 'compact', 'standard', 'comfortable' ], true )
    ? (string) ns()->option->get( 'ns_pos_receipt_density', 'standard' )
    : 'standard';
$showReceiptLogo    =   ns()->option->get( 'ns_pos_receipt_show_logo', 'yes' ) === 'yes';
?>
<style>
    @media print {
        @page { size: {{ $receiptPaperWidth }}mm auto; margin: 0; }
    }
</style>
<div class="w-full h-full karlabs-receipt-document">
    <div
        class="shadow-lg bg-white p-3 mx-auto karlabs-receipt-paper karlabs-paper-{{ $receiptPaperWidth }}"
        style="--karlabs-receipt-width: {{ $receiptPaperWidth }}mm;">
        <div class="karlabs-thermal-receipt density-{{ $receiptDensity }}">
            <div class="karlabs-thermal-header">
                @if ( $showReceiptLogo && filled( $storeLogo ) )
                    <img class="karlabs-thermal-logo" src="{{ $storeLogo }}" alt="{{ $storeName }}">
                @endif
                <h3 class="karlabs-thermal-title">{{ $storeName }}</h3>
            </div>

            <div class="karlabs-thermal-meta">
                <div class="karlabs-thermal-meta-row"><span>{{ __( 'Order' ) }}</span><strong>{{ $order->code }}</strong></div>
                <div class="karlabs-thermal-meta-row"><span>{{ __( 'Date' ) }}</span><strong>{{ $receiptDate }}</strong></div>
                <div class="karlabs-thermal-meta-row"><span>{{ __( 'Order Type' ) }}</span><strong>{{ config( 'nexopos.orders.types-labels' )[ $order->type ] ?? ucfirst( $order->type ) }}</strong></div>
                @if ( filled( $order->title ) )
                    <div class="karlabs-thermal-meta-row"><span>{{ $order->type === 'dinein' ? __( 'Table' ) : __( 'Reference' ) }}</span><strong>{{ $order->title }}</strong></div>
                @endif
                <div class="karlabs-thermal-meta-row"><span>{{ __( 'Cashier' ) }}</span><strong>{{ $cashierName }}</strong></div>
                <div class="karlabs-thermal-meta-row"><span>{{ __( 'Customer' ) }}</span><strong>{{ $customerName }}</strong></div>
            </div>

            <div class="karlabs-thermal-items">
                <table>
                    <thead>
                        <tr>
                            <td>{{ __( 'Item' ) }}</td>
                            <td class="text-right">{{ __( 'Total' ) }}</td>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach( Hook::filter( 'ns-receipt-products', $order->combinedProducts ) as $product )
                        <tr>
                            <td>
                                <span class="karlabs-thermal-item-name">{{ $product->name }} (x{{ $product->quantity }})</span>
                                @if ( ns()->option->get( 'ns_invoice_show_product_unit', 'yes' ) !== 'no' )
                                    <span class="karlabs-thermal-item-unit">{{ $product->unit->name }}</span>
                                @endif
                                @php
                                    $modifierLabels = collect( $product->modifiers ?? [] )
                                        ->groupBy( 'group_label' )
                                        ->map( fn ( $items, $group ) => $group . ': ' . $items->pluck( 'option_label' )->implode( ', ' ) )
                                        ->values();
                                @endphp
                                @if ( $modifierLabels->isNotEmpty() )
                                    <span class="karlabs-thermal-item-modifiers">{{ $modifierLabels->implode( ' • ' ) }}</span>
                                @endif
                                @if ( filled( $product->kitchen_note ) )
                                    <span class="karlabs-thermal-item-note">{{ __( 'Note' ) }}: {{ $product->kitchen_note }}</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">{{ ns()->currency->define( $product->total_price ) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="karlabs-thermal-section">
                @if( $pos_vat === 'products_vat' )
                    @if( $prefered_price === 'net_prices' )
                        <div class="karlabs-thermal-summary-row"><span>{{ __( 'Product Taxes' ) }}</span><strong>{{ ns()->currency->define( $order->products_tax_value ) }}</strong></div>
                    @else
                        <div class="karlabs-thermal-summary-row"><span>{{ __( 'Product Taxes (Included)' ) }}</span><strong>{{ ns()->currency->define( $order->products_tax_value ) }}</strong></div>
                    @endif
                @endif

                @if ( ns()->option->get( 'ns_invoice_show_subtotal', 'yes' ) === 'yes' )
                    <div class="karlabs-thermal-summary-row"><span>{{ __( 'Sub Total' ) }}</span><strong>{{ ns()->currency->define( $order->subtotal ) }}</strong></div>
                @endif

                @if ( $order->discount > 0 )
                    <div class="karlabs-thermal-summary-row">
                        <span>
                            {{ __( 'Discount' ) }}
                            @if ( $order->discount_type === 'percentage' )
                                ({{ $order->discount_percentage }}%)
                            @endif
                        </span>
                        <strong>{{ ns()->currency->define( $order->discount ) }}</strong>
                    </div>
                @endif

                @if ( $order->total_coupons > 0 )
                    <div class="karlabs-thermal-summary-row"><span>{{ __( 'Coupons' ) }}</span><strong>{{ ns()->currency->define( $order->total_coupons ) }}</strong></div>
                @endif

                @if ( ns()->option->get( 'ns_invoice_display_tax_breakdown' ) === 'yes' )
                    @foreach( $order->taxes as $tax )
                        <div class="karlabs-thermal-summary-row"><span>{{ $tax->tax_name }} — {{ $order->tax_type === 'inclusive' ? __( 'Inclusive' ) : __( 'Exclusive' ) }}</span><strong>{{ ns()->currency->define( $tax->tax_value ) }}</strong></div>
                    @endforeach
                    @if ( $order->products_tax_value > 0 )
                        <div class="karlabs-thermal-summary-row"><span>{{ $order->tax_type === 'inclusive' ? __( 'Inclusive Product Taxes' ) : __( 'Exclusive Product Taxes' ) }}</span><strong>{{ ns()->currency->define( $order->products_tax_value ) }}</strong></div>
                    @endif
                @else
                    @if ( $order->tax_value > 0 )
                        <div class="karlabs-thermal-summary-row"><span>{{ $order->tax_group?->name ?? __( 'Unassigned Tax Group' ) }}{{ $order->tax_type === 'inclusive' ? ' (' . __( 'Inclusive' ) . ')' : '' }}</span><strong>{{ ns()->currency->define( $order->tax_value ) }}</strong></div>
                    @endif
                @endif

                @if ( $order->shipping > 0 )
                    <div class="karlabs-thermal-summary-row"><span>{{ __( 'Shipping' ) }}</span><strong>{{ ns()->currency->define( $order->shipping ) }}</strong></div>
                @endif

                <div class="karlabs-thermal-summary-row karlabs-thermal-total"><span>{{ __( 'Total' ) }}</span><strong>{{ ns()->currency->define( $order->total ) }}</strong></div>
            </div>

            @if ( ns()->option->get( 'ns_invoice_show_payment_rows', 'yes' ) === 'yes' || in_array( $order->payment_status, [ 'refunded', 'partially_refunded', 'paid', 'partially_paid' ] ) || ns()->option->get( 'ns_invoice_show_change_due', 'yes' ) !== 'no' )
            <div class="karlabs-thermal-section karlabs-thermal-section-tight">
                @if ( ns()->option->get( 'ns_invoice_show_payment_rows', 'yes' ) === 'yes' )
                    @foreach( $order->payments as $payment )
                        <div class="karlabs-thermal-payment-row"><span>{{ $paymentTypes[ $payment[ 'identifier' ] ] ?? __( 'Unknown Payment' ) }}</span><strong>{{ ns()->currency->define( $payment[ 'value' ] ) }}</strong></div>
                    @endforeach
                @endif

                <div class="karlabs-thermal-payment-row"><span>{{ __( 'Paid' ) }}</span><strong>{{ ns()->currency->define( $order->tendered ) }}</strong></div>

                @if ( in_array( $order->payment_status, [ 'refunded', 'partially_refunded' ]) )
                    @foreach( $order->refund as $refund )
                        <div class="karlabs-thermal-payment-row"><span>{{ __( 'Refunded' ) }}</span><strong>{{ ns()->currency->define( - $refund->total ) }}</strong></div>
                    @endforeach
                @endif

                @if ( ns()->option->get( 'ns_invoice_show_change_due', 'yes' ) !== 'no' )
                    @switch( $order->payment_status )
                        @case( Order::PAYMENT_PAID )
                            <div class="karlabs-thermal-payment-row"><span>{{ __( 'Change' ) }}</span><strong>{{ ns()->currency->define( $order->change ) }}</strong></div>
                            @break
                        @case( Order::PAYMENT_PARTIALLY )
                            <div class="karlabs-thermal-payment-row"><span>{{ __( 'Due' ) }}</span><strong>{{ ns()->currency->define( abs( $order->change ) ) }}</strong></div>
                            @break
                    @endswitch
                @endif
            </div>
            @endif

            @if( $order->note_visibility === 'visible' && filled( $order->note ) )
                <div class="karlabs-thermal-note"><strong>{{ __( 'Note' ) }}:</strong> {{ $order->note }}</div>
            @endif

            @if ( filled( ns()->option->get( 'ns_invoice_receipt_footer' ) ) )
                <div class="karlabs-thermal-footer">{{ ns()->option->get( 'ns_invoice_receipt_footer' ) }}</div>
            @endif
        </div>
    </div>
</div>
@includeWhen( request()->query( 'autoprint' ) === 'true', '/pages/dashboard/orders/templates/_autoprint' )
