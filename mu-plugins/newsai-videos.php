<?php
/**
 * Plugin Name: NewsAI Videos
 * Description: Video posts on the frozen NewsAI contract. Videos are REGULAR
 *   posts in the "Video" category (pinned term id 500, inserted at
 *   provisioning/go-live — never registered here). NewsAI publishes
 *   POST /wp/v2/posts with `meta.newsai_kicker` (red kicker above the
 *   headline), `excerpt` = description, and the player in post CONTENT:
 *   a bare canonical YouTube/Vimeo URL in its own paragraph (WP oEmbed
 *   renders the iframe), or for uploaded/direct files
 *   `<figure class="newsai-video"><video controls preload="metadata" src="…"></video></figure>`.
 *   This plugin provides:
 *   • `newsai_kicker` post meta — REST-exposed so NewsAI writes it directly.
 *   • aa_video_term_id() — shared cached resolver for the Video category
 *     (by slug), used by the news-surface exclusions in the other mu-plugins.
 *     Returns 0 (every exclusion inert) until the category exists.
 */

add_action('init', function () {
    register_post_meta('post', 'newsai_kicker', [
        'type'          => 'string',
        'single'        => true,
        'default'       => '',
        'description'   => 'Red small-caps kicker shown above a video post headline',
        'show_in_rest'  => true,
        'auth_callback' => function () {
            return current_user_can('edit_posts');
        },
    ]);
}, 5);

/**
 * The "Video" category term_id, resolved by slug and cached per request.
 * 0 while the category doesn't exist. Re-entry safe: the `0` write BEFORE the
 * lookup matters, because term lookups fire `get_terms_args`, whose
 * footer-all-categories.php listener calls back into this function.
 */
function aa_video_term_id(): int
{
    static $id = null;
    if ($id === null) {
        $id   = 0;                                   // recursion guard
        $term = get_term_by('slug', 'video', 'category');
        if ($term instanceof WP_Term) {
            $id = (int) $term->term_id;
        }
    }
    return $id;
}

// ── Description-less videos must never leak content as excerpt/teaser ────────
// A video post's CONTENT is the player itself (a bare oEmbed URL or the
// contract <figure>), and WP's get_the_excerpt() (wp_trim_excerpt content
// fallback) would print the raw video URL on archive rows / band teasers
// (affari_teaser() reads the excerpt for Video posts).
// For Video-category posts: excerpt/teaser = the description when present,
// otherwise EMPTY — never the content.
add_filter('get_the_excerpt', function ($excerpt, $post = null) {
    $post = get_post($post);
    if ($post && $post->post_excerpt === ''
        && aa_video_term_id() && has_category(aa_video_term_id(), $post)) {
        return '';
    }
    return $excerpt;
}, 20, 2);

// ── Autoplay on the video page ───────────────────────────────────────────────
// A video post's own page starts the player MUTED, with full controls:
// browsers only allow muted autoplay, and the reader can unmute. Covers every
// type in the NewsAI contract: YouTube / Vimeo oEmbed iframes (URL params)
// and uploaded/direct <video> files (attributes). Server-side, so it works
// under any theme.
// Other providers are left as-is and play on click.

function aa_video_is_own_page(): bool
{
    return is_singular('post') && in_the_loop() && get_the_ID() === get_queried_object_id()
        && aa_video_term_id() && has_category(aa_video_term_id(), get_queried_object_id());
}

function aa_video_autoplay_url(string $src): string
{
    $src = html_entity_decode($src, ENT_QUOTES);
    if (preg_match('#//(www\.)?youtube(-nocookie)?\.com/embed/#i', $src)) {
        return add_query_arg(['autoplay' => 1, 'mute' => 1, 'playsinline' => 1, 'rel' => 0], $src);
    }
    if (preg_match('#//player\.vimeo\.com/video/#i', $src)) {
        return add_query_arg(['autoplay' => 1, 'muted' => 1, 'playsinline' => 1], $src);
    }
    return $src;
}

add_filter('the_content', function ($content) {
    if (!aa_video_is_own_page()) {
        return $content;
    }
    $content = preg_replace_callback('#(<iframe\b[^>]*\bsrc=")([^"]+)(")#i', function ($m) {
        return $m[1] . esc_url(aa_video_autoplay_url($m[2])) . $m[3];
    }, $content);
    return preg_replace_callback('#<video\b([^>]*)>#i', function ($m) {
        $attrs = $m[1];
        foreach (['autoplay', 'muted', 'playsinline', 'controls'] as $flag) {
            if (!preg_match('#\b' . $flag . '\b#i', $attrs)) {
                $attrs .= ' ' . $flag;
            }
        }
        return '<video' . $attrs . '>';
    }, $content);
}, 20); // after oEmbed (priority 8) has turned the bare URL into an iframe

// ── Auto-derive video thumbnails on publish ──────────────────────────────────
// NewsAI's poster is optional (frozen contract), so poster-less video posts
// would fall back to the branded placeholder. For YouTube/Vimeo posts we
// derive the real video thumbnail from the post content and sideload it as
// the featured image. mp4/<figure> posts have nothing derivable — the
// placeholder stays, per the user's "only placeholder if not found".
// Failure-safe by design: any remote/sideload error is a silent no-op —
// publishing must never break over a thumbnail.

/**
 * RAW _thumbnail_id check. get_post_meta() cannot be trusted here:
 * fallback-featured-image.php fakes _thumbnail_id on every non-admin read
 * (its gate is is_admin() only — REST and CLI included), so a poster-less
 * post would appear to already have the placeholder as its thumbnail.
 */
function aa_video_real_thumb_id(int $post_id): int
{
    global $wpdb;
    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->postmeta}"
            . " WHERE post_id = %d AND meta_key = '_thumbnail_id' LIMIT 1",
        $post_id
    ));
}

/**
 * Thumbnail URL derivable from the post content, '' when none.
 * YouTube: maxresdefault when it exists (HEAD 200), else hqdefault (always
 * present). Vimeo: oEmbed JSON thumbnail_url.
 */
function aa_video_derive_thumb_url(string $content): string
{
    if (preg_match(
        '#(?:youtube(?:-nocookie)?\.com/(?:watch\?[^"\'<\s]*v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,20})#',
        $content,
        $m
    )) {
        $max  = "https://img.youtube.com/vi/{$m[1]}/maxresdefault.jpg";
        $head = wp_remote_head($max, ['timeout' => 5]);
        if (!is_wp_error($head) && wp_remote_retrieve_response_code($head) === 200) {
            return $max;
        }
        return "https://img.youtube.com/vi/{$m[1]}/hqdefault.jpg";
    }

    if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $content, $m)) {
        $resp = wp_remote_get(
            'https://vimeo.com/api/oembed.json?url=' . rawurlencode("https://vimeo.com/{$m[1]}"),
            ['timeout' => 5]
        );
        if (!is_wp_error($resp) && wp_remote_retrieve_response_code($resp) === 200) {
            $data = json_decode(wp_remote_retrieve_body($resp), true);
            if (!empty($data['thumbnail_url']) && is_string($data['thumbnail_url'])) {
                return $data['thumbnail_url'];
            }
        }
    }

    return '';
}

/**
 * Sideload $url and set it as $post_id's featured image. Silent on failure.
 * download_url + media_handle_sideload instead of media_sideload_image:
 * Vimeo thumbnail URLs have no file extension, which media_sideload_image
 * rejects — the filename hint below appends .jpg for extension-less paths.
 */
function aa_video_sideload_thumb(string $url, int $post_id): void
{
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $tmp = download_url($url, 15);
    if (is_wp_error($tmp)) {
        return;
    }
    $name = basename((string) parse_url($url, PHP_URL_PATH));
    if (!preg_match('/\.(jpe?g|png|webp|gif)$/i', $name)) {
        $name .= '.jpg';
    }
    $att = media_handle_sideload(['name' => $name, 'tmp_name' => $tmp], $post_id);
    if (is_wp_error($att)) {
        @unlink($tmp);
        return;
    }
    set_post_thumbnail($post_id, (int) $att);
}

// wp_after_insert_post fires AFTER terms and meta are saved (REST included),
// so the Video category and featured_media are already visible here.
// Idempotent: the sideloaded thumb becomes a real _thumbnail_id, so
// subsequent saves of the same post skip at the raw-meta check.
add_action('wp_after_insert_post', function ($post_id, $post) {
    if (!$post instanceof WP_Post
        || $post->post_type !== 'post'
        || $post->post_status !== 'publish'
        || wp_is_post_revision($post_id)
        || wp_is_post_autosave($post_id)
    ) {
        return;
    }
    $vid = aa_video_term_id();
    if (!$vid || !has_category($vid, $post)) {
        return;
    }
    if (aa_video_real_thumb_id((int) $post_id)) {
        return;                     // real poster provided — never touch it
    }
    $url = aa_video_derive_thumb_url((string) $post->post_content);
    if ($url === '') {
        return;                     // mp4/<figure> or nothing derivable
    }
    aa_video_sideload_thumb($url, (int) $post_id);
}, 20, 2);

// ── One-time rewrite flush (mu-plugins have no activation hook) ──────────────
// v3 drops the retired aa_video CPT's stale /video/… rewrite rules.
add_action('init', function () {
    if (get_option('aa_videos_rewrite_flushed') !== '3') {
        flush_rewrite_rules();
        update_option('aa_videos_rewrite_flushed', '3');
    }
}, 20);
