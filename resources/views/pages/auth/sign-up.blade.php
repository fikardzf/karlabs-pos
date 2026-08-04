<?php

use App\Classes\Output;
use App\Classes\Hook;
use App\Events\RenderSignUpFooterEvent;
?>

@extends( 'layout.base' )

@section( 'layout.base.body' )
    <div id="page-container" class="karlabs-auth-page h-full w-full overflow-y-auto py-6 md:py-10">
        <div class="container mx-auto p-4 md:p-0 flex-auto items-center justify-center flex">
            <div id="sign-in-box" class="karlabs-auth-shell w-full md:w-3/5 lg:w-2/5">
                <div class="flex justify-center items-center pb-6 md:pb-8">
                    @if ( ! ns()->option->get( 'ns_store_square_logo', false ) )
                    <div class="karlabs-logo-stage">
                        <img class="karlabs-auth-logo" src="{{ asset( 'images/karlabs/karlabs-logo-transparent.png' ) }}" alt="KAR Labs POS">
                    </div>
                    @else
                    <div class="karlabs-logo-stage"><img class="karlabs-auth-logo" src="{{ ns()->option->get( 'ns_store_square_logo' ) }}" alt="{{ ns()->option->get( 'ns_store_name', 'KAR Labs POS' ) }}"></div>
                    @endif
                </div>
                <ns-register></ns-register>
            </div>
        </div>
    </div>
@endsection


@section( 'layout.base.footer' )
    @parent
    {!! Output::dispatch( RenderSignUpFooterEvent::class ) !!}
    @vite([ 'resources/ts/auth.ts' ])
@endsection