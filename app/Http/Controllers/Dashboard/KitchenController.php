<?php

namespace App\Http\Controllers\Dashboard;

use App\Exceptions\NotAllowedException;
use App\Http\Controllers\DashboardController;
use App\Models\Order;
use App\Services\OrdersService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class KitchenController extends DashboardController
{
    public function __construct( private OrdersService $ordersService )
    {
    }

    public function index()
    {
        return View::make( 'pages.dashboard.orders.kitchen', [
            'title' => __( 'Kitchen & Barista Display' ),
        ] );
    }

    public function board( Request $request ): array
    {
        $activeStatuses = [
            Order::PROCESSING_PENDING,
            Order::PROCESSING_ONGOING,
            Order::PROCESSING_READY,
            Order::PROCESSING_SERVED,
        ];

        $query = Order::query()
            ->with( [
                'products:id,order_id,name,quantity,modifiers,kitchen_note,unit_name',
                'customer:id,first_name,last_name,username',
                'user:id,username',
            ] )
            ->whereIn( 'process_status', $activeStatuses )
            ->whereNotIn( 'payment_status', [
                Order::PAYMENT_HOLD,
                Order::PAYMENT_VOID,
                Order::PAYMENT_REFUNDED,
            ] );

        $status = (string) $request->query( 'status', 'all' );

        if ( in_array( $status, $activeStatuses, true ) ) {
            $query->where( 'process_status', $status );
        }

        $type = (string) $request->query( 'type', 'all' );

        if ( in_array( $type, [ Order::TYPE_DINEIN, Order::TYPE_TAKEAWAY, Order::TYPE_DELIVERY ], true ) ) {
            $query->where( 'type', $type );
        }

        $search = trim( (string) $request->query( 'search', '' ) );

        if ( $search !== '' ) {
            $query->where( function ( $builder ) use ( $search ) {
                $builder
                    ->where( 'code', 'like', '%' . $search . '%' )
                    ->orWhere( 'title', 'like', '%' . $search . '%' )
                    ->orWhereHas( 'customer', function ( $customerQuery ) use ( $search ) {
                        $customerQuery
                            ->where( 'first_name', 'like', '%' . $search . '%' )
                            ->orWhere( 'last_name', 'like', '%' . $search . '%' )
                            ->orWhere( 'username', 'like', '%' . $search . '%' );
                    } );
            } );
        }

        $orders = $query
            ->orderByRaw( "CASE process_status WHEN 'pending' THEN 1 WHEN 'ongoing' THEN 2 WHEN 'ready' THEN 3 WHEN 'served' THEN 4 ELSE 5 END" )
            ->orderBy( 'created_at', 'asc' )
            ->limit( 120 )
            ->get();

        $counts = Order::query()
            ->whereIn( 'process_status', $activeStatuses )
            ->whereNotIn( 'payment_status', [
                Order::PAYMENT_HOLD,
                Order::PAYMENT_VOID,
                Order::PAYMENT_REFUNDED,
            ] )
            ->selectRaw( 'process_status, COUNT(*) as total' )
            ->groupBy( 'process_status' )
            ->pluck( 'total', 'process_status' );

        return [
            'status' => 'success',
            'data' => [
                'orders' => $orders->map( fn ( Order $order ): array => $this->serializeOrder( $order ) )->values(),
                'counts' => [
                    'all' => (int) $counts->sum(),
                    'pending' => (int) ( $counts[ Order::PROCESSING_PENDING ] ?? 0 ),
                    'ongoing' => (int) ( $counts[ Order::PROCESSING_ONGOING ] ?? 0 ),
                    'ready' => (int) ( $counts[ Order::PROCESSING_READY ] ?? 0 ),
                    'served' => (int) ( $counts[ Order::PROCESSING_SERVED ] ?? 0 ),
                ],
                'refreshed_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function updateStatus( Request $request, Order $order ): array
    {
        $status = (string) $request->input( 'process_status' );
        $transitions = [
            Order::PROCESSING_PENDING => [ Order::PROCESSING_ONGOING ],
            Order::PROCESSING_ONGOING => [ Order::PROCESSING_READY ],
            Order::PROCESSING_READY => [ Order::PROCESSING_SERVED ],
            Order::PROCESSING_SERVED => [ Order::PROCESSING_COMPLETED ],
        ];

        if ( ! in_array( $status, $transitions[ $order->process_status ] ?? [], true ) ) {
            throw new NotAllowedException( __( 'This kitchen status transition is not allowed.' ) );
        }

        if ( $status === Order::PROCESSING_COMPLETED && $order->payment_status !== Order::PAYMENT_PAID ) {
            throw new NotAllowedException( __( 'Only a fully paid order can be completed.' ) );
        }

        $response = $this->ordersService->changeProcessingStatus( $order, $status );
        $order->refresh()->load( [ 'products', 'customer', 'user' ] );
        $response['data'] = [ 'order' => $this->serializeOrder( $order ) ];

        return $response;
    }

    public function ticket( Order $order )
    {
        $order->load( [ 'products', 'customer', 'user' ] );

        return View::make( 'pages.dashboard.orders.templates.kitchen-ticket', [
            'order' => $order,
            'title' => sprintf( __( 'Kitchen Ticket — %s' ), $order->code ),
        ] );
    }

    private function serializeOrder( Order $order ): array
    {
        $receivedAt = $this->toCarbon( $order->kitchen_received_at ?: $order->created_at );
        $stageStartedAt = match ( $order->process_status ) {
            Order::PROCESSING_ONGOING => $this->toCarbon( $order->kitchen_started_at ?: $receivedAt ),
            Order::PROCESSING_READY => $this->toCarbon( $order->kitchen_ready_at ?: $receivedAt ),
            Order::PROCESSING_SERVED => $this->toCarbon( $order->kitchen_served_at ?: $receivedAt ),
            default => $receivedAt,
        };

        $customerName = collect( [ $order->customer?->first_name, $order->customer?->last_name ] )
            ->filter()
            ->implode( ' ' );

        return [
            'id' => (int) $order->id,
            'code' => $order->code,
            'title' => $order->title,
            'type' => $order->type,
            'type_label' => $this->ordersService->getTypeLabels()[ $order->type ] ?? ucfirst( (string) $order->type ),
            'payment_status' => $order->payment_status,
            'process_status' => $order->process_status,
            'customer_name' => $customerName ?: ( $order->customer?->username ?: __( 'Walk-in customer' ) ),
            'cashier_name' => $order->user?->username ?: __( 'Unknown cashier' ),
            'created_at' => optional( $this->toCarbon( $order->created_at ) )->toIso8601String(),
            'received_at' => optional( $receivedAt )->toIso8601String(),
            'stage_started_at' => optional( $stageStartedAt )->toIso8601String(),
            'elapsed_seconds' => $receivedAt ? $receivedAt->diffInSeconds( now() ) : 0,
            'stage_elapsed_seconds' => $stageStartedAt ? $stageStartedAt->diffInSeconds( now() ) : 0,
            'can_complete' => $order->payment_status === Order::PAYMENT_PAID,
            'products' => $order->products->map( function ( $product ): array {
                return [
                    'id' => (int) $product->id,
                    'name' => $product->name,
                    'quantity' => (float) $product->quantity,
                    'unit_name' => $product->unit_name,
                    'kitchen_note' => $product->kitchen_note,
                    'modifiers' => collect( $product->modifiers ?: [] )
                        ->filter( fn ( mixed $modifier ): bool => is_array( $modifier ) )
                        ->map( fn ( array $modifier ): array => [
                            'group_label' => $modifier['group_label'] ?? $modifier['group_identifier'] ?? '',
                            'option_label' => $modifier['option_label'] ?? $modifier['option_identifier'] ?? '',
                        ] )
                        ->values(),
                ];
            } )->values(),
        ];
    }

    private function toCarbon( mixed $value ): ?Carbon
    {
        if ( $value instanceof Carbon ) {
            return $value;
        }

        if ( blank( $value ) ) {
            return null;
        }

        return Carbon::parse( $value );
    }
}
