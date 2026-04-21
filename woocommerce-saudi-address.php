<?php
/**
 * Plugin Name: WooCommerce Saudi Address
 * Plugin URI: https://github.com/ghazanfar-ali-chaudhry/woocommerce-saudi-address
 * Description: Add Saudi National Short Address field to WooCommerce checkout (Classic & Blocks compatible)
 * Version: 1.0.0
 * Author: Ghazanfar Ali Chaudhry
 * License: GPL-2.0-or-later
 * Text Domain: woocommerce-saudi-address
 * Domain Path: /languages
 * WC requires at least: 6.0
 * WC tested up to: 8.5
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'SAUDI_ADDRESS_PLUGIN_FILE', __FILE__ );
define( 'SAUDI_ADDRESS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAUDI_ADDRESS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SAUDI_ADDRESS_VERSION', '1.0.0' );

// CLASSIC CHECKOUT: Add custom field
add_filter( 'woocommerce_checkout_fields', 'saudi_address_add_checkout_field' );
function saudi_address_add_checkout_field( $fields ) {
    $fields['billing']['saudi_national_short_address'] = array(
        'type'        => 'text',
        'label'       => __( 'Saudi National Short Address', 'woocommerce-saudi-address' ) . ' (' . __( 'العنوان المختصر', 'woocommerce-saudi-address' ) . ')',
        'placeholder' => 'ABCD1234',
        'required'    => false,
        'class'       => array( 'form-row-wide' ),
        'clear'       => true,
        'priority'    => 25,
    );
    return $fields;
}

// Enqueue scripts
add_action( 'wp_enqueue_scripts', 'saudi_address_enqueue_scripts' );
function saudi_address_enqueue_scripts() {
    if ( ! is_checkout() ) return;
    wp_enqueue_script( 'saudi-address-checkout', SAUDI_ADDRESS_PLUGIN_URL . 'assets/js/checkout.js', array( 'jquery', 'woocommerce' ), SAUDI_ADDRESS_VERSION, true );
    wp_enqueue_style( 'saudi-address-checkout', SAUDI_ADDRESS_PLUGIN_URL . 'assets/css/checkout.css', array(), SAUDI_ADDRESS_VERSION );
    wp_localize_script( 'saudi-address-checkout', 'saudiAddressData', array(
        'validateUrl' => rest_url( 'wc/v3/validate-saudi-address' ),
        'nonce'       => wp_create_nonce( 'validate-saudi-address' ),
        'errorMsg'    => __( 'Please enter a valid Saudi short address (e.g., ABCD1234).', 'woocommerce-saudi-address' ),
    ) );
}

// Blocks support
add_action( 'wp_enqueue_scripts', 'saudi_address_enqueue_blocks_extension' );
function saudi_address_enqueue_blocks_extension() {
    if ( ! is_checkout() || ! has_block( 'woocommerce/checkout' ) ) return;
    $build_file = SAUDI_ADDRESS_PLUGIN_DIR . 'build/index.js';
    if ( file_exists( $build_file ) ) {
        wp_enqueue_script( 'saudi-address-blocks', SAUDI_ADDRESS_PLUGIN_URL . 'build/index.js', array( '@woocommerce/blocks-checkout', '@wordpress/element', '@wordpress/i18n' ), SAUDI_ADDRESS_VERSION, true );
        wp_localize_script( 'saudi-address-blocks', 'saudiAddressData', array( 'validateUrl' => rest_url( 'wc/v3/validate-saudi-address' ), 'nonce' => wp_create_nonce( 'validate-saudi-address' ) );
    }
}

// Validation
add_action( 'woocommerce_checkout_process', 'saudi_address_validate_field' );
function saudi_address_validate_field() {
    if ( isset( $_POST['post_data'] ) ) {
        parse_str( wp_unslash( $_POST['post_data'] ), $post_data );
    } else {
        $post_data = wp_unslash( $_POST );
    }
    $country_code = isset( $post_data['billing_country'] ) ? sanitize_text_field( $post_data['billing_country'] ) : '';
    if ( 'SA' !== $country_code ) return;
    $address = isset( $post_data['saudi_national_short_address'] ) ? sanitize_text_field( $post_data['saudi_national_short_address'] ) : '';
    if ( empty( $address ) ) {
        wc_add_notice( __( 'Saudi National Short Address is required.', 'woocommerce-saudi-address' ), 'error' );
        return;
    }
    if ( ! preg_match( '/^[A-Za-z]{4}[0-9]{4}$/', $address ) ) {
        wc_add_notice( __( 'Please enter a valid Saudi short address (e.g., ABCD1234).', 'woocommerce-saudi-address' ), 'error' );
    }
}

// Save to order
add_action( 'woocommerce_checkout_create_order', 'saudi_address_save_to_order', 20, 2 );
function saudi_address_save_to_order( $order, $data ) {
    if ( 'SA' !== $order->get_billing_country() ) return;
    if ( isset( $_POST['post_data'] ) ) {
        parse_str( wp_unslash( $_POST['post_data'] ), $post_data );
    } else {
        $post_data = wp_unslash( $_POST );
    }
    $address = isset( $post_data['saudi_national_short_address'] ) ? sanitize_text_field( $post_data['saudi_national_short_address'] ) : '';
    if ( ! empty( $address ) && preg_match( '/^[A-Za-z]{4}[0-9]{4}$/', $address ) ) {
        $order->update_meta_data( '_saudi_national_short_address', strtoupper( $address ) );
        $order->save();
    }
}

// Display in admin
add_action( 'woocommerce_admin_order_data_after_billing_address', 'saudi_address_display_in_admin', 10, 1 );
function saudi_address_display_in_admin( $order ) {
    $address = $order->get_meta( '_saudi_national_short_address' );
    if ( ! empty( $address ) ) {
        echo '<div style="margin-top: 12px; padding: 12px; background: #f5f5f5; border-left: 4px solid #0073aa; border-radius: 3px;"><p style="margin: 0;"><strong>' . esc_html__( 'Saudi National Short Address', 'woocommerce-saudi-address' ) . ':</strong></p><p style="margin: 5px 0 0 0; font-size: 14px; color: #333; font-weight: 600;">' . esc_html( $address ) . '</p></div>';
    }
}

// Display in emails
add_action( 'woocommerce_email_order_details', 'saudi_address_display_in_emails', 15, 4 );
function saudi_address_display_in_emails( $order, $sent_to_admin, $plain_text, $email ) {
    $address = $order->get_meta( '_saudi_national_short_address' );
    if ( empty( $address ) ) return;
    if ( $plain_text ) {
        echo "\n" . esc_html__( 'Saudi National Short Address', 'woocommerce-saudi-address' ) . ": " . esc_html( $address ) . "\n";
    } else {
        echo '<div style="margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #0073aa; border-radius: 3px;"><h3 style="margin: 0 0 10px 0; font-size: 14px; color: #0073aa;">' . esc_html__( 'Saudi National Short Address', 'woocommerce-saudi-address' ) . '</h3><p style="margin: 0; font-size: 16px; color: #333; font-weight: 600;">' . esc_html( $address ) . '</p></div>';
    }
}

// REST API validation
add_action( 'rest_api_init', 'saudi_address_register_validation_endpoint' );
function saudi_address_register_validation_endpoint() {
    register_rest_route( 'wc/v3', '/validate-saudi-address', array( 'methods' => 'POST', 'callback' => 'saudi_address_validate_rest', 'permission_callback' => '__return_true' ) );
}

function saudi_address_validate_rest( $request ) {
    $params = $request->get_json_params();
    $address = isset( $params['address'] ) ? sanitize_text_field( $params['address'] ) : '';
    $country = isset( $params['country'] ) ? sanitize_text_field( $params['country'] ) : '';
    if ( 'SA' !== $country ) return new WP_REST_Response( array( 'valid' => true ), 200 );
    if ( empty( $address ) ) return new WP_REST_Response( array( 'valid' => false, 'message' => __( 'Saudi National Short Address is required.', 'woocommerce-saudi-address' ) ), 200 );
    if ( ! preg_match( '/^[A-Za-z]{4}[0-9]{4}$/', $address ) ) return new WP_REST_Response( array( 'valid' => false, 'message' => __( 'Please enter a valid Saudi short address (e.g., ABCD1234).', 'woocommerce-saudi-address' ) ), 200 );
    return new WP_REST_Response( array( 'valid' => true ), 200 );
}

// REST meta field
add_action( 'rest_api_init', 'saudi_address_register_rest_field' );
function saudi_address_register_rest_field() {
    register_rest_field( 'shop_order', 'saudi_national_short_address', array( 'get_callback' => function( $order ) { return $order->get_meta( '_saudi_national_short_address' ); }, 'update_callback' => function( $value, $order ) { if ( ! empty( $value ) && preg_match( '/^[A-Za-z]{4}[0-9]{4}$/', $value ) ) { $order->update_meta_data( '_saudi_national_short_address', sanitize_text_field( $value ) ); $order->save(); } }, 'schema' => array( 'type' => 'string', 'description' => __( 'Saudi National Short Address', 'woocommerce-saudi-address' ) ) ) );
}

// Load textdomain
add_action( 'plugins_loaded', 'saudi_address_load_textdomain' );
function saudi_address_load_textdomain() {
    load_plugin_textdomain( 'woocommerce-saudi-address', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
}