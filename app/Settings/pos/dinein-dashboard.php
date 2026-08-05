<?php

use App\Classes\FormInput;
use App\Services\WidgetService;

$widgetOptions = app()->make( WidgetService::class )->getAllWidgets()
    ->reject( fn( $widget ) => $widget->{'component-name'} === 'nsMyNexoPosWidget' )
    ->map( fn( $widget ) => [
        'label' => $widget->name,
        'value' => $widget->{'component-name'},
    ] )
    ->values()
    ->toArray();

return [
    'label' => __( 'Dine-In & Dashboard' ),
    'fields' => [
        FormInput::textarea(
            label: __( 'Dine-In Tables' ),
            name: 'ns_pos_dinein_tables',
            value: ns()->option->get( 'ns_pos_dinein_tables', "Table 01\nTable 02\nTable 03\nTable 04\nTable 05\nVIP 1" ),
            description: __( 'Enter one table or area name per line. These values appear as quick selections when Dine In is chosen.' )
        ),
        FormInput::multiselect(
            label: __( 'Store Cashier Default Widgets' ),
            name: 'ns_dashboard_widgets_store_cashier',
            options: $widgetOptions,
            value: ns()->option->get( 'ns_dashboard_widgets_store_cashier', [ 'nsProfileWidget', 'nsSaleCardWidget', 'nsIncompleteSaleCardWidget', 'nsOrdersSummary' ] ),
            description: __( 'Default dashboard layout for newly activated Store Cashier users. Only widgets allowed by role permissions are assigned.' )
        ),
        FormInput::multiselect(
            label: __( 'User Default Widgets' ),
            name: 'ns_dashboard_widgets_user',
            options: $widgetOptions,
            value: ns()->option->get( 'ns_dashboard_widgets_user', [ 'nsProfileWidget' ] ),
            description: __( 'Default dashboard layout for newly activated regular users.' )
        ),
        FormInput::multiselect(
            label: __( 'Administrator Default Widgets' ),
            name: 'ns_dashboard_widgets_admin',
            options: $widgetOptions,
            value: ns()->option->get( 'ns_dashboard_widgets_admin', [ 'nsSaleCardWidget', 'nsOrdersSummary', 'nsOrdersChart', 'nsBestCustomers', 'nsBestCashiers' ] ),
            description: __( 'Default dashboard layout for newly activated administrators.' )
        ),
    ],
];
