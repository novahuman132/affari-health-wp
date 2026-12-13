<?php
/**
 * Plugin Name: NewsAI Cache Purge
 * Description: Full Breeze purge (local HTML cache + Varnish) whenever a post is
 *              published, edited while published, unpublished, or force-deleted —
 *              or an author's bio/photo/job title/social links change.
 *              Needed because Breeze 2.5.9's own publish-time purge never deletes
 *              its cached-HTML folder (breeze_cache_flush() only does so when its
 *              third argument is true, which no publish-path caller passes), so
 *              Varnish re-caches the stale homepage for 30 days and new NewsAI
 *              articles stay invisible to logged-out visitors. Also, the
 *              breeze_clear_all_cache action is only registered in wp-admin/CLI
 *              (breeze.php gates Breeze_Admin on is_admin()), so REST publishes
 *              must call the purge classes directly, as done here.
 *
 *              Author edits are their own case: newsai-archive-seo.php's author
 *              card renders from user fields (bio, newsai_avatar, newsai_job_title,
 *              newsai_social_links), and editing a user profile fires none of the
 *              post hooks above — logged-in edits (Mediaforce, wp-admin, anyone)
 *              were invisible to logged-out visitors until the next unrelated
 *              purge. See profile_update / updated_user_meta below.
 *
 *              Cover captions too: the photo credit under an article's cover is
 *              the attachment's caption, and editing it touches no post. Only
 *              that article's own pages are purged (see attachment_updated).
 */

defined('ABSPATH') || exit;

function newsai_schedule_full_cache_purge() {
    static $scheduled = false;
    if ($scheduled) {
        return;
    }
    $scheduled = true;
    // Priority 99: after Breeze's own shutdown-time Varnish purges.
    add_action('shutdown', 'newsai_run_full_cache_purge', 99);
}

function newsai_run_full_cache_purge() {
    if (class_exists('Breeze_PurgeCache')) {
        // Third arg true = delete the whole cached-HTML folder, not just object cache.
        Breeze_PurgeCache::breeze_cache_flush(true, true, true);
    }
    if (class_exists('Breeze_PurgeVarnish')) {
        // "?breeze" switches purge_cache() to the PURGE/.* method, which the
        // Cloudways VCL treats as a whole-domain purge.
        (new Breeze_PurgeVarnish())->purge_cache(trailingslashit(home_url()) . '?breeze');
    }
}

add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if (!($post instanceof WP_Post) || 'post' !== $post->post_type) {
        return;
    }
    if ('publish' !== $new_status && 'publish' !== $old_status) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    newsai_schedule_full_cache_purge();
}, 10, 3);

// wp_delete_post --force skips the trash transition, so cover it separately
// (the docs' test-publish flow deletes test posts this way).
add_action('deleted_post', function ($post_id, $post = null) {
    if ($post instanceof WP_Post && 'post' === $post->post_type && 'publish' === $post->post_status) {
        newsai_schedule_full_cache_purge();
    }
}, 10, 2);

// ── Author profile edits ──────────────────────────────────────────────────────
// The built-in "Biographical Info" field: wp-admin's user-edit screen and
// wp_update_user() both go through profile_update, unlike a raw update_user_meta
// call. Fires on every profile save, not just a bio change, but a save here is
// rare enough that an unconditional purge is simpler than diffing old vs new.
add_action('profile_update', function ($user_id) {
    unset($user_id);
    newsai_schedule_full_cache_purge();
});

// The author card's other fields are plain usermeta, so profile_update never
// fires for them (they're written directly via update_user_meta, e.g. from a
// custom admin screen or REST call) — only the keys the card actually reads.
add_action('updated_user_meta', function ($meta_id, $user_id, $meta_key) {
    unset($meta_id, $user_id);
    if (in_array($meta_key, ['newsai_avatar', 'newsai_job_title', 'newsai_social_links'], true)) {
        newsai_schedule_full_cache_purge();
    }
}, 10, 3);
add_action('added_user_meta', function ($meta_id, $user_id, $meta_key) {
    unset($meta_id, $user_id);
    if (in_array($meta_key, ['newsai_avatar', 'newsai_job_title', 'newsai_social_links'], true)) {
        newsai_schedule_full_cache_purge();
    }
}, 10, 3);

// ── Cover caption edits ───────────────────────────────────────────────────────
// The photo credit under an article's cover is the cover attachment's caption
// (its post_excerpt). MediaForce backfills credits by editing only the media
// item, which fires none of the post hooks above, so the article page kept the
// old credit for Varnish's 30 days. Purge just the pages of the published posts
// using this attachment as their cover, not the whole site: a backfill edits
// thousands of captions, and a full purge per caption would keep every page cold.
add_action('attachment_updated', function ($attachment_id, $after, $before) {
    if (!($after instanceof WP_Post) || !($before instanceof WP_Post) || $after->post_excerpt === $before->post_excerpt) {
        return;
    }
    $post_ids = get_posts([
        'post_type'        => 'post',
        'post_status'      => 'publish',
        'fields'           => 'ids',
        'posts_per_page'   => -1,
        'no_found_rows'    => true,
        'suppress_filters' => true,
        'meta_key'         => '_thumbnail_id',
        'meta_value'       => (int) $attachment_id,
    ]);
    foreach ($post_ids as $post_id) {
        newsai_schedule_post_page_purge((int) $post_id);
    }
}, 10, 3);

/** Queue one article's own pages (original + translation addresses) for purge at shutdown. */
function newsai_schedule_post_page_purge(int $post_id) {
    $urls = [function_exists('newsai_article_i18n_raw_permalink') ? newsai_article_i18n_raw_permalink($post_id) : get_permalink($post_id)];
    if (function_exists('newsai_article_i18n_url_for_lang')) {
        $urls[] = newsai_article_i18n_url_for_lang($post_id, 'en');
        $urls[] = newsai_article_i18n_url_for_lang($post_id, 'it');
    }
    foreach ($urls as $url) {
        if (is_string($url) && $url !== '') {
            $GLOBALS['newsai_page_purge_urls'][$url] = true;
        }
    }
    if (!has_action('shutdown', 'newsai_run_page_purge')) {
        add_action('shutdown', 'newsai_run_page_purge', 99);
    }
}

function newsai_run_page_purge() {
    $urls = array_keys($GLOBALS['newsai_page_purge_urls'] ?? []);
    // A full purge in the same request already covers these pages.
    if (!$urls || has_action('shutdown', 'newsai_run_full_cache_purge')) {
        return;
    }
    // Breeze's own HTML cache: one folder per page, named after the sha256 of
    // its URL, with or without the trailing slash (as Breeze's purge does it).
    if (function_exists('breeze_get_cache_base_path') && function_exists('breeze_get_filesystem')) {
        $fs   = breeze_get_filesystem();
        $base = breeze_get_cache_base_path();
        foreach ($urls as $url) {
            foreach (array_unique([$url, trailingslashit($url), untrailingslashit($url)]) as $candidate) {
                $dir = $base . hash('sha256', $candidate);
                if ($fs->exists($dir)) {
                    $fs->rmdir($dir, true);
                }
            }
        }
    }
    // Varnish: a URL without "?breeze" goes out as URLPURGE, which the Cloudways
    // VCL applies to that one page only.
    if (class_exists('Breeze_PurgeVarnish')) {
        $varnish = new Breeze_PurgeVarnish();
        foreach ($urls as $url) {
            $varnish->purge_cache($url);
        }
    }
}
