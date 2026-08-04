@extends( 'layout.base' )

@section( 'layout.base.body' )
<div id="nexopos-setup" class="karlabs-auth-page justify-center min-h-full w-full items-center overflow-y-auto py-8 md:py-10">
    <div class="container mx-auto p-4 md:p-0 flex-auto items-center justify-center flex">
        <div id="setup" class="w-full md:w-4/5 lg:w-3/5 flex flex-col">
            <div class="flex flex-shrink-0 justify-center items-center pb-6 md:pb-8">
                <div class="karlabs-logo-stage"><img class="karlabs-auth-logo" src="{{ asset( 'images/karlabs/karlabs-logo-transparent.png' ) }}" alt="KAR Labs POS"></div>
            </div>
            <router-view>
                
            </router-view>
        </div>
    </div>
</div>
@endsection

@section( 'layout.base.footer' )
    @parent
    <script>
        const nsLanguages   =   @json( $languages );
        const nsLang = '{{ $lang }}';
    </script>
    @vite([ 'resources/ts/setup.ts' ])
@endsection