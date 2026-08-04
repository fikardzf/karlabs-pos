@extends( 'layout.base' )

@section( 'layout.base.body' )
    <div id="page-container" class="karlabs-auth-page min-h-full w-full flex py-6 md:py-10">
        <div class="container flex-auto flex-col items-center justify-center flex m-4 sm:mx-auto">
            <div class="flex justify-center items-center pb-6 md:pb-8">
                @if ( ! ns()->option->get( 'ns_store_square_logo', false ) )
                <div class="karlabs-logo-stage">
                    <img class="karlabs-auth-logo" src="{{ asset( 'images/karlabs/karlabs-logo-transparent.png' ) }}" alt="KAR Labs POS">
                </div>
                @else
                <div class="karlabs-logo-stage"><img class="karlabs-auth-logo" src="{{ ns()->option->get( 'ns_store_square_logo' ) }}" alt="{{ ns()->option->get( 'ns_store_name', 'KAR Labs POS' ) }}"></div>
                @endif
            </div>
            <div class="karlabs-welcome-card ns-box rounded-lg w-full md:w-2/5 lg:w-2/5 overflow-hidden">
                <div id="section-header" class="ns-box-header p-4">
                    <p class="text-center b-8 text-sm">{{ __( "KAR Labs POS is installed and ready to use. Continue to the dashboard to manage sales, products, inventory, customers, users, and reports." ) }}</p>
                </div>
                <div class="ns-box-footer flex shadow border-t">
                    <div class="flex w-1/3"><a class="link text-sm w-full py-2 text-center" href="{{ ns()->route( 'ns.dashboard.home' ) }}">{{ __( 'Dashboard' ) }}</a></div>
                    <div class="flex w-1/3"><a class="link text-sm w-full py-2 text-center" href="{{ ns()->route( 'ns.login' ) }}">{{ __( 'Sign In' ) }}</a></div>
                    <div class="flex w-1/3"><a class="link text-sm w-full py-2 text-center" href="{{ ns()->route( 'ns.register' ) }}">{{ __( 'Sign Up' ) }}</a></div>
                </div>
            </div>
        </div>
    </div>
@endsection