<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="preload" as="style" href="/wp-content/themes/gardenbaskethubb/build/shop/shop.css?a1">
  <link rel="stylesheet" href="/wp-content/themes/gardenbaskethubb/build/shop/shop.css?a1">
  <script type="module" defer fetchpriority="low"
    src="/wp-content/themes/gardenbaskethubb/build/shop/shop.bundle.js?a1"></script>
  <?php get_header(); ?>
  <main>
    <!-- ============================================================
     PAGE HERO
     ============================================================ -->
    <section class="page-hero"
      style="background-image: url('/wp-content/uploads/2026/10/section-potted-plants-balcony-bg.webp');">
      <p class="breadcrumb"><a href="/">Home</a> · Shop</p>
      <h1>The whole <em>garden</em>, in one place.</h1>
      <p>Filter by category, season, or what you're growing. Fresh saplings ship same-day in Jaipur.</p>
    </section>

    <!-- ============================================================
     SHOP CATALOG LAYOUT
     ============================================================ -->
    <section>
      <div class="shop-layout">

        <!-- Sidebar Filters -->
        <aside class="filter-sidebar">

          <div class="mobile-filter-dropdown">
            <input type="checkbox" id="mobile-filter-toggle" class="filter-toggle-checkbox" style="display: none;">
            <label for="mobile-filter-toggle" class="mobile-filter-summary">Filter & Sort Options</label>
            <div class="mobile-filter-content">
              <?php
              $current_tax_slug = '';
              if (is_tax('product_cat')) {
                $queried_term = get_queried_object();
                if ($queried_term && !empty($queried_term->slug)) {
                  $current_tax_slug = strtolower($queried_term->slug);
                }
              } elseif (!empty($_GET['category'])) {
                $current_tax_slug = strtolower(sanitize_text_field(wp_unslash($_GET['category'])));
              }

              $search_term = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : (isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '');
              $sort_by = isset($_GET['sort']) ? sanitize_key($_GET['sort']) : 'newest';
              $sort_labels = array(
                'newest'   => 'Newest First',
                'low-high' => 'Price: Low to High',
                'high-low' => 'Price: High to Low',
              );
              $active_sort_label = isset($sort_labels[$sort_by]) ? $sort_labels[$sort_by] : 'Newest First';
              $paged = max(1, intval(get_query_var('paged')), intval(get_query_var('page')), isset($_GET['paged']) ? intval($_GET['paged']) : 1);

              $products_query = function_exists('gbh_query_shop_products')
                ? gbh_query_shop_products(array(
                    'category' => $current_tax_slug,
                    'search'   => $search_term,
                    'sort'     => $sort_by,
                    'paged'    => $paged,
                    'per_page' => 24,
                  ))
                : new WP_Query(array(
                    'post_type'      => 'product',
                    'post_status'    => 'publish',
                    'posts_per_page' => 24,
                    'paged'          => $paged,
                  ));

              $total_found = intval($products_query->found_posts);
              $show_from = $total_found > 0 ? (($paged - 1) * 24) + 1 : 0;
              $show_to = min($total_found, $paged * 24);
              $results_summary = $total_found > 0
                ? "Showing {$show_from}–{$show_to} of {$total_found} product" . ($total_found === 1 ? '' : 's')
                : 'Found 0 products';
              ?>
              <div class="search">
                <svg class="search__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input placeholder="Search products..." type="text" name="search-products" id="search-products" value="<?php echo esc_attr($search_term); ?>">
              </div>

              <h4>Categories</h4>
              <div class="filter-container">
                <?php
                $tree = function_exists('gbh_get_client_category_tree') ? gbh_get_client_category_tree() : array();
                $is_all_active = empty($current_tax_slug) || $current_tax_slug === 'all';
                ?>
                <span class="filter filter-all <?php echo $is_all_active ? 'active' : ''; ?>" data-slug="all"
                  data-title="All Products">
                  <span class="cat-name">All Products</span>
                </span>
                <?php
                foreach ($tree as $main_key => $cat_item) {
                  $is_parent_active = ($current_tax_slug === strtolower($cat_item['slug']));
                  echo '<div class="filter-group">';
                  echo '<span class="filter filter-parent ' . ($is_parent_active ? 'active' : '') . '" data-slug="' . esc_attr($cat_item['slug']) . '" data-title="' . esc_attr($cat_item['name']) . '">';
                  echo '<span class="cat-icon">' . esc_html($cat_item['icon']) . '</span> ';
                  echo '<span class="cat-name">' . esc_html($cat_item['name']) . '</span>';
                  if (!empty($cat_item['badge'])) {
                    echo '<span class="badge-jaipur-mini">' . esc_html($cat_item['badge']) . '</span>';
                  }
                  echo '</span>';

                  if (!empty($cat_item['subs'])) {
                    echo '<div class="filter-subs-group">';
                    foreach ($cat_item['subs'] as $sub_item) {
                      $is_sub_active = ($current_tax_slug === strtolower($sub_item['slug']));
                      echo '<span class="filter filter-sub ' . ($is_sub_active ? 'active' : '') . '" data-parent="' . esc_attr($cat_item['slug']) . '" data-slug="' . esc_attr($sub_item['slug']) . '" data-title="' . esc_attr($sub_item['name']) . '">';
                      echo '<span class="cat-sub-bullet">↳</span> ';
                      echo '<span class="cat-name">' . esc_html($sub_item['name']) . '</span>';
                      echo '</span>';
                    }
                    echo '</div>';
                  }
                  echo '</div>';
                }
                ?>
              </div>

              <div class="filter-btns">
                <button class="clear" type="button">Clear All</button>
                <button class="results" type="button">Show Results</button>
              </div>
            </div>
          </div>
        </aside>

        <!-- Product Grid Area -->
        <div>
          <div class="shop-toolbar filter-sortby">
            <span class="results"><?php echo esc_html($results_summary); ?></span>

            <div style="position: relative;">
              <p class="sort-by-heading" style="margin:0; cursor:pointer;">
                <span class="sort-by">Sort By: <span id="sort-by"><?php echo esc_html($active_sort_label); ?></span></span>
                <span class="svg-arrow">
                  <svg width="13" height="13" class="drop-down" xmlns="http://www.w3.org/2000/svg" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                  </svg>
                </span>
              </p>
              <div class="sorting">
                <p data-attr="Newest First" data-find="newest">Newest First</p>
                <p data-attr="Price: Low to High" data-find="low-high">Price: Low to High</p>
                <p data-attr="Price: High to Low" data-find="high-low">Price: High to Low</p>
              </div>
            </div>
          </div>

          <div class="loading" id="product-loader" style="display:none; padding: 40px; text-align: center;">
            Loading products...
          </div>

          <div class="product-grid" id="gbh-product-grid">
            <?php
            if ($products_query->have_posts()):
              while ($products_query->have_posts()):
                $products_query->the_post();
                if (function_exists('gbh_render_product_card')) {
                  gbh_render_product_card(get_the_ID());
                }
              endwhile;
              wp_reset_postdata();
            else: ?>
              <div id="no-products-msg" style="grid-column: 1/-1; text-align: center; padding: 48px 20px; background: #faf8f5; border-radius: 8px; border: 1px dashed rgba(44,26,14,0.15);">
                <p style="font-size: 1.15rem; color: #432818; margin-bottom: 8px; font-weight: 500;">No products match this selection.</p>
                <p style="font-size: 0.9rem; color: #7a6050; margin-bottom: 20px;">Explore all gardening essentials or search for other items.</p>
                <button type="button" class="reset-filter-btn" style="background:#2d6a4f; color:#fff; border:none; padding:10px 22px; border-radius:4px; font-size:0.88rem; font-weight:600; cursor:pointer;">View All Products</button>
              </div>
            <?php endif; ?>
          </div>

          <div id="gbh-shop-pagination">
            <?php
            if (function_exists('gbh_render_shop_pagination')) {
              echo gbh_render_shop_pagination($products_query, $paged);
            }
            ?>
          </div>
        </div>
      </div>
    </section>
  </main>
  <?php get_footer(); ?>