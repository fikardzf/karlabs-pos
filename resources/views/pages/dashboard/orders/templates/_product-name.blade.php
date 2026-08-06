<span class="">{{ $product->name }} (x{{ $product->quantity }})</span>
@if ( ns()->option->get( 'ns_invoice_show_product_unit', 'yes' ) !== 'no' )
<br>
<span class="text-xs text-gray-600">{{ $product->unit->name }}</span>
@endif
@php
    $modifierLabels = collect( $product->modifiers ?? [] )
        ->groupBy( 'group_label' )
        ->map( fn ( $items, $group ) => $group . ': ' . $items->pluck( 'option_label' )->implode( ', ' ) )
        ->values();
@endphp
@if ( $modifierLabels->isNotEmpty() )
<br>
<span class="text-xs text-gray-600">{{ $modifierLabels->implode( ' • ' ) }}</span>
@endif
@if ( filled( $product->kitchen_note ) )
<br>
<span class="text-xs text-gray-600 italic">{{ __( 'Note' ) }}: {{ $product->kitchen_note }}</span>
@endif
