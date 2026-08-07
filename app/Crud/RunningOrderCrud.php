<?php

namespace App\Crud;

use App\Models\Order;

class RunningOrderCrud extends HoldOrderCrud
{
    const AUTOLOAD = true;

    const IDENTIFIER = 'ns.running-orders';

    protected $namespace = 'ns.running-orders';

    public function hook( $query ): void
    {
        $query->orderBy( 'created_at', 'desc' );
        $query->whereIn( 'process_status', [
            Order::PROCESSING_PENDING,
            Order::PROCESSING_ONGOING,
            Order::PROCESSING_READY,
            Order::PROCESSING_SERVED,
        ] );
        $query->whereNotIn( 'payment_status', [
            Order::PAYMENT_HOLD,
            Order::PAYMENT_VOID,
            Order::PAYMENT_REFUNDED,
        ] );
    }
}
