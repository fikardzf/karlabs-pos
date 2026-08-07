<?php

use App\Classes\Hook;
use App\Services\Helper;

return [
    'label' => __( 'Printing' ),
    'fields' => Hook::filter( 'ns-printing-settings-fields', [
        [
            'name' => 'ns_pos_printing_document',
            'value' => ns()->option->get( 'ns_pos_printing_document', 'receipt' ),
            'label' => __( 'Printed Document' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                'invoice' => __( 'Invoice' ),
                'receipt' => __( 'Receipt' ),
            ] ),
            'description' => __( 'Choose the customer-facing document used after a sale.' ),
        ], [
            'name' => 'ns_pos_printing_enabled_for',
            'value' => ns()->option->get( 'ns_pos_printing_enabled_for', 'only_paid_orders' ),
            'label' => __( 'Receipt Auto Print Rule' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                'disabled' => __( 'Disabled' ),
                'all_orders' => __( 'All Orders' ),
                'partially_paid_orders' => __( 'Paid & Partially Paid Orders' ),
                'only_paid_orders' => __( 'Only Paid Orders' ),
            ] ),
            'description' => __( 'Controls when KAR Labs POS opens the browser print flow for the customer receipt.' ),
        ], [
            'name' => 'ns_pos_printing_gateway',
            'value' => ns()->option->get( 'ns_pos_printing_gateway', 'default' ),
            'label' => __( 'Printing Gateway' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                'default' => __( 'Default Printing (web)' ),
            ] ),
            'description' => __( 'Determine which printing gateway is used.' ),
        ], [
            'name' => 'ns_pos_receipt_paper_width',
            'value' => ns()->option->get( 'ns_pos_receipt_paper_width', '80' ),
            'label' => __( 'Customer Receipt Paper' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                '80' => __( 'Thermal 80 mm — Recommended' ),
                '58' => __( 'Thermal 58 mm — Compact' ),
            ] ),
            'description' => __( 'Sets the receipt preview and print width. 80 mm is the restaurant / coffee shop default.' ),
        ], [
            'name' => 'ns_pos_receipt_density',
            'value' => ns()->option->get( 'ns_pos_receipt_density', 'standard' ),
            'label' => __( 'Receipt Text Density' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                'compact' => __( 'Compact' ),
                'standard' => __( 'Standard — Recommended' ),
                'comfortable' => __( 'Comfortable' ),
            ] ),
            'description' => __( 'Adjusts thermal receipt font sizing while preserving the paper width.' ),
        ], [
            'name' => 'ns_pos_receipt_show_logo',
            'value' => ns()->option->get( 'ns_pos_receipt_show_logo', 'yes' ),
            'label' => __( 'Show Logo on Customer Receipt' ),
            'type' => 'switch',
            'options' => Helper::kvToJsOptions( [
                'yes' => __( 'Yes' ),
                'no' => __( 'No' ),
            ] ),
            'description' => __( 'Disable the logo to save paper while keeping the store name visible.' ),
        ], [
            'name' => 'ns_pos_kitchen_paper_width',
            'value' => ns()->option->get( 'ns_pos_kitchen_paper_width', '80' ),
            'label' => __( 'Kitchen Ticket Paper' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                '80' => __( 'Thermal 80 mm — Recommended' ),
                '58' => __( 'Thermal 58 mm — Compact' ),
            ] ),
            'description' => __( 'Sets the work-order ticket width used by Kitchen & Barista Display.' ),
        ], [
            'name' => 'ns_pos_kitchen_ticket_density',
            'value' => ns()->option->get( 'ns_pos_kitchen_ticket_density', 'standard' ),
            'label' => __( 'Kitchen Ticket Text Density' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                'compact' => __( 'Compact' ),
                'standard' => __( 'Standard — Recommended' ),
                'large' => __( 'Large / High Visibility' ),
            ] ),
            'description' => __( 'Controls work-order text size. Modifier and kitchen notes remain emphasized.' ),
        ], [
            'name' => 'ns_pos_kitchen_ticket_copies',
            'value' => (string) ns()->option->get( 'ns_pos_kitchen_ticket_copies', 1 ),
            'label' => __( 'Kitchen Ticket Copies' ),
            'type' => 'select',
            'options' => Helper::kvToJsOptions( [
                '1' => __( '1 Copy' ),
                '2' => __( '2 Copies' ),
                '3' => __( '3 Copies' ),
            ] ),
            'description' => __( 'Multiple copies are separated as individual thermal pages for printer auto-cut workflows.' ),
        ], [
            'name' => 'ns_pos_kitchen_auto_print_new_orders',
            'value' => ns()->option->get( 'ns_pos_kitchen_auto_print_new_orders', 'no' ),
            'label' => __( 'Auto Print New Kitchen Orders' ),
            'type' => 'switch',
            'options' => Helper::kvToJsOptions( [
                'yes' => __( 'Yes' ),
                'no' => __( 'No' ),
            ] ),
            'description' => __( 'When enabled, newly detected kitchen orders trigger the browser print flow automatically while Kitchen Display is open.' ),
        ], [
            'name' => 'ns_pos_kitchen_show_store_name',
            'value' => ns()->option->get( 'ns_pos_kitchen_show_store_name', 'yes' ),
            'label' => __( 'Show Store Name on Kitchen Ticket' ),
            'type' => 'switch',
            'options' => Helper::kvToJsOptions( [
                'yes' => __( 'Yes' ),
                'no' => __( 'No' ),
            ] ),
            'description' => __( 'Kitchen tickets intentionally hide prices and prioritize order number, table, modifiers, and preparation notes.' ),
        ],
    ] ),
];
