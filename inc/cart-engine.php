<?php
/**
 * E-Commerce Cart Engine & AJAX Handlers Module
 * Garden Basket Hub
 */

if (!defined('ABSPATH'))
    exit;

// 1. Lazy Session & Cookie Persistence Setup (avoids PHP session locks & no-cache headers on public browsing)
function gbh_init_cart_session()
{
    if (defined('WP_CLI') && WP_CLI) {
        return;
    }
    if (defined('DOING_CRON') && DOING_CRON) {
        return;
    }
    if (is_admin() && !wp_doing_ajax()) {
        return;
    }

    $req_uri = isset($_SERVER['REQUEST_URI']) ? strtolower((string) $_SERVER['REQUEST_URI']) : '';
    $ajax_action = (wp_doing_ajax() && isset($_REQUEST['action'])) ? sanitize_key($_REQUEST['action']) : '';
    $session_actions = array(
        'gbh_add_to_cart',
        'gbh_get_cart',
        'gbh_update_cart',
        'gbh_apply_coupon',
        'gbh_calculate_shipping',
        'gbh_place_order',
        'gbh_create_razorpay_order',
        'gbh_process_payment',
    );

    $is_cart_ajax = in_array($ajax_action, $session_actions, true);
    $is_cart_route = (
        strpos($req_uri, '/cart') !== false ||
        strpos($req_uri, '/checkout') !== false ||
        strpos($req_uri, '/thank-you') !== false
    );
    $has_session_cookie = !empty($_COOKIE[session_name()]);

    if (($is_cart_ajax || $is_cart_route || $has_session_cookie) && !session_id() && !headers_sent()) {
        if (!$is_cart_ajax && !$is_cart_route && PHP_VERSION_ID >= 70000) {
            // Read-only session access on normal browsing prevents concurrent request locks
            @session_start(array('read_and_close' => true));
        } else {
            @session_start();
        }
    }

    // Restore cart from cookie into memory if session is empty (works even without session_start)
    if (!isset($_SESSION['gbh_cart']) || empty($_SESSION['gbh_cart'])) {
        if (!empty($_COOKIE['gbh_cart_cookie'])) {
            $cookie_data = json_decode(stripslashes($_COOKIE['gbh_cart_cookie']), true);
            if (is_array($cookie_data)) {
                $_SESSION['gbh_cart'] = $cookie_data;
            }
        }
    }
}
add_action('init', 'gbh_init_cart_session', 1);

// Helper to save cart to session + cookie (and invalidate stale shipping quote)
function gbh_save_cart($cart_data)
{
    if (!session_id() && !headers_sent()) {
        @session_start();
    }
    $_SESSION['gbh_cart'] = $cart_data;
    unset($_SESSION['gbh_shipping_quote']);
    if (!headers_sent()) {
        setcookie('gbh_cart_cookie', json_encode($cart_data), time() + (86400 * 30), '/');
    }
}

/**
 * Deterministic signature for current cart items + quantities.
 * Invalidates cached shipping quote whenever bag contents change.
 */
function gbh_get_cart_signature($cart = null)
{
    if ($cart === null) {
        $cart = isset($_SESSION['gbh_cart']) && is_array($_SESSION['gbh_cart']) ? $_SESSION['gbh_cart'] : array();
    }
    ksort($cart);
    return md5(json_encode($cart));
}

/**
 * Helper: Check if a product is a sapling (CR §5.2)
 */
function gbh_is_sapling_product($product_id)
{
    if (!$product_id)
        return false;

    // Check product_cat taxonomy terms
    $terms = wp_get_post_terms($product_id, 'product_cat');
    if ($terms && !is_wp_error($terms)) {
        foreach ($terms as $t) {
            if ($t->slug === 'saplings' || strtolower($t->name) === 'saplings' || $t->slug === 'seedlings' || strtolower($t->name) === 'seedlings') {
                return true;
            }
            if ($t->parent) {
                $parent_term = get_term($t->parent, 'product_cat');
                if ($parent_term && !is_wp_error($parent_term) && ($parent_term->slug === 'saplings' || $parent_term->slug === 'seedlings')) {
                    return true;
                }
            }
        }
    }

    // Check title / post meta fallback
    $title = get_the_title($product_id);
    if (stripos($title, 'sapling') !== false || stripos($title, 'seedling') !== false) {
        return true;
    }
    return false;
}

/**
 * Helper: Check if active cart contains any saplings (CR §5.2)
 */
function gbh_cart_has_saplings()
{
    $cart = isset($_SESSION['gbh_cart']) ? $_SESSION['gbh_cart'] : array();
    if (empty($cart))
        return false;

    foreach ($cart as $item) {
        if (!empty($item['product_id']) && gbh_is_sapling_product($item['product_id'])) {
            return true;
        }
    }
    return false;
}

/**
 * Helper: Get current user location ('jaipur' or 'outside_jaipur')
 */
function gbh_get_user_location()
{
    if (isset($_POST['user_location']) && !empty($_POST['user_location'])) {
        return sanitize_text_field($_POST['user_location']);
    }
    if (isset($_COOKIE['gbh_location']) && !empty($_COOKIE['gbh_location'])) {
        return sanitize_text_field($_COOKIE['gbh_location']);
    }
    if (isset($_SESSION['gbh_location']) && !empty($_SESSION['gbh_location'])) {
        return sanitize_text_field($_SESSION['gbh_location']);
    }
    return 'jaipur'; // Default location
}

// 2. Server-side Cart Data Calculation (Weight, Box Volume & Live Shiprocket Quote)
function gbh_get_cart_data($shipping_override = null)
{
    $cart = isset($_SESSION['gbh_cart']) && is_array($_SESSION['gbh_cart']) ? $_SESSION['gbh_cart'] : array();
    $cart_sig = gbh_get_cart_signature($cart);
    $items = array();
    $subtotal = 0;
    $total_count = 0;
    $total_weight_kg = 0.0;
    $total_volume_cm3 = 0.0;
    $max_length = 10.0;
    $max_breadth = 10.0;

    foreach ($cart as $key => $item) {
        $product_id = intval($item['product_id']);
        $qty = intval($item['quantity']);
        $variant = isset($item['variant']) ? $item['variant'] : '';

        $title = get_the_title($product_id);
        if (!$title)
            continue;

        // Fetch price cleanly (post_meta first to avoid ACF overhead)
        $price = get_post_meta($product_id, 'product_offer_price', true);
        if (!$price) {
            $price = get_post_meta($product_id, '_sale_price', true);
        }
        if (!$price && function_exists('get_field')) {
            $price = get_field('product_offer_price', $product_id);
        }
        if (!$price) {
            $price = get_post_meta($product_id, 'product_price', true);
        }
        if (!$price) {
            $price = get_post_meta($product_id, '_regular_price', true);
        }
        if (!$price) {
            $price = get_post_meta($product_id, '_price', true);
        }
        if (!$price && function_exists('get_field')) {
            $price = get_field('product_price', $product_id);
        }

        $price = floatval(preg_replace('/[^0-9.]/', '', strval($price)));
        if ($price <= 0)
            $price = 199;

        $line_total = $price * $qty;
        $subtotal += $line_total;
        $total_count += $qty;

        // Weight & box dimensions for Shiprocket live rate calculation
        if (function_exists('gbh_get_product_shipping_specs')) {
            $specs = gbh_get_product_shipping_specs($product_id);
        } else {
            $specs = array('weight' => 0.5, 'length' => 10.0, 'breadth' => 10.0, 'height' => 4.0);
        }

        $unit_weight = floatval($specs['weight']);
        $line_weight = $unit_weight * $qty;
        $total_weight_kg += $line_weight;

        $u_len = max(1.0, floatval($specs['length']));
        $u_brd = max(1.0, floatval($specs['breadth']));
        $u_hgt = max(1.0, floatval($specs['height']));
        $max_length  = max($max_length, $u_len);
        $max_breadth = max($max_breadth, $u_brd);
        $total_volume_cm3 += ($u_len * $u_brd * $u_hgt * $qty);

        // Image
        if (function_exists('gbh_get_product_main_image_url')) {
            $img_url = gbh_get_product_main_image_url($product_id, 'gbh-thumb');
        } else {
            $img_url = get_the_post_thumbnail_url($product_id, 'gbh-thumb');
            if (!$img_url && function_exists('get_field')) {
                $img_url = get_field('product_image', $product_id);
            }
            if (!$img_url) {
                $img_url = get_post_meta($product_id, 'product_image', true);
            }
        }

        $items[] = array(
            'key' => $key,
            'product_id' => $product_id,
            'title' => $title,
            'price' => $price,
            'price_formatted' => '₹' . number_format($price, 0),
            'quantity' => $qty,
            'variant' => $variant,
            'image' => $img_url,
            'unit_weight_kg' => round($unit_weight, 3),
            'line_weight_kg' => round($line_weight, 3),
            'line_total' => $line_total,
            'line_total_formatted' => '₹' . number_format($line_total, 0),
        );
    }

    $dead_weight_kg = ($total_count > 0) ? max(0.5, round($total_weight_kg, 2)) : 0.0;
    $package_height = ($total_count > 0 && ($max_length * $max_breadth) > 0)
        ? max(4.0, round($total_volume_cm3 / ($max_length * $max_breadth), 1))
        : 4.0;
    $volumetric_weight_kg = ($total_count > 0) ? round(($max_length * $max_breadth * $package_height) / 5000, 3) : 0.0;
    $chargeable_weight_kg = ($total_count > 0) ? max($dead_weight_kg, $volumetric_weight_kg) : 0.0;

    // Resolve live Shiprocket shipping quote if already calculated for current bag
    $quote = null;
    if (is_array($shipping_override) && !empty($shipping_override['serviceable'])) {
        $quote = $shipping_override;
    } elseif (
        isset($_SESSION['gbh_shipping_quote']) &&
        is_array($_SESSION['gbh_shipping_quote']) &&
        !empty($_SESSION['gbh_shipping_quote']['serviceable']) &&
        isset($_SESSION['gbh_shipping_quote']['cart_signature']) &&
        $_SESSION['gbh_shipping_quote']['cart_signature'] === $cart_sig
    ) {
        $quote = $_SESSION['gbh_shipping_quote'];
    }

    $shipping_calculated = ($quote !== null && $total_count > 0);
    $delivery_fee = $shipping_calculated ? intval($quote['shipping_fee']) : 0;
    $discount = isset($_SESSION['gbh_discount']) ? floatval($_SESSION['gbh_discount']) : 0;
    $discounted_subtotal = max(0, $subtotal - $discount);
    $total = $discounted_subtotal + $delivery_fee;

    return array(
        'items' => $items,
        'total_count' => $total_count,
        'subtotal' => $subtotal,
        'subtotal_formatted' => '₹' . number_format($subtotal, 0),
        'shipping_calculated' => $shipping_calculated,
        'delivery_fee' => $delivery_fee,
        'delivery_fee_formatted' => $shipping_calculated ? '₹' . number_format($delivery_fee, 0) : 'Calculated at checkout',
        'shipping_courier_id' => $shipping_calculated && isset($quote['courier_id']) ? intval($quote['courier_id']) : 0,
        'shipping_courier_name' => $shipping_calculated && !empty($quote['courier_name']) ? $quote['courier_name'] : '',
        'shipping_eta' => $shipping_calculated && !empty($quote['eta_label']) ? $quote['eta_label'] : '',
        'shipping_pincode' => $shipping_calculated && !empty($quote['pincode']) ? $quote['pincode'] : '',
        'shipping_is_hyperlocal' => $shipping_calculated && !empty($quote['is_hyperlocal']),
        'shipping_lat' => $shipping_calculated && !empty($quote['lat_to']) ? $quote['lat_to'] : '',
        'shipping_lng' => $shipping_calculated && !empty($quote['long_to']) ? $quote['long_to'] : '',
        'total_weight_kg' => $dead_weight_kg,
        'total_weight_formatted' => number_format($dead_weight_kg, 2) . ' kg',
        'chargeable_weight_kg' => $shipping_calculated && !empty($quote['chargeable_weight'])
            ? max($dead_weight_kg, floatval($quote['chargeable_weight']))
            : $chargeable_weight_kg,
        'package_length' => round($max_length, 1),
        'package_breadth' => round($max_breadth, 1),
        'package_height' => round($package_height, 1),
        'discount' => $discount,
        'discount_formatted' => '−₹' . number_format($discount, 0),
        'total' => $total,
        'total_formatted' => '₹' . number_format($total, 0),
        'final_total' => $total,
    );
}

// 3. AJAX: Add to Cart
function gbh_ajax_add_to_cart()
{
    check_ajax_referer('gbh_cart_nonce', 'nonce');

    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;
    $variant = isset($_POST['variant']) ? sanitize_text_field($_POST['variant']) : '';

    if (!$product_id) {
        wp_send_json_error(array('message' => 'Invalid product ID'));
    }

    // CR §5.2: Location Guard for Live Saplings
    $user_location = isset($_POST['user_location']) ? sanitize_text_field($_POST['user_location']) : gbh_get_user_location();
    if (gbh_is_sapling_product($product_id) && $user_location === 'outside_jaipur') {
        wp_send_json_error(array(
            'message' => 'Live saplings are delivered exclusively within Jaipur for plant health. Please switch delivery location to Jaipur or explore our high-germination seeds and gardening supplies!',
            'is_sapling_restriction' => true
        ));
    }

    if (!isset($_SESSION['gbh_cart']) || !is_array($_SESSION['gbh_cart'])) {
        $_SESSION['gbh_cart'] = array();
    }

    $cart_key = $product_id . '_' . sanitize_key($variant);

    if (isset($_SESSION['gbh_cart'][$cart_key])) {
        $_SESSION['gbh_cart'][$cart_key]['quantity'] += $quantity;
    } else {
        $_SESSION['gbh_cart'][$cart_key] = array(
            'product_id' => $product_id,
            'quantity' => $quantity,
            'variant' => $variant,
        );
    }

    gbh_save_cart($_SESSION['gbh_cart']);
    $cart_data = gbh_get_cart_data();

    wp_send_json_success(array(
        'message' => get_the_title($product_id) . ' added to bag!',
        'cart' => $cart_data
    ));
}
add_action('wp_ajax_gbh_add_to_cart', 'gbh_ajax_add_to_cart');
add_action('wp_ajax_nopriv_gbh_add_to_cart', 'gbh_ajax_add_to_cart');

// 4. AJAX: Get Cart
function gbh_ajax_get_cart()
{
    $cart_data = gbh_get_cart_data();
    wp_send_json_success($cart_data);
}
add_action('wp_ajax_gbh_get_cart', 'gbh_ajax_get_cart');
add_action('wp_ajax_nopriv_gbh_get_cart', 'gbh_ajax_get_cart');

// 5. AJAX: Update Cart Item Quantity / Removal
function gbh_ajax_update_cart()
{
    check_ajax_referer('gbh_cart_nonce', 'nonce');

    $key = isset($_POST['key']) ? sanitize_text_field($_POST['key']) : '';
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;

    if (isset($_SESSION['gbh_cart'][$key])) {
        if ($quantity <= 0) {
            unset($_SESSION['gbh_cart'][$key]);
        } else {
            $_SESSION['gbh_cart'][$key]['quantity'] = $quantity;
        }
        gbh_save_cart($_SESSION['gbh_cart']);
    }

    $cart_data = gbh_get_cart_data();
    wp_send_json_success($cart_data);
}
add_action('wp_ajax_gbh_update_cart', 'gbh_ajax_update_cart');
add_action('wp_ajax_nopriv_gbh_update_cart', 'gbh_ajax_update_cart');

// 6. AJAX: Apply Coupon
function gbh_ajax_apply_coupon()
{
    check_ajax_referer('gbh_cart_nonce', 'nonce');

    $coupon = isset($_POST['coupon']) ? strtoupper(trim(sanitize_text_field($_POST['coupon']))) : '';

    if (empty($coupon)) {
        wp_send_json_error(array('message' => 'Please enter a coupon code.'));
        return;
    }

    /**
     * GBH Coupon Code Registry
     * Format: 'CODE' => [ 'discount' => ₹amount, 'label' => 'Description' ]
     *
     * To add/change a coupon — just edit this array.
     */
    $valid_coupons = array(
        'ORGANIC10' => array('discount' => 100, 'label' => '₹100 Off on Organic Products'),
        'GARDEN10' => array('discount' => 120, 'label' => '₹120 Off Garden Essentials'),
        'JAIPUR100' => array('discount' => 100, 'label' => '₹100 Off Jaipur Delivery Special'),
        'MONSOON200' => array('discount' => 200, 'label' => '₹200 Off Monsoon Bumper Sale'),
        'WELCOME50' => array('discount' => 50, 'label' => '₹50 Off Welcome Discount'),
        'SEED15' => array('discount' => 150, 'label' => '₹150 Off Seeds & Seedlings'),
    );

    if (isset($valid_coupons[$coupon])) {
        $discount = $valid_coupons[$coupon]['discount'];
        $label = $valid_coupons[$coupon]['label'];

        $_SESSION['gbh_discount'] = $discount;

        wp_send_json_success(array(
            'message' => '🎉 Coupon <strong>' . esc_html($coupon) . '</strong> applied! ' . esc_html($label),
            'cart' => gbh_get_cart_data()
        ));
    } else {
        wp_send_json_error(array('message' => '❌ Invalid or expired coupon code. Please verify your code and try again.'));
    }
}
add_action('wp_ajax_gbh_apply_coupon', 'gbh_ajax_apply_coupon');
add_action('wp_ajax_nopriv_gbh_apply_coupon', 'gbh_ajax_apply_coupon');

// 7. AJAX: Check Pincode
function gbh_ajax_check_pincode()
{
    $pincode = isset($_POST['pincode']) ? trim(sanitize_text_field($_POST['pincode'])) : '';

    if (empty($pincode)) {
        wp_send_json_error(array('message' => 'Please enter a valid pincode'));
    }

    if (strpos($pincode, '302') === 0) {
        wp_send_json_success(array(
            'message' => '🚚 Same-day delivery available in Jaipur for ' . $pincode . '!',
            'type' => 'jaipur'
        ));
    } else {
        wp_send_json_success(array(
            'message' => '📦 Express Pan-India shipping available (3-5 business days).',
            'type' => 'national'
        ));
    }
}
add_action('wp_ajax_gbh_check_pincode', 'gbh_ajax_check_pincode');
add_action('wp_ajax_nopriv_gbh_check_pincode', 'gbh_ajax_check_pincode');

// 8. AJAX: Calculate Live Shiprocket Shipping Rate for Checkout Step 2
function gbh_ajax_calculate_shipping()
{
    check_ajax_referer('gbh_cart_nonce', 'nonce');

    $cart_data = gbh_get_cart_data();
    if (empty($cart_data['items'])) {
        wp_send_json_error(array('message' => 'Your bag is empty! Please add items before checking out.'));
    }

    $pincode = isset($_POST['pincode']) ? preg_replace('/\D/', '', sanitize_text_field($_POST['pincode'])) : '';
    $city    = isset($_POST['city']) ? sanitize_text_field($_POST['city']) : '';
    $state   = isset($_POST['state']) ? sanitize_text_field($_POST['state']) : '';
    $address = isset($_POST['address']) ? sanitize_text_field($_POST['address']) : '';

    if (strlen($pincode) !== 6) {
        wp_send_json_error(array('message' => 'Please enter a valid 6-digit delivery pincode.'));
    }

    // Check Live Sapling Jaipur-only restriction
    if (function_exists('gbh_cart_has_saplings') && gbh_cart_has_saplings()) {
        $is_jaipur_city = (stripos($city, 'jaipur') !== false);
        $is_jaipur_pin  = preg_match('/^(302|303)/', $pincode);
        if (!$is_jaipur_city && !$is_jaipur_pin) {
            wp_send_json_error(array(
                'message' => 'Your bag contains live saplings which can only be delivered within Jaipur (302xxx/303xxx). Please remove the saplings or enter a Jaipur address.',
                'is_sapling_restriction' => true,
            ));
        }
    }

    if (!function_exists('gbh_shiprocket_calculate_cart_rate')) {
        wp_send_json_error(array('message' => 'Shiprocket rate module is currently unavailable.'));
    }

    $cart_metrics = array(
        'weight'  => $cart_data['total_weight_kg'],
        'length'  => $cart_data['package_length'],
        'breadth' => $cart_data['package_breadth'],
        'height'  => $cart_data['package_height'],
    );

    $rate_res = gbh_shiprocket_calculate_cart_rate($pincode, $cart_metrics, array(
        'address' => $address,
        'city'    => $city,
        'state'   => $state,
    ));

    if (empty($rate_res['success'])) {
        unset($_SESSION['gbh_shipping_quote']);
        wp_send_json_error(array(
            'message'     => !empty($rate_res['message']) ? $rate_res['message'] : 'Unable to fetch shipping rate for pincode ' . $pincode . '.',
            'serviceable' => false,
        ));
    }

    $cart_sig = gbh_get_cart_signature();
    $quote = array(
        'cart_signature'    => $cart_sig,
        'serviceable'       => true,
        'pincode'           => $pincode,
        'shipping_fee'      => intval($rate_res['shipping_fee']),
        'raw_rate'          => floatval($rate_res['raw_rate']),
        'courier_id'        => intval($rate_res['courier_id']),
        'courier_name'      => $rate_res['courier_name'],
        'eta_label'         => $rate_res['eta_label'],
        'etd'               => $rate_res['etd'],
        'estimated_days'    => $rate_res['estimated_days'],
        'chargeable_weight' => floatval($rate_res['chargeable_weight']),
        'is_hyperlocal'     => !empty($rate_res['is_hyperlocal']),
        'lat_to'            => isset($rate_res['lat_to']) ? $rate_res['lat_to'] : '',
        'long_to'           => isset($rate_res['long_to']) ? $rate_res['long_to'] : '',
        'weight_kg'         => $cart_data['total_weight_kg'],
        'length'            => $cart_data['package_length'],
        'breadth'           => $cart_data['package_breadth'],
        'height'            => $cart_data['package_height'],
        'delivery_city'     => isset($rate_res['delivery_city']) ? $rate_res['delivery_city'] : '',
        'delivery_state'    => isset($rate_res['delivery_state']) ? $rate_res['delivery_state'] : '',
    );

    $_SESSION['gbh_shipping_quote'] = $quote;

    $updated_cart = gbh_get_cart_data($quote);

    wp_send_json_success(array(
        'shipping' => $quote,
        'cart'     => $updated_cart,
    ));
}
add_action('wp_ajax_gbh_calculate_shipping', 'gbh_ajax_calculate_shipping');
add_action('wp_ajax_nopriv_gbh_calculate_shipping', 'gbh_ajax_calculate_shipping');

/**
 * Shared Helper: Render Single Product Card HTML (used by archive-product.php & AJAX catalog)
 */
function gbh_render_product_card($p_id)
{
    $title = get_the_title($p_id);

    $price = get_post_meta($p_id, 'product_price', true);
    if ($price === '') $price = get_post_meta($p_id, '_regular_price', true);
    if ($price === '') $price = get_post_meta($p_id, '_price', true);
    if ($price === '' && function_exists('get_field')) $price = get_field('product_price', $p_id);

    $offer_price = get_post_meta($p_id, 'product_offer_price', true);
    if ($offer_price === '') $offer_price = get_post_meta($p_id, '_sale_price', true);
    if ($offer_price === '' && function_exists('get_field')) $offer_price = get_field('product_offer_price', $p_id);

    $discount_label = get_post_meta($p_id, 'discount_label', true);
    if (!$discount_label && function_exists('get_field')) $discount_label = get_field('discount_label', $p_id);

    if (function_exists('gbh_get_product_main_image_url')) {
        $image_url = gbh_get_product_main_image_url($p_id, 'gbh-card');
    } else {
        $image_url = get_the_post_thumbnail_url($p_id, 'gbh-card') ?: get_post_meta($p_id, 'product_image', true);
    }

    $image_alt = get_post_meta($p_id, 'product_image_alt', true) ?: $title;
    $raw_excerpt = get_the_excerpt($p_id);
    $card_desc = function_exists('gbh_clean_text_snippet')
        ? gbh_clean_text_snippet($raw_excerpt, 35)
        : wp_trim_words($raw_excerpt, 35, '...');
    $has_discount = ($offer_price !== '' && (!$price || floatval($offer_price) < floatval($price)));

    $terms = get_the_terms($p_id, 'product_cat');
    $cat_tokens = array();
    $display_cat_name = 'Gardening';
    $is_jaipur_only = false;

    if ($terms && !is_wp_error($terms)) {
        $display_cat_name = $terms[0]->name;
        foreach ($terms as $t) {
            $cat_tokens[] = strtolower($t->name);
            $cat_tokens[] = strtolower($t->slug);
            if ($t->slug === 'saplings' || strtolower($t->name) === 'saplings') {
                $is_jaipur_only = true;
            }
            if ($t->parent) {
                $parent_term = get_term($t->parent, 'product_cat');
                if ($parent_term && !is_wp_error($parent_term)) {
                    $cat_tokens[] = strtolower($parent_term->name);
                    $cat_tokens[] = strtolower($parent_term->slug);
                    if ($parent_term->slug === 'saplings') {
                        $is_jaipur_only = true;
                    }
                }
            }
        }
    }
    $cat_filter_attr = implode(' ', array_unique($cat_tokens));
    $display_price = $has_discount ? $offer_price : ($price !== '' ? $price : $offer_price);
    $permalink = get_permalink($p_id);
    ?>
    <div class="product-card" data-product-id="<?php echo esc_attr($p_id); ?>"
         data-is-sapling="<?php echo $is_jaipur_only ? '1' : '0'; ?>"
         data-category="<?php echo esc_attr($cat_filter_attr); ?>"
         data-title="<?php echo esc_attr(strtolower($title)); ?>"
         data-price="<?php echo esc_attr($display_price !== '' ? $display_price : 0); ?>"
         data-date="<?php echo get_the_time('U', $p_id); ?>" data-permalink="<?php echo esc_url($permalink); ?>">

        <div class="product-img">
            <a href="<?php echo esc_url($permalink); ?>" class="product-img-link">
                <?php if ($image_url): ?>
                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($image_alt); ?>" loading="lazy" decoding="async">
                <?php else: ?>
                    <div style="width:100%; height:100%; background:#f4f4f4; display:flex; align-items:center; justify-content:center; font-size:3rem;">🌱</div>
                <?php endif; ?>
            </a>
            <?php if ($discount_label): ?>
                <span class="badge-hot"><?php echo esc_html($discount_label); ?></span>
            <?php elseif ($is_jaipur_only): ?>
                <span class="badge-jaipur">Jaipur Only</span>
            <?php endif; ?>
        </div>

        <div class="product-body">
            <div class="product-category"><?php echo esc_html($display_cat_name); ?></div>
            <div class="product-name">
                <h2><a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a></h2>
            </div>
            <?php if ($card_desc): ?>
                <div class="product-desc"><?php echo esc_html($card_desc); ?></div>
            <?php endif; ?>

            <div class="product-footer">
                <?php if ($display_price !== ''): ?>
                    <div class="product-price">
                        ₹<?php echo esc_html($display_price); ?>
                        <?php if ($has_discount && $price !== ''): ?><del>₹<?php echo esc_html($price); ?></del><?php endif; ?>
                    </div>
                    <button class="add-btn" data-product-id="<?php echo esc_attr($p_id); ?>" data-is-sapling="<?php echo $is_jaipur_only ? '1' : '0'; ?>">
                        Add to bag
                    </button>
                <?php else: ?>
                    <div class="product-price"></div>
                    <a href="<?php echo esc_url($permalink); ?>" class="add-btn" style="text-decoration:none;">View Details</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Shared Helper: Server-Paginated Shop Product Query (24 products per page)
 */
function gbh_query_shop_products($params = array())
{
    $category = isset($params['category']) ? strtolower(sanitize_text_field($params['category'])) : '';
    $search   = isset($params['search']) ? sanitize_text_field($params['search']) : '';
    $sort     = isset($params['sort']) ? sanitize_key($params['sort']) : 'newest';
    $paged    = isset($params['paged']) ? max(1, intval($params['paged'])) : 1;
    $per_page = isset($params['per_page']) ? max(1, intval($params['per_page'])) : 24;

    $args = array(
        'post_type'              => 'product',
        'post_status'            => 'publish',
        'posts_per_page'         => $per_page,
        'paged'                  => $paged,
        'orderby'                => 'date',
        'order'                  => 'DESC',
        'update_post_meta_cache' => true,
        'update_post_term_cache' => true,
    );

    if ($category !== '' && $category !== 'all') {
        $args['tax_query'] = array(
            array(
                'taxonomy'         => 'product_cat',
                'field'            => 'slug',
                'terms'            => $category,
                'include_children' => true,
            ),
        );
    }

    if ($search !== '') {
        $args['s'] = $search;
    }

    $price_sort_filter = null;
    if ($sort === 'low-high' || $sort === 'high-low') {
        $dir = ($sort === 'low-high') ? 'ASC' : 'DESC';
        $fallback_high = ($sort === 'low-high') ? 9999999 : 0;
        $price_sort_filter = function ($clauses) use ($dir, $fallback_high) {
            global $wpdb;
            $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS gbh_pm_offer ON ({$wpdb->posts}.ID = gbh_pm_offer.post_id AND gbh_pm_offer.meta_key = 'product_offer_price') ";
            $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS gbh_pm_reg ON ({$wpdb->posts}.ID = gbh_pm_reg.post_id AND gbh_pm_reg.meta_key = 'product_price') ";
            $clauses['groupby'] = "{$wpdb->posts}.ID";
            $clauses['orderby'] = "COALESCE(NULLIF(CAST(gbh_pm_offer.meta_value AS DECIMAL(10,2)), 0), NULLIF(CAST(gbh_pm_reg.meta_value AS DECIMAL(10,2)), 0), {$fallback_high}) {$dir}, {$wpdb->posts}.post_date DESC";
            return $clauses;
        };
        add_filter('posts_clauses', $price_sort_filter);
    }

    $query = new WP_Query($args);

    if ($price_sort_filter) {
        remove_filter('posts_clauses', $price_sort_filter);
    }

    return $query;
}

/**
 * Shared Helper: Render Clean Shop Pagination Buttons
 */
function gbh_render_shop_pagination($query, $paged = 1)
{
    $total_pages = isset($query->max_num_pages) ? intval($query->max_num_pages) : 1;
    if ($total_pages <= 1) {
        return '';
    }

    ob_start();
    echo '<div class="gbh-pagination" role="navigation" aria-label="Shop Pagination">';
    if ($paged > 1) {
        echo '<button type="button" class="page-btn page-prev" data-page="' . esc_attr($paged - 1) . '">← Previous</button>';
    }

    $window = 2;
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i === 1 || $i === $total_pages || ($i >= $paged - $window && $i <= $paged + $window)) {
            $active_cls = ($i === $paged) ? ' active' : '';
            echo '<button type="button" class="page-btn' . $active_cls . '" data-page="' . esc_attr($i) . '">' . esc_html($i) . '</button>';
        } elseif ($i === $paged - $window - 1 || $i === $paged + $window + 1) {
            echo '<span class="page-ellipsis">…</span>';
        }
    }

    if ($paged < $total_pages) {
        echo '<button type="button" class="page-btn page-next" data-page="' . esc_attr($paged + 1) . '">Next →</button>';
    }
    echo '</div>';
    return ob_get_clean();
}

/**
 * AJAX: Paginated & Filtered Shop Catalog
 */
function gbh_ajax_shop_catalog()
{
    $category = isset($_POST['category']) ? sanitize_text_field(wp_unslash($_POST['category'])) : 'all';
    $search   = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
    $sort     = isset($_POST['sort']) ? sanitize_key($_POST['sort']) : 'newest';
    $paged    = isset($_POST['paged']) ? max(1, intval($_POST['paged'])) : 1;

    $query = gbh_query_shop_products(array(
        'category' => $category,
        'search'   => $search,
        'sort'     => $sort,
        'paged'    => $paged,
        'per_page' => 24,
    ));

    ob_start();
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            gbh_render_product_card(get_the_ID());
        }
        wp_reset_postdata();
    } else {
        echo '<div id="no-products-msg" style="grid-column: 1/-1; text-align: center; padding: 48px 20px; background: #faf8f5; border-radius: 8px; border: 1px dashed rgba(44,26,14,0.15);">'
           . '<p style="font-size: 1.15rem; color: #432818; margin-bottom: 8px; font-weight: 500;">No products match this selection.</p>'
           . '<p style="font-size: 0.9rem; color: #7a6050; margin-bottom: 20px;">Explore all gardening essentials or search for other items.</p>'
           . '<button type="button" class="reset-filter-btn" style="background:#2d6a4f; color:#fff; border:none; padding:10px 22px; border-radius:4px; font-size:0.88rem; font-weight:600; cursor:pointer;">View All Products</button>'
           . '</div>';
    }
    $html = ob_get_clean();

    $total = intval($query->found_posts);
    $showing_from = $total > 0 ? (($paged - 1) * 24) + 1 : 0;
    $showing_to   = min($total, $paged * 24);
    $results_text = $total > 0
        ? "Showing {$showing_from}–{$showing_to} of {$total} product" . ($total === 1 ? '' : 's')
        : 'Found 0 products';

    wp_send_json_success(array(
        'html'         => $html,
        'pagination'   => gbh_render_shop_pagination($query, $paged),
        'results_text' => $results_text,
        'total'        => $total,
        'paged'        => $paged,
        'max_pages'    => intval($query->max_num_pages),
    ));
}
add_action('wp_ajax_gbh_shop_catalog', 'gbh_ajax_shop_catalog');
add_action('wp_ajax_nopriv_gbh_shop_catalog', 'gbh_ajax_shop_catalog');

// 8. AJAX: Product Catalog Filtering
function gbh_ajax_filter_products()
{
    $cats = isset($_POST['cats']) && is_array($_POST['cats']) ? array_map('sanitize_text_field', $_POST['cats']) : array();
    $seasons = isset($_POST['seasons']) && is_array($_POST['seasons']) ? array_map('sanitize_text_field', $_POST['seasons']) : array();
    $min_price = isset($_POST['min_price']) ? floatval($_POST['min_price']) : 0;
    $max_price = isset($_POST['max_price']) ? floatval($_POST['max_price']) : 0;
    $sort = isset($_POST['sort']) ? sanitize_text_field($_POST['sort']) : 'featured';

    $args = array(
        'post_type' => 'product',
        'posts_per_page' => 24,
        'post_status' => 'publish',
    );

    $tax_query = array('relation' => 'AND');

    if (!empty($cats)) {
        $tax_query[] = array(
            'taxonomy' => 'product_cat',
            'field' => 'slug',
            'terms' => $cats,
        );
    }

    if (!empty($seasons)) {
        $tax_query[] = array(
            'taxonomy' => 'product_season',
            'field' => 'slug',
            'terms' => $seasons,
        );
    }

    if (count($tax_query) > 1) {
        $args['tax_query'] = $tax_query;
    }

    if ($min_price > 0 || $max_price > 0) {
        $price_query = array('relation' => 'AND');
        if ($min_price > 0) {
            $price_query[] = array(
                'key' => 'product_offer_price',
                'value' => $min_price,
                'type' => 'NUMERIC',
                'compare' => '>='
            );
        }
        if ($max_price > 0) {
            $price_query[] = array(
                'key' => 'product_offer_price',
                'value' => $max_price,
                'type' => 'NUMERIC',
                'compare' => '<='
            );
        }
        $args['meta_query'] = $price_query;
    }

    if ($sort === 'low-high') {
        $args['meta_key'] = 'product_offer_price';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'ASC';
    } elseif ($sort === 'high-low') {
        $args['meta_key'] = 'product_offer_price';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
    } elseif ($sort === 'newest') {
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
    }

    $query = new WP_Query($args);

    ob_start();
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $p_id = get_the_ID();
            $price = get_post_meta($p_id, 'product_price', true);
            if (!$price && function_exists('get_field'))
                $price = get_field('product_price', $p_id);
            if (!$price) $price = get_post_meta($p_id, '_regular_price', true);
            if (!$price) $price = get_post_meta($p_id, '_price', true);

            $offer_price = get_post_meta($p_id, 'product_offer_price', true);
            if (!$offer_price && function_exists('get_field'))
                $offer_price = get_field('product_offer_price', $p_id);
            if (!$offer_price) $offer_price = get_post_meta($p_id, '_sale_price', true);

            $discount_label = get_post_meta($p_id, 'discount_label', true);
            if (!$discount_label && function_exists('get_field'))
                $discount_label = get_field('discount_label', $p_id);

            if (function_exists('gbh_get_product_main_image_url')) {
                $thumb_url = gbh_get_product_main_image_url($p_id, 'large');
            } else {
                $thumb_url = get_the_post_thumbnail_url($p_id, 'large');
                if (!$thumb_url && function_exists('get_field'))
                    $thumb_url = get_field('product_image', $p_id);
                if (!$thumb_url)
                    $thumb_url = get_post_meta($p_id, 'product_image', true);
            }
            $card_desc = function_exists('gbh_clean_text_snippet')
                ? gbh_clean_text_snippet(get_the_excerpt(), 35)
                : wp_trim_words(get_the_excerpt(), 35, '...');
            $has_discount = ($offer_price && (!$price || floatval($offer_price) < floatval($price)));
            ?>
            <div class="product-card" data-product-id="<?php echo esc_attr($p_id); ?>" data-permalink="<?php the_permalink(); ?>">
                <div class="product-img">
                    <a href="<?php the_permalink(); ?>"
                        style="display:flex;width:100%;height:100%;align-items:center;justify-content:center;text-decoration:none;color:inherit;">
                        <?php if ($thumb_url): ?>
                            <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php the_title(); ?>">
                        <?php else: ?>
                            🌱
                        <?php endif; ?>
                    </a>

                    <?php if ($discount_label): ?>
                        <span class="badge-hot"><?php echo esc_html($discount_label); ?></span>
                    <?php else: ?>
                        <span class="badge-jaipur">Jaipur Special</span>
                    <?php endif; ?>
                </div>

                <div class="product-body">
                    <div class="product-category">
                        <?php
                        $terms = get_the_terms($p_id, 'product_cat');
                        echo ($terms && !is_wp_error($terms)) ? esc_html($terms[0]->name) : 'Gardening';
                        ?>
                    </div>

                    <div class="product-name">
                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                    </div>

                    <?php if ($card_desc): ?>
                        <div class="product-desc">
                            <?php echo esc_html($card_desc); ?>
                        </div>
                    <?php endif; ?>

                    <?php $grid_display_price = $has_discount ? $offer_price : ($price !== '' ? $price : $offer_price); ?>
                    <div class="product-footer">
                        <?php if ($grid_display_price !== ''): ?>
                            <div class="product-price">
                                ₹<?php echo esc_html($grid_display_price); ?>
                                <?php if ($has_discount && $price): ?><del>₹<?php echo esc_html($price); ?></del><?php endif; ?>
                            </div>

                            <button class="add-btn" data-product-id="<?php echo esc_attr($p_id); ?>">
                                Add to bag
                            </button>
                        <?php else: ?>
                            <div class="product-price"></div>
                            <a href="<?php the_permalink(); ?>" class="add-btn" style="text-decoration:none;">View Details</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
        }
        wp_reset_postdata();
    } else {
        echo '<div style="grid-column:1/-1;text-align:center;padding:48px 20px;"><div style="font-size:3rem;margin-bottom:12px;">🌱🔍</div><h3 style="font-family:var(--f-display);color:var(--soil);">No products match your selection</h3><p style="color:var(--clay);margin-top:8px;">Try clearing filters or selecting another category.</p></div>';
    }

    $html = ob_get_clean();

    wp_send_json_success(array(
        'html' => $html,
        'count' => $query->found_posts
    ));
}
add_action('wp_ajax_gbh_filter_products', 'gbh_ajax_filter_products');
add_action('wp_ajax_nopriv_gbh_filter_products', 'gbh_ajax_filter_products');
