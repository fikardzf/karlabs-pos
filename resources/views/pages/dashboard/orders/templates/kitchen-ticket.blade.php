@php
    $paperWidth = in_array( (string) ns()->option->get( 'ns_pos_kitchen_paper_width', '80' ), [ '58', '80' ], true )
        ? (string) ns()->option->get( 'ns_pos_kitchen_paper_width', '80' )
        : '80';
    $density = in_array( (string) ns()->option->get( 'ns_pos_kitchen_ticket_density', 'standard' ), [ 'compact', 'standard', 'large' ], true )
        ? (string) ns()->option->get( 'ns_pos_kitchen_ticket_density', 'standard' )
        : 'standard';
    $copies = min( 3, max( 1, (int) ns()->option->get( 'ns_pos_kitchen_ticket_copies', 1 ) ) );
    $showStoreName = ns()->option->get( 'ns_pos_kitchen_show_store_name', 'yes' ) === 'yes';
    $storeName = ns()->option->get( 'ns_store_name', 'KAR Labs POS' );
    $kitchenTicketCreatedAt = $order->created_at instanceof \Carbon\CarbonInterface
        ? $order->created_at->format('d/m/Y H:i')
        : \Carbon\Carbon::parse( $order->created_at )->format('d/m/Y H:i');
    $customerName = trim( collect([ $order->customer?->first_name, $order->customer?->last_name ])->filter()->implode(' ') )
        ?: ( $order->customer?->username ?? __( 'Walk-in customer' ) );
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; font-family: Arial, Helvetica, sans-serif; }
        body { width: 100%; }
        .ticket {
            width: {{ $paperWidth }}mm;
            max-width: {{ $paperWidth }}mm;
            margin: 0 auto;
            padding: {{ $paperWidth === '58' ? '2.2mm' : '3mm' }};
            background: #fff;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .ticket.copy-separator {
            page-break-after: always;
            break-after: page;
        }
        .store-name { text-align: center; font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; margin-bottom: 1.5mm; }
        .ticket-kicker { text-align: center; font-size: 10px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .order-code { text-align: center; font-size: 22px; line-height: 1.05; font-weight: 900; margin: 1.5mm 0 1mm; }
        .order-context { text-align: center; font-size: 16px; line-height: 1.1; font-weight: 900; text-transform: uppercase; padding-bottom: 2.5mm; border-bottom: 2px dashed #000; }
        .copy-label { margin-top: 1.5mm; text-align: center; font-size: 9px; font-weight: 700; }
        .meta { display: grid; grid-template-columns: 1fr auto; gap: 1.2mm 2.5mm; margin: 2.5mm 0; font-size: 11px; line-height: 1.2; }
        .meta strong { text-align: right; max-width: {{ $paperWidth === '58' ? '31mm' : '47mm' }}; overflow-wrap: anywhere; }
        .items { border-top: 1.5px solid #000; }
        .item { padding: 2.4mm 0; border-bottom: 1px dashed #666; }
        .item-title { display: grid; grid-template-columns: auto 1fr; gap: 2.5mm; align-items: start; font-size: 14px; line-height: 1.15; font-weight: 900; }
        .qty { min-width: 8mm; font-size: 18px; line-height: 1; font-weight: 900; }
        .modifiers { margin: 1.4mm 0 0 10.5mm; font-size: 11px; line-height: 1.35; font-weight: 700; }
        .modifiers div + div { margin-top: .6mm; }
        .note { margin: 1.6mm 0 0 10.5mm; padding: 1.4mm 1.6mm; border: 1.5px solid #000; font-size: 10.5px; line-height: 1.2; font-weight: 800; text-transform: uppercase; overflow-wrap: anywhere; }
        .work-order-footer { margin-top: 3mm; padding-top: 2mm; border-top: 2px dashed #000; text-align: center; font-size: 9px; font-weight: 700; }
        .density-compact .order-code { font-size: 19px; }
        .density-compact .order-context { font-size: 14px; }
        .density-compact .meta { font-size: 10px; }
        .density-compact .item { padding: 1.8mm 0; }
        .density-compact .item-title { font-size: 12.5px; }
        .density-compact .qty { font-size: 16px; }
        .density-compact .modifiers { font-size: 10px; }
        .density-compact .note { font-size: 9.5px; padding: 1.2mm 1.4mm; }
        .density-large .order-code { font-size: 25px; }
        .density-large .order-context { font-size: 18px; }
        .density-large .meta { font-size: 12px; }
        .density-large .item-title { font-size: 16px; }
        .density-large .qty { font-size: 20px; }
        .density-large .modifiers { font-size: 12px; }
        .density-large .note { font-size: 11.5px; }
        @media screen {
            body { background: #f3f4f6; padding: 12px 0; }
            .ticket { box-shadow: 0 8px 30px rgba(0,0,0,.12); }
            .ticket + .ticket { margin-top: 16px; }
        }
        @media print {
            @page { size: {{ $paperWidth }}mm auto; margin: 0; }
            html, body {
                width: 100% !important;
                max-width: none !important;
                min-width: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }
            body { display: block !important; }
            .ticket {
                box-sizing: border-box !important;
                width: {{ $paperWidth }}mm !important;
                max-width: {{ $paperWidth }}mm !important;
                box-shadow: none !important;
                margin-left: auto !important;
                margin-right: auto !important;
            }
        }
    </style>
</head>
<body>
@for( $copy = 1; $copy <= $copies; $copy++ )
<div class="ticket density-{{ $density }} {{ $copy < $copies ? 'copy-separator' : '' }}">
    @if( $showStoreName )
        <div class="store-name">{{ $storeName }}</div>
    @endif
    <div class="ticket-kicker">{{ __( 'Kitchen / Barista Work Order' ) }}</div>
    <div class="order-code">{{ $order->code }}</div>
    <div class="order-context">
        {{ strtoupper( $order->type ) }}
        @if( filled( $order->title ) )
            — {{ $order->title }}
        @endif
    </div>

    @if( $copies > 1 )
        <div class="copy-label">{{ __( 'Copy' ) }} {{ $copy }} / {{ $copies }}</div>
    @endif

    <div class="meta">
        <span>{{ __( 'Received' ) }}</span><strong>{{ $kitchenTicketCreatedAt }}</strong>
        <span>{{ __( 'Cashier' ) }}</span><strong>{{ $order->user?->username ?? '—' }}</strong>
        <span>{{ __( 'Customer' ) }}</span><strong>{{ $customerName }}</strong>
        <span>{{ __( 'Items' ) }}</span><strong>{{ $order->products->count() }}</strong>
    </div>

    <div class="items">
        @foreach( $order->products as $product )
            <div class="item">
                <div class="item-title">
                    <span class="qty">{{ rtrim( rtrim( number_format( $product->quantity, 2, '.', '' ), '0' ), '.' ) }}×</span>
                    <span>{{ $product->name }}</span>
                </div>
                @php
                    $modifierLabels = collect( $product->modifiers ?? [] )
                        ->groupBy( fn( $modifier ) => $modifier['group_label'] ?? $modifier['group_identifier'] ?? '' )
                        ->map( fn( $items, $group ) => $group . ': ' . $items->map( fn( $item ) => $item['option_label'] ?? $item['option_identifier'] ?? '' )->filter()->implode(', ') )
                        ->filter();
                @endphp
                @if( $modifierLabels->isNotEmpty() )
                    <div class="modifiers">
                        @foreach( $modifierLabels as $modifierLabel )
                            <div>• {{ $modifierLabel }}</div>
                        @endforeach
                    </div>
                @endif
                @if( filled( $product->kitchen_note ) )
                    <div class="note">{{ __( 'NOTE' ) }}: {{ $product->kitchen_note }}</div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="work-order-footer">{{ __( 'NO PRICE • PREPARATION WORK ORDER • KAR Labs POS' ) }}</div>
</div>
@endfor
@if( request()->boolean('autoprint') )
<script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
