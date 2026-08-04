<?php

use App\Classes\Hook;
use App\Classes\Output;
use App\Events\AfterDashboardTitleEvent;
use App\Events\BeforeDashboardTitleEvent;

?>
<?php echo Output::dispatch( BeforeDashboardTitleEvent::class ); ?>

<div class="page-inner-header karlabs-page-heading mb-5">
    <nav class="karlabs-breadcrumb flex items-center" aria-label="{{ __( 'Breadcrumb' ) }}">
        <a href="{{ ns()->url( '/dashboard' ) }}" class="inline-flex items-center">
            <i class="las la-home"></i>
            <span>{{ __( 'Dashboard' ) }}</span>
        </a>
        <i class="las la-angle-right" aria-hidden="true"></i>
        <span class="truncate" aria-current="page">{!! $title ?? __( 'Unnamed Page' ) !!}</span>
    </nav>
    <div class="karlabs-page-heading-copy">
        <h1 class="text-fontcolor font-bold">{!! $title ?? __( 'Unnamed Page' ) !!}</h1>
        <p class="text-fontcolor-soft">{{ $description ?? __( 'Manage this workspace from KAR Labs POS.' ) }}</p>
    </div>
</div>
@include( 'components.session-message' )

<?php echo Output::dispatch( AfterDashboardTitleEvent::class ); ?>
