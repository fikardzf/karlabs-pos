<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $role = Role::namespace( Role::STORECASHIER );
        if ( ! $role ) return;

        $permissions = Permission::whereIn( 'namespace', [
            'nexopos.see.profile-widget',
            'nexopos.see.sale-card-widget',
            'nexopos.see.incomplete-sale-card-widget',
            'nexopos.see.orders-summary-widget',
        ] )->get()->map( fn( $permission ) => $permission->namespace );

        $role->addPermissions( $permissions );
    }

    public function down(): void {}
};
