@extends( 'layout.dashboard' )

@section( 'layout.dashboard.body' )
<div>
    @include( Hook::filter( 'ns-dashboard-header-file', '../common/dashboard-header' ) )
    <div id="dashboard-content" class="px-3 md:px-4 pb-4">
        <ns-kitchen-display
            board-url="{{ ns()->url( '/api/orders/kitchen/board' ) }}"
            status-url-template="{{ ns()->url( '/api/orders/{id}/kitchen/status' ) }}"
            ticket-url-template="{{ ns()->url( '/dashboard/orders/kitchen/ticket/{id}?autoprint=true&dash-visibility=disabled' ) }}"
            :poll-interval="8000"
            :auto-print-new-orders="{{ ns()->option->get( 'ns_pos_kitchen_auto_print_new_orders', 'no' ) === 'yes' ? 'true' : 'false' }}">
        </ns-kitchen-display>
    </div>
</div>
@endsection
