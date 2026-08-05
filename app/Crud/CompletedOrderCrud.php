<?php

namespace App\Crud;

use App\Models\Order;

class CompletedOrderCrud extends HoldOrderCrud
{
    const AUTOLOAD = true;

    const IDENTIFIER = 'ns.completed-orders';

    protected $namespace = 'ns.completed-orders';

    public function hook( $query ): void
    {
        $query->orderBy( 'updated_at', 'desc' );
        $query->where( 'process_status', Order::PROCESSING_COMPLETED );
    }
}
