<template>
    <div id="ns-profile" class="flex ns-box karlabs-dashboard-widget flex-auto flex-col overflow-hidden">
        <div class="flex-auto">
            <div class="karlabs-dashboard-widget-header">
                <div><h5>{{ __( 'Profile' ) }}</h5><p>{{ user.username }}</p></div>
                <div class="flex -mx-1">
                    <div class="px-1">
                        <ns-icon-button class="widget-handle" className="la-expand-arrows-alt"></ns-icon-button>
                    </div>
                    <div class="px-1">
                        <ns-icon-button class-name="la-sync-alt" @click="loadUserProfileWidget(true)"></ns-icon-button>
                    </div>
                    <div class="px-1">
                        <ns-close-button @click="$emit( 'onRemove' )"></ns-close-button>
                    </div>
                </div>
            </div>
            <div class="body karlabs-dashboard-profile">
                <div class="karlabs-dashboard-profile-avatar flex items-center justify-center">
                    <div class="rounded-full border-4 border-secondary bg-white shadow-lg overflow-hidden">
                        <ns-avatar-image  :size="24" :url="user.attributes.avatar_link" :name="user.username"></ns-avatar-image>
                    </div>
                </div>
                <div class="border-t ns-box-body">
                    <ul>
                        <li v-for="(detail, key) of profileDetails" :key="key" class="karlabs-dashboard-profile-row border-b border-box-edge flex justify-between">
                            <span>{{ detail.label }}</span>
                            <span>{{ detail.value }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import nsAvatarImage from '~/components/ns-avatar-image.vue';
import { nsCurrency } from '~/filters/currency';
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-profile-widget',
    components: { nsAvatarImage },
    data() {
        return {
            svg: '',
            user: ns.user,
            profileDetails: [],
        }
    },
    computed: {
        avatarUrl() {
            return this.url.length === 0 ? '' : this.url;
        }
    },
    mounted() {
        this.loadUserProfileWidget();
    },
    methods: {
        __,
        nsCurrency,
        loadUserProfileWidget( refresh ) {
            nsHttpClient.get( `/api/reports/cashier-report${refresh ? '?refresh=true' : ''}` ).subscribe( result => {
                this.profileDetails     =   result;
            })
        }
    }
}
</script>