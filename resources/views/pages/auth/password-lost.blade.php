<?php
use App\Classes\Hook;
use App\Classes\Output;
use App\Events\RenderBeforePasswordRecoveryFormEvent;
use App\Events\RenderAfterPasswordRecoveryFormEvent;
use App\Events\RenderPasswordLostFooterEvent;
?>

@extends( 'layout.base' )

@section( 'layout.base.body' )
    <div id="page-container" class="karlabs-auth-page h-full w-full flex items-center overflow-y-auto py-6 md:py-10">
        <div class="container mx-auto p-4 md:p-0 flex-auto items-center justify-center flex">
            <div id="sign-in-box" class="karlabs-auth-shell w-full md:w-3/5 lg:w-2/5">
                <div class="flex justify-center items-center pb-6 md:pb-8">
                    <div class="karlabs-logo-stage"><img class="karlabs-auth-logo" src="{{ asset( 'images/karlabs/karlabs-logo-transparent.png' ) }}" alt="KAR Labs POS"></div>
                </div>
                {!! Output::dispatch( RenderBeforePasswordRecoveryFormEvent::class ); !!}
                @include( '/common/auth/password-recovery-form' )
                {!! Output::dispatch( RenderAfterPasswordRecoveryFormEvent::class ); !!}
            </div>
        </div>
    </div>
@endsection

@section( 'layout.base.footer' )
    @parent
    {!! Output::dispatch( RenderPasswordLostFooterEvent::class ); !!}
    @vite([ 'resources/ts/auth.ts' ])
@endsection