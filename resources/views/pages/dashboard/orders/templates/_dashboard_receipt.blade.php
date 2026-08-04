@extends( 'layout.dashboard' )
@section( 'layout.dashboard.body' )
    <div>
        @include( Hook::filter( 'ns-dashboard-header-file', '../common/dashboard-header' ) )
        <div id="dashboard-content" class="px-4">
            <div class="page-inner-header mb-4">
                <h3 class="text-3xl text-fontcolor font-bold">{!! sprintf( __( 'Receipt — %s' ), $order->code ) !!}</h3>
                <p class="text-fontcolor-soft">{{ __( 'Order receipt' ) }}</p>
            </div>
            <div class="my-2 w-full mx-auto karlabs-receipt-preview">
                <div class="karlabs-receipt-toolbar print:hidden">
                    <div>
                        <p class="font-semibold text-fontcolor">{{ __( 'Receipt actions' ) }}</p>
                        <p class="text-sm text-fontcolor-soft">{{ __( 'Review, print, or return to the POS for the next transaction.' ) }}</p>
                    </div>
                    <div class="karlabs-receipt-toolbar-actions">
                        <ns-link type="default" href="{{ ns()->url( 'dashboard/pos' ) }}">
                            <i class="las la-plus-circle"></i> {{ __( 'New Order' ) }}
                        </ns-link>
                        <ns-link type="info" href="{{ ns()->url( '/dashboard/orders/receipt/' . $order->id . '?dash-visibility=disabled' ) }}">
                            <i class="las la-expand"></i> {{ __( 'Receipt Only' ) }}
                        </ns-link>
                        <ns-button type="success" onclick="window.print()">
                            <i class="las la-print"></i> {{ __( 'Print Receipt' ) }}
                        </ns-button>
                    </div>
                </div>
                @include( Hook::filter( 'ns-web-receipt-template', 'pages.dashboard.orders.templates._receipt' ) )
            </div>
        </div>
    </div>
@endsection