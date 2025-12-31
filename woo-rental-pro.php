<?php
/**
 * Plugin Name: Rental For WooCommerce
 * Description: Rental System v1.0. Features: Fixed Layout (Dates Top, Button Bottom), UI Styling, Fee Logic, and Dynamic Pricing.
 * Version: 3.3
 * Author: Dominic
 * Text Domain: wc-rental-product
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// -----------------------------------------
// Backend: Product Options & Meta Fields
// -----------------------------------------

add_action( 'woocommerce_product_options_general_product_data', 'rp_add_rental_options' );

function rp_add_rental_options() {
    global $woocommerce, $post;

    echo '<div class="options_group">';

    // Main toggle to enable rental logic
    woocommerce_wp_checkbox( array(
        'id'            => '_is_rental',
        'label'         => __( 'Is this a Rental Product?', 'wc-rental-product' ),
        'description'   => __( 'Check this to enable Rental Logic.', 'wc-rental-product' )
    ) );

    echo '</div><div class="options_group show_if_rental">';

    // Flat fee fields (applied once per line item)
    woocommerce_wp_text_input( array(
        'id'            => '_rental_security_fee',
        'label'         => __( 'Security Fee ($)', 'wc-rental-product' ),
        'placeholder'   => '0.00',
        'description'   => __( 'One-time fee per order line (not per quantity).', 'wc-rental-product' ),
        'type'          => 'text', 
        'data_type'     => 'price'
    ) );

    woocommerce_wp_text_input( array(
        'id'            => '_rental_delivery_fee',
        'label'         => __( 'Delivery Fee ($)', 'wc-rental-product' ),
        'placeholder'   => '0.00',
        'description'   => __( 'One-time fee per order line (if delivery selected).', 'wc-rental-product' ),
        'type'          => 'text',
        'data_type'     => 'price'
    ) );

    echo '</div>';
}

add_action( 'woocommerce_process_product_meta', 'rp_save_rental_options' );

function rp_save_rental_options( $post_id ) {
    $is_rental = isset( $_POST['_is_rental'] ) ? 'yes' : 'no';
    update_post_meta( $post_id, '_is_rental', $is_rental );

    if ( isset( $_POST['_rental_security_fee'] ) ) {
        update_post_meta( $post_id, '_rental_security_fee', wc_format_decimal( $_POST['_rental_security_fee'] ) );
    }
    if ( isset( $_POST['_rental_delivery_fee'] ) ) {
        update_post_meta( $post_id, '_rental_delivery_fee', wc_format_decimal( $_POST['_rental_delivery_fee'] ) );
    }
}

// Toggle field visibility in admin
add_action( 'admin_footer', 'rp_admin_custom_js' );
function rp_admin_custom_js() {
    if ( 'product' != get_post_type() ) return;
    ?>
    <script type='text/javascript'>
        jQuery(document).ready(function($){
            $('#_is_rental').change(function(){
                if($(this).is(':checked')) { $('.show_if_rental').show(); } 
                else { $('.show_if_rental').hide(); }
            }).change();
        });
    </script>
    <?php
}

// -----------------------------------------
// Frontend: CSS & Layout Overrides
// -----------------------------------------

add_action( 'wp_head', 'rp_add_theme_styles' );

function rp_add_theme_styles() {
    if ( ! is_product() ) return;
    ?>
    <style>
        /* Astra specific fix */
        .ast-shipping-text { display: none !important; }

        /* Flex layout for cart form alignment */
        form.cart {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: end !important;
            gap: 15px !important;
        }

        /* Force date picker wrapper to full width top row */
        .rp-rental-wrapper {
            width: 100% !important;     
            flex-basis: 100% !important; 
            margin-bottom: 5px !important;
        }

        /* Quantity input styling */
        .quantity {
            margin-right: 0 !important; 
            display: flex !important;
        }

        .quantity .qty {
            height: 52px !important; 
            min-height: 52px !important;
            border: 1px solid #ccc !important;
            padding: 0 10px !important;
            font-size: 16px !important;
            width: 80px !important; 
            text-align: center;
        }

        /* Submit button styling */
        button.single_add_to_cart_button {
            height: 52px !important; 
            min-height: 52px !important;
            background-color: #EFE9D8 !important; 
            color: #222 !important;
            border: 2px solid #222 !important;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 0 40px !important;
            line-height: 1 !important; 
            border-radius: 0 !important;
            flex-grow: 1; 
            max-width: 400px;
        }

        button.single_add_to_cart_button:hover {
            background-color: #222 !important;
            color: #EFE9D8 !important;
        }

        @media (max-width: 600px) {
            form.cart { flex-direction: column; }
            .quantity, button.single_add_to_cart_button {
                width: 100% !important;
                max-width: 100% !important;
            }
            .quantity .qty { width: 100% !important; }
        }
    </style>
    <?php
}

// -----------------------------------------
// Frontend: Date & Fulfillment Inputs
// -----------------------------------------

add_filter( 'woocommerce_product_single_add_to_cart_text', 'rp_custom_btn_text', 10, 2 );
add_filter( 'woocommerce_product_add_to_cart_text', 'rp_custom_btn_text', 10, 2 );

function rp_custom_btn_text( $text, $product ) {
    if ( 'yes' === get_post_meta( $product->get_id(), '_is_rental', true ) ) {
        return __( 'RENT NOW', 'wc-rental-product' ); 
    }
    return $text;
}

add_action( 'woocommerce_before_add_to_cart_button', 'rp_display_rental_options' );

function rp_display_rental_options() {
    global $product;
    if ( 'yes' !== get_post_meta( $product->get_id(), '_is_rental', true ) ) return;

    $today = date( 'Y-m-d' );
    $delivery_fee = (float) get_post_meta( $product->get_id(), '_rental_delivery_fee', true );
    $currency_symbol = get_woocommerce_currency_symbol();

    echo '<div class="rp-rental-wrapper" style="margin-bottom: 20px; padding: 20px; background: #fff; border: 1px solid #e5e5e5;">';
    
    // Date Pickers
    echo '<div class="rp-field-group" style="margin-bottom: 15px;">';
    echo '<label for="rp_start_date" style="display:block; font-weight:700; margin-bottom:5px; font-size:13px; text-transform:uppercase;">' . __( 'START DATE', 'wc-rental-product' ) . ' <span class="required">*</span></label>';
    echo '<input type="date" id="rp_start_date" name="rp_start_date" class="input-text" required min="' . $today . '" style="width:100%; margin-bottom:15px; padding:12px; border:1px solid #ccc; font-size:14px;">';
    
    echo '<label for="rp_end_date" style="display:block; font-weight:700; margin-bottom:5px; font-size:13px; text-transform:uppercase;">' . __( 'END DATE', 'wc-rental-product' ) . ' <span class="required">*</span></label>';
    echo '<input type="date" id="rp_end_date" name="rp_end_date" class="input-text" required min="' . $today . '" style="width:100%; padding:12px; border:1px solid #ccc; font-size:14px;">';
    echo '</div>';

    // Fulfillment Radio
    echo '<div class="rp-fulfillment-group" style="margin-top: 20px; border-top:1px solid #eee; padding-top:15px;">';
    echo '<label style="display:block; font-weight:700; margin-bottom:10px; font-size:13px; text-transform:uppercase;">' . __( 'HOW DO YOU WANT TO GET IT?', 'wc-rental-product' ) . '</label>';
    
    echo '<label style="display:block; margin-bottom: 8px; cursor:pointer; font-size:14px;">';
    echo '<input type="radio" name="rp_fulfillment" value="pickup" checked style="margin-right:8px;"> ' . __( 'I will pick it up (Free)', 'wc-rental-product' );
    echo '</label>';

    $del_text = ($delivery_fee > 0) ? 'Delivery (+' . $currency_symbol . $delivery_fee . ' flat fee)' : 'Delivery';
    echo '<label style="display:block; cursor:pointer; font-size:14px;">';
    echo '<input type="radio" name="rp_fulfillment" value="delivery" style="margin-right:8px;"> ' . $del_text;
    echo '</label>';

    echo '</div>'; 
    echo '</div>'; 
}

// -----------------------------------------
// Validation & Cart Data
// -----------------------------------------

add_filter( 'woocommerce_add_to_cart_validation', 'rp_validate_rental', 10, 3 );

function rp_validate_rental( $passed, $product_id, $quantity ) {
    if ( 'yes' !== get_post_meta( $product_id, '_is_rental', true ) ) return $passed;

    if ( empty( $_POST['rp_start_date'] ) || empty( $_POST['rp_end_date'] ) ) {
        wc_add_notice( __( 'Please select a Start Date and End Date.', 'wc-rental-product' ), 'error' );
        return false;
    }
    
    $start_date = sanitize_text_field( $_POST['rp_start_date'] );
    $end_date   = sanitize_text_field( $_POST['rp_end_date'] );
    $today = date( 'Y-m-d' );

    // Date Logic Checks
    if ( $end_date < $start_date ) {
         wc_add_notice( __( 'End date cannot be before start date.', 'wc-rental-product' ), 'error' );
         return false;
    }
    if ( $start_date < $today ) {
        wc_add_notice( __( 'You cannot select a start date in the past.', 'wc-rental-product' ), 'error' );
        return false;
    }
    
    // DB Availability Check
    if ( ! rp_check_availability( $product_id, $start_date, $end_date ) ) {
        wc_add_notice( __( 'Sorry, this item is already rented out for the selected dates.', 'wc-rental-product' ), 'error' );
        return false;
    }
    return $passed;
}

// Check against existing orders to prevent double booking
function rp_check_availability( $product_id, $start_date, $end_date ) {
    global $wpdb;
    
    $order_items = $wpdb->get_col( $wpdb->prepare( "SELECT order_item_id FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE meta_key = '_product_id' AND meta_value = %d", $product_id ) );
    
    if ( empty( $order_items ) ) return true;

    $items_string = implode( ',', $order_items );
    
    // Get start/end meta for these items
    $bookings = $wpdb->get_results( "SELECT order_item_id, meta_key, meta_value FROM {$wpdb->prefix}woocommerce_order_itemmeta WHERE order_item_id IN ($items_string) AND (meta_key = 'Start Date' OR meta_key = 'End Date')" );

    $booked_ranges = array();
    foreach ( $bookings as $row ) {
        if ( ! isset( $booked_ranges[ $row->order_item_id ] ) ) $booked_ranges[ $row->order_item_id ] = array();
        if ( $row->meta_key === 'Start Date' ) $booked_ranges[ $row->order_item_id ]['start'] = $row->meta_value;
        if ( $row->meta_key === 'End Date' )   $booked_ranges[ $row->order_item_id ]['end']   = $row->meta_value;
    }

    foreach ( $booked_ranges as $item_id => $dates ) {
        if ( ! isset( $dates['start'] ) || ! isset( $dates['end'] ) ) continue;
        
        // Verify order status is valid
        $order_id = $wpdb->get_var( $wpdb->prepare( "SELECT order_id FROM {$wpdb->prefix}woocommerce_order_items WHERE order_item_id = %d", $item_id ) );
        $order = wc_get_order( $order_id );
        
        if ( ! $order || $order->has_status( array( 'cancelled', 'refunded', 'failed', 'trash' ) ) ) continue;
        
        // Date overlap logic
        if ( $start_date <= $dates['end'] && $end_date >= $dates['start'] ) return false; 
    }
    return true;
}

add_filter( 'woocommerce_add_cart_item_data', 'rp_add_rental_data_to_cart', 10, 2 );

function rp_add_rental_data_to_cart( $cart_item_data, $product_id ) {
    if ( isset( $_POST['rp_start_date'] ) ) $cart_item_data['rp_start_date'] = sanitize_text_field( $_POST['rp_start_date'] );
    if ( isset( $_POST['rp_end_date'] ) ) $cart_item_data['rp_end_date'] = sanitize_text_field( $_POST['rp_end_date'] );
    if ( isset( $_POST['rp_fulfillment'] ) ) $cart_item_data['rp_fulfillment'] = sanitize_text_field( $_POST['rp_fulfillment'] );
    
    // Create unique key to separate cart items with different dates
    if ( isset( $cart_item_data['rp_start_date'] ) ) {
        $cart_item_data['unique_key'] = md5( $cart_item_data['rp_start_date'] . $cart_item_data['rp_end_date'] . ( isset($cart_item_data['rp_fulfillment']) ? $cart_item_data['rp_fulfillment'] : '' ) );
    }
    return $cart_item_data;
}

add_filter( 'woocommerce_get_item_data', 'rp_display_cart_meta', 10, 2 );

function rp_display_cart_meta( $item_data, $cart_item ) {
    if ( isset( $cart_item['rp_start_date'] ) ) $item_data[] = array( 'key' => 'Start Date', 'value' => $cart_item['rp_start_date'] );
    if ( isset( $cart_item['rp_end_date'] ) ) $item_data[] = array( 'key' => 'End Date', 'value' => $cart_item['rp_end_date'] );
    if ( isset( $cart_item['rp_fulfillment'] ) ) $item_data[] = array( 'key' => 'Method', 'value' => ($cart_item['rp_fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup') );
    return $item_data;
}

add_action( 'woocommerce_checkout_create_order_line_item', 'rp_save_order_meta', 10, 4 );

function rp_save_order_meta( $item, $cart_item_key, $values, $order ) {
    if ( isset( $values['rp_start_date'] ) ) $item->add_meta_data( 'Start Date', $values['rp_start_date'] );
    if ( isset( $values['rp_end_date'] ) ) $item->add_meta_data( 'End Date', $values['rp_end_date'] );
    if ( isset( $values['rp_fulfillment'] ) ) $item->add_meta_data( 'Method', ($values['rp_fulfillment'] === 'delivery' ? 'Delivery' : 'Pickup') );
}

// -----------------------------------------
// Pricing Calculation Engine
// -----------------------------------------

add_action( 'woocommerce_before_calculate_totals', 'rp_calculate_price', 10, 1 );

function rp_calculate_price( $cart ) {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;

    foreach ( $cart->get_cart() as $cart_item ) {
        if ( isset( $cart_item['rp_start_date'] ) && isset( $cart_item['rp_end_date'] ) ) {
            
            $product_id = $cart_item['product_id'];
            $quantity   = $cart_item['quantity']; 
            $start = strtotime( $cart_item['rp_start_date'] );
            $end   = strtotime( $cart_item['rp_end_date'] );
            
            // Inclusive Days (+1)
            $days  = round( ($end - $start) / ( 60 * 60 * 24 ) ) + 1;
            if ( $days < 1 ) $days = 1;

            $product = $cart_item['data'];
            $base_price = $product->get_price();
            
            $total_fees = 0;
            $security_fee = (float) get_post_meta( $product_id, '_rental_security_fee', true );
            if ( $security_fee > 0 ) $total_fees += $security_fee;

            if ( isset( $cart_item['rp_fulfillment'] ) && 'delivery' === $cart_item['rp_fulfillment'] ) {
                $delivery_fee = (float) get_post_meta( $product_id, '_rental_delivery_fee', true );
                if ( $delivery_fee > 0 ) $total_fees += $delivery_fee;
            }

            // Distribute fees across Quantity so they apply once per line item
            $fee_per_unit = 0;
            if ( $quantity > 0 ) {
                $fee_per_unit = $total_fees / $quantity;
            }

            $final_unit_price = ($base_price * $days) + $fee_per_unit;
            $cart_item['data']->set_price( $final_unit_price );
        }
    }
}

// -----------------------------------------
// JS: Real-time Frontend Calc
// -----------------------------------------

add_action( 'wp_footer', 'rp_render_calculator_script' );

function rp_render_calculator_script() {
    if ( ! is_product() ) return;
    
    global $product;
    if ( 'yes' !== get_post_meta( $product->get_id(), '_is_rental', true ) ) return;

    $base_price = (float) $product->get_price();
    $sec_fee    = (float) get_post_meta( $product->get_id(), '_rental_security_fee', true );
    $del_fee    = (float) get_post_meta( $product->get_id(), '_rental_delivery_fee', true );

    $currency_symbol = get_woocommerce_currency_symbol();
    $currency_pos    = get_option( 'woocommerce_currency_pos' ); 
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        
        var basePrice   = <?php echo $base_price ?: 0; ?>;
        var securityFee = <?php echo $sec_fee ?: 0; ?>;
        var deliveryFee = <?php echo $del_fee ?: 0; ?>;
        var currencySymbol = "<?php echo esc_js( $currency_symbol ); ?>";
        var currencyPos    = "<?php echo esc_js( $currency_pos ); ?>";

        function updateRentalPrice() {
            var startDateVal = $('#rp_start_date').val();
            var endDateVal = $('#rp_end_date').val();
            var method = $('input[name="rp_fulfillment"]:checked').val();
            
            var qty = parseInt( $('form.cart input[name="quantity"]').val() );
            if(isNaN(qty) || qty < 1) qty = 1;

            if ( startDateVal && endDateVal ) {
                var start = new Date(startDateVal);
                var end = new Date(endDateVal);
                
                var diffDays = Math.ceil((end - start) / (1000 * 60 * 60 * 24)) + 1; 
                if (diffDays < 1) diffDays = 1; 

                // Calc: (Base * Days * Qty) + Flat Fees
                var productTotal = (basePrice * diffDays * qty);
                var feesTotal = securityFee;
                
                if ( method === 'delivery' ) {
                    feesTotal += deliveryFee;
                }
                
                var finalTotal = productTotal + feesTotal;

                // Format display
                var formatted = finalTotal.toFixed(2);
                var priceStr = '';
                if ( currencyPos === 'left' || currencyPos === 'left_space' ) {
                    priceStr = currencySymbol + formatted;
                } else {
                    priceStr = formatted + currencySymbol;
                }

                var priceHtml = '<span class="amount">' + priceStr + '</span> <span style="font-size:0.8em; color:#666;">(Total for ' + qty + ' items, ' + diffDays + ' Days)</span>';
                
                var priceEl = $('.summary.entry-summary .price');
                if (priceEl.length === 0) { priceEl = $('.product .price'); }
                
                priceEl.html( priceHtml );
            }
        }

        $('#rp_start_date, #rp_end_date, input[name="rp_fulfillment"]').on('change', updateRentalPrice);
        $('form.cart input[name="quantity"]').on('change keyup mouseup', updateRentalPrice);
    });
    </script>
    <?php
}

// -----------------------------------------
// Global: Terminology & Cleanups
// -----------------------------------------

add_filter( 'woocommerce_order_button_text', 'rp_custom_order_text' );
function rp_custom_order_text() { return __( 'RENT NOW', 'wc-rental-product' ); }

add_filter( 'gettext', 'rp_translate_strings', 20, 3 );
function rp_translate_strings( $translated_text, $text, $domain ) {
    if ( is_admin() ) return $translated_text;
    switch ( $text ) {
        case 'Proceed to checkout': return __( 'Request for Rental', 'wc-rental-product' );
        case 'Billing details': return __( 'Renter Details', 'wc-rental-product' );
    }
    return $translated_text;
}

add_filter( 'wc_add_to_cart_message_html', 'rp_custom_add_to_cart_message', 10, 2 );
function rp_custom_add_to_cart_message( $message, $products ) {
    $message = str_replace( '>View cart<', '>View Rental List<', $message );
    $message = str_replace( '>View Cart<', '>View Rental List<', $message );
    $message = str_replace( 'added to your cart', 'added to your rental list', $message );
    return $message;
}

add_action( 'woocommerce_cart_is_empty', 'rp_custom_empty_cart_message', 1 ); 
function rp_custom_empty_cart_message() {
    remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );
    add_action( 'woocommerce_cart_is_empty', 'rp_render_empty_rental_message', 10 );
}
function rp_render_empty_rental_message() {
    echo '<p class="cart-empty woocommerce-info">' . __( 'Your rental list is currently empty.', 'wc-rental-product' ) . '</p>';
}

add_filter( 'woocommerce_checkout_fields' , 'rp_customize_checkout_fields' );
function rp_customize_checkout_fields( $fields ) {
    $fields['billing']['billing_first_name']['label'] = __( 'Renter First Name', 'wc-rental-product' );
    unset( $fields['shipping'] ); 
    return $fields;
}