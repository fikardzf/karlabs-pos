<?php

/**
 * NexoPOS Controller
 *
 * @since  1.0
 **/

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DashboardDay;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use App\Services\DateService;
use App\Services\ModulesService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DateService $dateService
    ) {
        // ...
    }

    public function home()
    {
        return View::make( 'pages.dashboard.home', [
            'title' => __( 'Dashboard' ),
        ] );
    }

    public function getCards( Request $request )
    {
        [ $rangeStarts, $rangeEnds, $selectedDate ] = $this->resolveDashboardDateRange( $request );
        $report = $this->buildDashboardDayPayload( $rangeStarts, $rangeEnds );

        return array_merge( $report, [
            '_selected_date' => $selectedDate,
            '_is_today' => $selectedDate === $this->dateService->copy()->format( 'Y-m-d' ),
            '_sales_source' => 'orders',
        ] );
    }

    public function getBestCustomers( Request $request )
    {
        [ $rangeStarts, $rangeEnds ] = $this->resolveDashboardDateRange( $request );

        $paidOrders = $this->getOrdersForRange( $rangeStarts, $rangeEnds )
            ->where( 'payment_status', Order::PAYMENT_PAID )
            ->filter( fn( $order ) => (int) ( $order->customer_id ?? 0 ) > 0 );

        $ranking = $paidOrders
            ->groupBy( fn( $order ) => (int) $order->customer_id )
            ->map( function ( $orders, $customerId ) {
                return [
                    'customer_id' => (int) $customerId,
                    'period_sales' => $this->sumOrderTotals( $orders ),
                    'period_orders' => $orders->count(),
                ];
            } )
            ->sortByDesc( 'period_sales' )
            ->take( 5 )
            ->values();

        if ( $ranking->isEmpty() ) {
            return [];
        }

        $customers = Customer::query()
            ->whereIn( 'id', $ranking->pluck( 'customer_id' ) )
            ->get( [ 'id', 'first_name', 'last_name', 'username' ] )
            ->keyBy( 'id' );

        return $ranking
            ->map( function ( $entry ) use ( $customers ) {
                $customer = $customers->get( $entry[ 'customer_id' ] );

                return [
                    'id' => $entry[ 'customer_id' ],
                    'first_name' => $customer?->first_name,
                    'last_name' => $customer?->last_name,
                    'username' => $customer?->username,
                    'period_sales' => $entry[ 'period_sales' ],
                    'period_orders' => $entry[ 'period_orders' ],
                ];
            } )
            ->filter( fn( $entry ) => ! empty( $entry[ 'first_name' ] ) || ! empty( $entry[ 'last_name' ] ) || ! empty( $entry[ 'username' ] ) )
            ->values();
    }

    public function dispatchTelemetry()
    {
        $version = config('nexopos.version');
        $modules = app()->make( ModulesService::class )->get();

        $modulesData = [];
        foreach ($modules as $module) {
            if ($module['enabled'] ?? false) {
                $modulesData[] = [
                    'namespace' => $module['namespace'],
                    'version'   => $module['version'],
                ];
            }
        }

        $payload = [
            'version' => $version,
            'modules' => $modulesData,
            'host'    => request()->getHost(),
        ];

        try {
            Http::post('https://my.nexopos.com/api/nexoplatform/telemetry', $payload);
            ns()->option->set('ns_telemetry_last_sent', now()->toDateTimeString());
        } catch (\Exception $e) {
            Log::error('Telemetry failed: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Telemetry failed.'], 500);
        }

        return response()->json(['status' => 'success']);
    }

    public function getRecentsOrders( Request $request )
    {
        [ $rangeStarts, $rangeEnds ] = $this->resolveDashboardDateRange( $request );

        return Order::whereBetween( 'created_at', [ $rangeStarts->toDateTimeString(), $rangeEnds->toDateTimeString() ] )
            ->orderBy( 'created_at', 'desc' )
            ->with( 'user' )
            ->limit( 10 )
            ->get();
    }

    public function getBestCashiers( Request $request )
    {
        [ $rangeStarts, $rangeEnds ] = $this->resolveDashboardDateRange( $request );

        $paidOrders = $this->getOrdersForRange( $rangeStarts, $rangeEnds )
            ->where( 'payment_status', Order::PAYMENT_PAID )
            ->filter( fn( $order ) => (int) ( $order->author_id ?? 0 ) > 0 );

        $ranking = $paidOrders
            ->groupBy( fn( $order ) => (int) $order->author_id )
            ->map( function ( $orders, $authorId ) {
                return [
                    'author_id' => (int) $authorId,
                    'period_sales' => $this->sumOrderTotals( $orders ),
                    'period_orders' => $orders->count(),
                ];
            } )
            ->sortByDesc( 'period_sales' )
            ->take( 10 )
            ->values();

        if ( $ranking->isEmpty() ) {
            return [];
        }

        $users = User::query()
            ->whereIn( 'id', $ranking->pluck( 'author_id' ) )
            ->get( [ 'id', 'username', 'first_name', 'last_name' ] )
            ->keyBy( 'id' );

        return $ranking
            ->map( function ( $entry ) use ( $users ) {
                $user = $users->get( $entry[ 'author_id' ] );

                return [
                    'id' => $entry[ 'author_id' ],
                    'username' => $user?->username,
                    'first_name' => $user?->first_name,
                    'last_name' => $user?->last_name,
                    'period_sales' => $entry[ 'period_sales' ],
                    'period_orders' => $entry[ 'period_orders' ],
                ];
            } )
            ->filter( fn( $entry ) => ! empty( $entry[ 'username' ] ) || ! empty( $entry[ 'first_name' ] ) || ! empty( $entry[ 'last_name' ] ) )
            ->values();
    }

    public function getWeekReports()
    {
        $weekMap = [
            0 => [ 'label' => __( 'Sunday' ), 'value' => 'SU' ],
            1 => [ 'label' => __( 'Monday' ), 'value' => 'MO' ],
            2 => [ 'label' => __( 'Tuesday' ), 'value' => 'TU' ],
            3 => [ 'label' => __( 'Wednesday' ), 'value' => 'WE' ],
            4 => [ 'label' => __( 'Thursday' ), 'value' => 'TH' ],
            5 => [ 'label' => __( 'Friday' ), 'value' => 'FR' ],
            6 => [ 'label' => __( 'Saturday' ), 'value' => 'SA' ],
        ];

        $currentWeekStarts = $this->dateService->copy()->startOfWeek();
        $currentWeekEnds = $this->dateService->copy()->endOfWeek();
        $lastWeekStarts = $currentWeekStarts->copy()->subWeek();
        $lastWeekEnds = $lastWeekStarts->copy()->endOfWeek();

        foreach ( range( 0, 6 ) as $offset ) {
            $currentDay = $currentWeekStarts->copy()->addDays( $offset );
            $previousDay = $lastWeekStarts->copy()->addDays( $offset );

            $weekMap[ $currentDay->dayOfWeek ][ 'current' ][ 'entries' ] = [
                $this->buildDashboardDayPayload( $currentDay->copy()->startOfDay(), $currentDay->copy()->endOfDay() ),
            ];

            $weekMap[ $previousDay->dayOfWeek ][ 'previous' ][ 'entries' ] = [
                $this->buildDashboardDayPayload( $previousDay->copy()->startOfDay(), $previousDay->copy()->endOfDay() ),
            ];
        }

        return [
            'range_starts' => $lastWeekStarts->toDateTimeString(),
            'range_ends' => $currentWeekEnds->toDateTimeString(),
            'result' => array_values( $weekMap ),
            '_sales_source' => 'orders',
        ];
    }

    /**
     * Build dashboard figures from the actual order rows for the selected range.
     * This intentionally avoids SQL aggregate aliases for monetary totals so the
     * same Order model casts used by Orders List / receipt flows are applied.
     */
    private function buildDashboardDayPayload( Carbon $rangeStarts, Carbon $rangeEnds ): array
    {
        $storedReport = DashboardDay::from( $rangeStarts->toDateTimeString() )
            ->to( $rangeEnds->toDateTimeString() )
            ->first();

        $payload = array_merge( [
            'range_starts' => $rangeStarts->toDateTimeString(),
            'range_ends' => $rangeEnds->toDateTimeString(),
            'day_unpaid_orders' => 0,
            'day_unpaid_orders_count' => 0,
            'day_paid_orders' => 0,
            'day_paid_orders_count' => 0,
            'day_income' => 0,
            'day_expenses' => 0,
            'day_discounts' => 0,
            'day_taxes' => 0,
            'total_unpaid_orders' => 0,
            'total_income' => 0,
            'total_expenses' => 0,
        ], $storedReport?->toArray() ?: [] );

        $orders = $this->getOrdersForRange( $rangeStarts, $rangeEnds );
        $paidOrders = $orders->where( 'payment_status', Order::PAYMENT_PAID );
        $unpaidOrders = $orders->where( 'payment_status', Order::PAYMENT_UNPAID );
        $paidSales = $this->sumOrderTotals( $paidOrders );

        $payload[ 'day_paid_orders' ] = $paidSales;
        $payload[ 'day_paid_orders_count' ] = $paidOrders->count();
        $payload[ 'day_unpaid_orders' ] = $this->sumOrderTotals( $unpaidOrders );
        $payload[ 'day_unpaid_orders_count' ] = $unpaidOrders->count();
        $payload[ 'day_discounts' ] = (float) $paidOrders->sum( fn( $order ) => (float) ( $order->discount ?? 0 ) );
        $payload[ 'day_taxes' ] = (float) $paidOrders->sum( fn( $order ) => (float) ( $order->tax_value ?? 0 ) );
        $payload[ '_average_paid_order_value' ] = $paidOrders->count() > 0
            ? $paidSales / $paidOrders->count()
            : 0;

        return $payload;
    }

    private function getOrdersForRange( Carbon $rangeStarts, Carbon $rangeEnds )
    {
        return Order::query()
            ->whereBetween( 'created_at', [ $rangeStarts->toDateTimeString(), $rangeEnds->toDateTimeString() ] )
            ->get( [
                'id',
                'customer_id',
                'author_id',
                'payment_status',
                'total',
                'discount',
                'tax_value',
                'created_at',
            ] );
    }

    private function sumOrderTotals( $orders ): float
    {
        return (float) $orders->sum( fn( $order ) => (float) ( $order->total ?? 0 ) );
    }

    private function resolveDashboardDateRange( Request $request ): array
    {
        $selectedDate = $request->query( 'date' );
        $reference = $this->dateService->copy();

        if ( is_string( $selectedDate ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $selectedDate ) ) {
            [ $year, $month, $day ] = array_map( 'intval', explode( '-', $selectedDate ) );
            $candidate = $reference->copy()->setDate( $year, $month, $day );

            if ( $candidate->format( 'Y-m-d' ) === $selectedDate ) {
                $reference = $candidate;
            }
        }

        return [
            $reference->copy()->startOfDay(),
            $reference->copy()->endOfDay(),
            $reference->format( 'Y-m-d' ),
        ];
    }

    public function createSymbolicLinks( Request $request )
    {
        // we might delete the notification that is provided on the query parameters
        if ( $request->has( 'notification_id' ) ) {
            $notification = Notification::find( $request->get( 'notification_id' ) );
            if ( $notification ) {
                $notification->delete();
            }
        }

        ns()->createSymbolicLinks();

        return [
            'message' => __( 'Symbolic links have been created successfully.' ),
            'status' => 'success',
        ];
    }
}
