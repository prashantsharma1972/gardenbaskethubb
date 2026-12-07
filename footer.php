<!-- ============================================================
     SHARED FOOTER
     ============================================================ -->
<footer>
    <div class="footer-top">
        <div class="footer-brand">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="footer-logo-badge" title="Garden Basket Hub">
                <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/garden-basket-hub-logo.webp'); ?>"
                    alt="Garden Basket Hub" class="footer-logo-img" width="73" height="48" loading="lazy" decoding="async">
            </a>
            <p>Rooted in Jaipur since 2019. Growing healthy plants, heirloom seeds, and green spaces one garden at a
                time.</p>
        </div>

        <div class="footer-col">
            <p class="footer-col-title">Shop Essentials</p>
            <ul>
                <li><a href="/shop/">Seeds</a></li>
                <li><a href="/shop/">Saplings</a></li>
                <li><a href="/shop/">Bulbs</a></li>
                <li><a href="/shop/">Manures & Fertilizers</a></li>
                <li><a href="/shop/">Grow Bags & Pots</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <p class="footer-col-title">Information</p>
            <ul>
                <li><a href="#track-order" class="open-track-modal-btn">🚚 Track Your Order</a></li>
                <li><a href="/about-us/">Our Story (Est. 2019)</a></li>
                <li><a href="/refund-policy/">Refund Policy</a></li>
                <li><a href="/privacy-policy/">Privacy Policy</a></li>
                <li><a href="/terms-and-conditions/">Terms & Conditions</a></li>
                <li><a href="/blog/">Plant Care Guides</a></li>
                <li><a href="/contact-us/">FAQ & Help</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <p class="footer-col-title">Contact our Shop</p>
            <ul>
                <li><a href="https://wa.me/919414216343?text=Hi%20Garden%20Basket%20Hub!" target="_blank"
                        rel="noopener noreferrer">WhatsApp: +91 9414216343</a></li>
                <li><a href="https://www.instagram.com/garden_basket_hubb?stkn=cXloNG9mdjAxemYx" target="_blank"
                        rel="noopener noreferrer">Instagram: @garden_basket_hubb</a></li>
                <li><a href="mailto:prashant753@gmail.com">prashant753@gmail.com</a></li>
                <li><a href="https://maps.app.goo.gl/PNbyJo98EydJKEWw7?g_st=ic" target="_blank"
                        rel="noopener noreferrer">📍 Locate Shop on Maps</a></li>
                <li><a href="/contact-us/">Wholesale & Bulk Enquiries</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>© <?php echo date('Y'); ?> Garden Basket Hub. All rights reserved. · Founded in 2019 in Jaipur 🌿</p>
        <div class="footer-socials" style="display:flex;align-items:center;gap:14px;">
            <!-- Instagram SVG -->
            <a href="https://www.instagram.com/garden_basket_hubb?stkn=cXloNG9mdjAxemYx" target="_blank"
                rel="noopener noreferrer" title="Follow Garden Basket Hub on Instagram"
                style="display:inline-flex;align-items:center;color:var(--sand);text-decoration:none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">
                    <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                    <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                </svg>
            </a>
            <!-- WhatsApp SVG -->
            <a href="https://wa.me/919414216343?text=Hi%20Garden%20Basket%20Hub!" target="_blank"
                rel="noopener noreferrer" title="Chat on WhatsApp"
                style="display:inline-flex;align-items:center;color:var(--sand);text-decoration:none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    aria-hidden="true">
                    <path
                        d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z">
                    </path>
                </svg>
            </a>
        </div>
    </div>
</footer>

<!-- ============================================================
     STICKY FLOATING WHATSAPP CHAT BUTTON
     Shows on every page — click opens WhatsApp chat
     ============================================================ -->
<a id="gbh-whatsapp-float"
    href="https://wa.me/919414216343?text=Hello%20Garden%20Basket%20Hub!%20I%20need%20help%20with%20plants%20%F0%9F%8C%BF"
    target="_blank" rel="noopener noreferrer" aria-label="Chat with us on WhatsApp"
    title="Chat with Garden Basket Hub on WhatsApp">
    <!-- WhatsApp SVG Logo -->
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="28" height="28" fill="none" aria-hidden="true">
        <path fill="#fff"
            d="M24 4C13 4 4 13 4 24c0 3.6 1 7 2.7 9.9L4 44l10.4-2.7A19.9 19.9 0 0 0 24 44c11 0 20-9 20-20S35 4 24 4Z" />
        <path fill="#25D366"
            d="M24 6.3A17.7 17.7 0 0 0 6.3 24c0 3.3.9 6.4 2.5 9.1l.3.5-1.6 5.9 6-1.6.5.3A17.7 17.7 0 1 0 24 6.3Z" />
        <path fill="#fff" fill-rule="evenodd"
            d="M18 14.5c-.4-.9-.8-1-1.2-1H15.6c-.4 0-1 .1-1.5.7-.5.5-2 2-2 4.8s2 5.5 2.3 5.9c.3.4 4 6.3 9.8 8.6 1.4.6 2.5.9 3.3 1.1 1.4.4 2.7.4 3.6.2 1.1-.2 3.4-1.4 3.9-2.7.5-1.3.5-2.5.3-2.7-.1-.2-.5-.3-1-.6-.6-.3-3.4-1.6-3.9-1.8-.5-.2-.9-.3-1.3.3-.4.6-1.5 1.8-1.8 2.2-.3.4-.7.4-1.2.2-.6-.3-2.4-.9-4.6-2.8-1.7-1.5-2.8-3.3-3.2-3.9-.3-.5 0-.8.3-1l1.1-1.3c.3-.3.4-.6.6-1 .2-.4.1-.7-.1-1l-1.7-4.2Z"
            clip-rule="evenodd" />
    </svg>
    <span class="gbh-wa-tooltip">💬 Chat with us!</span>
</a>

<style>
    /* === Sticky WhatsApp Float Button === */
    #gbh-whatsapp-float {
        position: fixed;
        bottom: 28px;
        right: 28px;
        z-index: 9999;
        width: 58px;
        height: 58px;
        background: #25D366;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 20px rgba(37, 211, 102, 0.45), 0 2px 8px rgba(0, 0, 0, 0.18);
        text-decoration: none;
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1),
            box-shadow 0.25s ease;
        animation: gbh-wa-pulse 2.8s ease-in-out infinite;
    }

    #gbh-whatsapp-float:hover {
        transform: scale(1.12);
        box-shadow: 0 6px 28px rgba(37, 211, 102, 0.55), 0 4px 12px rgba(0, 0, 0, 0.22);
        animation: none;
    }

    /* Tooltip */
    .gbh-wa-tooltip {
        position: absolute;
        right: 68px;
        top: 50%;
        transform: translateY(-50%);
        background: #1a1a1a;
        color: #fff;
        font-family: var(--f-body, 'DM Sans', sans-serif);
        font-size: 0.78rem;
        font-weight: 500;
        white-space: nowrap;
        padding: 6px 12px;
        border-radius: 8px;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.2s ease, transform 0.2s ease;
        transform: translateY(-50%) translateX(6px);
    }

    .gbh-wa-tooltip::after {
        content: '';
        position: absolute;
        top: 50%;
        right: -5px;
        transform: translateY(-50%);
        border: 5px solid transparent;
        border-left-color: #1a1a1a;
    }

    #gbh-whatsapp-float:hover .gbh-wa-tooltip {
        opacity: 1;
        transform: translateY(-50%) translateX(0);
    }

    /* Pulse animation */
    @keyframes gbh-wa-pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.5), 0 4px 20px rgba(37, 211, 102, 0.35);
        }

        60% {
            box-shadow: 0 0 0 12px rgba(37, 211, 102, 0), 0 4px 20px rgba(37, 211, 102, 0.35);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(37, 211, 102, 0), 0 4px 20px rgba(37, 211, 102, 0.35);
        }
    }

    /* Mobile: move up slightly above mobile nav area */
    @media (max-width: 600px) {
        #gbh-whatsapp-float {
            bottom: 20px;
            right: 16px;
            width: 50px;
            height: 50px;
        }

        .gbh-wa-tooltip {
            display: none;
            /* hide tooltip on mobile (tap interface) */
        }
    }
</style>

<?php if (is_singular('product')): ?>
<script defer src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js?a1"></script>
<?php endif; ?>
<?php wp_footer(); ?>
</body>

</html>