<?php
/**
 * Garden Basket Hub — Main Theme Functions
 *
 * All specialized subsystems are cleanly organized in the /inc/ directory.
 */

if (!defined('ABSPATH'))
    exit;

define('GBH_THEME_DIR', get_template_directory());
define('GBH_THEME_URI', get_template_directory_uri());

/* ============================================================
   1. DISABLE UNUSED WP FEATURES (from s2-labs)
   ============================================================ */
// Disable WordPress Emojis
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');

// Disable WordPress Embeds and unused link tags
remove_action('wp_head', 'wp_oembed_add_discovery_links');
remove_action('wp_head', 'wp_oembed_add_host_js');
remove_action('wp_head', 'rest_output_link_wp_head');
remove_action('wp_head', 'rel_canonical');
remove_action('wp_head', 'wp_shortlink_wp_head', 10);
remove_action('wp_head', 'rel_shortlink');

// Disable Dashicons on public frontend only (keep intact in WP Admin)
function remove_dashicons_styles()
{
    if (is_admin() || is_user_logged_in()) {
        return;
    }
    wp_deregister_style('dashicons');
}
add_action('wp_print_styles', 'remove_dashicons_styles', 100);

function add_image_insert_override($size)
{
    unset($size["thumbnail"]);
    unset($size["medium"]);
    unset($size["medium_large"]);
    unset($size["large"]);
    unset($size["1536x1536"]);
    unset($size["2048x2048"]);
    return $size;
}
add_action("intermediate_image_sizes_advanced", "add_image_insert_override");

remove_action('wp_head', 'wp_generator');

// Block author-enumeration scans (?author=1) for unauthenticated users
function gbh_block_author_enum()
{
    if (!is_admin() && !is_user_logged_in() && (is_author() || (isset($_GET['author']) && is_numeric($_GET['author'])))) {
        wp_redirect(home_url('/'), 301);
        exit;
    }
}
add_action('template_redirect', 'gbh_block_author_enum');

// Block sensitive user enumeration endpoints for public unauthenticated requests only
function allow_specific_rest_api_endpoints($endpoints)
{
    if (!is_user_logged_in()) {
        foreach (array_keys($endpoints) as $route) {
            if (strpos($route, '/wp/v2/users') === 0) {
                unset($endpoints[$route]);
            }
        }
    }
    return $endpoints;
}
add_filter('rest_endpoints', 'allow_specific_rest_api_endpoints');

function disable_search_redirect()
{
    if (is_search() && !empty($_GET['s'])) {
        wp_redirect(home_url('/404'));
        exit();
    }
}
add_action('template_redirect', 'disable_search_redirect');

/* ============================================================
   2. API & CREDENTIALS CONFIGURATION
   ============================================================ */
// Razorpay Credentials (Loaded safely from wp-config.php or WP Options)
if (!defined('GBH_RAZORPAY_KEY_ID'))
    define('GBH_RAZORPAY_KEY_ID', get_option('gbh_razorpay_key_id', ''));
if (!defined('GBH_RAZORPAY_KEY_SECRET'))
    define('GBH_RAZORPAY_KEY_SECRET', get_option('gbh_razorpay_key_secret', ''));

// Shiprocket Credentials (Loaded safely from wp-config.php or WP Options)
if (!defined('GBH_SHIPROCKET_EMAIL'))
    define('GBH_SHIPROCKET_EMAIL', get_option('gbh_shiprocket_email', ''));
if (!defined('GBH_SHIPROCKET_PASSWORD'))
    define('GBH_SHIPROCKET_PASSWORD', get_option('gbh_shiprocket_password', ''));
if (!defined('GBH_SHIPROCKET_PICKUP_LOCATION'))
    define('GBH_SHIPROCKET_PICKUP_LOCATION', get_option('gbh_shiprocket_pickup_location', 'Home'));

// Authorized Developer / QA Tester Emails for Safe Staging Testing
if (!defined('GBH_TESTER_EMAILS')) {
    define('GBH_TESTER_EMAILS', serialize(array(
        'gbhtesting@gmail.com',
        'testinggbh@gmail.com',
        'test@gardenbaskethubb.com',
        'secrettestinggardenbaskethubb@gmail.com'
    )));
}

/**
 * Check if a given email is an authorized tester
 */
function gbh_is_tester_email($email)
{
    if (empty($email))
        return false;
    $testers = defined('GBH_TESTER_EMAILS') ? unserialize(GBH_TESTER_EMAILS) : array();
    return in_array(strtolower(trim($email)), array_map('strtolower', (array) $testers), true);
}

/* ============================================================
   2. LOAD MODULAR SUBSYSTEMS (/inc/ & /helpers/)
   ============================================================ */
require_once GBH_THEME_DIR . '/inc/cpt-taxonomies.php';
require_once GBH_THEME_DIR . '/inc/product-fields.php';
require_once GBH_THEME_DIR . '/inc/product-importer.php';
require_once GBH_THEME_DIR . '/inc/homepage-settings.php';
require_once GBH_THEME_DIR . '/inc/reels-manager.php';
require_once GBH_THEME_DIR . '/inc/reels-manager.php';
require_once GBH_THEME_DIR . '/inc/reels-manager.php';
require_once GBH_THEME_DIR . '/inc/cart-engine.php';
require_once GBH_THEME_DIR . '/inc/razorpay-integration.php';
require_once GBH_THEME_DIR . '/inc/shiprocket-integration.php';
require_once GBH_THEME_DIR . '/inc/checkout-orders.php';
require_once GBH_THEME_DIR . '/inc/email-notifications.php';

// New Helpers
require_once GBH_THEME_DIR . '/helpers/PaymentGateway.php';
require_once GBH_THEME_DIR . '/helpers/ShippingManager.php';
// SEO and Sitemap Modules
require_once GBH_THEME_DIR . '/inc/seo-engine.php';
require_once GBH_THEME_DIR . '/inc/sitemap-robots.php';

/* ============================================================
   3. THEME SETUP & FEATURES SUPPORT
   ============================================================ */
function gbh_theme_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption'));
    add_theme_support('custom-logo');

    // Register Image Sizes (keep product cards uncropped so full packaging fits)
    add_image_size('gbh-card', 600, 600, false);
    add_image_size('gbh-hero', 1200, 800, true);
    add_image_size('gbh-thumb', 200, 200, true);
}
add_action('after_setup_theme', 'gbh_theme_setup');

// Register Custom Menus
function gbh_register_menus()
{
    register_nav_menus(array(
        'primary-menu' => __('Primary Menu', 'gardenbaskethubb'),
        'footer-menu' => __('Footer Menu', 'gardenbaskethubb')
    ));
}
add_action('init', 'gbh_register_menus');

// Disable WordPress Admin Bar for clean storefront design
add_filter('show_admin_bar', '__return_false');

/* ============================================================
   4. ENQUEUE SCRIPTS & STYLES
   ============================================================ */
function gbh_enqueue_assets()
{
    // 1. jQuery (dequeue unused jquery-migrate on public pages for faster FCP/LCP)
    wp_enqueue_script('jquery');

    if (!is_admin()) {
        wp_deregister_script('heartbeat');
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('classic-theme-styles');
        wp_dequeue_style('global-styles');
    }

    // 2. Razorpay Checkout Script (Load only where Checkout / Express Buy Now can trigger)
    if (is_page('checkout') || is_page('cart') || is_singular('product')) {
        wp_enqueue_script('razorpay-checkout', 'https://checkout.razorpay.com/v1/checkout.js', array(), null, true);
    }

    // 3. Global settings for Webpack JS
    wp_add_inline_script('jquery', '
        window.gbh_ajax_obj = {
            ajax_url: "' . admin_url('admin-ajax.php') . '",
            nonce: "' . wp_create_nonce('gbh_cart_nonce') . '",
            home_url: "' . home_url('/') . '",
            cart_url: "' . home_url('/cart/') . '",
            checkout_url: "' . home_url('/checkout/') . '",
            shop_url: "' . home_url('/shop/') . '",
            razorpay_key_id: "' . ((GBH_RAZORPAY_KEY_ID && GBH_RAZORPAY_KEY_ID !== 'rzp_live_YOUR_KEY_ID_HERE') ? GBH_RAZORPAY_KEY_ID : 'rzp_test_GBH_SIMULATED') . '"
        };
    ', 'before');
}
add_action('wp_enqueue_scripts', 'gbh_enqueue_assets');

// Load Google Fonts non-blocking so fonts never delay First Contentful Paint
add_action('wp_head', function () {
    $font_url = 'https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:ital,opsz,wght@0,9..40,300..700;1,9..40,300..700&family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap';
    echo '<link rel="preload" as="style" href="' . esc_url($font_url) . '" onload="this.onload=null;this.rel=\'stylesheet\'">' . "\n";
    echo '<noscript><link rel="stylesheet" href="' . esc_url($font_url) . '"></noscript>' . "\n";
}, 2);

// Remove unused jquery-migrate on frontend pages
add_action('wp_default_scripts', function ($scripts) {
    if (!is_admin() && isset($scripts->registered['jquery'])) {
        $script = $scripts->registered['jquery'];
        if ($script->deps) {
            $script->deps = array_diff($script->deps, array('jquery-migrate'));
        }
    }
});



/* ============================================================
   5. POST VIEWS TRACKER
   ============================================================ */
function increase_post_views($post_id)
{
    $views = get_post_meta($post_id, 'view_count', true);
    if (!$views)
        $views = 0;
    $views++;
    update_post_meta($post_id, 'view_count', $views);
}

function track_post_views()
{
    if (is_single()) {
        $post_id = get_the_ID();
        if (!current_user_can('edit_posts')) {
            increase_post_views($post_id);
        }
    }
}
add_action('wp', 'track_post_views');

// One-time flush rewrite rules to fix 404 errors on Custom Post Types
add_action('init', function () {
    if (!get_option('gbh_rules_flushed_v4')) {
        flush_rewrite_rules();
        update_option('gbh_rules_flushed_v4', 1);
    }
}, 99);
add_filter('xmlrpc_enabled', '__return_false');

add_action('pre_get_posts', 'gbh_archive_queries');
function gbh_archive_queries($query)
{
    if (!is_admin() && $query->is_main_query()) {
        if (is_post_type_archive('product') || is_tax('product_cat') || is_tax('product_season')) {
            $query->set('posts_per_page', 24);
            $query->set('orderby', 'date');
            $query->set('order', 'DESC');
        } elseif (is_post_type_archive('reels') || is_tax('reel_cat')) {
            $query->set('posts_per_page', 16);
            $query->set('orderby', 'date');
            $query->set('order', 'DESC');
        } elseif ($query->is_home()) {
            $query->set('posts_per_page', 12);
            $query->set('orderby', 'date');
            $query->set('order', 'DESC');
        }
    }
}
