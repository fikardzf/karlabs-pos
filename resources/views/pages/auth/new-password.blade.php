<?php
use App\Classes\Hook;
use App\Classes\Output;
use App\Events\RenderBeforeNewPasswordFormEvent;
use App\Events\RenderAfterNewPasswordFormEvent;
use App\Events\RenderNewPasswordFooterEvent;
?>

@extends( 'layout.base' )

@section( 'layout.base.body' )
    <div id="page-container" class="karlabs-auth-page h-full w-full flex items-center overflow-y-auto py-6 md:py-10">
        <div class="container mx-auto p-4 md:p-0 flex-auto items-center justify-center flex">
            <div id="sign-in-box" class="karlabs-auth-shell w-full md:w-3/5 lg:w-2/5">
                <div class="flex justify-center items-center pb-6 md:pb-8">
                    <div class="karlabs-logo-stage"><img class="karlabs-auth-logo" src="{{ asset( 'images/karlabs/karlabs-logo-transparent.png' ) }}" alt="KAR Labs POS"></div>
                </div>
                {!! Output::dispatch( RenderBeforeNewPasswordFormEvent::class ) !!}
                @include( '/common/auth/new-password-form' )
                {!! Output::dispatch( RenderAfterNewPasswordFormEvent::class ) !!}
            </div>
        </div>
    </div>
@endsection

@section( 'layout.base.footer' )
    @parent
    {!! Output::dispatch( RenderNewPasswordFooterEvent::class ) !!}
    @vite([ 'resources/ts/auth.ts' ])
@endsection