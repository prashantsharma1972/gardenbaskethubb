<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="preload" as="style" href="/wp-content/themes/gardenbaskethubb/build/checkout/checkout.css?a1">
  <link rel="stylesheet" href="/wp-content/themes/gardenbaskethubb/build/checkout/checkout.css?a1">
  <script type="module" defer fetchpriority="low"
    src="/wp-content/themes/gardenbaskethubb/build/checkout/checkout.bundle.js?a1"></script>
  <?php get_header(); ?>
  <main>
    <?php
    $cart = gbh_get_cart_data();
    ?>


    <!-- ============================================================
     CHECKOUT HERO
     ============================================================ -->
    <section class="page-hero"
      style="background-image: url('/wp-content/uploads/2026/10/section-white-jasmine-planters-bg.webp');">
      <p class="breadcrumb"><a href="/cart/">Bag</a> · Checkout</p>
      <h1>Almost in the <em>soil</em>.</h1>
      <p>Just a few details and your garden will be on its way.</p>
    </section>

    <!-- ============================================================
     CHECKOUT FORM & ORDER SUMMARY
     ============================================================ -->
    <section>
      <?php if (!empty($cart['items'])):
        $indian_states = array(
          'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat',
          'Haryana', 'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh',
          'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab',
          'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh',
          'Uttarakhand', 'West Bengal', 'Andaman and Nicobar Islands', 'Chandigarh',
          'Dadra and Nagar Haveli and Daman and Diu', 'Delhi', 'Jammu and Kashmir', 'Ladakh',
          'Lakshadweep', 'Puducherry',
        );
        $has_saplings = function_exists('gbh_cart_has_saplings') && gbh_cart_has_saplings();
        ?>
        <!-- 2-Step Checkout Progress Bar -->
        <div class="checkout-steps-bar" id="gbh-checkout-steps">
          <div class="step-pill is-active" data-step="1">
            <span class="step-dot">1</span>
            <span class="step-label">Contact &amp; Address</span>
          </div>
          <div class="step-connector"></div>
          <div class="step-pill" data-step="2">
            <span class="step-dot">2</span>
            <span class="step-label">Shipping &amp; Payment</span>
          </div>
        </div>

        <div class="checkout-layout">
          <form id="gbh-checkout-form" class="checkout-form" method="POST">
            <input type="hidden" id="payment_method_input" name="payment_method" value="UPI / Razorpay">

            <!-- ==========================================
                 STAGE 1: CONTACT & DELIVERY ADDRESS
                 ========================================== -->
            <div id="checkout-stage-address">
              <div class="step">
                <h3><span class="num">1</span> Contact Information</h3>
                <div class="form-grid">
                  <div class="form-group full">
                    <label for="chk-email">Email Address</label>
                    <input type="email" id="chk-email" name="email" placeholder="you@email.com" required>
                  </div>
                  <div class="form-group full">
                    <label for="chk-phone">Phone Number (WhatsApp for delivery updates)</label>
                    <input type="tel" id="chk-phone" name="phone" placeholder="+91 9876543210" required>
                  </div>
                </div>
              </div>

              <div class="step">
                <h3><span class="num">2</span> Delivery Address</h3>
                <?php if ($has_saplings): ?>
                  <div class="checkout-sapling-alert">
                    🌱 Your bag contains live saplings — delivery is available within <strong>Jaipur (302xxx / 303xxx)</strong> only.
                  </div>
                <?php endif; ?>

                <div class="form-grid">
                  <div class="form-group">
                    <label for="chk-first-name">First Name</label>
                    <input type="text" id="chk-first-name" name="first_name" placeholder="First name" required>
                  </div>
                  <div class="form-group">
                    <label for="chk-last-name">Last Name</label>
                    <input type="text" id="chk-last-name" name="last_name" placeholder="Last name">
                  </div>
                  <div class="form-group full">
                    <label for="chk-address">Street Address</label>
                    <input type="text" id="chk-address" name="address" placeholder="House no., street, locality" required>
                  </div>
                  <div class="form-group full">
                    <label for="chk-landmark">Landmark (optional)</label>
                    <input type="text" id="chk-landmark" name="landmark" placeholder="Near park, school, etc.">
                  </div>
                  <div class="form-group">
                    <label for="chk-city">City</label>
                    <input type="text" id="chk-city" name="city" placeholder="e.g. Jaipur" required>
                  </div>
                  <div class="form-group">
                    <label for="chk-state">State</label>
                    <select id="chk-state" name="state" required>
                      <option value="">Select State</option>
                      <?php foreach ($indian_states as $st): ?>
                        <option value="<?php echo esc_attr($st); ?>"><?php echo esc_html($st); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-group full">
                    <label for="chk-pincode">Delivery Pincode</label>
                    <input type="text" id="chk-pincode" name="pincode" placeholder="Enter 6-digit pincode (e.g. 302001)"
                      maxlength="6" inputmode="numeric" pattern="[0-9]{6}" required>
                  </div>
                </div>
              </div>

              <div id="checkout-shipping-error" class="checkout-inline-error" style="display:none;"></div>

              <button type="button" id="gbh-continue-shipping-btn" class="btn-primary btn-continue-step"
                style="width:100%;text-align:center;padding:18px;">
                Continue to Shipping &amp; Payment ➔
              </button>
            </div>

            <!-- ==========================================
                 STAGE 2: LIVE SHIPROCKET RATE & PAYMENT
                 ========================================== -->
            <div id="checkout-stage-payment" style="display:none;">
              <div class="checkout-review-card">
                <div class="review-header">
                  <div>
                    <span class="review-kicker">Delivering To</span>
                    <strong id="review-customer-name"></strong>
                  </div>
                  <button type="button" id="gbh-edit-address-btn" class="btn-edit-address">✎ Edit Details</button>
                </div>
                <p id="review-full-address" class="review-address-text"></p>
                <p id="review-contact-line" class="review-contact-text"></p>
              </div>

              <div class="checkout-shipping-card">
                <div class="shipping-card-top">
                  <span class="shipping-badge" id="review-shipping-badge">🚚 Shiprocket Recommended</span>
                  <strong class="shipping-fee-pill" id="review-shipping-fee">₹0</strong>
                </div>
                <div class="shipping-card-meta">
                  <div><span>Courier Partner</span><strong id="review-courier-name">—</strong></div>
                  <div><span>Estimated Delivery</span><strong id="review-eta">—</strong></div>
                  <div><span>Billable Weight</span><strong id="review-weight">—</strong></div>
                </div>
              </div>

              <div class="step">
                <h3><span class="num">3</span> Payment Method</h3>
                <div class="pay-option selected" style="cursor:default;">
                  <span class="ic">📱</span>
                  <div>
                    <div class="label">Instant Online Payment (UPI / Cards / Net Banking)</div>
                    <div class="sub">Pay securely via Google Pay, PhonePe, Paytm, UPI, Debit/Credit Card or Net Banking (Powered by Razorpay)</div>
                  </div>
                </div>
              </div>

              <button type="submit" class="btn-primary btn-place-order" style="width:100%;text-align:center;padding:18px;">
                Pay &amp; Place Order · <?php echo esc_html($cart['total_formatted']); ?>
              </button>
            </div>
          </form>

          <!-- Order Summary Sidebar -->
          <aside class="cart-summary">
            <h3>Your Order</h3>
            <?php foreach ($cart['items'] as $item): ?>
              <div class="row">
                <span><?php echo esc_html($item['title']); ?> × <?php echo esc_html($item['quantity']); ?></span>
                <span><?php echo esc_html($item['line_total_formatted']); ?></span>
              </div>
            <?php endforeach; ?>

            <div class="row summary-divider">
              <span>Item Subtotal</span>
              <span id="checkout-summary-subtotal"><?php echo esc_html($cart['subtotal_formatted']); ?></span>
            </div>

            <div class="row">
              <span>Parcel Weight</span>
              <span id="checkout-summary-weight"><?php echo esc_html($cart['total_weight_formatted']); ?></span>
            </div>

            <?php if ($cart['discount'] > 0): ?>
              <div class="row">
                <span>Coupon Discount</span>
                <span class="color-leaf"><?php echo esc_html($cart['discount_formatted']); ?></span>
              </div>
            <?php endif; ?>

            <div class="row">
              <div>
                <span>Delivery Charge</span>
                <small id="checkout-summary-eta" class="summary-eta-note" style="display:none;"></small>
              </div>
              <span id="checkout-summary-delivery" class="delivery-pending">Calculated next step</span>
            </div>

            <div class="row total">
              <span id="checkout-summary-total-label">Subtotal (excl. shipping)</span>
              <span id="checkout-summary-total"><?php echo esc_html($cart['total_formatted']); ?></span>
            </div>

            <p
              style="font-family:var(--f-mono);font-size:0.7rem;color:var(--clay);margin-top:16px;letter-spacing:0.06em;text-align:center;">
              🔒 256-Bit SSL Secure Checkout · Live Shiprocket Rates
            </p>
          </aside>
        </div>
      <?php else: ?>
        <div class="empty-cart-view-container">
          <div class="empty-icon">🛒 🌿</div>
          <h2 class="empty-title">Your bag is empty</h2>
          <p class="empty-desc">Add items to your shopping bag before proceeding to checkout.</p>
          <a href="/shop/" class="btn-primary empty-btn">
            Explore Nursery Shop ➔
          </a>
        </div>
      <?php endif; ?>
    </section>


  </main>
  <?php get_footer(); ?>