<?php
/**
 * Gardening Reels Admin Manager & Instagram Auto-Fetch Module
 * Allows clients to paste an Instagram Reel URL and automatically fetch
 * title, caption, and thumbnail into WordPress Media Library.
 * Garden Basket Hub
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 1. Register Native Meta Box on Gardening Reels (`reels`)
 */
function gbh_add_reels_metabox()
{
    add_meta_box(
        'gbh_reel_settings_box',
        '📱 Instagram Reel / Video Settings (Auto-Fetch)',
        'gbh_render_reels_metabox',
        'reels',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_reels', 'gbh_add_reels_metabox');

/**
 * Render Reel Settings & Auto-Fetch Meta Box
 */
function gbh_render_reels_metabox($post)
{
    wp_nonce_field('gbh_save_reel_meta', 'gbh_reel_meta_nonce');

    $video_url = get_post_meta($post->ID, 'reel_video_url', true);
    if (!$video_url) {
        $video_url = get_post_meta($post->ID, 'video_url', true) ?: get_post_meta($post->ID, 'instagram_url', true);
    }

    $view_count = get_post_meta($post->ID, 'reel_view_count', true);
    if (!$view_count) {
        $view_count = get_post_meta($post->ID, 'view_count', true);
    }

    $is_pinned = get_post_meta($post->ID, '_gbh_reel_featured', true) === '1';
    $thumb_url = get_the_post_thumbnail_url($post->ID, 'medium');
    ?>
    <div style="padding:6px 0;">
        <table class="form-table" style="margin:0;">
            <tr>
                <th style="width:190px;"><label for="gbh_reel_video_url">Instagram / Video URL</label></th>
                <td>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <input type="url" id="gbh_reel_video_url" name="reel_video_url"
                               value="<?php echo esc_attr($video_url); ?>"
                               placeholder="https://www.instagram.com/reel/XXXXXXXXXXX/"
                               style="flex:1;min-width:280px;max-width:560px;">
                        <button type="button" class="button button-primary" id="gbh-fetch-reel-btn">
                            ⚡ Fetch Title, Caption &amp; Thumbnail
                        </button>
                    </div>
                    <p class="description" style="margin-top:6px;">
                        Paste any public Instagram Reel/Post link (or YouTube link) and click <strong>Fetch</strong>. It will auto-fill the Reel Title, Caption, and save the cover image as Featured Image.
                    </p>
                    <div id="gbh-fetch-reel-status" style="margin-top:8px;display:none;padding:8px 12px;border-radius:4px;font-size:13px;"></div>
                </td>
            </tr>
            <tr>
                <th><label for="gbh_reel_view_count">View Count Label</label></th>
                <td>
                    <input type="text" id="gbh_reel_view_count" name="reel_view_count"
                           value="<?php echo esc_attr($view_count); ?>"
                           placeholder="e.g. 2.4K views (optional)"
                           style="width:260px;">
                </td>
            </tr>
            <tr>
                <th><label for="gbh_reel_featured">Homepage Display</label></th>
                <td>
                    <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" id="gbh_reel_featured" name="gbh_reel_featured" value="1" <?php checked($is_pinned); ?>>
                        <span><strong>📌 Pin to top of Homepage</strong> ("Learn as you grow" section shows 4 newest/pinned reels)</span>
                    </label>
                </td>
            </tr>
            <tr>
                <th>Thumbnail Preview</th>
                <td>
                    <div id="gbh-reel-thumb-preview">
                        <?php if ($thumb_url): ?>
                            <img src="<?php echo esc_url($thumb_url); ?>" alt="" style="max-height:160px;border-radius:6px;border:1px solid #dcdcde;">
                        <?php else: ?>
                            <span style="color:#646970;font-style:italic;">No cover image set yet. Click "Fetch" above or set Featured Image in the sidebar.</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        </table>
    </div>
    <?php
}

/**
 * 2. Parse Instagram Caption & Generate Clean Title
 */
function gbh_parse_instagram_caption($raw_desc, $raw_title = '')
{
    $desc = trim(html_entity_decode(strval($raw_desc), ENT_QUOTES, 'UTF-8'));
    $title = trim(html_entity_decode(strval($raw_title), ENT_QUOTES, 'UTF-8'));

    // Strip Instagram attribution prefix from og:description (even if truncated without closing quote)
    $clean_desc = '';
    if ($desc !== '') {
        if (preg_match('/^\s*(?:\d[\d,\.]*[KM]?\s+likes?(?:,\s*\d[\d,\.]*[KM]?\s+comments?)?\s*-\s*)?[^:\n]{1,120}\bon\s+[^:\n]{1,60}:\s*["“]?(.*)$/is', $desc, $m)) {
            $clean_desc = trim($m[1]);
        } elseif (preg_match('/^.+?\bon\s+Instagram:\s*["“]?(.*)$/is', $desc, $m)) {
            $clean_desc = trim($m[1]);
        } elseif (preg_match('/^\s*\d[\d,\.]*[KM]?\s+likes?/i', $desc)) {
            // Pure truncated stats header with no actual caption text
            $clean_desc = '';
        } else {
            $clean_desc = $desc;
        }
        $clean_desc = trim(preg_replace('/["”]\.?\s*$/u', '', $clean_desc));
    }

    // Strip Instagram attribution prefix from og:title (even if truncated without closing quote)
    $clean_title = '';
    if ($title !== '') {
        if (preg_match('/^.+?\bon\s+Instagram:\s*["“]?(.*)$/is', $title, $tm)) {
            $clean_title = trim($tm[1]);
        } elseif (stripos($title, 'Instagram') === false) {
            $clean_title = $title;
        }
        $clean_title = trim(preg_replace('/["”]\.?\s*$/u', '', $clean_title));
    }

    $caption = $clean_desc !== '' ? $clean_desc : $clean_title;

    // Build concise title from the first sentence/line without hashtags/mentions
    $source_for_title = $clean_title !== '' ? $clean_title : $caption;
    $clean_for_title = preg_replace('/#[\p{L}\p{N}_]+/u', '', $source_for_title);
    $clean_for_title = preg_replace('/@[\p{L}\p{N}_\.-]+/u', '', $clean_for_title);
    $lines = preg_split('/\r\n|\r|\n/', trim($clean_for_title));
    $first_line = !empty($lines[0]) ? trim($lines[0]) : trim($clean_for_title);
    $first_line = preg_replace('/\s+/', ' ', $first_line);

    $short_title = $first_line ? wp_trim_words($first_line, 9, '') : '';
    $short_title = rtrim($short_title, ".,;:-–—\"“” \t");

    return array(
        'title'   => $short_title ? $short_title : 'Gardening Reel Guide',
        'caption' => $caption,
    );
}

/**
 * 3. Extract Meta / Embed Data From Instagram or YouTube URL
 */
function gbh_fetch_reel_metadata_from_url($url)
{
    $url = trim(strval($url));
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return new WP_Error('invalid_url', 'Please enter a valid URL starting with https://');
    }

    $result = array(
        'title'         => '',
        'caption'       => '',
        'thumbnail_url' => '',
        'canonical_url' => $url,
    );

    // Handle YouTube / YouTube Shorts URLs cleanly via oEmbed
    if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $url, $yt_match)) {
        $yt_id = $yt_match[1];
        $oembed_url = 'https://www.youtube.com/oembed?url=' . rawurlencode($url) . '&format=json';
        $resp = wp_remote_get($oembed_url, array('timeout' => 12));
        if (!is_wp_error($resp) && wp_remote_retrieve_response_code($resp) === 200) {
            $data = json_decode(wp_remote_retrieve_body($resp), true);
            if (is_array($data)) {
                $result['title'] = !empty($data['title']) ? sanitize_text_field($data['title']) : '';
                $result['caption'] = !empty($data['author_name']) ? ('Video by ' . sanitize_text_field($data['author_name'])) : '';
                $result['thumbnail_url'] = !empty($data['thumbnail_url']) ? esc_url_raw($data['thumbnail_url']) : '';
            }
        }
        if (empty($result['thumbnail_url'])) {
            $result['thumbnail_url'] = 'https://i.ytimg.com/vi/' . $yt_id . '/hqdefault.jpg';
        }
        return $result;
    }

    // Handle Instagram Reel / Post URLs
    if (preg_match('#instagram\.com/(?:reel|reels|p)/([A-Za-z0-9_-]+)#i', $url, $ig_match)) {
        $shortcode = $ig_match[1];
        $is_reel = (stripos($url, '/reel') !== false);
        $canonical_url = 'https://www.instagram.com/' . ($is_reel ? 'reel' : 'p') . '/' . $shortcode . '/';
        $result['canonical_url'] = $canonical_url;

        // Strategy A: Request canonical URL as social crawler (returns Open Graph tags reliably)
        $crawler_resp = wp_remote_get($canonical_url, array(
            'timeout'     => 15,
            'redirection' => 5,
            'headers'     => array(
                'User-Agent'      => 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
                'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language' => 'en-US,en;q=0.9',
            ),
        ));

        $og_title = '';
        $og_desc = '';
        $og_image = '';

        if (!is_wp_error($crawler_resp) && wp_remote_retrieve_response_code($crawler_resp) === 200) {
            $html = wp_remote_retrieve_body($crawler_resp);
            if ($html) {
                $parsed_og = gbh_extract_og_tags_from_html($html);
                $og_title = $parsed_og['title'];
                $og_desc  = $parsed_og['description'];
                $og_image = $parsed_og['image'];
            }
        }

        // Strategy B: Fallback to Instagram /embed/captioned/ if caption or thumbnail missing
        if (empty($og_desc) || empty($og_image)) {
            $embed_resp = wp_remote_get($canonical_url . 'embed/captioned/', array(
                'timeout'     => 15,
                'redirection' => 5,
                'headers'     => array(
                    'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ),
            ));

            if (!is_wp_error($embed_resp) && wp_remote_retrieve_response_code($embed_resp) === 200) {
                $embed_html = wp_remote_retrieve_body($embed_resp);
                if ($embed_html) {
                    $parsed_embed = gbh_extract_instagram_embed_html($embed_html);
                    if (empty($og_desc) && !empty($parsed_embed['caption'])) {
                        $og_desc = $parsed_embed['caption'];
                    }
                    if (empty($og_image) && !empty($parsed_embed['image'])) {
                        $og_image = $parsed_embed['image'];
                    }
                }
            }
        }

        $parsed_text = gbh_parse_instagram_caption($og_desc, $og_title);
        $result['title'] = $parsed_text['title'];
        $result['caption'] = $parsed_text['caption'];
        $result['thumbnail_url'] = $og_image;

        if (empty($result['caption']) && empty($result['thumbnail_url'])) {
            return new WP_Error(
                'ig_fetch_blocked',
                'Instagram temporarily blocked auto-fetch from this server IP (or the reel is private). You can still enter the Title, Caption, and Featured Image manually and save the URL.'
            );
        }

        return $result;
    }

    // Generic URL Open Graph fallback (Vimeo / other)
    $generic_resp = wp_remote_get($url, array(
        'timeout'     => 12,
        'redirection' => 5,
        'headers'     => array('User-Agent' => 'facebookexternalhit/1.1'),
    ));
    if (!is_wp_error($generic_resp) && wp_remote_retrieve_response_code($generic_resp) === 200) {
        $og = gbh_extract_og_tags_from_html(wp_remote_retrieve_body($generic_resp));
        $result['title'] = $og['title'] ? wp_trim_words($og['title'], 10, '') : '';
        $result['caption'] = $og['description'];
        $result['thumbnail_url'] = $og['image'];
    }

    return $result;
}

/**
 * Helper: Extract Open Graph tags safely via DOMDocument
 */
function gbh_extract_og_tags_from_html($html)
{
    $data = array('title' => '', 'description' => '', 'image' => '');
    if (empty($html) || !class_exists('DOMDocument')) {
        return $data;
    }

    $prev = libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    $xpath = new DOMXPath($dom);

    $queries = array(
        'title'       => array("//meta[@property='og:title']/@content", "//meta[@name='twitter:title']/@content"),
        'description' => array("//meta[@property='og:description']/@content", "//meta[@name='description']/@content"),
        'image'       => array("//meta[@property='og:image']/@content", "//meta[@name='twitter:image']/@content"),
    );

    foreach ($queries as $key => $paths) {
        foreach ($paths as $q) {
            $nodes = $xpath->query($q);
            if ($nodes && $nodes->length > 0) {
                $val = html_entity_decode(trim($nodes->item(0)->nodeValue), ENT_QUOTES, 'UTF-8');
                if ($val !== '') {
                    $data[$key] = $val;
                    break;
                }
            }
        }
    }

    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    return $data;
}

/**
 * Helper: Extract Caption & Cover Image from Instagram /embed/captioned/ HTML
 */
function gbh_extract_instagram_embed_html($html)
{
    $data = array('caption' => '', 'image' => '');
    if (empty($html) || !class_exists('DOMDocument')) {
        return $data;
    }

    $prev = libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    $xpath = new DOMXPath($dom);

    $img_nodes = $xpath->query("//img[contains(@class, 'EmbeddedMediaImage')]/@src");
    if ($img_nodes && $img_nodes->length > 0) {
        $data['image'] = html_entity_decode(trim($img_nodes->item(0)->nodeValue), ENT_QUOTES, 'UTF-8');
    }

    $cap_nodes = $xpath->query("//*[contains(@class, 'Caption')]");
    if ($cap_nodes && $cap_nodes->length > 0) {
        $cap_node = $cap_nodes->item(0);
        // Remove username header & comments CTA inside caption block
        $remove_nodes = $xpath->query(".//*[contains(@class, 'CaptionUsername') or contains(@class, 'CaptionComments')]", $cap_node);
        if ($remove_nodes) {
            foreach ($remove_nodes as $rn) {
                if ($rn->parentNode) {
                    $rn->parentNode->removeChild($rn);
                }
            }
        }
        $raw_text = html_entity_decode(trim($cap_node->textContent), ENT_QUOTES, 'UTF-8');
        $raw_text = preg_replace('/\s+/', ' ', $raw_text);
        $data['caption'] = trim($raw_text);
    }

    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    return $data;
}

/**
 * 4. Download Thumbnail Permanently into WordPress Media Library
 * (Prevents Instagram CDN signed URLs from expiring or getting CORS-blocked)
 */
function gbh_sideload_reel_thumbnail($image_url, $post_id, $title = '')
{
    if (empty($image_url) || !filter_var($image_url, FILTER_VALIDATE_URL)) {
        return 0;
    }

    // Avoid re-downloading the exact same thumbnail if already attached
    $prev_src = get_post_meta($post_id, '_gbh_reel_source_thumb_url', true);
    $existing_thumb_id = get_post_thumbnail_id($post_id);
    if ($existing_thumb_id && $prev_src === $image_url) {
        return (int) $existing_thumb_id;
    }

    $resp = wp_remote_get($image_url, array(
        'timeout'     => 15,
        'redirection' => 5,
        'headers'     => array(
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
            'Referer'    => 'https://www.instagram.com/',
        ),
    ));

    if (is_wp_error($resp) || wp_remote_retrieve_response_code($resp) !== 200) {
        return 0;
    }

    $body = wp_remote_retrieve_body($resp);
    if (empty($body)) {
        return 0;
    }

    $content_type = wp_remote_retrieve_header($resp, 'content-type');
    $ext = 'jpg';
    if (stripos($content_type, 'webp') !== false) {
        $ext = 'webp';
    } elseif (stripos($content_type, 'png') !== false) {
        $ext = 'png';
    }

    require_once(ABSPATH . 'wp-admin/includes/media.php');
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    require_once(ABSPATH . 'wp-admin/includes/image.php');

    $tmp_file = wp_tempnam('gbh-reel-thumb.' . $ext);
    if (!$tmp_file) {
        return 0;
    }
    file_put_contents($tmp_file, $body);

    $slug_name = $title ? sanitize_title($title) : ('reel-' . (int) $post_id);
    $file_array = array(
        'name'     => substr($slug_name, 0, 60) . '-cover.' . $ext,
        'tmp_name' => $tmp_file,
    );

    $att_id = media_handle_sideload($file_array, $post_id, $title ? $title : 'Gardening Reel Cover');
    if (is_wp_error($att_id)) {
        @unlink($tmp_file);
        return 0;
    }

    set_post_thumbnail($post_id, (int) $att_id);
    update_post_meta($post_id, '_gbh_reel_source_thumb_url', esc_url_raw($image_url));
    return (int) $att_id;
}

/**
 * 5. AJAX Endpoint: Fetch Title, Caption & Thumbnail into Block/Classic Editor
 */
function gbh_ajax_fetch_reel_metadata()
{
    check_ajax_referer('gbh_save_reel_meta', 'nonce');

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $video_url = isset($_POST['video_url']) ? esc_url_raw(wp_unslash($_POST['video_url'])) : '';

    if (!$post_id || !current_user_can('edit_post', $post_id)) {
        wp_send_json_error(array('message' => 'Unauthorized or missing post ID.'));
    }

    $fetched = gbh_fetch_reel_metadata_from_url($video_url);
    if (is_wp_error($fetched)) {
        wp_send_json_error(array('message' => $fetched->get_error_message()));
    }

    update_post_meta($post_id, 'reel_video_url', $fetched['canonical_url']);

    $attachment_id = 0;
    $thumb_url = '';
    if (!empty($fetched['thumbnail_url'])) {
        $attachment_id = gbh_sideload_reel_thumbnail($fetched['thumbnail_url'], $post_id, $fetched['title']);
        if ($attachment_id) {
            $thumb_url = wp_get_attachment_image_url($attachment_id, 'medium');
        }
    }

    wp_send_json_success(array(
        'title'         => $fetched['title'],
        'caption'       => $fetched['caption'],
        'attachment_id' => $attachment_id,
        'thumbnail_url' => $thumb_url ? $thumb_url : $fetched['thumbnail_url'],
        'canonical_url' => $fetched['canonical_url'],
    ));
}
add_action('wp_ajax_gbh_fetch_reel_metadata', 'gbh_ajax_fetch_reel_metadata');

/**
 * 6. Admin Editor JS (Populates Gutenberg / Classic Editor Live on Button Click)
 */
function gbh_reels_admin_editor_scripts()
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'reels' || !in_array($screen->base, array('post', 'post-new'), true)) {
        return;
    }
    ?>
    <script>
    (function($) {
        $(document).on('click', '#gbh-fetch-reel-btn', function() {
            var $btn = $(this);
            var $status = $('#gbh-fetch-reel-status');
            var urlVal = $.trim($('#gbh_reel_video_url').val());
            var postId = $('#post_ID').val() || (window.wp && wp.data && wp.data.select && wp.data.select('core/editor') ? wp.data.select('core/editor').getCurrentPostId() : 0);
            var nonce = $('#gbh_reel_meta_nonce').val() || '';

            if (!urlVal) {
                $status.show().css({background:'#fcf0f1', borderLeft:'3px solid #d63638', color:'#1d2327'})
                       .text('⚠️ Please paste an Instagram Reel URL first.');
                return;
            }

            $btn.prop('disabled', true).text('Fetching...');
            $status.show().css({background:'#f0f6fc', borderLeft:'3px solid #2271b1', color:'#1d2327'})
                   .text('⏳ Fetching title, caption & cover image from link...');

            $.post(ajaxurl, {
                action: 'gbh_fetch_reel_metadata',
                nonce: nonce,
                post_id: postId,
                video_url: urlVal
            }).done(function(res) {
                if (!res || !res.success || !res.data) {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : 'Could not fetch details automatically.';
                    $status.css({background:'#fcf9e8', borderLeft:'3px solid #dba617', color:'#1d2327'}).text('⚠️ ' + errMsg);
                    return;
                }

                var d = res.data;
                if (d.canonical_url) {
                    $('#gbh_reel_video_url').val(d.canonical_url);
                }

                // Update Gutenberg Block Editor if active
                if (window.wp && wp.data && wp.data.dispatch) {
                    var editorDispatch = wp.data.dispatch('core/editor');
                    var updates = {};
                    if (d.title) {
                        updates.title = d.title;
                    }
                    if (d.attachment_id) {
                        updates.featured_media = parseInt(d.attachment_id, 10);
                    }
                    if (Object.keys(updates).length > 0 && editorDispatch && editorDispatch.editPost) {
                        editorDispatch.editPost(updates);
                    }

                    if (d.caption && wp.blocks && wp.data.dispatch('core/block-editor')) {
                        var paragraphs = d.caption.split(/\n+/).filter(function(line) { return $.trim(line).length > 0; });
                        var blocks = paragraphs.map(function(p) {
                            var safeHtml = p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                            return wp.blocks.createBlock('core/paragraph', { content: safeHtml });
                        });
                        if (blocks.length > 0) {
                            wp.data.dispatch('core/block-editor').resetBlocks(blocks);
                        }
                    }
                } else {
                    // Classic Editor fallback
                    if (d.title) {
                        $('#title').val(d.title).trigger('change');
                        $('#title-prompt-text').addClass('screen-reader-text');
                    }
                    if (d.caption) {
                        if (window.tinymce && tinymce.get('content')) {
                            tinymce.get('content').setContent(d.caption);
                        } else {
                            $('#content').val(d.caption);
                        }
                    }
                }

                if (d.thumbnail_url) {
                    $('#gbh-reel-thumb-preview').html(
                        '<img src="' + d.thumbnail_url + '" alt="" style="max-height:160px;border-radius:6px;border:1px solid #dcdcde;">'
                    );
                }

                $status.css({background:'#edfaef', borderLeft:'3px solid #00a32a', color:'#1d2327'})
                       .text('✅ Fetched Title, Caption & Thumbnail! Review above and click Publish / Update.');
            }).fail(function() {
                $status.css({background:'#fcf0f1', borderLeft:'3px solid #d63638', color:'#1d2327'})
                       .text('❌ Request failed. Please try again or enter Title/Caption manually.');
            }).always(function() {
                $btn.prop('disabled', false).text('⚡ Fetch Title, Caption & Thumbnail');
            });
        });
    })(jQuery);
    </script>
    <?php
}
add_action('admin_footer', 'gbh_reels_admin_editor_scripts');

/**
 * 7. Save Reel Meta & Auto-Fill Empty Title/Caption/Thumbnail on Save
 */
function gbh_save_reel_metabox($post_id)
{
    static $running = false;
    if ($running) {
        return;
    }

    if (!isset($_POST['gbh_reel_meta_nonce']) || !wp_verify_nonce($_POST['gbh_reel_meta_nonce'], 'gbh_save_reel_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
        return;
    }

    $video_url = isset($_POST['reel_video_url']) ? esc_url_raw(wp_unslash($_POST['reel_video_url'])) : '';
    update_post_meta($post_id, 'reel_video_url', $video_url);

    if (isset($_POST['reel_view_count'])) {
        update_post_meta($post_id, 'reel_view_count', sanitize_text_field(wp_unslash($_POST['reel_view_count'])));
    }

    if (!empty($_POST['gbh_reel_featured'])) {
        update_post_meta($post_id, '_gbh_reel_featured', '1');
    } else {
        delete_post_meta($post_id, '_gbh_reel_featured');
    }

    // If URL is set and either title is empty/default or thumbnail is missing, auto-fetch on save
    if ($video_url) {
        $post_obj = get_post($post_id);
        $current_title = $post_obj ? trim($post_obj->post_title) : '';
        $current_content = $post_obj ? trim(wp_strip_all_tags($post_obj->post_content)) : '';
        $has_thumb = has_post_thumbnail($post_id);

        $needs_title = ($current_title === '' || strcasecmp($current_title, 'Auto Draft') === 0);
        $needs_content = ($current_content === '');

        if ($needs_title || $needs_content || !$has_thumb) {
            $fetched = gbh_fetch_reel_metadata_from_url($video_url);
            if (!is_wp_error($fetched)) {
                if (!$has_thumb && !empty($fetched['thumbnail_url'])) {
                    gbh_sideload_reel_thumbnail($fetched['thumbnail_url'], $post_id, $fetched['title'] ? $fetched['title'] : $current_title);
                }

                $post_updates = array('ID' => $post_id);
                if ($needs_title && !empty($fetched['title'])) {
                    $post_updates['post_title'] = $fetched['title'];
                    $post_updates['post_name'] = sanitize_title($fetched['title']);
                }
                if ($needs_content && !empty($fetched['caption'])) {
                    $post_updates['post_content'] = wp_kses_post(wpautop($fetched['caption']));
                    $post_updates['post_excerpt'] = wp_trim_words($fetched['caption'], 24, '...');
                }
                if (count($post_updates) > 1) {
                    $running = true;
                    wp_update_post($post_updates);
                    $running = false;
                }
            }
        }
    }
}
add_action('save_post_reels', 'gbh_save_reel_metabox');

/**
 * 8. Admin List Columns for Gardening Reels
 */
function gbh_add_reels_admin_columns($columns)
{
    $new_cols = array();
    foreach ($columns as $key => $label) {
        if ($key === 'title') {
            $new_cols['gbh_reel_thumb'] = 'Cover';
        }
        $new_cols[$key] = $label;
        if ($key === 'title') {
            $new_cols['gbh_reel_source'] = 'Reel Link';
            $new_cols['gbh_reel_views'] = 'Views';
            $new_cols['gbh_reel_pinned'] = 'Homepage';
        }
    }
    return $new_cols;
}
add_filter('manage_reels_posts_columns', 'gbh_add_reels_admin_columns');

function gbh_render_reels_admin_columns($column, $post_id)
{
    if ($column === 'gbh_reel_thumb') {
        $thumb = get_the_post_thumbnail_url($post_id, 'gbh-thumb');
        if (!$thumb) {
            $thumb = get_the_post_thumbnail_url($post_id, 'medium');
        }
        if ($thumb) {
            echo '<img src="' . esc_url($thumb) . '" alt="" style="width:44px;height:56px;object-fit:cover;border-radius:4px;border:1px solid #dcdcde;">';
        } else {
            echo '<span style="display:inline-block;width:44px;height:56px;line-height:56px;text-align:center;border:1px dashed #c3c4c7;border-radius:4px;color:#8c8f94;font-size:11px;">No img</span>';
        }
    } elseif ($column === 'gbh_reel_source') {
        $url = get_post_meta($post_id, 'reel_video_url', true);
        if ($url) {
            echo '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html(wp_trim_words(preg_replace('#^https?://(www\.)?#', '', $url), 5, '...')) . ' ↗</a>';
        } else {
            echo '—';
        }
    } elseif ($column === 'gbh_reel_views') {
        $views = get_post_meta($post_id, 'reel_view_count', true);
        echo $views ? esc_html($views) : '—';
    } elseif ($column === 'gbh_reel_pinned') {
        echo (get_post_meta($post_id, '_gbh_reel_featured', true) === '1') ? '📌 Pinned' : 'Auto (Latest)';
    }
}
add_action('manage_reels_posts_custom_column', 'gbh_render_reels_admin_columns', 10, 2);

function gbh_admin_reels_list_column_width()
{
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->id === 'edit-reels') {
        echo '<style>.column-gbh_reel_thumb{width:64px;text-align:center;}.column-gbh_reel_views{width:100px;}.column-gbh_reel_pinned{width:110px;}</style>';
    }
}
add_action('admin_head', 'gbh_admin_reels_list_column_width');
