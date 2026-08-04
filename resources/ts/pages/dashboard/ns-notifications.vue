<template>
    <div id="notificaton-wrapper" class="karlabs-notification-wrapper">
        <button
            id="notification-button"
            type="button"
            @click="visible = !visible"
            :class="visible ? 'panel-visible is-open' : 'panel-hidden'"
            class="karlabs-header-action karlabs-notification-button relative flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border text-xl"
            :aria-expanded="visible ? 'true' : 'false'"
            :aria-label="__( 'Open notifications' )">
            <i class="las la-bell"></i>
            <span v-if="notifications.length > 0" class="karlabs-notification-counter">
                {{ nsNumberAbbreviate( notifications.length, 'abbreviate' ) }}
            </span>
        </button>
        <div class="h-0 w-0" v-if="visible" id="notification-center">
            <div class="karlabs-notification-positioner fixed inset-x-0 top-0 z-50 flex h-full w-full items-start justify-end sm:absolute sm:inset-auto sm:right-0 sm:top-full sm:h-auto sm:w-auto">
                <section class="karlabs-notification-panel zoom-out-entrance anim-duration-300 flex h-full w-full flex-col overflow-hidden border shadow-2xl sm:mt-2 sm:h-[32rem] sm:w-[23rem] sm:rounded-2xl">
                    <header class="karlabs-notification-heading flex items-center justify-between">
                        <div>
                            <span class="block text-xs uppercase tracking-wider">{{ __( 'Updates' ) }}</span>
                            <h3 class="font-bold">{{ __( 'Notifications' ) }}</h3>
                        </div>
                        <button type="button" @click="visible = false" class="karlabs-notification-close flex h-9 w-9 items-center justify-center rounded-lg" :aria-label="__( 'Close notifications' )">
                            <i class="las la-times"></i>
                        </button>
                    </header>
                    <div class="overflow-y-auto flex flex-col flex-auto">
                        <article :key="notification.id" v-for="notification of notifications" class="notification-card karlabs-notification-card notice border-b">
                            <div class="p-3" :class="notification.actions === null ? 'cursor-pointer' : ''" @click="triggerLink( notification )">
                                <div class="flex items-start justify-between gap-3">
                                    <h4 class="font-semibold leading-snug">{{ notification.title }}</h4>
                                    <ns-close-button @click="closeNotice( $event, notification )"></ns-close-button>
                                </div>
                                <p class="py-2 text-sm leading-relaxed">{{ notification.description }}</p>
                                <div class="flex items-end justify-between gap-3">
                                    <div class="-mx-1 flex flex-wrap gap-y-2">
                                        <div class="ns-button info px-1" v-for="action of notification.actions">
                                            <button @click="executeAsync( action, notification )" class="text-xs cursor-pointer px-2 py-1">{{ action.label }}</button>
                                        </div>
                                    </div>
                                    <span class="date flex-shrink-0 text-xs">{{ timespan( notification.updated_at ) }}</span>
                                </div>
                            </div>
                        </article>
                        <div v-if="notifications.length === 0" class="karlabs-notification-empty flex h-full w-full items-center justify-center p-8 text-center">
                            <div class="flex flex-col items-center">
                                <span class="karlabs-notification-empty-icon flex items-center justify-center rounded-full">
                                    <i class="las la-check text-3xl"></i>
                                </span>
                                <h4 class="mt-4 font-semibold">{{ __( 'You are all caught up' ) }}</h4>
                                <p class="mt-1 text-sm text-fontcolor-soft">{{ __( 'There are no notifications requiring your attention.' ) }}</p>
                            </div>
                        </div>
                    </div>
                    <footer v-if="notifications.length > 0" class="karlabs-notification-footer">
                        <button type="button" @click="deleteAll()" class="w-full p-3 text-sm font-semibold">{{ __( 'Clear All' ) }}</button>
                    </footer>
                </section>
            </div>
        </div>
    </div>
</template>
<script lang="ts">
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';
import nsPosConfirmPopupVue from '~/popups/ns-pos-confirm-popup.vue';
import nsCloseButton from '~/components/ns-close-button.vue';
import { nsNumberAbbreviate } from '~/filters/currency';
import { timespan } from '~/libraries/timespan';
import NsButton from '~/components/ns-button.vue';
import { nsConfirmPopup } from '~/components/components';
import { StatusResponse } from '~/status-response';

declare const Echo;
declare const ns;
declare const Popup;

export default {
    name: 'ns-notifications',
    data() {
        return {
            notifications: [],
            visible: false,
            socketEnabled: false,
            interval: null,
        }
    },
    components: {
        nsCloseButton,
        NsButton,
    },
    mounted() {
        document.addEventListener( 'click', this.checkClickedItem );

        /**
         * if Reverb is connected, there is no need to
         * continusly check for notifications
         */
        if ( typeof Echo === 'undefined' ) {
            this.interval   =   setInterval( () => {
                this.loadNotifications();
            }, 15000 );
        } else {
            this.interval   =   setInterval( () => {
                this.socketEnabled  =   Echo.connector.pusher.connection.state === 'connected';
            }, 1000 );

            Echo.private( `App.User.${ns.user.attributes.user_id}` )
                .listen( 'NotificationUpdatedEvent', ( NotificationUpdatedEvent ) => {
                    this.pushNotificationIfNew( NotificationUpdatedEvent.notification );
                })
                .listen( 'NotificationCreatedEvent', ( NotificationCreatedEvent ) => {
                    this.pushNotificationIfNew( NotificationCreatedEvent.notification );
                })
                .listen( 'NotificationDeletedEvent', ( NotificationDeletedEvent ) => {
                    this.deleteNotificationIfExists( NotificationDeletedEvent.notification );
                });
        }

        this.loadNotifications();
    },
    unmounted() {
        clearInterval( this.interval );
    },
    methods: {
        __,
        timespan,
        nsNumberAbbreviate,
        executeAsync( action, notification ) {
            Popup.show( nsConfirmPopup, {
                title: __( 'Confirm Your Action' ),
                message: action.message || __( 'Are you sure you want to perform this action ?' ),
                onAction: ( hasConfirmed ) => {
                    if ( hasConfirmed ) {
                        const verb =   action.data === undefined ? 'get' : 'post';

                        /**
                         * We'll keep the reference of the notification
                         * so that after the Async operation, the notification
                         * are pulled from the server.
                         */
                        const separator = action.url.includes('?') ? '&' : '?';
                        const urlWithNotification = `${action.url}${separator}notification_id=${notification.id}`;

                        nsHttpClient[ verb ]( urlWithNotification, action.data )
                            .subscribe({
                                next: (result: StatusResponse ) => {
                                    nsSnackBar.success( result.message );
                                    this.loadNotifications();
                                },
                                error: (error) => {
                                    nsSnackBar.error( error.message );
                                }
                            })
                    }
                }
            })
        },
        pushNotificationIfNew( notification ) {
            const exists     =   this.notifications.filter( _notification => _notification.id === notification.id ).length > 0;

            if ( ! exists ) {
                this.notifications.unshift( notification );
            }
        },
        deleteNotificationIfExists( notification ) {
            const exists     =   this.notifications.filter( _notification => _notification.id === notification.id );

            if ( exists.length > 0 ) {
                const index     =   this.notifications.indexOf( exists[0] );
                this.notifications.splice( index, 1 );
            }
        },
        deleteAll() {
            Popup.show( nsPosConfirmPopupVue, {
                title: __( 'Confirm Your Action' ),
                message: __( 'Would you like to clear all the notifications ?' ),
                onAction: ( action ) => {
                    if ( action ) {
                        nsHttpClient.delete( `/api/notifications/all` )
                            .subscribe( ( result: StatusResponse ) => {
                                nsSnackBar.success( result.message );
                            })
                    }
                }
            })
        },
        checkClickedItem( event ) {
            let clickChildrens;

            if ( document.getElementById( 'notification-center' ) ) {
                clickChildrens        =   document.getElementById( 'notification-center' ).contains( event.srcElement );
            } else {
                clickChildrens        =   false;
            }
            
            const isNotificationButton  =   document.getElementById( 'notification-button' ).contains( event.srcElement );

            if ( ! clickChildrens && ! isNotificationButton && this.visible ) {
                this.visible    =   false;
            }
        },

        loadNotifications() {
            nsHttpClient.get( '/api/notifications' )
                .subscribe( notifications => {
                    this.notifications  =   notifications;
                })
        },

        triggerLink( notification ) {
            if ( notification.url !== 'url' && notification.actions === null ) {
                return window.open( notification.url, '_blank' );
            }
        },

        closeNotice( event, notification ) {
            nsHttpClient.delete( `/api/notifications/${notification.id}` )
                .subscribe( result => {
                    if ( ! this.socketEnabled ) {
                        this.loadNotifications();
                    }
                });
            event.stopPropagation();
        }
    }
}
</script>