<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Operational permissions required for the built-in Store Cashier role.
     * This migration is intentionally idempotent through Role::addPermissions().
     */
    private array $permissions = [
        'read.dashboard',
        'nexopos.create.orders',
        'nexopos.read.orders',
        'nexopos.update.orders',
        'nexopos.void.orders',
        'nexopos.refund.orders',
        'nexopos.make-payment.orders',
        'nexopos.create.orders-instaments',
        'nexopos.update.orders-instaments',
        'nexopos.read.orders-instaments',
        'nexopos.read.customers',
        'nexopos.create.customers',
        'nexopos.update.customers',
        'nexopos.customers.manage-account-history',
        'nexopos.read.products',
        'nexopos.read.products-units',
        'nexopos.read.categories',
    ];

    public function up(): void
    {
        $role = Role::namespace( Role::STORECASHIER );

        if ( ! $role instanceof Role ) {
            return;
        }

        $available = Permission::query()
            ->whereIn( 'namespace', $this->permissions )
            ->orWhere( 'namespace', 'like', 'nexopos.pos.%' )
            ->orWhere( 'namespace', 'like', 'nexopos.cart.%' )
            ->pluck( 'namespace' );

        $role->addPermissions( $available );
    }

    public function down(): void
    {
        // Intentionally left as a no-op. Some POS/cart permissions may have
        // existed on Store Cashier before this migration and must not be
        // removed during a rollback.
    }
};
