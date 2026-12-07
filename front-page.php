<?php
/**
 * Garden Basket Hub — Homepage Front Page Template
 * Dynamic: Products (6 recent), Reels (4 recent), Blogs (3 recent)
 */
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="preload" as="image" href="/wp-content/uploads/2026/10/hero-gardening-sunflowers-bg.webp" fetchpriority="high">
  <link rel="preload" as="style" href="/wp-content/themes/gardenbaskethubb/build/frontPage/frontPage.css?a1">
  <link rel="stylesheet" href="/wp-content/themes/gardenbaskethubb/build/frontPage/frontPage.css?a1">
  <script type="module" defer fetchpriority="low"
    src="/wp-content/themes/gardenbaskethubb/build/frontPage/frontPage.bundle.js?a1"></script>
  <?php get_header(); ?>
  <main>

    <!-- ============================================================
     HOMEPAGE HERO SECTION (CR §4.1)
     ============================================================ -->
    <section class="page-hero home-hero" style="background-image: url('/wp-content/uploads/2026/10/hero-gardening-sunflowers-bg.webp');">
      <p class="breadcrumb">🌿 Rooted in Jaipur Since 2019 · Same-Day Delivery</p>
      <h1>Growing happiness, <em>one seed</em> at a time.</h1>
      <p>
        Fresh pesticide-free saplings, heirloom organic seeds, nutrient-rich vermicompost, and essential gardening
        tools delivered directly to your doorstep.
      </p>
      <div class="hero-actions" style="margin-top:24px;display:flex;gap:12px;justify-content:center;">
        <a href="/shop/" class="btn-primary">
          Explore Shop ➔
        </a>
        <a href="/about-us/" class="btn-ghost">
          Read Our Story
        </a>
      </div>
    </section>

    <!-- ============================================================
     FEATURED CATEGORIES (CR §4.2)
     ============================================================ -->
    <section class="platform-services home-categories-section" data-bg="/wp-content/uploads/2026/10/section-climbing-ivy-vine-bg.webp">
      <div class="container">
        <p class="section-label">Browse by category</p>
        <h2 class="section-title">Everything for your home garden</h2>

        <div class="cat-grid-wrapper">
          <a href="/shop/?category=seeds" class="cat-card">
            <div class="cat-icon">🌱</div>
            <h3 class="cat-title">Seeds</h3>
            <span class="cat-meta">120+ Varieties</span>
          </a>

          <a href="/shop/?category=saplings" class="cat-card">
            <div class="cat-icon">🌿</div>
            <h3 class="cat-title">Saplings</h3>
            <span class="cat-meta">Jaipur Only</span>
          </a>

          <a href="/shop/?category=manures-fertilizers" class="cat-card">
            <div class="cat-icon">🪴</div>
            <h3 class="cat-title">Compost &amp; Soil</h3>
            <span class="cat-meta">100% Organic</span>
          </a>

          <a href="/shop/?category=tools" class="cat-card">
            <div class="cat-icon">🛠️</div>
            <h3 class="cat-title">Tools</h3>
            <span class="cat-meta">Durable Kits</span>
          </a>

          <a href="/shop/?category=pots" class="cat-card">
            <div class="cat-icon">🌸</div>
            <h3 class="cat-title">Pots &amp; Planters</h3>
            <span class="cat-meta">Terracotta &amp; Plastic</span>
          </a>
        </div>
      </div>
    </section>

    <!-- ============================================================
     FEATURED PRODUCTS — DYNAMIC FROM WORDPRESS CPT (6 Recent) (CR §4.2)
     ============================================================ -->
    <section class="experience section-sand home-bestsellers-section" data-bg="/wp-content/uploads/2026/10/section-potted-plants-balcony-bg.webp">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="section-label">Handpicked favorites</p>
            <h2 class="section-title">Best Sellers This Season</h2>
          </div>
          <a href="/shop/" class="btn-ghost">View All Products ➔</a>
        </div>

        <div class="product-grid">
          <?php
          $home_products = new WP_Query(array(
            'post_type'      => 'product',
            'posts_per_page' => 6,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
          ));

          if ($home_products->have_posts()):
            while ($home_products->have_posts()):
              $home_products->the_post();
              $hp_id = get_the_ID();

              // Price with dual fallback (get_post_meta + get_field)
              $hp_price = get_post_meta($hp_id, 'product_price', true);
              if (!$hp_price && function_exists('get_field')) $hp_price = get_field('product_price');
              if (!$hp_price) $hp_price = get_post_meta($hp_id, '_regular_price', true);
              if (!$hp_price) $hp_price = get_post_meta($hp_id, '_price', true);

              $hp_offer = get_post_meta($hp_id, 'product_offer_price', true);
              if (!$hp_offer && function_exists('get_field')) $hp_offer = get_field('product_offer_price');
              if (!$hp_offer) $hp_offer = get_post_meta($hp_id, '_sale_price', true);

              $hp_badge = get_post_meta($hp_id, 'discount_label', true);
              if (!$hp_badge && function_exists('get_field')) $hp_badge = get_field('discount_label');

              // Thumbnail with fallback (cropped card size for fast grid rendering)
              if (function_exists('gbh_get_product_main_image_url')) {
                  $hp_thumb = gbh_get_product_main_image_url($hp_id, 'gbh-card');
              } else {
                  $hp_thumb = get_the_post_thumbnail_url($hp_id, 'gbh-card');
                  if (!$hp_thumb && function_exists('get_field')) $hp_thumb = get_field('product_image');
                  if (!$hp_thumb) $hp_thumb = get_post_meta($hp_id, 'product_image', true);
              }

              // Product category taxonomy label
              $hp_terms = get_the_terms($hp_id, 'product_cat');
              $hp_cat = ($hp_terms && !is_wp_error($hp_terms)) ? $hp_terms[0]->name : 'Garden Essential';
              $is_hp_sapling = false;
              if ($hp_terms && !is_wp_error($hp_terms)) {
                  foreach ($hp_terms as $t) {
                      if ($t->slug === 'saplings' || strtolower($t->name) === 'saplings') {
                          $is_hp_sapling = true;
                          break;
                      }
                  }
              }
              $hp_desc = function_exists('gbh_clean_text_snippet')
                ? gbh_clean_text_snippet(get_the_excerpt(), 35)
                : wp_trim_words(get_the_excerpt(), 35, '...');
              $has_hp_discount = ($hp_offer && (!$hp_price || floatval($hp_offer) < floatval($hp_price)));
              ?>
              <div class="product-card" data-product-id="<?php echo esc_attr($hp_id); ?>" data-is-sapling="<?php echo $is_hp_sapling ? '1' : '0'; ?>" data-permalink="<?php the_permalink(); ?>">
                <div class="product-img">
                  <a href="<?php the_permalink(); ?>" style="display:flex;width:100%;height:100%;align-items:center;justify-content:center;text-decoration:none;color:inherit;">
                    <?php if ($hp_thumb): ?>
                      <img src="<?php echo esc_url($hp_thumb); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" decoding="async">
                    <?php else: ?>
                      <div style="width:100%; height:100%; background:#f4f4f4; display:flex; align-items:center; justify-content:center; font-size:3rem;">🌱</div>
                    <?php endif; ?>
                  </a>

                  <?php if ($hp_badge): ?>
                    <span class="badge-hot"><?php echo esc_html($hp_badge); ?></span>
                  <?php elseif ($is_hp_sapling): ?>
                    <span class="badge-jaipur">Jaipur Only</span>
                  <?php endif; ?>
                </div>

                <div class="product-body">
                  <div class="product-category"><?php echo esc_html($hp_cat); ?></div>
                  <div class="product-name"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></div>
                  <?php if ($hp_desc): ?>
                    <div class="product-desc"><?php echo esc_html($hp_desc); ?></div>
                  <?php endif; ?>
                  <?php $hp_display_price = $has_hp_discount ? $hp_offer : ($hp_price !== '' ? $hp_price : $hp_offer); ?>
                  <div class="product-footer">
                    <?php if ($hp_display_price !== ''): ?>
                      <div class="product-price">
                        ₹<?php echo esc_html($hp_display_price); ?>
                        <?php if ($has_hp_discount && $hp_price): ?><del>₹<?php echo esc_html($hp_price); ?></del><?php endif; ?>
                      </div>
                      <button class="add-btn" data-product-id="<?php echo esc_attr($hp_id); ?>" data-is-sapling="<?php echo $is_hp_sapling ? '1' : '0'; ?>">Add to bag</button>
                    <?php else: ?>
                      <div class="product-price"></div>
                      <a href="<?php the_permalink(); ?>" class="add-btn" style="text-decoration:none;">View Details</a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endwhile;
            wp_reset_postdata(); ?>

          <?php else: ?>
            <!-- Static Demo Cards if DB empty -->
            <div class="product-card" data-is-sapling="1">
              <div class="product-img">🌱 <span class="badge-jaipur">Jaipur Only</span></div>
              <div class="product-body">
                <div class="product-category">Saplings</div>
                <div class="product-name"><a href="/shop/?category=saplings">Tomato Sapling Tray</a></div>
                <div class="product-desc">6 healthy saplings, 3 weeks old. Same-day delivery in Jaipur.</div>
                <div class="product-footer">
                  <div class="product-price">₹199</div><button class="add-btn" data-is-sapling="1">Add to bag</button>
                </div>
              </div>
            </div>

            <div class="product-card">
              <div class="product-img">🌿 <span class="badge-hot">Bestseller</span></div>
              <div class="product-body">
                <div class="product-category">Seeds</div>
                <div class="product-name"><a href="/shop/">Monsoon Veg Seed Kit</a></div>
                <div class="product-desc">8 heirloom varieties, perfect for monsoon planting.</div>
                <div class="product-footer">
                  <div class="product-price">₹349</div><button class="add-btn">Add to bag</button>
                </div>
              </div>
            </div>

            <div class="product-card">
              <div class="product-img">🪴 <span class="badge-hot">Bestseller</span></div>
              <div class="product-body">
                <div class="product-category">Compost</div>
                <div class="product-name"><a href="/shop/">Organic Vermicompost 5kg</a></div>
                <div class="product-desc">Premium quality, ideal for terrace &amp; balcony gardens.</div>
                <div class="product-footer">
                  <div class="product-price">₹299</div><button class="add-btn">Add to bag</button>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- ============================================================
     CR §6: STAR FEATURED PRODUCT — HIGH-CONVERTING SHOWCASE
     100% Dynamic: Controlled from WP Admin -> Pages -> Home Page (or auto-detects)
     ============================================================ -->
    <?php
    $star_data = function_exists('gbh_get_star_product_data') ? gbh_get_star_product_data() : array();
    if (!empty($star_data) && !empty($star_data['id'])):
      $booster_id = (int) $star_data['id'];
      $booster_img = !empty($star_data['img']) ? $star_data['img'] : '';
      $star_title = !empty($star_data['title']) ? $star_data['title'] : get_the_title($booster_id);
      $star_subtitle = isset($star_data['subtitle']) ? $star_data['subtitle'] : '';
      $star_desc = isset($star_data['desc']) ? $star_data['desc'] : '';
      $star_badge = isset($star_data['badge']) ? $star_data['badge'] : '';
      $star_kicker = isset($star_data['kicker']) ? $star_data['kicker'] : '';
      $star_tag = isset($star_data['tag']) ? $star_data['tag'] : '';
      $star_price = isset($star_data['price']) ? $star_data['price'] : '';
      $star_offer = isset($star_data['offer_price']) ? $star_data['offer_price'] : '';
      $star_stock = isset($star_data['stock']) ? $star_data['stock'] : '';

      // Pricing & discount calculations (never inject fake price if blank)
      $curr_price = ($star_offer !== '') ? $star_offer : $star_price;
      $has_discount = ($star_price !== '' && $star_offer !== '' && floatval($star_price) > floatval($star_offer));
      $save_amt = $has_discount ? round(floatval($star_price) - floatval($star_offer)) : 0;
      $save_pct = ($has_discount && floatval($star_price) > 0) ? round(($save_amt / floatval($star_price)) * 100) : 0;
      ?>
    <section class="star-product-section" id="gbh-star-booster" data-bg="/wp-content/uploads/2026/10/section-bougainvillea-floral-bg.webp">
      <div class="container">
        <div class="star-product-card">
          <div class="star-product-grid">
            
            <!-- Visual Column -->
            <div class="star-product-media">
              <?php if ($star_badge): ?>
                <div class="star-badge-glow"><?php echo esc_html($star_badge); ?></div>
              <?php endif; ?>
              <div class="star-img-wrapper">
                <div class="star-img-display">
                  <?php if ($booster_img): ?>
                    <img src="<?php echo esc_url($booster_img); ?>" alt="<?php echo esc_attr($star_title); ?>" loading="lazy">
                  <?php else: ?>
                    <span>🌿 🧪 🌸</span>
                  <?php endif; ?>
                </div>
                <div class="star-organic-seal">
                  <span>100%</span>
                  <strong>Organic</strong>
                </div>
              </div>
              <?php if (!empty($star_data['thumb_1']) || !empty($star_data['thumb_2']) || !empty($star_data['thumb_3'])): ?>
                <div class="star-media-thumbnails">
                  <?php if (!empty($star_data['thumb_1'])): ?><span class="star-thumb active"><?php echo esc_html($star_data['thumb_1']); ?></span><?php endif; ?>
                  <?php if (!empty($star_data['thumb_2'])): ?><span class="star-thumb"><?php echo esc_html($star_data['thumb_2']); ?></span><?php endif; ?>
                  <?php if (!empty($star_data['thumb_3'])): ?><span class="star-thumb"><?php echo esc_html($star_data['thumb_3']); ?></span><?php endif; ?>
                </div>
              <?php endif; ?>
            </div>

            <!-- Content & Conversion Column -->
            <div class="star-product-content">
              <?php if ($star_kicker || $star_tag): ?>
                <div class="star-kicker">
                  <?php if ($star_kicker): ?><span class="star-rating"><?php echo esc_html($star_kicker); ?></span><?php endif; ?>
                  <?php if ($star_tag): ?><span class="star-tag"><?php echo esc_html($star_tag); ?></span><?php endif; ?>
                </div>
              <?php endif; ?>
              
              <?php if ($star_title): ?>
                <h2 class="star-title"><a href="<?php echo esc_url(get_permalink($booster_id)); ?>" style="color:inherit;text-decoration:none;"><?php echo esc_html($star_title); ?></a></h2>
              <?php endif; ?>
              <?php if ($star_subtitle): ?>
                <p class="star-subtitle"><?php echo esc_html($star_subtitle); ?></p>
              <?php endif; ?>
              
              <?php if ($star_desc): ?>
                <p class="star-desc">
                  <?php echo esc_html($star_desc); ?>
                </p>
              <?php endif; ?>

              <!-- Feature Badges (only shown when defined) -->
              <?php if (!empty($star_data['features']) && is_array($star_data['features'])): ?>
                <div class="star-features-grid">
                  <?php foreach ($star_data['features'] as $feat): ?>
                    <div class="star-feat-item">
                      <span class="feat-ic"><?php echo esc_html($feat['icon']); ?></span>
                      <div><strong><?php echo esc_html($feat['title']); ?></strong><span><?php echo esc_html($feat['desc']); ?></span></div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <!-- Pricing Bar (only shown when price or stock is present) -->
              <?php if ($curr_price !== '' || $star_stock !== ''): ?>
                <div class="star-price-box">
                  <?php if ($curr_price !== ''): ?>
                    <div class="star-price-wrap">
                      <span class="star-price-curr">₹<?php echo esc_html($curr_price); ?></span>
                      <?php if ($has_discount): ?>
                        <del class="star-price-mrp">₹<?php echo esc_html($star_price); ?></del>
                        <span class="star-save-pill">Save <?php echo esc_html($save_pct); ?>% (₹<?php echo esc_html($save_amt); ?> OFF)</span>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                  <?php if ($star_stock !== ''): ?>
                    <div class="star-stock-indicator"><?php echo esc_html($star_stock); ?></div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <!-- Quantity Stepper & Direct 1-Click Add to Bag (or View Details if no price) -->
              <div class="star-action-bar">
                <?php if ($curr_price !== ''): ?>
                  <div class="star-qty-selector">
                    <label for="star-booster-qty">Quantity</label>
                    <div class="qty-stepper star-stepper">
                      <button type="button" class="qty-minus" id="star-qty-minus" aria-label="Decrease quantity">−</button>
                      <input type="number" id="star-booster-qty" value="1" min="1" max="50" readonly aria-label="Quantity">
                      <button type="button" class="qty-plus" id="star-qty-plus" aria-label="Increase quantity">+</button>
                    </div>
                  </div>

                  <div class="star-cta-group">
                    <button type="button" class="btn-primary btn-star-add" id="star-add-to-bag-btn" 
                            data-product-id="<?php echo esc_attr($booster_id); ?>" 
                            data-product-name="<?php echo esc_attr($star_title); ?>">
                      🛒 Add to Bag ➔
                    </button>
                    <button type="button" class="btn-secondary btn-star-buy-now" id="star-buy-now-btn"
                            data-product-id="<?php echo esc_attr($booster_id); ?>">
                      ⚡ Buy Now
                    </button>
                  </div>
                <?php else: ?>
                  <div class="star-cta-group">
                    <a href="<?php echo esc_url(get_permalink($booster_id)); ?>" class="btn-primary" style="text-decoration:none;">
                      View Product Details ➔
                    </a>
                  </div>
                <?php endif; ?>
              </div>

              <!-- Trust Footer -->
              <div class="star-trust-strip">
                <span>🚚 Fast Pan-India Shipping</span>
                <span>🌿 100% Non-Chemical Safe</span>
                <span>💬 Free WhatsApp Dosage Guidance</span>
              </div>

            </div>

          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ============================================================
     GARDENING REELS — DYNAMIC FROM WORDPRESS CPT (4 Recent)
     ============================================================ -->
    <section class="staff-augmentation">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="section-label">Quick Video Guides</p>
            <h2 class="section-title">Learn as you grow</h2>
          </div>
          <a href="/reels/" class="btn-ghost">Watch All Reels ➔</a>
        </div>

        <div class="reels-grid">
          <?php
          $pinned_reels_ids = get_posts(array(
            'post_type'      => 'reels',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
            'meta_key'       => '_gbh_reel_featured',
            'meta_value'     => '1',
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
          ));

          $reel_ids = is_array($pinned_reels_ids) ? $pinned_reels_ids : array();
          if (count($reel_ids) < 4) {
            $more_reels_ids = get_posts(array(
              'post_type'      => 'reels',
              'posts_per_page' => 4 - count($reel_ids),
              'post_status'    => 'publish',
              'post__not_in'   => $reel_ids,
              'orderby'        => 'date',
              'order'          => 'DESC',
              'fields'         => 'ids',
            ));
            if (is_array($more_reels_ids)) {
              $reel_ids = array_merge($reel_ids, $more_reels_ids);
            }
          }

          $home_reels = !empty($reel_ids) ? new WP_Query(array(
            'post_type'      => 'reels',
            'post__in'       => $reel_ids,
            'orderby'        => 'post__in',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
          )) : new WP_Query(array('post_type' => 'reels', 'post__in' => array(0)));

          if ($home_reels->have_posts()):
            $reel_classes = array('r1', 'r2', 'r3', 'r4');
            $reel_index   = 0;
            while ($home_reels->have_posts()):
              $home_reels->the_post();
              $hr_id    = get_the_ID();
              $hr_views = get_post_meta($hr_id, 'reel_view_count', true);
              if (!$hr_views && function_exists('get_field')) $hr_views = get_field('reel_view_count');
              if (!$hr_views) $hr_views = get_post_meta($hr_id, 'view_count', true);

              $hr_title = get_the_title() ? get_the_title() : 'Gardening Reel';
              $hr_thumb = get_the_post_thumbnail_url($hr_id, 'gbh-card');
              if (!$hr_thumb) $hr_thumb = get_the_post_thumbnail_url($hr_id, 'large');
              if (!$hr_thumb && function_exists('get_field')) {
                $hr_thumb = get_field('thumbnail_image', $hr_id) ?: (get_field('product_image', $hr_id) ?: get_field('banner_image', $hr_id));
              }
              if (!$hr_thumb) {
                $hr_thumb = get_post_meta($hr_id, 'thumbnail_image', true) ?: get_post_meta($hr_id, 'product_image', true);
              }

              $raw_reel_copy = html_entity_decode(wp_strip_all_tags(get_the_excerpt() ?: get_the_content()), ENT_QUOTES, 'UTF-8');
              $raw_reel_copy = preg_replace('/\s+/', ' ', trim($raw_reel_copy));
              $hr_sub = $hr_views ? $hr_views : ($raw_reel_copy && mb_strlen($raw_reel_copy) > 2 ? wp_trim_words($raw_reel_copy, 6, '...') : '');

              $hr_class = isset($reel_classes[$reel_index]) ? $reel_classes[$reel_index] : 'r1';
              $reel_index++;
              ?>
              <a href="<?php the_permalink(); ?>" class="reel-card <?php echo esc_attr($hr_class); ?>">
                <?php if ($hr_thumb): ?>
                  <img src="<?php echo esc_url($hr_thumb); ?>" alt="<?php echo esc_attr($hr_title); ?>" loading="lazy" decoding="async" class="reel-card-bg">
                <?php endif; ?>
                <div class="play" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
                </div>
                <div class="meta">
                  <h3><?php echo esc_html($hr_title); ?></h3>
                  <?php if ($hr_sub): ?><span><?php echo esc_html($hr_sub); ?></span><?php endif; ?>
                </div>
              </a>
            <?php endwhile;
            wp_reset_postdata(); ?>

          <?php else: ?>
            <!-- Static Fallback Reel Cards if DB empty -->
            <a href="/reels/" class="reel-card r1">
              <div class="play" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg></div>
              <div class="meta"><h3>Monsoon gardening tips</h3><span>Quick Guide</span></div>
            </a>
            <a href="/reels/" class="reel-card r2">
              <div class="play" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg></div>
              <div class="meta"><h3>How to repot your plant</h3><span>Quick Guide</span></div>
            </a>
            <a href="/reels/" class="reel-card r3">
              <div class="play" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg></div>
              <div class="meta"><h3>Terracotta pots from Jaipur</h3><span>Quick Guide</span></div>
            </a>
            <a href="/reels/" class="reel-card r4">
              <div class="play" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg></div>
              <div class="meta"><h3>Seed saving 101</h3><span>Quick Guide</span></div>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- ============================================================
     CR §10: AUTHENTIC SHOP PHOTO COLLAGE & STORY
     100% Dynamic: Controlled from WP Admin -> Pages -> Home Page
     ============================================================ -->
    <?php
    $story_data = function_exists('gbh_get_story_collage_data') ? gbh_get_story_collage_data() : array();
    $story_badge = !empty($story_data['badge']) ? $story_data['badge'] : '📍 Est. 2019 in Jaipur';
    $story_heading = !empty($story_data['heading']) ? $story_data['heading'] : 'Step into our Jaipur nursery shop';
    $story_lead = !empty($story_data['lead']) ? $story_data['lead'] : '<strong>Garden Basket started in 2019</strong> with a simple mission: bringing authentic, thriving green life into urban Jaipur homes and balconies.';
    $story_text = !empty($story_data['text']) ? $story_data['text'] : 'What you see on our website comes directly from our physical nursery racks. Every potted sapling is hand-tended under Jaipur\'s natural sunlight, and every heirloom seed batch is personally germ-tested before dispatch.';
    $story_img_main = !empty($story_data['img_main']) ? $story_data['img_main'] : '/wp-content/uploads/2026/10/our-story-jaipur-shop-front.webp';
    $story_img_entrance = !empty($story_data['img_entrance']) ? $story_data['img_entrance'] : '/wp-content/uploads/2026/10/our-story-jaipur-shop-entrance.webp';
    $story_img_saplings = !empty($story_data['img_saplings']) ? $story_data['img_saplings'] : '/wp-content/uploads/2026/10/our-story-fresh-saplings-rack.webp';
    $story_maps = !empty($story_data['maps_url']) ? $story_data['maps_url'] : 'https://maps.app.goo.gl/PNbyJo98EydJKEWw7?g_st=ic';
    $story_wa = !empty($story_data['whatsapp_url']) ? $story_data['whatsapp_url'] : 'https://wa.me/919414216343?text=Hi%20Garden%20Basket%20Hub!%20I%20would%20like%20to%20visit%20your%20Jaipur%20shop';
    ?>
    <section class="about-shop-collage-section">
      <div class="container">
        <div class="shop-collage-grid">
          <!-- Visual Collage Column -->
          <div class="collage-visuals">
            <div class="collage-badge-floating">
              <span><?php echo esc_html($story_badge); ?></span>
            </div>
            <div class="collage-main-frame">
              <img src="<?php echo esc_url($story_img_main); ?>" 
                   alt="Garden Basket Shop Storefront in Jaipur" 
                   class="collage-img-main" loading="lazy">
              <div class="collage-caption">
                <span>🏡 Our Jaipur Nursery &amp; Shopfront</span>
              </div>
            </div>
            <div class="collage-sub-frames">
              <div class="sub-frame frame-entrance">
                <img src="<?php echo esc_url($story_img_entrance); ?>" 
                     alt="Garden Basket Shop Entrance" loading="lazy">
                <span class="sub-caption">Shop Entrance</span>
              </div>
              <div class="sub-frame frame-saplings">
                <img src="<?php echo esc_url($story_img_saplings); ?>" 
                     alt="Fresh Saplings Nursery Rack" loading="lazy">
                <span class="sub-caption">Fresh Jaipur Saplings</span>
              </div>
            </div>
          </div>

          <!-- Story Narrative Column -->
          <div class="collage-story-content">
            <p class="section-label">Real Local Roots</p>
            <h2 class="section-title"><?php echo esc_html($story_heading); ?></h2>
            <p class="collage-lead">
              <?php echo wp_kses_post($story_lead); ?>
            </p>
            <p class="collage-text">
              <?php echo wp_kses_post($story_text); ?>
            </p>
            
            <div class="collage-features">
              <div class="c-feat">
                <span class="c-feat-ic">🏡</span>
                <div>
                  <strong>Physical Store in Jaipur</strong>
                  <span>Visit us in person or order same-day hand delivery</span>
                </div>
              </div>
              <div class="c-feat">
                <span class="c-feat-ic">🌿</span>
                <div>
                  <strong>No Warehouses, Direct Plants</strong>
                  <span>100% healthy living roots nurtured since 2019</span>
                </div>
              </div>
            </div>

            <div class="collage-cta-box">
              <a href="<?php echo esc_url($story_maps); ?>" target="_blank" rel="noopener noreferrer" class="btn-primary">
                📍 Locate Our Shop on Google Maps ➔
              </a>
              <a href="<?php echo esc_url($story_wa); ?>" target="_blank" rel="noopener noreferrer" class="btn-ghost">
                💬 WhatsApp the Shop
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
     WHY JAIPUR GARDENERS TRUST US (CR §4.2)
     ============================================================ -->
    <section class="experience section-sand home-trust-section" data-bg="/wp-content/uploads/2026/10/section-white-jasmine-planters-bg.webp">
      <div class="container">
        <div class="section-header-center">
          <p class="section-label">Jaipur Nursery Standards</p>
          <h2 class="section-title">Why local growers choose Garden Basket Hub</h2>
        </div>

        <div class="about-values-grid">
          <div class="value-card">
            <div class="value-icon">🚚</div>
            <h3 class="value-title">Same-Day Delivery</h3>
            <p class="value-desc">Fresh saplings delivered within hours across Jaipur in protective sleeves.</p>
          </div>

          <div class="value-card">
            <div class="value-icon">🌿</div>
            <h3 class="value-title">100% Organic Soil</h3>
            <p class="value-desc">Enriched with local Jaipur vermicompost and neem — zero chemical pesticides.</p>
          </div>

          <div class="value-card">
            <div class="value-icon">💬</div>
            <h3 class="value-title">WhatsApp Doctor</h3>
            <p class="value-desc">Free plant care advice from our nursery gardeners whenever you need help.</p>
          </div>

          <div class="value-card">
            <div class="value-icon">🏺</div>
            <h3 class="value-title">Handcrafted Pots</h3>
            <p class="value-desc">Authentic terracotta clay pots crafted by traditional Rajasthan potters.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
     JAIPUR SEASONAL PLANTING CALENDAR
     ============================================================ -->
    <section class="platform-services">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="section-label">Grow With The Seasons</p>
            <h2 class="section-title">Jaipur Sowing &amp; Planting Calendar</h2>
          </div>
          <a href="/shop/" class="btn-ghost">Shop Seasonal Seeds ➔</a>
        </div>

        <div class="about-story-cards">
          <div class="story-card card-monsoon">
            <span class="story-meta">July – September</span>
            <h3 class="story-title">🌧️ Monsoon Sowing</h3>
            <p class="story-desc">
              High humidity makes monsoon ideal for germinating heavy yield veggies: Tomatoes, Okra, Ridge Gourd, Bitter
              Gourd &amp; Marigold saplings.
            </p>
            <a href="/shop/" class="story-link">Browse Monsoon Seeds ➔</a>
          </div>

          <div class="story-card card-winter">
            <span class="story-meta">October – February</span>
            <h3 class="story-title">❄️ Winter Veggies</h3>
            <p class="story-desc">
              Cool Jaipur winters produce crisp leafy greens: Spinach, Carrots, Radish, Methi, Lettuce, Broccoli &amp;
              colorful Petunias.
            </p>
            <a href="/shop/" class="story-link">Browse Winter Seeds ➔</a>
          </div>

          <div class="story-card card-summer">
            <span class="story-meta">March – June</span>
            <h3 class="story-title">☀️ Summer Harvest</h3>
            <p class="story-desc">
              Heat-tolerant summer crops that love full sun: Mint, Cucumber, Watermelon, Zucchini, Gourds &amp;
              shade-loving house plants.
            </p>
            <a href="/shop/" class="story-link">Browse Summer Supplies ➔</a>
          </div>
        </div>
      </div>
    </section>

    <!-- ============================================================
     FEATURED TOP 3 GARDENING BLOGS — DYNAMIC FROM WORDPRESS (3 Recent)
     ============================================================ -->
    <section class="staff-augmentation section-sand">
      <div class="container">
        <div class="section-header">
          <div>
            <p class="section-label">From Our Gardening Journal</p>
            <h2 class="section-title">Featured Gardening Guides &amp; Tips</h2>
          </div>
          <a href="/blog/" class="btn-ghost">View All Guides ➔</a>
        </div>

        <div class="product-grid blog-grid">
          <?php
          $featured_blogs = new WP_Query(array(
            'post_type'      => 'post',
            'posts_per_page' => 3,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
          ));

          if ($featured_blogs->have_posts()):
            while ($featured_blogs->have_posts()):
              $featured_blogs->the_post();
              $fb_id        = get_the_ID();
              $fb_thumb     = get_the_post_thumbnail_url($fb_id, 'medium');
              if (!$fb_thumb && function_exists('get_field')) $fb_thumb = get_field('banner_image', $fb_id);
              if (!$fb_thumb) $fb_thumb = get_post_meta($fb_id, 'banner_image', true);

              $fb_read_time = get_post_meta($fb_id, 'read_time', true);
              if (!$fb_read_time && function_exists('get_field')) $fb_read_time = get_field('read_time');

              // Blog category
              $fb_cats    = get_the_category($fb_id);
              $fb_cat_name = ($fb_cats && !is_wp_error($fb_cats)) ? $fb_cats[0]->name : '';
              ?>
              <div class="product-card blog-card">
                <div class="product-img blog-thumb">
                  <a href="<?php the_permalink(); ?>" style="display:block;width:100%;height:200px;background:#f4f4f4;border-radius:4px;overflow:hidden;">
                    <?php if ($fb_thumb): ?>
                      <img src="<?php echo esc_url($fb_thumb); ?>" alt="<?php the_title_attribute(); ?>"
                           loading="lazy" decoding="async"
                           style="width:100%; height:100%; object-fit:cover;">
                    <?php endif; ?>
                  </a>
                </div>
                <div class="product-body">
                  <div class="product-category" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span><?php echo get_the_date('M j, Y'); ?></span>
                    <?php if ($fb_cat_name): ?>
                      <span style="background:#e8f2e6;color:#1f4d1b;padding:2px 8px;border-radius:999px;font-size:0.72rem;font-family:var(--f-mono);text-transform:uppercase;letter-spacing:0.06em;"><?php echo esc_html($fb_cat_name); ?></span>
                    <?php endif; ?>
                    <?php if ($fb_read_time): ?>
                      <span style="font-family:var(--f-mono);font-size:0.72rem;color:var(--clay);">📖 <?php echo esc_html($fb_read_time); ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="product-name"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></div>
                  <div class="product-desc"><?php echo wp_trim_words(get_the_excerpt(), 14, '...'); ?></div>
                  <div class="product-footer" style="margin-top:auto; padding-top:16px;">
                    <a href="<?php the_permalink(); ?>" style="text-decoration:none; font-weight:500; color:var(--leaf); font-size:0.9rem;">Read Guide ➔</a>
                  </div>
                </div>
              </div>
            <?php endwhile;
            wp_reset_postdata(); ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

  </main>
  <?php get_footer(); ?>