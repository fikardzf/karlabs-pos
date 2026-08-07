<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $permissionNamespace = 'nexopos.manage.kitchen';

    private string $kitchenRoleNamespace = 'karlabs.kitchen.staff';

    public function up(): void
    {
        if ( Schema::hasTable( 'nexopos_orders' ) ) {
            $columns = [
                'kitchen_received_at' => 'process_status',
                'kitchen_started_at' => 'kitchen_received_at',
                'kitchen_ready_at' => 'kitchen_started_at',
                'kitchen_served_at' => 'kitchen_ready_at',
                'kitchen_completed_at' => 'kitchen_served_at',
            ];

            foreach ( $columns as $column => $after ) {
                if ( ! Schema::hasColumn( 'nexopos_orders', $column ) ) {
                    Schema::table( 'nexopos_orders', function ( Blueprint $table ) use ( $column, $after ): void {
                        $table->dateTime( $column )->nullable()->after( $after );
                    } );
                }
            }

            DB::table( 'nexopos_orders' )
                ->whereNull( 'kitchen_received_at' )
                ->whereNotNull( 'created_at' )
                ->update( [ 'kitchen_received_at' => DB::raw( 'created_at' ) ] );
        }

        if ( Schema::hasTable( 'nexopos_permissions' ) ) {
            $permission = Permission::firstOrNew( [ 'namespace' => $this->permissionNamespace ] );
            $permission->name = __( 'Manage Kitchen Display' );
            $permission->description = __( 'Allow the user to view the kitchen board and update preparation statuses.' );
            $permission->save();

            foreach ( [ Role::ADMIN, Role::STOREADMIN, Role::STORECASHIER ] as $roleNamespace ) {
                $role = Role::namespace( $roleNamespace );

                if ( $role instanceof Role ) {
                    $role->addPermissions( $permission );
                }
            }

            if ( Schema::hasTable( 'nexopos_roles' ) ) {
                $kitchenRole = Role::firstOrNew( [ 'namespace' => $this->kitchenRoleNamespace ] );
                $kitchenRole->name = __( 'Kitchen Staff' );
                $kitchenRole->description = __( 'Dedicated role for barista and kitchen preparation workflow.' );
                $kitchenRole->locked = false;
                $kitchenRole->save();

                $availablePermissions = Permission::query()
                    ->whereIn( 'namespace', [
                        'read.dashboard',
                        'nexopos.read.orders',
                        'nexopos.update.orders',
                        $this->permissionNamespace,
                    ] )
                    ->pluck( 'namespace' );

                $kitchenRole->addPermissions( $availablePermissions );
            }
        }
    }

    public function down(): void
    {
        if ( Schema::hasTable( 'nexopos_orders' ) ) {
            foreach ( [
                'kitchen_completed_at',
                'kitchen_served_at',
                'kitchen_ready_at',
                'kitchen_started_at',
                'kitchen_received_at',
            ] as $column ) {
                if ( Schema::hasColumn( 'nexopos_orders', $column ) ) {
                    Schema::table( 'nexopos_orders', function ( Blueprint $table ) use ( $column ): void {
                        $table->dropColumn( $column );
                    } );
                }
            }
        }

        if ( Schema::hasTable( 'nexopos_permissions' ) ) {
            $permission = Permission::namespace( $this->permissionNamespace );

            if ( $permission instanceof Permission ) {
                $permission->removeFromRoles();
                $permission->delete();
            }
        }

        if ( Schema::hasTable( 'nexopos_roles' ) ) {
            $role = Role::namespace( $this->kitchenRoleNamespace );

            if ( $role instanceof Role ) {
                RolePermission::where( 'role_id', $role->id )->delete();
                $role->delete();
            }
        }
    }
};
