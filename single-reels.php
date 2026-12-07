<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="preload" as="style" href="/wp-content/themes/gardenbaskethubb/build/singleReels/singleReels.css">
  <link rel="stylesheet" href="/wp-content/themes/gardenbaskethubb/build/singleReels/singleReels.css">
  <script type="module" defer fetchpriority="low"
    src="/wp-content/themes/gardenbaskethubb/build/singleReels/singleReels.bundle.js"></script>
  <?php get_header(); ?>
  <main>
    <?php while (have_posts()):
      the_post();
      $r_id = get_the_ID();
      $video_url = '';
      if (function_exists('get_field')) {
          $video_url = get_field('reel_video_url') ?: (get_field('video_url') ?: get_field('instagram_url'));
      }
      if (!$video_url) {
          $video_url = get_post_meta($r_id, 'reel_video_url', true) ?: (get_post_meta($r_id, 'video_url', true) ?: get_post_meta($r_id, 'instagram_url', true));
      }

      // Convert standard Instagram / YouTube reel URL to embed format if needed
      $embed_url = $video_url;
      $is_direct_video = false;
      if ($embed_url && preg_match('#instagram\.com/(?:reel|reels|p)/([A-Za-z0-9_-]+)#i', $embed_url, $ig_m)) {
          $is_ig_reel = (stripos($embed_url, '/reel') !== false);
          $embed_url = 'https://www.instagram.com/' . ($is_ig_reel ? 'reel' : 'p') . '/' . $ig_m[1] . '/embed';
      } elseif ($embed_url && preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $embed_url, $yt_m)) {
          $embed_url = 'https://www.youtube.com/embed/' . $yt_m[1];
      } elseif ($embed_url && preg_match('/\.(mp4|webm|mov)(\?.*)?$/i', $embed_url)) {
          $is_direct_video = true;
      }

      $view_count = '';
      if (function_exists('get_field')) {
          $view_count = get_field('reel_view_count') ?: get_field('view_count');
      }
      if (!$view_count) {
          $view_count = get_post_meta($r_id, 'reel_view_count', true) ?: get_post_meta($r_id, 'view_count', true);
      }
      if (!$view_count) $view_count = '3.4K views';

      $cover_img = get_the_post_thumbnail_url($r_id, 'large');
      ?>

      <!-- BREADCRUMB -->
      <section class="pdp-breadcrumb-bar">
        <div class="pdp-breadcrumb-inner">
          <p class="breadcrumb-item"><a href="/reels">Reels</a></p>
          <span class="breadcrumb-sep">&rsaquo;</span>
          <p class="breadcrumb-item breadcrumb-current"><?php echo the_title(); ?></p>
        </div>
      </section>

      <!-- REEL HERO -->
      <section class="single-reel-hero">
        <h1 class="single-reel-title"><?php echo the_title(); ?></h1>
        <div class="single-reel-meta">
          <span>👁️ <?php echo esc_html($view_count); ?></span>
          <span>Expert tips from Jaipur Nursery</span>
        </div>
      </section>

      <!-- REEL CONTENT -->
      <section class="single-reel-content">
        <div class="single-reel-layout">

          <!-- VIDEO COLUMN -->
          <div class="single-reel-video-col">
            <?php if ($is_direct_video && $embed_url): ?>
              <div class="single-reel-embed">
                <video src="<?php echo esc_url($embed_url); ?>" controls playsinline style="width:100%;height:100%;object-fit:cover;"></video>
              </div>
            <?php elseif ($embed_url): ?>
              <div class="single-reel-embed">
                <iframe src="<?php echo esc_url($embed_url); ?>" allowfullscreen frameborder="0" scrolling="no" allowtransparency="true"></iframe>
              </div>
            <?php else: ?>
              <div class="reel-placeholder" <?php echo $cover_img ? "style=\"background-image: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('" . esc_url($cover_img) . "');\"" : ''; ?>>
                <div class="reel-placeholder-icon">🎥 🌱</div>
                <h3 class="reel-placeholder-title"><?php the_title(); ?></h3>
                <p class="reel-placeholder-sub">Watch our full gardening reels on Instagram</p>
                <a href="https://www.instagram.com/garden_basket_hubb" target="_blank" rel="noopener noreferrer" class="btn-reel-watch">Watch on Instagram ➔</a>
              </div>
            <?php endif; ?>
          </div>

          <!-- INFO COLUMN -->
          <div class="single-reel-info">
            <h3 class="single-reel-info-heading">About this guide</h3>
            <div class="single-reel-body">
              <?php the_content(); ?>
            </div>
            <div class="single-reel-actions" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
              <a href="/reels/" class="btn-primary">
                ➔ Explore All Gardening Reels
              </a>
              <?php if ($video_url): ?>
                <a href="<?php echo esc_url($video_url); ?>" target="_blank" rel="noopener noreferrer" class="btn-ghost">
                  Watch Original Reel ↗
                </a>
              <?php endif; ?>
            </div>
          </div>

        </div>
      </section>

    <?php endwhile; ?>
  </main>

  <?php get_footer(); ?>
</body>
</html>