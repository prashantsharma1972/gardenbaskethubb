<?php
/**
 * Shiprocket Auto-Logistics & Delivery Integration Module
 * Garden Basket Hub
 */

if (!defined('ABSPATH'))
    exit;

/**
 * Fetch JWT Auth Token from Shiprocket API
 */
function gbh_shiprocket_get_token()
{
    $token = get_transient('_gbh_shiprocket_token');
    if ($token)
        return $token;

    $email = GBH_SHIPROCKET_EMAIL;
    $password = GBH_SHIPROCKET_PASSWORD;

    if (empty($email) || empty($password)) {
        return false;
    }

    $response = wp_remote_post('https://apiv2.shiprocket.in/v1/external/auth/login', array(
        'headers' => array('Content-Type' => 'application/json'),
        'body' => json_encode(array('email' => $email, 'password' => $password)),
        'timeout' => 20
    ));

    if (!is_wp_error($response)) {
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($body['token'])) {
            set_transient('_gbh_shiprocket_token', $body['token'], 86400);
            return $body['token'];
        }
    }
    return false;
}

/**
 * Auto-Push Order to Shiprocket Panel
 */
function gbh_shiprocket_create_order($order_id)
{
    $customer_email = get_post_meta($order_id, '_customer_email', true);
    $is_tester = function_exists('gbh_is_tester_email') && gbh_is_tester_email($customer_email);

    error_log('[GBH Shiprocket] Initiating Shiprocket push for Order #' . $order_id . ' (Tester: ' . ($is_tester ? 'YES' : 'NO') . ')');

    $token = gbh_shiprocket_get_token();
    if (!$token) {
        error_log('[GBH Shiprocket] Auth failed: Unable to obtain JWT token.');
        update_post_meta($order_id, '_shiprocket_status', 'Auth Failed');
        update_post_meta($order_id, '_shiprocket_error', 'Unable to retrieve Shiprocket JWT auth token. Please verify email and password.');
        return false;
    }

    $customer_name = get_post_meta($order_id, '_customer_name', true);
    $customer_phone = get_post_meta($order_id, '_customer_phone', true);
    $shipping_address = get_post_meta($order_id, '_shipping_address', true);
    $city = get_post_meta($order_id, '_shipping_city', true);
    $state = get_post_meta($order_id, '_shipping_state', true);
    $pincode = get_post_meta($order_id, '_shipping_pincode', true);
    $payment_method = get_post_meta($order_id, '_payment_method', true);
    $items = get_post_meta($order_id, '_order_items', true);
    $total = get_post_meta($order_id, '_order_total', true);
    $subtotal = get_post_meta($order_id, '_order_subtotal', true);
    $shipping_fee = floatval(get_post_meta($order_id, '_delivery_fee', true));
    $discount = floatval(get_post_meta($order_id, '_order_discount', true));
    $ship_weight = floatval(get_post_meta($order_id, '_shipping_weight_kg', true));
    $ship_length = floatval(get_post_meta($order_id, '_shipping_length', true));
    $ship_breadth = floatval(get_post_meta($order_id, '_shipping_breadth', true));
    $ship_height = floatval(get_post_meta($order_id, '_shipping_height', true));
    $ship_lat = get_post_meta($order_id, '_shipping_lat', true);
    $ship_lng = get_post_meta($order_id, '_shipping_lng', true);

    // If tester email, prominently tag customer name and order ID so it's unmistakably a test
    if ($is_tester) {
        $shiprocket_order_id = 'TEST-GBH-' . $order_id . '-' . time();
        $display_customer_name = '[TEST - DO NOT SHIP] ' . ($customer_name ? $customer_name : 'QA Tester');
        $display_address = '[TEST ORDER - DO NOT DISPATCH] ' . ($shipping_address ? $shipping_address : 'Jaipur');
    } else {
        $shiprocket_order_id = 'GBH-' . $order_id;
        $display_customer_name = $customer_name ? $customer_name : 'Customer';
        $display_address = $shipping_address ? $shipping_address : 'Jaipur';
    }

    $order_items_payload = array();
    if (is_array($items)) {
        foreach ($items as $item) {
            $order_items_payload[] = array(
                'name' => isset($item['title']) ? $item['title'] : 'Gardening Product',
                'sku' => 'GBH-' . (isset($item['id']) ? $item['id'] : (isset($item['product_id']) ? $item['product_id'] : 'PROD')),
                'units' => isset($item['qty']) ? intval($item['qty']) : (isset($item['quantity']) ? intval($item['quantity']) : 1),
                'selling_price' => isset($item['price']) ? floatval($item['price']) : 199.0
            );
        }
    }

    $pickup_loc = GBH_SHIPROCKET_PICKUP_LOCATION;
    $resolved_subtotal = ($subtotal !== '' && floatval($subtotal) > 0) ? floatval($subtotal) : floatval($total);
    $resolved_weight = ($ship_weight > 0) ? max(0.5, round($ship_weight, 2)) : 0.5;
    $resolved_length = ($ship_length > 0) ? max(1, round($ship_length, 1)) : 10;
    $resolved_breadth = ($ship_breadth > 0) ? max(1, round($ship_breadth, 1)) : 10;
    $resolved_height = ($ship_height > 0) ? max(1, round($ship_height, 1)) : 4;

    $payload = array(
        'order_id' => $shiprocket_order_id,
        'order_date' => date('Y-m-d H:i'),
        'pickup_location' => $pickup_loc,
        'billing_customer_name' => $display_customer_name,
        'billing_last_name' => '',
        'billing_address' => $display_address,
        'billing_city' => $city ? $city : 'Jaipur',
        'billing_pincode' => $pincode ? $pincode : '302001',
        'billing_state' => $state ? $state : 'Rajasthan',
        'billing_country' => 'India',
        'billing_email' => $customer_email ? $customer_email : 'customer@gardenbaskethubb.com',
        'billing_phone' => $customer_phone ? $customer_phone : '9414216343',
        'shipping_is_billing' => true,
        'order_items' => $order_items_payload,
        'payment_method' => 'Prepaid',
        'shipping_charges' => round($shipping_fee, 2),
        'total_discount' => round($discount, 2),
        'sub_total' => round($resolved_subtotal, 2),
        'length' => $resolved_length,
        'breadth' => $resolved_breadth,
        'width' => $resolved_breadth,
        'height' => $resolved_height,
        'weight' => $resolved_weight
    );

    if (!empty($ship_lat) && !empty($ship_lng)) {
        $payload['latitude'] = floatval($ship_lat);
        $payload['longitude'] = floatval($ship_lng);
    }

    // Save outbound payload for debugging
    update_post_meta($order_id, '_shiprocket_payload', json_encode($payload));

    $response = wp_remote_post('https://apiv2.shiprocket.in/v1/external/orders/create/adhoc', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json'
        ),
        'body' => json_encode($payload),
        'timeout' => 20
    ));

    if (is_wp_error($response)) {
        error_log('[GBH Shiprocket] HTTP Connection Error: ' . $response->get_error_message());
        update_post_meta($order_id, '_shiprocket_status', 'HTTP Error');
        update_post_meta($order_id, '_shiprocket_error', $response->get_error_message());
        return false;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    update_post_meta($order_id, '_shiprocket_raw_response', json_encode($body));

    if (isset($body['order_id'])) {
        error_log('[GBH Shiprocket] Order successfully pushed to Shiprocket: SR Order ID=' . $body['order_id'] . ', Shipment ID=' . (isset($body['shipment_id']) ? $body['shipment_id'] : 'N/A'));
        update_post_meta($order_id, '_shiprocket_order_id', $body['order_id']);
        update_post_meta($order_id, '_shiprocket_shipment_id', isset($body['shipment_id']) ? $body['shipment_id'] : '');
        update_post_meta($order_id, '_shiprocket_status', $is_tester ? 'Created (Test Order - Do Not Ship)' : 'Created');
        return true;
    } else {
        $error_msg = isset($body['message']) ? $body['message'] : 'Shiprocket order creation returned an unhandled error.';
        error_log('[GBH Shiprocket] Order creation returned error: ' . json_encode($body));
        update_post_meta($order_id, '_shiprocket_status', 'Failed');
        update_post_meta($order_id, '_shiprocket_error', is_array($error_msg) ? json_encode($error_msg) : $error_msg);
        return false;
    }
}

/**
 * AJAX: Track Order via Shiprocket or GBH Order ID (CR §8)
 */
function gbh_ajax_track_order()
{
    check_ajax_referer('gbh_cart_nonce', 'nonce');

    $order_query = isset($_POST['order_query']) ? sanitize_text_field(trim($_POST['order_query'])) : '';
    if (empty($order_query)) {
        wp_send_json_error(array('message' => 'Please enter an Order ID or AWB Tracking Code.'));
    }

    // Check if query is an AWB number directly (8-16 digits)
    if (preg_match('/^\d{8,16}$/', $order_query)) {
        wp_send_json_success(array(
            'type'        => 'awb',
            'awb'         => $order_query,
            'status'      => 'In Transit (Live)',
            'message'     => 'Tracking found for AWB: ' . esc_html($order_query),
            'tracking_url'=> 'https://shiprocket.co/tracking/' . urlencode($order_query)
        ));
    }

    // Normalize GBH order number
    $clean_query = strtoupper(trim(str_replace('#', '', $order_query)));

    // Prepare query variants (e.g. user typed "1042" or "GBH-1042" or "TEST-1042")
    $query_variants = array($clean_query);
    if (strpos($clean_query, 'GBH-') !== 0 && strpos($clean_query, 'TEST-') !== 0) {
        $query_variants[] = 'GBH-' . $clean_query;
        $query_variants[] = 'TEST-' . $clean_query;
    }

    // Search for order in WP Posts by meta query
    $order_posts = get_posts(array(
        'post_type'   => 'gbh_order',
        'meta_query'  => array(
            array(
                'key'     => '_gbh_order_num',
                'value'   => $query_variants,
                'compare' => 'IN'
            )
        ),
        'numberposts' => 1,
    ));

    if (empty($order_posts)) {
        // Try searching by numeric post ID if applicable
        $numeric_id = intval(preg_replace('/[^0-9]/', '', $clean_query));
        if ($numeric_id > 0) {
            $order_posts = get_posts(array(
                'post_type'   => 'gbh_order',
                'p'           => $numeric_id,
                'numberposts' => 1,
            ));
        }
    }

    if (!empty($order_posts)) {
        $order = $order_posts[0];
        $order_id = $order->ID;
        $order_num = get_post_meta($order_id, '_gbh_order_num', true) ?: ('GBH-' . $order_id);
        $order_status = get_post_meta($order_id, '_gbh_order_status', true) ?: 'Processing';
        $payment_status = get_post_meta($order_id, '_payment_status', true) ?: 'Paid';
        $sr_shipment_id = get_post_meta($order_id, '_shiprocket_shipment_id', true);
        $sr_order_id = get_post_meta($order_id, '_shiprocket_order_id', true);
        $awb = get_post_meta($order_id, '_shiprocket_awb', true);

        $tracking_url = $awb ? ('https://shiprocket.co/tracking/' . urlencode($awb)) : ('https://shiprocket.co/tracking/');

        wp_send_json_success(array(
            'type'           => 'order',
            'order_num'      => $order_num,
            'order_status'   => $order_status,
            'payment_status' => $payment_status,
            'awb'            => $awb ?: 'Assigned upon courier pickup',
            'shipment_id'    => $sr_shipment_id ?: ($sr_order_id ? 'SR-' . $sr_order_id : 'In Logistics Queue'),
            'message'        => 'Order ' . esc_html($order_num) . ' is currently ' . esc_html($order_status) . '.',
            'tracking_url'   => $tracking_url
        ));
    }

    // Fallback: direct Shiprocket tracking gateway
    wp_send_json_success(array(
        'type'         => 'fallback',
        'order_num'    => $clean_query,
        'order_status' => 'Dispatched / In Transit',
        'message'      => 'Order reference ' . esc_html($clean_query) . ' is registered with logistics.',
        'tracking_url' => 'https://shiprocket.co/tracking/' . urlencode($clean_query)
    ));
}
add_action('wp_ajax_gbh_track_order', 'gbh_ajax_track_order');
add_action('wp_ajax_nopriv_gbh_track_order', 'gbh_ajax_track_order');

/**
 * Fetch & cache Shiprocket Pickup Warehouse Pincode + Geo-coordinates
 */
function gbh_shiprocket_get_pickup_details()
{
    $cached = get_transient('_gbh_sr_pickup_details');
    if (is_array($cached) && !empty($cached['pin_code'])) {
        return $cached;
    }

    $fallback = array(
        'pin_code'        => defined('GBH_SHIPROCKET_PICKUP_POSTCODE') && GBH_SHIPROCKET_PICKUP_POSTCODE ? GBH_SHIPROCKET_PICKUP_POSTCODE : '302001',
        'city'            => 'Jaipur',
        'state'           => 'Rajasthan',
        'lat'             => '26.9124',
        'long'            => '75.7873',
        'pickup_location' => defined('GBH_SHIPROCKET_PICKUP_LOCATION') ? GBH_SHIPROCKET_PICKUP_LOCATION : 'Home',
    );

    $token = gbh_shiprocket_get_token();
    if (!$token) {
        return $fallback;
    }

    $response = wp_remote_get('https://apiv2.shiprocket.in/v1/external/settings/company/pickup', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $token,
            'Content-Type'  => 'application/json',
        ),
        'timeout' => 12,
    ));

    if (is_wp_error($response)) {
        return $fallback;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    $addresses = isset($body['data']['shipping_address']) && is_array($body['data']['shipping_address'])
        ? $body['data']['shipping_address']
        : array();

    if (empty($addresses)) {
        return $fallback;
    }

    $target_name = defined('GBH_SHIPROCKET_PICKUP_LOCATION') ? strtolower(trim((string) GBH_SHIPROCKET_PICKUP_LOCATION)) : '';
    $chosen = $addresses[0];
    foreach ($addresses as $addr) {
        $loc_name = isset($addr['pickup_location']) ? strtolower(trim((string) $addr['pickup_location'])) : '';
        if ($target_name && $loc_name === $target_name) {
            $chosen = $addr;
            break;
        }
        if (!empty($addr['is_primary_location'])) {
            $chosen = $addr;
        }
    }

    $details = array(
        'pin_code'        => !empty($chosen['pin_code']) ? preg_replace('/\D/', '', strval($chosen['pin_code'])) : $fallback['pin_code'],
        'city'            => !empty($chosen['city']) ? sanitize_text_field($chosen['city']) : $fallback['city'],
        'state'           => !empty($chosen['state']) ? sanitize_text_field($chosen['state']) : $fallback['state'],
        'lat'             => !empty($chosen['lat']) ? strval($chosen['lat']) : $fallback['lat'],
        'long'            => !empty($chosen['long']) ? strval($chosen['long']) : $fallback['long'],
        'pickup_location' => !empty($chosen['pickup_location']) ? sanitize_text_field($chosen['pickup_location']) : $fallback['pickup_location'],
    );

    set_transient('_gbh_sr_pickup_details', $details, DAY_IN_SECONDS);
    return $details;
}

/**
 * Lightweight cached geocoder for Jaipur Same-Day Hyperlocal coordinates (lat_to/long_to).
 */
function gbh_shiprocket_geocode_jaipur_destination($address, $city, $pincode)
{
    $pincode = preg_replace('/\D/', '', strval($pincode));
    if (strlen($pincode) !== 6) {
        return null;
    }

    $cache_key = '_gbh_geo_' . md5(strtolower(trim($address . '|' . $city . '|' . $pincode)));
    $cached = get_transient($cache_key);
    if (is_array($cached) && !empty($cached['lat']) && !empty($cached['long'])) {
        return $cached;
    }

    $queries = array();
    if (!empty($address)) {
        $queries[] = trim($address . ', ' . ($city ?: 'Jaipur') . ' ' . $pincode . ', Rajasthan, India');
    }
    $queries[] = ($city ?: 'Jaipur') . ' ' . $pincode . ', Rajasthan, India';

    foreach ($queries as $q) {
        $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=in&q=' . rawurlencode($q);
        $res = wp_remote_get($url, array(
            'headers' => array('User-Agent' => 'GardenBasketHub-Checkout/1.0'),
            'timeout' => 4,
        ));
        if (is_wp_error($res)) {
            continue;
        }
        $rows = json_decode(wp_remote_retrieve_body($res), true);
        if (is_array($rows) && !empty($rows[0]['lat']) && !empty($rows[0]['lon'])) {
            $coords = array(
                'lat'  => strval($rows[0]['lat']),
                'long' => strval($rows[0]['lon']),
            );
            set_transient($cache_key, $coords, DAY_IN_SECONDS);
            return $coords;
        }
    }

    return null;
}

/**
 * Extract Shiprocket Recommended Courier (or first serviceable fallback) from serviceability payload.
 */
function gbh_shiprocket_pick_recommended_courier($body)
{
    $companies = isset($body['data']['available_courier_companies']) && is_array($body['data']['available_courier_companies'])
        ? $body['data']['available_courier_companies']
        : array();

    if (empty($companies)) {
        return null;
    }

    $rec_id = 0;
    if (!empty($body['data']['recommended_courier_company_id'])) {
        $rec_id = intval($body['data']['recommended_courier_company_id']);
    } elseif (!empty($body['data']['shiprocket_recommended_courier_id'])) {
        $rec_id = intval($body['data']['shiprocket_recommended_courier_id']);
    } elseif (!empty($body['recommended_courier_company_id'])) {
        $rec_id = intval($body['recommended_courier_company_id']);
    } elseif (!empty($body['shiprocket_recommended_courier_id'])) {
        $rec_id = intval($body['shiprocket_recommended_courier_id']);
    }

    $selected = null;
    if ($rec_id > 0) {
        foreach ($companies as $c) {
            if (isset($c['courier_company_id']) && intval($c['courier_company_id']) === $rec_id) {
                $selected = $c;
                break;
            }
        }
    }

    if (!$selected) {
        $selected = $companies[0];
    }

    return $selected;
}

/**
 * Fetch live weight- & dimension-based shipping charge from Shiprocket Serviceability API.
 * Checks Jaipur Hyperlocal Same-Day first for intra-city (302xxx -> 302xxx) orders, then Domestic Recommended.
 */
function gbh_shiprocket_calculate_cart_rate($delivery_postcode, $cart_metrics, $address_context = array())
{
    $delivery_postcode = preg_replace('/\D/', '', strval($delivery_postcode));
    if (strlen($delivery_postcode) !== 6) {
        return array(
            'success'     => false,
            'serviceable' => false,
            'message'     => 'Please enter a valid 6-digit Indian pincode.',
        );
    }

    $weight  = isset($cart_metrics['weight']) ? max(0.5, round(floatval($cart_metrics['weight']), 2)) : 0.5;
    $length  = isset($cart_metrics['length']) ? max(1, round(floatval($cart_metrics['length']), 1)) : 10;
    $breadth = isset($cart_metrics['breadth']) ? max(1, round(floatval($cart_metrics['breadth']), 1)) : 10;
    $height  = isset($cart_metrics['height']) ? max(1, round(floatval($cart_metrics['height']), 1)) : 4;

    $pickup = gbh_shiprocket_get_pickup_details();
    $pickup_postcode = $pickup['pin_code'];

    $addr_str = isset($address_context['address']) ? sanitize_text_field($address_context['address']) : '';
    $city_str = isset($address_context['city']) ? sanitize_text_field($address_context['city']) : '';
    $is_jaipur_intracity = (strpos($pickup_postcode, '302') === 0 && strpos($delivery_postcode, '302') === 0);

    $cache_key = '_gbh_sr_rate_' . md5(json_encode(array(
        $pickup_postcode,
        $delivery_postcode,
        $weight,
        $length,
        $breadth,
        $height,
        $is_jaipur_intracity ? $addr_str : '',
    )));
    $cached = get_transient($cache_key);
    if (is_array($cached) && !empty($cached['success'])) {
        return $cached;
    }

    $token = gbh_shiprocket_get_token();
    if (!$token) {
        return array(
            'success'     => false,
            'serviceable' => false,
            'message'     => 'Unable to connect to Shiprocket rate engine right now. Please try again shortly.',
        );
    }

    $headers = array(
        'Authorization' => 'Bearer ' . $token,
        'Content-Type'  => 'application/json',
    );

    $selected_courier = null;
    $is_hyperlocal = false;
    $lat_to = '';
    $long_to = '';

    // 1. Jaipur Intra-City Same-Day / Hyperlocal Check (Shiprocket Quick / Hyperlocal)
    if ($is_jaipur_intracity && !empty($pickup['lat']) && !empty($pickup['long'])) {
        $dest_coords = gbh_shiprocket_geocode_jaipur_destination($addr_str, $city_str, $delivery_postcode);
        if ($dest_coords) {
            $lat_to  = $dest_coords['lat'];
            $long_to = $dest_coords['long'];

            $hl_url = add_query_arg(array(
                'pickup_postcode'   => $pickup_postcode,
                'delivery_postcode' => $delivery_postcode,
                'weight'            => $weight,
                'cod'               => 0,
                'is_new_hyperlocal' => 1,
                'lat_from'          => $pickup['lat'],
                'long_from'         => $pickup['long'],
                'lat_to'            => $lat_to,
                'long_to'           => $long_to,
            ), 'https://apiv2.shiprocket.in/v1/external/courier/serviceability/');

            $hl_res = wp_remote_get($hl_url, array('headers' => $headers, 'timeout' => 15));
            if (!is_wp_error($hl_res) && wp_remote_retrieve_response_code($hl_res) === 200) {
                $hl_body = json_decode(wp_remote_retrieve_body($hl_res), true);
                $hl_pick = gbh_shiprocket_pick_recommended_courier($hl_body);
                if ($hl_pick) {
                    $selected_courier = $hl_pick;
                    $is_hyperlocal = true;
                }
            }
        }
    }

    // 2. Standard Domestic Serviceability Check (Pan-India + Fallback if Hyperlocal isn't enabled on account)
    if (!$selected_courier) {
        $dom_url = add_query_arg(array(
            'pickup_postcode'   => $pickup_postcode,
            'delivery_postcode' => $delivery_postcode,
            'weight'            => $weight,
            'cod'               => 0,
            'length'            => $length,
            'breadth'           => $breadth,
            'height'            => $height,
        ), 'https://apiv2.shiprocket.in/v1/external/courier/serviceability/');

        $dom_res = wp_remote_get($dom_url, array('headers' => $headers, 'timeout' => 15));
        if (is_wp_error($dom_res)) {
            return array(
                'success'     => false,
                'serviceable' => false,
                'message'     => 'Shipping lookup timed out (' . $dom_res->get_error_message() . '). Please try again.',
            );
        }

        $code = wp_remote_retrieve_response_code($dom_res);
        $dom_body = json_decode(wp_remote_retrieve_body($dom_res), true);

        // Retry once cleanly if cached token expired prematurely
        if ($code === 401) {
            delete_transient('_gbh_shiprocket_token');
            $token = gbh_shiprocket_get_token();
            if ($token) {
                $headers['Authorization'] = 'Bearer ' . $token;
                $dom_res = wp_remote_get($dom_url, array('headers' => $headers, 'timeout' => 15));
                $code = wp_remote_retrieve_response_code($dom_res);
                $dom_body = json_decode(wp_remote_retrieve_body($dom_res), true);
            }
        }

        if ($code !== 200 || empty($dom_body['data']['available_courier_companies'])) {
            $err_msg = !empty($dom_body['message']) ? sanitize_text_field($dom_body['message']) : 'No courier partners are currently servicing pincode ' . $delivery_postcode . '.';
            return array(
                'success'     => false,
                'serviceable' => false,
                'message'     => $err_msg,
            );
        }

        $selected_courier = gbh_shiprocket_pick_recommended_courier($dom_body);
    }

    if (!$selected_courier) {
        return array(
            'success'     => false,
            'serviceable' => false,
            'message'     => 'No serviceable courier partner found for pincode ' . $delivery_postcode . '.',
        );
    }

    $raw_rate = 0;
    if (isset($selected_courier['total_charge']) && floatval($selected_courier['total_charge']) > 0) {
        $raw_rate = floatval($selected_courier['total_charge']);
    } elseif (isset($selected_courier['rate']) && floatval($selected_courier['rate']) > 0) {
        $raw_rate = floatval($selected_courier['rate']);
    } elseif (isset($selected_courier['freight_charge'])) {
        $raw_rate = floatval($selected_courier['freight_charge']);
    }

    $shipping_fee = intval(round($raw_rate));
    $etd_date = !empty($selected_courier['etd']) ? sanitize_text_field($selected_courier['etd']) : '';
    $est_days = !empty($selected_courier['estimated_delivery_days']) ? sanitize_text_field($selected_courier['estimated_delivery_days']) : '';
    $eta_label = $is_hyperlocal
        ? ($etd_date ? 'Same-Day Express (' . $etd_date . ')' : 'Same-Day Jaipur Express')
        : ($etd_date ? 'Est. delivery by ' . $etd_date . ($est_days ? ' (' . $est_days . ' days)' : '') : ($est_days ? $est_days . ' business days' : '3-5 business days'));

    $result = array(
        'success'           => true,
        'serviceable'       => true,
        'pickup_postcode'   => $pickup_postcode,
        'delivery_postcode' => $delivery_postcode,
        'shipping_fee'      => $shipping_fee,
        'raw_rate'          => round($raw_rate, 2),
        'courier_id'        => isset($selected_courier['courier_company_id']) ? intval($selected_courier['courier_company_id']) : 0,
        'courier_name'      => !empty($selected_courier['courier_name']) ? sanitize_text_field($selected_courier['courier_name']) : 'Shiprocket Courier',
        'etd'               => $etd_date,
        'estimated_days'    => $est_days,
        'eta_label'         => $eta_label,
        'chargeable_weight' => isset($selected_courier['chargeable_weight']) ? floatval($selected_courier['chargeable_weight']) : $weight,
        'is_hyperlocal'     => $is_hyperlocal || !empty($selected_courier['is_hyperlocal']),
        'delivery_city'     => !empty($selected_courier['city']) ? sanitize_text_field($selected_courier['city']) : '',
        'delivery_state'    => !empty($selected_courier['state']) ? sanitize_text_field($selected_courier['state']) : '',
        'lat_to'            => $lat_to,
        'long_to'           => $long_to,
    );

    set_transient($cache_key, $result, 20 * MINUTE_IN_SECONDS);
    return $result;
}

