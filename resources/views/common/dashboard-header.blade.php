@inject('menuService', 'App\Services\MenuService')
<div id="dashboard-header" class="karlabs-dashboard-header w-full flex items-center justify-between">
    <div class="karlabs-header-leading flex min-w-0 items-center">
        <button
            type="button"
            @click="toggleSideMenu()"
            class="karlabs-header-action ns-toggle-button flex h-10 w-10 flex-shrink-0 cursor-pointer items-center justify-center rounded-xl border text-xl"
            aria-label="{{ __( 'Toggle navigation menu' ) }}"
            title="{{ __( 'Toggle navigation menu' ) }}">
            <i class="las la-bars"></i>
        </button>
        <div class="karlabs-header-context ml-3 min-w-0">
            <span class="karlabs-header-eyebrow">{{ __( 'KAR Labs POS' ) }}</span>
            <span class="karlabs-header-current truncate">{!! $title ?? __( 'Dashboard' ) !!}</span>
        </div>
    </div>

    <div class="top-tools-side karlabs-header-tools flex flex-shrink-0 items-center">
        <div class="karlabs-notification-slot">
            <ns-notifications></ns-notifications>
        </div>
        <div class="karlabs-account-area">
            <button
                type="button"
                @click="toggleMenu()"
                :class="menuToggled ? 'toggled is-open' : 'untoggled'"
                class="ns-avatar karlabs-account-trigger flex items-center justify-center rounded-xl border cursor-pointer"
                aria-label="{{ __( 'Open user menu' ) }}">
                <ns-avatar
                    display-name="{{ Auth::user()->username }}"
                    url="{{ Auth::user()->attribute ? Auth::user()->attribute->avatar_link : asset( 'images/user.png' ) }}"></ns-avatar>
                <i class="las la-angle-down karlabs-account-chevron"></i>
            </button>
            <div class="relative">
                <div
                    v-cloak
                    class="karlabs-account-menu absolute right-0 z-30 overflow-hidden rounded-xl border shadow-xl"
                    v-if="menuToggled">
                    <div class="karlabs-account-menu-heading">
                        <span class="block text-xs uppercase tracking-wider">{{ __( 'Signed in as' ) }}</span>
                        <strong class="block truncate">{{ Auth::user()->username }}</strong>
                    </div>
                    <ul class="w-full ns-vertical-menu">
                        @foreach( $menuService->getAccountMenus() as $identifier => $menu )
                        <li>
                            <a class="karlabs-account-menu-link flex items-center" href="{{ $menu['href'] }}">
                                <i class="las text-lg {{ $menu['icon'] }}"></i>
                                <span>{{ $menu['label'] }}</span>
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@include( 'common.dashboard-ad' )
