import '../../src-utilities/main.js';
import '../../src-utilities/global.js';
import './checkout.scss';

(function($) {
    'use strict';

    let shippingVerified = false;

    function updateStepIndicator(step) {
        let $pills = $('#gbh-checkout-steps .step-pill');
        $pills.removeClass('is-active is-done');
        if (step === 1) {
            $pills.filter('[data-step="1"]').addClass('is-active');
        } else {
            $pills.filter('[data-step="1"]').addClass('is-done');
            $pills.filter('[data-step="2"]').addClass('is-active');
        }
    }

    function showCheckoutInlineError(msg) {
        let $err = $('#checkout-shipping-error');
        if (msg) {
            $err.text(msg).slideDown(150);
        } else {
            $err.hide().text('');
        }
    }

    function resetToAddressStage() {
        shippingVerified = false;
        $('#checkout-stage-payment').hide();
        $('#checkout-stage-address').fadeIn(180);
        updateStepIndicator(1);

        $('#checkout-summary-delivery')
            .addClass('delivery-pending')
            .text('Calculated next step');
        $('#checkout-summary-eta').hide().text('');
        $('#checkout-summary-total-label').text('Subtotal (excl. shipping)');

        let baseSubtotalText = $('#gbh-checkout-form').data('base-total-formatted');
        if (baseSubtotalText) {
            $('#checkout-summary-total').text(baseSubtotalText);
        }
    }

    // Store initial excl-shipping formatted total cleanly
    $(function() {
        let $form = $('#gbh-checkout-form');
        if ($form.length) {
            $form.data('base-total-formatted', $('#checkout-summary-total').text());
        }
    });

    // Step 1 -> Step 2: Validate Address & Fetch Live Shiprocket Rate
    $(document).on('click', '#gbh-continue-shipping-btn', function(e) {
        e.preventDefault();
        showCheckoutInlineError('');

        let $form = $('#gbh-checkout-form');
        let stage1Inputs = $('#checkout-stage-address').find('input, select');
        for (let i = 0; i < stage1Inputs.length; i++) {
            if (!stage1Inputs[i].checkValidity()) {
                stage1Inputs[i].reportValidity();
                return;
            }
        }

        let email = $form.find('input[name="email"]').val().trim();
        let phone = $form.find('input[name="phone"]').val().trim();
        let firstName = $form.find('input[name="first_name"]').val().trim();
        let lastName = $form.find('input[name="last_name"]').val().trim();
        let address = $form.find('input[name="address"]').val().trim();
        let landmark = $form.find('input[name="landmark"]').val().trim();
        let city = $form.find('input[name="city"]').val().trim();
        let state = $form.find('select[name="state"]').val().trim();
        let pincode = $form.find('input[name="pincode"]').val().replace(/\D/g, '');

        $form.find('input[name="pincode"]').val(pincode);
        if (pincode.length !== 6) {
            showCheckoutInlineError('Please enter a valid 6-digit delivery pincode.');
            $form.find('input[name="pincode"]').focus();
            return;
        }

        let $btn = $(this);
        $btn.prop('disabled', true).text('Calculating Live Shiprocket Rate...');

        $.ajax({
            url: gbh_ajax_obj.ajax_url,
            type: 'POST',
            data: {
                action: 'gbh_calculate_shipping',
                nonce: gbh_ajax_obj.nonce,
                pincode: pincode,
                city: city,
                state: state,
                address: address
            },
            success: function(res) {
                $btn.prop('disabled', false).text('Continue to Shipping & Payment ➔');
                if (res && res.success && res.data && res.data.cart && res.data.shipping) {
                    let cart = res.data.cart;
                    let ship = res.data.shipping;
                    shippingVerified = true;

                    // Populate Address Review Card
                    let fullName = (firstName + ' ' + lastName).trim();
                    let fullAddr = address + (landmark ? ' (' + landmark + ')' : '') + ', ' + city + ', ' + state + ' - ' + pincode;
                    $('#review-customer-name').text(fullName);
                    $('#review-full-address').text(fullAddr);
                    $('#review-contact-line').text(email + ' · ' + phone);

                    // Populate Live Shiprocket Rate Card
                    $('#review-shipping-badge').text(ship.is_hyperlocal ? '⚡ Jaipur Same-Day Express' : '🚚 Shiprocket Recommended');
                    $('#review-shipping-fee').text(cart.delivery_fee_formatted);
                    $('#review-courier-name').text(ship.courier_name || 'Shiprocket Courier');
                    $('#review-eta').text(ship.eta_label || '3-5 business days');
                    let weightDisplay = (ship.chargeable_weight || cart.total_weight_kg) + ' kg';
                    $('#review-weight').text(weightDisplay);

                    // Sync Sidebar Summary & Pay CTA
                    $('#checkout-summary-weight').text(weightDisplay);
                    $('#checkout-summary-delivery').removeClass('delivery-pending').text(cart.delivery_fee_formatted);
                    $('#checkout-summary-eta').text((ship.courier_name ? ship.courier_name + ' · ' : '') + (ship.eta_label || '')).show();
                    $('#checkout-summary-total-label').text('Total Payable');
                    $('#checkout-summary-total').text(cart.total_formatted);
                    $('.btn-place-order').text('Pay & Place Order · ' + cart.total_formatted);

                    $('#checkout-stage-address').hide();
                    $('#checkout-stage-payment').fadeIn(200);
                    updateStepIndicator(2);

                    let topTarget = $('#gbh-checkout-steps').offset();
                    if (topTarget) {
                        $('html, body').animate({ scrollTop: Math.max(0, topTarget.top - 90) }, 250);
                    }
                } else {
                    let msg = (res && res.data && res.data.message) ? res.data.message : 'Unable to fetch shipping rates for this pincode.';
                    showCheckoutInlineError(msg);
                    if (window.gbh && window.gbh.showToast) {
                        window.gbh.showToast(msg, 'error');
                    }
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Continue to Shipping & Payment ➔');
                let msg = 'Could not reach shipping calculator. Please try again.';
                showCheckoutInlineError(msg);
                if (window.gbh && window.gbh.showToast) {
                    window.gbh.showToast(msg, 'error');
                }
            }
        });
    });

    $(document).on('click', '#gbh-edit-address-btn', function(e) {
        e.preventDefault();
        resetToAddressStage();
    });

    // 8. Payment Method Selection (Checkout)
    $(document).on('click', '.pay-option', function() {
        $('.pay-option').removeClass('selected');
        $(this).addClass('selected');
        let method = $(this).find('.label').text().trim();
        $('#payment_method_input').val(method);
    });

    // 9. Checkout Form Submission with Razorpay Modal Integration
    $(document).on('submit', '#gbh-checkout-form', function(e) {
        e.preventDefault();

        // If user pressed Enter inside Stage 1, run shipping step first instead of skipping to Razorpay
        if (!shippingVerified || $('#checkout-stage-payment').is(':hidden')) {
            $('#gbh-continue-shipping-btn').trigger('click');
            return;
        }

        let $form = $(this);
        let $btn = $form.find('.btn-place-order');
        let paymentMethod = $('#payment_method_input').val() || 'UPI / Razorpay';
        let activeOrderText = $btn.text();

        console.log('[GBH Checkout] Initiating checkout submission. Selected Payment Method:', paymentMethod);

        $btn.prop('disabled', true).text('Processing Order...');

        let processFinalOrderPlacement = function(extraFields) {
            let formData = $form.serializeArray();
            formData.push({ name: 'action', value: 'gbh_place_order' });
            formData.push({ name: 'nonce', value: gbh_ajax_obj.nonce });
            if (extraFields && Array.isArray(extraFields)) {
                extraFields.forEach(function(f) { formData.push(f); });
            }

            console.log('[GBH Checkout] Submitting order payload to backend...', formData);

            $.ajax({
                url: gbh_ajax_obj.ajax_url,
                type: 'POST',
                data: $.param(formData),
                success: function(response) {
                    console.log('[GBH Checkout] Backend order response:', response);
                    if (response.success) {
                        window.gbh.showToast(response.data.message || 'Order placed successfully!', 'success');
                        setTimeout(function() {
                            window.location.href = response.data.redirect_url;
                        }, 1000);
                    } else {
                        $btn.prop('disabled', false).text(activeOrderText);
                        let errMsg = (response.data && response.data.message) ? response.data.message : 'Order processing failed. Please try again.';
                        console.error('[GBH Checkout] Order creation rejected:', errMsg);
                        window.gbh.showToast(errMsg, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('[GBH Checkout] Order AJAX network/server error:', error, xhr.responseText);
                    $btn.prop('disabled', false).text(activeOrderText);
                    window.gbh.showToast('Order processing failed due to server connection error. Please try again.', 'error');
                }
            });
        };

        // If Online Payment (Razorpay / UPI), launch Razorpay Checkout Popup
        if (paymentMethod.indexOf('Razorpay') !== -1 || paymentMethod.indexOf('UPI') !== -1 || paymentMethod.indexOf('Partial') !== -1) {
            let customerEmail = $form.find('input[name="email"]').val();
            let pincode = $form.find('input[name="pincode"]').val().replace(/\D/g, '');
            let city = $form.find('input[name="city"]').val().trim();
            let state = $form.find('select[name="state"]').val().trim();
            let address = $form.find('input[name="address"]').val().trim();
            console.log('[GBH Checkout] Requesting Razorpay Order ID for customer:', customerEmail);

            $.ajax({
                url: gbh_ajax_obj.ajax_url,
                type: 'POST',
                data: {
                    action: 'gbh_create_razorpay_order',
                    nonce: gbh_ajax_obj.nonce,
                    email: customerEmail,
                    pincode: pincode,
                    city: city,
                    state: state,
                    address: address
                },
                success: function(res) {
                    console.log('[GBH Checkout] Razorpay order creation response:', res);
                    if (res.success && typeof Razorpay !== 'undefined') {
                        let options = {
                            "key": res.data.key_id,
                            "order_id": res.data.razorpay_order_id,
                            "amount": res.data.amount,
                            "currency": "INR",
                            "name": "Garden Basket Hub",
                            "description": res.data.is_tester ? "🌱 GBH Test Order · ₹1 Verification" : "Nursery Plants & Supplies Order",
                            "handler": function (response){
                                console.log('[GBH Checkout] Razorpay payment successful! Details:', response);
                                processFinalOrderPlacement([
                                    { name: 'razorpay_payment_id', value: response.razorpay_payment_id },
                                    { name: 'razorpay_order_id', value: response.razorpay_order_id || res.data.razorpay_order_id },
                                    { name: 'razorpay_signature', value: response.razorpay_signature || '' }
                                ]);
                            },
                            "prefill": {
                                "name": $form.find('input[name="first_name"]').val() + ' ' + $form.find('input[name="last_name"]').val(),
                                "email": customerEmail,
                                "contact": $form.find('input[name="phone"]').val()
                            },
                            "theme": { "color": "#3A6B35" },
                            "modal": {
                                "ondismiss": function() {
                                    console.warn('[GBH Checkout] Razorpay payment modal closed by user.');
                                    $btn.prop('disabled', false).text(activeOrderText);
                                    window.gbh.showToast('Payment window closed. Order was not placed.', 'warning');
                                }
                            }
                        };

                        let rzp1 = new Razorpay(options);

                        // Official Razorpay Payment Failure Event Listener
                        rzp1.on('payment.failed', function(failureResponse) {
                            console.error('[GBH Checkout] Razorpay payment failed:', failureResponse.error);
                            $btn.prop('disabled', false).text(activeOrderText);
                            let failureReason = (failureResponse.error && failureResponse.error.description) 
                                ? failureResponse.error.description 
                                : 'Payment failed. Please try again with another UPI app or card.';
                            window.gbh.showToast('Payment Failed: ' + failureReason, 'error');
                        });

                        rzp1.open();
                    } else {
                        $btn.prop('disabled', false).text(activeOrderText);
                        let errMsg = (res.data && res.data.message) ? res.data.message : 'Unable to initiate payment gateway. Please try again with UPI or Card.';
                        console.error('[GBH Checkout] Razorpay initialization failed:', errMsg);
                        window.gbh.showToast(errMsg, 'error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('[GBH Checkout] Razorpay gateway AJAX connection failed:', error, xhr.responseText);
                    $btn.prop('disabled', false).text(activeOrderText);
                    window.gbh.showToast('Payment server connection failed. Please try again.', 'error');
                }
            });
        } else {
            $btn.prop('disabled', false).text(activeOrderText);
            window.gbh.showToast('Please complete online payment via UPI, Cards, or Net Banking.', 'warning');
        }
    });

})(jQuery);