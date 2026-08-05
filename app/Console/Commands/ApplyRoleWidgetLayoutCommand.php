<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\UserWidget;
use App\Services\WidgetService;
use Illuminate\Console\Command;

class ApplyRoleWidgetLayoutCommand extends Command
{
    protected $signature = 'karlabs:apply-widget-layout
        {role=nexopos.store.cashier : Role namespace}
        {--force : Replace the existing widget layout for every user in the role}';

    protected $description = 'Apply the configured KAR Labs POS dashboard widget template to users in a role.';

    public function handle( WidgetService $widgetService ): int
    {
        $role = Role::namespace( $this->argument( 'role' ) );

        if ( ! $role ) {
            $this->error( sprintf( 'Role "%s" was not found.', $this->argument( 'role' ) ) );
            return self::FAILURE;
        }

        $force = (bool) $this->option( 'force' );
        $updated = 0;
        $skipped = 0;

        $role->users()->each( function ( $user ) use ( $widgetService, $force, &$updated, &$skipped ) {
            $hasLayout = UserWidget::where( 'user_id', $user->id )->exists();

            if ( $hasLayout && ! $force ) {
                $skipped++;
                return;
            }

            if ( $force ) {
                UserWidget::where( 'user_id', $user->id )->delete();
            }

            $widgetService->addDefaultWidgetsToAreas( $user );
            $updated++;
        } );

        $this->info( sprintf( 'Widget layout applied to %d user(s); %d existing layout(s) skipped.', $updated, $skipped ) );

        return self::SUCCESS;
    }
}
