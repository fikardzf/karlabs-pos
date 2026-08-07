<template>
    <div id="permission-wrapper" class="karlabs-permission-manager">
        <header class="karlabs-permission-toolbar">
            <div class="karlabs-permission-search">
                <i class="las la-search"></i>
                <input
                    ref="search"
                    v-model="searchText"
                    type="search"
                    :placeholder="__( 'Search permission name or namespace' )"
                    autocomplete="off"
                >
                <kbd>/</kbd>
            </div>
            <div class="karlabs-permission-toolbar-stats">
                <span>
                    <strong>{{ filteredPermissionList.length }}</strong>
                    {{ __( 'visible permissions' ) }}
                </span>
                <span>
                    <strong>{{ visibleRoles.length }}</strong>
                    {{ __( 'visible roles' ) }}
                </span>
            </div>
            <button type="button" class="karlabs-permission-role-trigger" :class="showRoleSelector ? 'is-active' : ''" @click="showRoleSelector = ! showRoleSelector">
                <i class="las la-user-shield"></i>
                <span>{{ __( 'Choose Roles' ) }}</span>
                <i class="las" :class="showRoleSelector ? 'la-angle-up' : 'la-angle-down'"></i>
            </button>
        </header>

        <section v-if="showRoleSelector" class="karlabs-permission-role-selector">
            <div class="karlabs-permission-role-selector-heading">
                <div>
                    <strong>{{ __( 'Roles shown in the matrix' ) }}</strong>
                    <span>{{ __( 'Hide roles that are not relevant to the current review.' ) }}</span>
                </div>
                <div>
                    <button type="button" @click="selectAllRoles()">{{ __( 'Show all' ) }}</button>
                    <button type="button" @click="unselectAllRoles()">{{ __( 'Hide all' ) }}</button>
                </div>
            </div>
            <div class="karlabs-permission-role-chips">
                <button
                    v-for="role of roles"
                    :key="role.id"
                    type="button"
                    :class="role.visible ? 'is-visible' : ''"
                    @click="role.visible = ! role.visible"
                >
                    <span class="karlabs-permission-role-chip-check">
                        <i class="las" :class="role.visible ? 'la-check' : 'la-minus'"></i>
                    </span>
                    <span>
                        <strong>{{ role.name }}</strong>
                        <small>{{ grantedCount( role ) }}/{{ permissions.length }} {{ __( 'granted' ) }}</small>
                    </span>
                    <i v-if="role.locked" class="las la-lock" :title="__( 'System role' )"></i>
                </button>
            </div>
        </section>

        <div class="karlabs-permission-workspace ns-box">
            <aside class="karlabs-permission-groups">
                <div class="karlabs-permission-groups-heading">
                    <span>{{ __( 'Permission Groups' ) }}</span>
                    <strong>{{ permissionGroups.length }}</strong>
                </div>
                <button
                    type="button"
                    :class="activeGroup === 'all' ? 'is-active' : ''"
                    @click="activeGroup = 'all'"
                >
                    <span class="karlabs-permission-group-icon"><i class="las la-th-large"></i></span>
                    <span>
                        <strong>{{ __( 'All Permissions' ) }}</strong>
                        <small>{{ permissions.length }} {{ __( 'items' ) }}</small>
                    </span>
                </button>
                <button
                    v-for="group of permissionGroups"
                    :key="group.key"
                    type="button"
                    :class="activeGroup === group.key ? 'is-active' : ''"
                    @click="activeGroup = group.key"
                >
                    <span class="karlabs-permission-group-icon"><i class="las" :class="group.icon"></i></span>
                    <span>
                        <strong>{{ group.label }}</strong>
                        <small>{{ group.permissions.length }} {{ __( 'items' ) }}</small>
                    </span>
                </button>
            </aside>

            <main class="karlabs-permission-matrix-wrap">
                <div v-if="visibleRoles.length === 0" class="karlabs-permission-empty-state">
                    <i class="las la-user-shield"></i>
                    <h3>{{ __( 'No roles are visible' ) }}</h3>
                    <p>{{ __( 'Open Choose Roles and select at least one role to review permissions.' ) }}</p>
                    <button type="button" @click="selectAllRoles()">{{ __( 'Show all roles' ) }}</button>
                </div>

                <div v-else-if="filteredPermissionList.length === 0" class="karlabs-permission-empty-state">
                    <i class="las la-search"></i>
                    <h3>{{ __( 'No permissions found' ) }}</h3>
                    <p>{{ __( 'Try a different search term or permission group.' ) }}</p>
                    <button type="button" @click="clearFilters()">{{ __( 'Clear filters' ) }}</button>
                </div>

                <div v-else class="karlabs-permission-matrix-scroll">
                    <div class="karlabs-permission-matrix-row karlabs-permission-matrix-head" :style="matrixGridStyle">
                        <div class="karlabs-permission-sticky-cell karlabs-permission-name-head">
                            <div>
                                <strong>{{ activeGroupLabel }}</strong>
                                <span>{{ filteredPermissionList.length }} {{ __( 'permissions' ) }}</span>
                            </div>
                        </div>
                        <div v-for="role of visibleRoles" :key="role.id" class="karlabs-permission-role-head">
                            <div>
                                <strong>{{ role.name }}</strong>
                                <span>{{ grantedCount( role, filteredPermissionList ) }}/{{ filteredPermissionList.length }}</span>
                            </div>
                            <button
                                type="button"
                                :class="allGranted( role, filteredPermissionList ) ? 'is-enabled' : ''"
                                :title="__( 'Toggle all visible permissions for this role' )"
                                @click="toggleRolePermissions( role )"
                            >
                                <i class="las" :class="allGranted( role, filteredPermissionList ) ? 'la-check-double' : 'la-minus'"></i>
                            </button>
                        </div>
                    </div>

                    <template v-for="group of filteredPermissionGroups" :key="group.key">
                        <div class="karlabs-permission-matrix-row karlabs-permission-section-row" :style="matrixGridStyle">
                            <div class="karlabs-permission-sticky-cell karlabs-permission-section-name">
                                <span class="karlabs-permission-section-icon"><i class="las" :class="group.icon"></i></span>
                                <div>
                                    <strong>{{ group.label }}</strong>
                                    <span>{{ group.permissions.length }} {{ __( 'permissions' ) }}</span>
                                </div>
                            </div>
                            <div v-for="role of visibleRoles" :key="role.id" class="karlabs-permission-section-bulk">
                                <button
                                    type="button"
                                    :class="allGranted( role, group.permissions ) ? 'is-enabled' : ''"
                                    @click="toggleGroupPermissions( role, group )"
                                >
                                    <i class="las" :class="allGranted( role, group.permissions ) ? 'la-check' : 'la-plus'"></i>
                                    <span>{{ grantedCount( role, group.permissions ) }}/{{ group.permissions.length }}</span>
                                </button>
                            </div>
                        </div>

                        <div
                            v-for="permission of group.permissions"
                            :key="permission.id"
                            class="karlabs-permission-matrix-row karlabs-permission-item-row"
                            :style="matrixGridStyle"
                        >
                            <div class="karlabs-permission-sticky-cell karlabs-permission-name-cell">
                                <div>
                                    <strong>{{ permission.name }}</strong>
                                    <button type="button" @click="copyPermission( permission.namespace )" :title="__( 'Copy namespace' )">
                                        <code>{{ permission.namespace }}</code>
                                        <i class="las la-copy"></i>
                                    </button>
                                </div>
                            </div>
                            <div v-for="role of visibleRoles" :key="role.id" class="karlabs-permission-toggle-cell">
                                <button
                                    type="button"
                                    class="karlabs-permission-toggle"
                                    :class="role.fields[ permission.namespace ].value ? 'is-enabled' : ''"
                                    :aria-pressed="role.fields[ permission.namespace ].value"
                                    :title="role.fields[ permission.namespace ].value ? __( 'Permission granted' ) : __( 'Permission denied' )"
                                    @click="togglePermission( role, permission )"
                                >
                                    <i class="las" :class="role.fields[ permission.namespace ].value ? 'la-check' : 'la-minus'"></i>
                                    <span>{{ role.fields[ permission.namespace ].value ? __( 'Granted' ) : __( 'Denied' ) }}</span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </main>
        </div>
    </div>
</template>

<script>
import { nsHttpClient, nsSnackBar } from '~/bootstrap';
import { __ } from '~/libraries/lang';

export default {
    name: 'ns-permissions',
    data() {
        return {
            permissions: [],
            roles: [],
            searchText: '',
            showRoleSelector: false,
            activeGroup: 'all',
            loading: false,
        };
    },
    computed: {
        permissionGroups() {
            const groups = new Map();

            this.permissions.forEach( permission => {
                const meta = this.resolvePermissionGroup( permission );
                if ( ! groups.has( meta.key ) ) {
                    groups.set( meta.key, {
                        ...meta,
                        permissions: [],
                    } );
                }
                groups.get( meta.key ).permissions.push( permission );
            } );

            return Array.from( groups.values() )
                .map( group => ({
                    ...group,
                    permissions: group.permissions.sort( ( a, b ) => a.name.localeCompare( b.name ) ),
                }) )
                .sort( ( a, b ) => a.label.localeCompare( b.label ) );
        },
        filteredPermissionGroups() {
            const expression = this.searchText.trim().toLowerCase();
            const source = this.activeGroup === 'all'
                ? this.permissionGroups
                : this.permissionGroups.filter( group => group.key === this.activeGroup );

            return source
                .map( group => ({
                    ...group,
                    permissions: group.permissions.filter( permission => {
                        if ( ! expression ) {
                            return true;
                        }
                        return permission.name.toLowerCase().includes( expression )
                            || permission.namespace.toLowerCase().includes( expression );
                    } ),
                }) )
                .filter( group => group.permissions.length > 0 );
        },
        filteredPermissionList() {
            return this.filteredPermissionGroups.flatMap( group => group.permissions );
        },
        visibleRoles() {
            return this.roles.filter( role => role.visible );
        },
        activeGroupLabel() {
            if ( this.activeGroup === 'all' ) {
                return __( 'All Permissions' );
            }
            return this.permissionGroups.find( group => group.key === this.activeGroup )?.label || __( 'Permissions' );
        },
        matrixGridStyle() {
            return {
                gridTemplateColumns: `minmax(250px, 1.65fr) repeat(${this.visibleRoles.length}, minmax(126px, 1fr))`,
                minWidth: `${250 + ( this.visibleRoles.length * 126 )}px`,
            };
        },
    },
    mounted() {
        this.loadPermissionsAndRoles();
        nsHotPress
            .create( 'ns-permissions' )
            .whenPressed( 'shift+/', () => this.focusSearch() )
            .whenPressed( '/', () => this.focusSearch() );
    },
    unmounted() {
        nsHotPress.destroy( 'ns-permissions' );
    },
    methods: {
        __,
        focusSearch() {
            this.searchText = '';
            setTimeout( () => this.$refs.search?.focus(), 5 );
        },
        clearFilters() {
            this.searchText = '';
            this.activeGroup = 'all';
        },
        resolvePermissionGroup( permission ) {
            const namespace = String( permission.namespace || '' ).toLowerCase();
            const tokens = namespace.split( '.' ).filter( Boolean );
            const ignored = new Set( [
                'nexopos', 'create', 'read', 'update', 'delete', 'manage', 'view', 'see',
                'upload', 'access', 'edit', 'use', 'list', 'enable', 'disable', 'print',
            ] );
            const candidate = tokens.find( token => ! ignored.has( token ) ) || tokens[0] || 'general';
            const aliases = {
                user: [ 'users', __( 'Users' ), 'la-users' ],
                users: [ 'users', __( 'Users' ), 'la-users' ],
                role: [ 'roles', __( 'Roles & Access' ), 'la-user-shield' ],
                roles: [ 'roles', __( 'Roles & Access' ), 'la-user-shield' ],
                product: [ 'inventory', __( 'Products & Inventory' ), 'la-boxes' ],
                products: [ 'inventory', __( 'Products & Inventory' ), 'la-boxes' ],
                categories: [ 'inventory', __( 'Products & Inventory' ), 'la-boxes' ],
                category: [ 'inventory', __( 'Products & Inventory' ), 'la-boxes' ],
                procurement: [ 'procurements', __( 'Procurements' ), 'la-truck-loading' ],
                procurements: [ 'procurements', __( 'Procurements' ), 'la-truck-loading' ],
                order: [ 'orders', __( 'Orders & POS' ), 'la-cash-register' ],
                orders: [ 'orders', __( 'Orders & POS' ), 'la-cash-register' ],
                pos: [ 'orders', __( 'Orders & POS' ), 'la-cash-register' ],
                report: [ 'reports', __( 'Reports' ), 'la-chart-bar' ],
                reports: [ 'reports', __( 'Reports' ), 'la-chart-bar' ],
                setting: [ 'settings', __( 'Settings' ), 'la-cogs' ],
                settings: [ 'settings', __( 'Settings' ), 'la-cogs' ],
                options: [ 'settings', __( 'Settings' ), 'la-cogs' ],
                media: [ 'media', __( 'Media' ), 'la-images' ],
                dashboard: [ 'dashboard', __( 'Dashboard & Widgets' ), 'la-columns' ],
                widget: [ 'dashboard', __( 'Dashboard & Widgets' ), 'la-columns' ],
                profile: [ 'account', __( 'Account & Profile' ), 'la-id-card' ],
                account: [ 'account', __( 'Account & Profile' ), 'la-id-card' ],
                customer: [ 'customers', __( 'Customers' ), 'la-address-book' ],
                customers: [ 'customers', __( 'Customers' ), 'la-address-book' ],
                provider: [ 'providers', __( 'Providers' ), 'la-people-carry' ],
                providers: [ 'providers', __( 'Providers' ), 'la-people-carry' ],
                tax: [ 'taxes', __( 'Taxes & Accounting' ), 'la-percentage' ],
                taxes: [ 'taxes', __( 'Taxes & Accounting' ), 'la-percentage' ],
                accounting: [ 'taxes', __( 'Taxes & Accounting' ), 'la-percentage' ],
                module: [ 'modules', __( 'Modules & System' ), 'la-cubes' ],
                modules: [ 'modules', __( 'Modules & System' ), 'la-cubes' ],
                core: [ 'modules', __( 'Modules & System' ), 'la-cubes' ],
            };
            const resolved = aliases[ candidate ];

            if ( resolved ) {
                return { key: resolved[0], label: resolved[1], icon: resolved[2] };
            }

            return {
                key: candidate,
                label: candidate.replace( /[-_]/g, ' ' ).replace( /\b\w/g, letter => letter.toUpperCase() ),
                icon: 'la-shield-alt',
            };
        },
        grantedCount( role, permissionList = this.permissions ) {
            return permissionList.filter( permission => role.fields[ permission.namespace ]?.value ).length;
        },
        allGranted( role, permissionList ) {
            return permissionList.length > 0 && this.grantedCount( role, permissionList ) === permissionList.length;
        },
        async confirmLockedBulk( role ) {
            if ( ! role.locked ) {
                return true;
            }
            return window.confirm( __( 'This is a system role. Continue with the bulk permission change?' ) );
        },
        async toggleRolePermissions( role ) {
            await this.bulkUpdateRole( role, this.filteredPermissionList, ! this.allGranted( role, this.filteredPermissionList ) );
        },
        async toggleGroupPermissions( role, group ) {
            await this.bulkUpdateRole( role, group.permissions, ! this.allGranted( role, group.permissions ) );
        },
        async bulkUpdateRole( role, permissionList, value ) {
            if ( ! await this.confirmLockedBulk( role ) ) {
                return;
            }

            const payload = { [ role.namespace ]: {} };
            const previous = {};
            permissionList.forEach( permission => {
                const field = role.fields[ permission.namespace ];
                previous[ permission.namespace ] = field.value;
                field.value = value;
                payload[ role.namespace ][ permission.namespace ] = value;
            } );

            nsHttpClient.put( '/api/users/roles', payload ).subscribe( {
                next: result => nsSnackBar.success( result.message, null, { duration: 2500 } ),
                error: error => {
                    permissionList.forEach( permission => {
                        role.fields[ permission.namespace ].value = previous[ permission.namespace ];
                    } );
                    nsSnackBar.error( error.message || __( 'The permissions could not be updated.' ) );
                },
            } );
        },
        togglePermission( role, permission ) {
            const field = role.fields[ permission.namespace ];
            const previous = field.value;
            field.value = ! field.value;
            const payload = {
                [ role.namespace ]: {
                    [ permission.namespace ]: field.value,
                },
            };

            nsHttpClient.put( '/api/users/roles', payload ).subscribe( {
                next: result => nsSnackBar.success( result.message, null, { duration: 1800 } ),
                error: error => {
                    field.value = previous;
                    nsSnackBar.error( error.message || __( 'The permission could not be updated.' ) );
                },
            } );
        },
        selectAllRoles() {
            this.roles.forEach( role => role.visible = true );
            this.showRoleSelector = false;
        },
        unselectAllRoles() {
            this.roles.forEach( role => role.visible = false );
        },
        copyPermission( text ) {
            navigator.clipboard.writeText( text ).then( () => {
                nsSnackBar.success( __( 'Permission namespace copied.' ), null, { duration: 1800 } );
            } ).catch( () => {
                nsSnackBar.error( __( 'Unable to copy the permission namespace.' ) );
            } );
        },
        loadPermissionsAndRoles() {
            this.loading = true;
            let permissionsLoaded = false;
            let rolesLoaded = false;
            let rawRoles = [];

            const finish = () => {
                if ( ! permissionsLoaded || ! rolesLoaded ) {
                    return;
                }

                this.roles = rawRoles.map( role => {
                    const rolePermissions = Array.isArray( role.permissions ) ? role.permissions : [];
                    role.visible = true;
                    role.fields = {};
                    this.permissions.forEach( permission => {
                        role.fields[ permission.namespace ] = {
                            type: 'checkbox',
                            value: rolePermissions.some( rolePermission => rolePermission.namespace === permission.namespace ),
                            name: permission.namespace,
                            label: null,
                        };
                    } );
                    return role;
                } );
                this.loading = false;
            };

            nsHttpClient.get( '/api/users/permissions' ).subscribe( {
                next: permissions => {
                    this.permissions = Array.isArray( permissions ) ? permissions : [];
                    permissionsLoaded = true;
                    finish();
                },
                error: error => nsSnackBar.error( error.message || __( 'Unable to load permissions.' ) ),
            } );

            nsHttpClient.get( '/api/users/roles' ).subscribe( {
                next: roles => {
                    rawRoles = Array.isArray( roles ) ? roles : [];
                    rolesLoaded = true;
                    finish();
                },
                error: error => nsSnackBar.error( error.message || __( 'Unable to load roles.' ) ),
            } );
        },
    },
};
</script>
