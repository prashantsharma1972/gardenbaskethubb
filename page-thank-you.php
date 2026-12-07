<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="preload" as="style" href="/wp-content/themes/gardenbaskethubb/build/thankYou/thankYou.css?a1">
  <link rel="stylesheet" href="/wp-content/themes/gardenbaskethubb/build/thankYou/thankYou.css?a1">
  <script type="module" defer fetchpriority="low"
    src="/wp-content/themes/gardenbaskethubb/build/thankYou/thankYou.bundle.js?a1"></script>
  <?php get_header(); ?>
  <main class="thankyou-main">
    <?php
    $order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
    $order_num = isset($_GET['order_num']) ? sanitize_text_field(wp_unslash($_GET['order_num'])) : '';
    $has_valid_order = false;

    if ($order_id > 0 && get_post_type($order_id) === 'gbh_order' && get_post_status($order_id) === 'publish') {
      $stored_order_num = strval(get_post_meta($order_id, '_gbh_order_num', true));
      if ($stored_order_num !== '' && $order_num !== '' && strcasecmp(trim($order_num), trim($stored_order_num)) === 0) {
        $has_valid_order = true;
        $order_num = $stored_order_num;
      }
    }

    if ($has_valid_order):
      $customer_name = get_post_meta($order_id, '_customer_name', true) ?: get_post_meta($order_id, '_gbh_customer_name', true) ?: 'Valued Gardener';
      $customer_email = get_post_meta($order_id, '_customer_email', true) ?: get_post_meta($order_id, '_gbh_email', true);
      $customer_phone = get_post_meta($order_id, '_customer_phone', true) ?: get_post_meta($order_id, '_gbh_phone', true);
      $shipping_address = get_post_meta($order_id, '_shipping_address', true) ?: get_post_meta($order_id, '_gbh_address', true);
      $city = get_post_meta($order_id, '_shipping_city', true) ?: get_post_meta($order_id, '_gbh_city', true) ?: 'Jaipur';
      $state = get_post_meta($order_id, '_shipping_state', true) ?: get_post_meta($order_id, '_gbh_state', true);
      $pincode = get_post_meta($order_id, '_shipping_pincode', true) ?: get_post_meta($order_id, '_gbh_pincode', true);
      $delivery_slot = get_post_meta($order_id, '_delivery_slot', true) ?: get_post_meta($order_id, '_gbh_delivery_slot', true);
      $payment_method = get_post_meta($order_id, '_payment_method', true) ?: get_post_meta($order_id, '_gbh_payment_method', true) ?: 'UPI / Razorpay';
      $payment_status = get_post_meta($order_id, '_payment_status', true) ?: 'Paid';
      $subtotal_amount = get_post_meta($order_id, '_order_subtotal', true);
      $delivery_fee = get_post_meta($order_id, '_delivery_fee', true);
      $discount_amount = get_post_meta($order_id, '_order_discount', true);
      $courier_name = get_post_meta($order_id, '_shiprocket_courier_name', true);
      $shipping_eta = get_post_meta($order_id, '_shiprocket_eta', true);
      $total_amount = get_post_meta($order_id, '_order_total', true) ?: get_post_meta($order_id, '_gbh_total_amount', true) ?: '0';
      $paid_amount = get_post_meta($order_id, '_gbh_paid_amount', true);
      $razorpay_payment_id = get_post_meta($order_id, '_razorpay_payment_id', true);
      $is_test = (get_post_meta($order_id, '_is_test_order', true) === 'yes' || strpos($order_num, 'TEST-') === 0);

      $items = get_post_meta($order_id, '_order_items', true);
      if (!is_array($items)) {
        $raw_items = get_post_meta($order_id, '_gbh_order_items', true);
        $items = $raw_items ? json_decode($raw_items, true) : array();
      }
      $is_cod = (strtolower($payment_method) === 'cod' || stripos($payment_method, 'cash on delivery') !== false);
      ?>

    <!-- ============================================================
     THANK YOU / ORDER CONFIRMATION
     ============================================================ -->
    <section class="thankyou-section">
      <div class="thankyou-layout-card">

        <!-- LEFT COLUMN: Order Status, Progress, Delivery Info & Actions -->
        <div class="thankyou-col-left">
          <div class="thankyou-header-status">
            <div class="thankyou-icon">🌱 🎉</div>
            <div class="thankyou-badge-row">
              <span class="order-id-badge">Order #<?php echo esc_html($order_num); ?></span>
              <?php if ($is_test): ?>
                <span class="badge-test">🧪 Staging Test</span>
              <?php endif; ?>
              <?php if ($is_cod): ?>
                <span class="badge-payment badge-cod">💵 Cash on Delivery</span>
              <?php else: ?>
                <span class="badge-payment badge-paid">✅ Paid Online</span>
              <?php endif; ?>
            </div>
          </div>

          <h1 class="thankyou-heading">
            Thank You, <?php echo esc_html($customer_name); ?>!
          </h1>

          <p class="thankyou-paragraph">
            Your garden order has been placed successfully. We are hand-packing your seeds & saplings at our Jaipur
            nursery.
            <?php if ($customer_email): ?>
              <span class="email-note">Confirmation receipt sent to
                <strong><?php echo esc_html($customer_email); ?></strong>.</span>
            <?php endif; ?>
          </p>

          <!-- Visual 3-Step Order Progress Tracker -->
          <div class="order-tracker">
            <div class="tracker-step step-completed">
              <div class="tracker-circle">✓</div>
              <div class="tracker-label">Confirmed</div>
            </div>
            <div class="tracker-line active"></div>
            <div class="tracker-step step-active">
              <div class="tracker-circle">🌱</div>
              <div class="tracker-label">Packing</div>
            </div>
            <div class="tracker-line"></div>
            <div class="tracker-step">
              <div class="tracker-circle">🚚</div>
              <div class="tracker-label">Dispatched</div>
            </div>
          </div>

          <!-- Compact Delivery & Contact Card -->
          <div class="thankyou-delivery-card">
            <div class="delivery-card-row">
              <span class="delivery-label">Delivery Address</span>
              <span class="delivery-val">
                <?php echo esc_html($shipping_address); ?><?php echo ($city || $state || $pincode) ? ', ' . esc_html(implode(', ', array_filter(array($city, $state)))) . ($pincode ? ' (' . esc_html($pincode) . ')' : '') : ''; ?>
              </span>
            </div>

            <?php if ($delivery_slot): ?>
              <div class="delivery-card-row">
                <span class="delivery-label">Scheduled Slot</span>
                <span class="delivery-val-leaf"><?php echo esc_html($delivery_slot); ?></span>
              </div>
            <?php endif; ?>

            <?php if ($customer_phone): ?>
              <div class="delivery-card-row">
                <span class="delivery-label">Contact Phone</span>
                <span class="delivery-val"><?php echo esc_html($customer_phone); ?></span>
              </div>
            <?php endif; ?>
          </div>

          <!-- Action Buttons -->
          <div class="thankyou-actions">
            <button type="button" class="btn-primary open-track-modal-btn"
              data-order-num="<?php echo esc_attr($order_num); ?>" style="cursor:pointer;">
              🚚 Track Live Status
            </button>
            <a href="/shop/" class="btn-primary btn-secondary"
              style="background:#F7F2E8;color:var(--soil);border:1px solid rgba(44,26,14,0.2);">
              Continue Shopping
            </a>
            <a href="https://wa.me/919414216343?text=Hi%20Garden%20Basket%20Hub,%20I%20have%20an%20inquiry%20about%20Order%20<?php echo urlencode($order_num); ?>"
              target="_blank" rel="noopener noreferrer" class="btn-primary btn-leaf">
              💬 WhatsApp Support
            </a>
          </div>
        </div>

        <!-- RIGHT COLUMN: Order Summary & Itemized Receipt -->
        <div class="thankyou-col-right">
          <div class="receipt-box">
            <h3 class="receipt-heading">Order Summary</h3>

            <?php if (!empty($items) && is_array($items)): ?>
              <div class="receipt-items-scroll">
                <?php foreach ($items as $item):
                  $item_title = isset($item['title']) ? $item['title'] : 'Gardening Product';
                  $item_qty = isset($item['qty']) ? intval($item['qty']) : (isset($item['quantity']) ? intval($item['quantity']) : 1);
                  $item_price = isset($item['price']) ? floatval($item['price']) : 0;
                  $item_img = isset($item['image']) ? $item['image'] : '';
                  $item_total = $item_price * $item_qty;
                  ?>
                  <div class="receipt-item-line">
                    <div class="item-thumb-wrapper">
                      <?php if ($item_img): ?>
                        <img src="<?php echo esc_url($item_img); ?>" alt="<?php echo esc_attr($item_title); ?>"
                          class="receipt-thumb">
                      <?php else: ?>
                        <span class="receipt-thumb-fallback">🌿</span>
                      <?php endif; ?>
                    </div>
                    <div class="item-name-qty">
                      <span class="item-title"><?php echo esc_html($item_title); ?></span>
                      <span class="item-qty-tag">Qty: <?php echo esc_html($item_qty); ?> ·
                        ₹<?php echo esc_html(number_format($item_price, 0)); ?></span>
                    </div>
                    <div class="item-line-total">
                      ₹<?php echo esc_html(number_format($item_total, 0)); ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <!-- Financial Receipt Breakdown -->
            <div class="receipt-breakdown">
              <div class="breakdown-row">
                <span>Payment Method</span>
                <span class="val-payment"><?php echo esc_html($payment_method); ?></span>
              </div>
              <?php if ($razorpay_payment_id): ?>
                <div class="breakdown-row">
                  <span>Transaction Ref</span>
                  <span class="val-ref"><?php echo esc_html($razorpay_payment_id); ?></span>
                </div>
              <?php endif; ?>
              <?php if ($subtotal_amount !== '' && floatval($subtotal_amount) > 0): ?>
                <div class="breakdown-row">
                  <span>Item Subtotal</span>
                  <span>₹<?php echo esc_html(number_format(floatval($subtotal_amount), 0)); ?></span>
                </div>
              <?php endif; ?>
              <?php if ($discount_amount !== '' && floatval($discount_amount) > 0): ?>
                <div class="breakdown-row">
                  <span>Coupon Discount</span>
                  <span class="val-free">−₹<?php echo esc_html(number_format(floatval($discount_amount), 0)); ?></span>
                </div>
              <?php endif; ?>
              <?php if ($delivery_fee !== ''): ?>
                <div class="breakdown-row">
                  <span>Delivery Charges<?php echo $courier_name ? ' (' . esc_html($courier_name) . ')' : ''; ?></span>
                  <?php if (floatval($delivery_fee) > 0): ?>
                    <span class="val-payment">₹<?php echo esc_html(number_format(floatval($delivery_fee), 0)); ?></span>
                  <?php else: ?>
                    <span class="val-free">₹0</span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($shipping_eta): ?>
                <div class="breakdown-row">
                  <span>Est. Delivery</span>
                  <span><?php echo esc_html($shipping_eta); ?></span>
                </div>
              <?php endif; ?>
              <div class="breakdown-row grand-total-row">
                <span>Total Amount</span>
                <div class="total-col">
                  <span class="total-number">₹<?php echo esc_html(number_format(floatval($total_amount), 0)); ?></span>
                  <?php if ($is_test && floatval($paid_amount) == 1.00): ?>
                    <span class="test-amount-tag">₹1.00 Paid (Penny Test)</span>
                  <?php endif; ?>
                </div>
              </div>
            </div>

          </div>
        </div>

      </div>
    </section>
    <?php else: ?>
    <section class="thankyou-section">
      <div class="thankyou-layout-card thankyou-empty-card">
        <div class="thankyou-col-left" style="align-items:center;text-align:center;">
          <div class="thankyou-icon" style="margin-bottom:12px;">🌱 🛒</div>
          <h1 class="thankyou-heading">Looking for your order?</h1>
          <p class="thankyou-paragraph" style="max-width:520px;margin-left:auto;margin-right:auto;">
            Order confirmation details are shown right after you complete checkout. If you have already placed an order, you can track its live status using your Order ID.
          </p>
          <div class="thankyou-actions" style="justify-content:center;">
            <button type="button" class="btn-primary open-track-modal-btn" style="cursor:pointer;">
              🚚 Track Live Order
            </button>
            <a href="/shop/" class="btn-primary btn-secondary"
              style="background:#F7F2E8;color:var(--soil);border:1px solid rgba(44,26,14,0.2);">
              Explore Nursery Shop ➔
            </a>
            <a href="https://wa.me/919414216343?text=Hi%20Garden%20Basket%20Hub,%20I%20need%20help%20checking%20my%20order"
              target="_blank" rel="noopener noreferrer" class="btn-primary btn-leaf">
              💬 WhatsApp Support
            </a>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

  </main>
  <?php get_footer(); ?>