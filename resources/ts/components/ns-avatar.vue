<template>
    <div class="karlabs-avatar-content flex min-w-0 items-center justify-between flex-shrink-0">
        <div class="karlabs-avatar-copy min-w-0 text-left">
            <span class="karlabs-avatar-kicker">{{ __( 'Account' ) }}</span>
            <span class="karlabs-avatar-name truncate">{{ displayName }}</span>
        </div>
        <div class="karlabs-avatar-image-wrap overflow-hidden rounded-full bg-gray-600">
            <ns-avatar-image :url="avatarUrl" :name="displayName"></ns-avatar-image>
        </div>
    </div>
</template>
<script lang="ts">
import { __ } from '~/libraries/lang';
import nsAvatarImage from './ns-avatar-image.vue';

export default {
    methods: {
        __
    },
    components: {
        nsAvatarImage
    },
    name: 'ns-avatar',
    data() {
        return {
            svg: '',
        }
    },
    computed: {
        avatarUrl() {
            return this.url.length === 0 ? '' : this.url;
        }
    },
    props: [ 'url', 'display-name' ]
}
</script>
