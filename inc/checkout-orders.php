<?php
/**
 * Checkout & Order Placement Processing Module
 * Garden Basket Hub
 */

if (!defined('ABSPATH'))
    exit;

/**
 * AJAX: Place Order Handler
 */
function gbh_ajax_place_order()
{
    check_ajax_referer('gbh_cart_nonce', 'nonce');

    $cart_data = gbh_get_cart_data();
    if (empty($cart_data['items'])) {
        wp_send_json_error(array('message' => 'Your bag is empty!'));
    }

    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
    $address = isset($_POST['address']) ? sanitize_text_field($_POST['address']) : '';
    $landmark = isset($_POST['landmark']) ? sanitize_text_field($_POST['landmark']) : '';
    $city = isset($_POST['city']) ? sanitize_text_field($_POST['city']) : '';
    $state = isset($_POST['state']) ? sanitize_text_field($_POST['state']) : 'Rajasthan';
    $pincode = isset($_POST['pincode']) ? preg_replace('/\D/', '', sanitize_text_field($_POST['pincode'])) : '';
    $delivery_slot = isset($_POST['delivery_slot']) ? sanitize_text_field($_POST['delivery_slot']) : '';
    $payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : 'UPI / Razorpay';

    if (empty($email) || empty($phone) || empty($first_name) || empty($address) || empty($city) || strlen($pincode) !== 6) {
        wp_send_json_error(array('message' => 'Please fill in all required contact, city, state, address, and 6-digit pincode fields.'));
    }

    // Ensure shipping quote is populated even if PHP session reset cleanly after payment
    if (empty($cart_data['shipping_calculated']) && function_exists('gbh_shiprocket_calculate_cart_rate')) {
        $rate_res = gbh_shiprocket_calculate_cart_rate($pincode, array(
            'weight'  => $cart_data['total_weight_kg'],
            'length'  => $cart_data['package_length'],
            'breadth' => $cart_data['package_breadth'],
            'height'  => $cart_data['package_height'],
        ), array(
            'address' => $address,
            'city'    => $city,
            'state'   => $state,
        ));
        if (!empty($rate_res['success'])) {
            $quote = array(
                'cart_signature'    => function_exists('gbh_get_cart_signature') ? gbh_get_cart_signature() : '',
                'serviceable'       => true,
                'pincode'           => $pincode,
                'shipping_fee'      => intval($rate_res['shipping_fee']),
                'courier_id'        => intval($rate_res['courier_id']),
                'courier_name'      => $rate_res['courier_name'],
                'eta_label'         => $rate_res['eta_label'],
                'chargeable_weight' => floatval($rate_res['chargeable_weight']),
                'is_hyperlocal'     => !empty($rate_res['is_hyperlocal']),
                'lat_to'            => isset($rate_res['lat_to']) ? $rate_res['lat_to'] : '',
                'long_to'           => isset($rate_res['long_to']) ? $rate_res['long_to'] : '',
            );
            $cart_data = gbh_get_cart_data($quote);
        }
    }

    // CR §5.2: Checkout Guard for Saplings
    if (function_exists('gbh_cart_has_saplings') && gbh_cart_has_saplings()) {
        $is_jaipur_city = (stripos($city, 'jaipur') !== false);
        $is_jaipur_pin  = preg_match('/^(302|303)/', trim($pincode));
        if (!$is_jaipur_city && !$is_jaipur_pin) {
            wp_send_json_error(array(
                'message' => 'Your cart contains live saplings which can only be hand-delivered within Jaipur. Please remove the saplings or provide a Jaipur delivery address to proceed.',
                'is_sapling_restriction' => true
            ));
        }
    }

    // Determine if payment is COD or Online (Razorpay / UPI)
    $is_cod = (strtolower($payment_method) === 'cod' || stripos($payment_method, 'cash') !== false);
    if ($is_cod) {
        wp_send_json_error(array('message' => 'Cash on Delivery is no longer available. All orders must be paid securely online.'));
    }

    // Online Payment Flow (Razorpay / UPI)
    $payment_id = isset($_POST['razorpay_payment_id']) ? sanitize_text_field($_POST['razorpay_payment_id']) : '';
    $razorpay_order_id = isset($_POST['razorpay_order_id']) ? sanitize_text_field($_POST['razorpay_order_id']) : '';
    $signature = isset($_POST['razorpay_signature']) ? sanitize_text_field($_POST['razorpay_signature']) : '';

    if (empty($payment_id)) {
        error_log('[GBH Checkout] Error: Online payment chosen but razorpay_payment_id is missing.');
        wp_send_json_error(array('message' => 'Online payment was not completed. Please try again with UPI, Cards, or Net Banking.'));
    }

    $is_tester = function_exists('gbh_is_tester_email') && gbh_is_tester_email($email);
    $order_num = ($is_tester ? 'TEST-' : 'GBH-') . strtoupper(wp_generate_password(6, false));

    error_log('[GBH Checkout] Processing order placement: ' . $order_num . ' | Method: ' . $payment_method . ' | Tester: ' . ($is_tester ? 'YES' : 'NO'));

    // Create Order Post
    $order_title = ($is_tester ? '[TEST ORDER] ' : '') . 'Order ' . $order_num . ' — ' . $first_name . ' ' . $last_name;
    $order_id = wp_insert_post(array(
        'post_type' => 'gbh_order',
        'post_title' => $order_title,
        'post_status' => 'publish',
        'post_content' => ($is_tester ? "--- TEST STAGING ORDER ---\n" : '') . 'Customer Phone: ' . $phone . "\nEmail: " . $email,
    ));

    if (is_wp_error($order_id)) {
        wp_send_json_error(array('message' => 'Failed to process order. Please try again.'));
    }

    // Save Order Meta Data
    $full_name = trim($first_name . ' ' . $last_name);
    update_post_meta($order_id, '_is_test_order', $is_tester ? 'yes' : 'no');
    update_post_meta($order_id, '_gbh_order_num', $order_num);
    update_post_meta($order_id, '_gbh_email', $email);
    update_post_meta($order_id, '_gbh_phone', $phone);
    update_post_meta($order_id, '_gbh_customer_name', $full_name);
    update_post_meta($order_id, '_gbh_address', $address);
    update_post_meta($order_id, '_gbh_landmark', $landmark);
    update_post_meta($order_id, '_gbh_city', $city);
    update_post_meta($order_id, '_gbh_state', $state);
    update_post_meta($order_id, '_gbh_pincode', $pincode);
    update_post_meta($order_id, '_gbh_delivery_slot', $delivery_slot);
    update_post_meta($order_id, '_gbh_payment_method', $payment_method);
    update_post_meta($order_id, '_gbh_total_amount', $cart_data['total']);
    update_post_meta($order_id, '_gbh_order_items', json_encode($cart_data['items']));
    update_post_meta($order_id, '_gbh_order_status', $is_tester ? 'Test Processing' : 'Processing');

    // Standardized meta fields for Shiprocket & Email integration
    update_post_meta($order_id, '_customer_name', $full_name);
    update_post_meta($order_id, '_customer_email', $email);
    update_post_meta($order_id, '_customer_phone', $phone);
    update_post_meta($order_id, '_shipping_address', $address . ($landmark ? ' (' . $landmark . ')' : ''));
    update_post_meta($order_id, '_shipping_city', $city);
    update_post_meta($order_id, '_shipping_state', $state);
    update_post_meta($order_id, '_shipping_pincode', $pincode);
    update_post_meta($order_id, '_payment_method', $payment_method);
    update_post_meta($order_id, '_order_items', $cart_data['items']);
    update_post_meta($order_id, '_order_subtotal', $cart_data['subtotal']);
    update_post_meta($order_id, '_delivery_fee', $cart_data['delivery_fee']);
    update_post_meta($order_id, '_order_discount', $cart_data['discount']);
    update_post_meta($order_id, '_order_total', $cart_data['total']);
    update_post_meta($order_id, '_shipping_weight_kg', $cart_data['chargeable_weight_kg']);
    update_post_meta($order_id, '_shipping_length', $cart_data['package_length']);
    update_post_meta($order_id, '_shipping_breadth', $cart_data['package_breadth']);
    update_post_meta($order_id, '_shipping_height', $cart_data['package_height']);
    update_post_meta($order_id, '_shiprocket_courier_id', $cart_data['shipping_courier_id']);
    update_post_meta($order_id, '_shiprocket_courier_name', $cart_data['shipping_courier_name']);
    update_post_meta($order_id, '_shiprocket_eta', $cart_data['shipping_eta']);
    update_post_meta($order_id, '_shiprocket_is_hyperlocal', !empty($cart_data['shipping_is_hyperlocal']) ? 'yes' : 'no');
    update_post_meta($order_id, '_shipping_lat', $cart_data['shipping_lat']);
    update_post_meta($order_id, '_shipping_lng', $cart_data['shipping_lng']);
    update_post_meta($order_id, '_delivery_slot', $delivery_slot);

    update_post_meta($order_id, '_razorpay_payment_id', $payment_id);
    update_post_meta($order_id, '_razorpay_order_id', $razorpay_order_id);
    update_post_meta($order_id, '_razorpay_signature', $signature);
    update_post_meta($order_id, '_gbh_paid_amount', $is_tester ? 1.00 : $cart_data['total']);

        $signature_valid = false;
        if (function_exists('gbh_verify_razorpay_signature')) {
            $signature_valid = gbh_verify_razorpay_signature($razorpay_order_id, $payment_id, $signature);
        }

        if ($signature_valid) {
            update_post_meta($order_id, '_payment_status', 'Paid');
            update_post_meta($order_id, '_signature_verified', 'Yes');
            update_post_meta($order_id, '_gbh_order_status', $is_tester ? 'Test Processing (Paid)' : 'Processing');
            error_log('[GBH Checkout] Payment verified successfully for Order #' . $order_id);

            // Safe to auto-trigger Shiprocket Logistics Order Push for verified paid orders
            if (function_exists('gbh_shiprocket_create_order')) {
                gbh_shiprocket_create_order($order_id);
            }

            // Auto-trigger Customer & Admin Transactional HTML Email Confirmation
            if (function_exists('gbh_send_order_confirmation_email')) {
                gbh_send_order_confirmation_email($order_id);
            }
        } else {
            // Signature verification failed! Prevent logistics push and alert user
            update_post_meta($order_id, '_payment_status', 'Signature Mismatch');
            update_post_meta($order_id, '_signature_verified', 'Failed');
            update_post_meta($order_id, '_gbh_order_status', 'Payment Verification Failed');
            update_post_meta($order_id, '_payment_error', 'Cryptographic signature mismatch. Possible tampering or secret desync.');
            error_log('[GBH Checkout] CRITICAL: Signature verification failed for Order #' . $order_id . ' | Payment ID: ' . $payment_id);

            wp_send_json_error(array(
                'message' => 'Payment verification failed (Signature Mismatch). If your account was debited, please contact our support immediately with Payment Reference: ' . esc_html($payment_id),
                'order_num' => $order_num
            ));
        }

    // Clear Cart & Shipping Quote in Session & Cookie upon successful verification / placement
    $_SESSION['gbh_cart'] = array();
    unset($_SESSION['gbh_discount']);
    unset($_SESSION['gbh_shipping_quote']);
    if (!headers_sent()) {
        setcookie('gbh_cart_cookie', '', time() - 3600, '/');
    }

    $redirect_url = add_query_arg(array(
        'order_id' => $order_id,
        'order_num' => $order_num,
    ), home_url('/thank-you/'));

    error_log('[GBH Checkout] Order complete. Redirecting to: ' . $redirect_url);

    wp_send_json_success(array(
        'message' => 'Order placed successfully!',
        'order_num' => $order_num,
        'redirect_url' => $redirect_url
    ));
}
add_action('wp_ajax_gbh_place_order', 'gbh_ajax_place_order');
add_action('wp_ajax_nopriv_gbh_place_order', 'gbh_ajax_place_order');
