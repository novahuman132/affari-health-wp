<?php
/**
 * Plugin Name: NewsAI Post Meta
 * Description: Registers the post meta NewsAI writes at publish time so the WordPress
 *              REST API persists it (WP silently drops meta keys that aren't registered
 *              with show_in_rest):
 *                • priority_score (int 0-100) — the draft's editorial priority score.
 *                • priority_refreshed_at (string, UTC Y-m-d H:i:s) — optional clock for
 *                  homepage age decay; when set, article-priority-origin.php ages from
 *                  this instead of post_date_gmt (boost without rewriting publish time).
 *                • origin (string) — "queue" (automated RSS) or "manual" (brief/url).
 *                • newsai_meta_description (string) — AI-generated SEO description, rendered
 *                  into <head> by newsai-seo-meta.php.
 *                • newsai_locale (string, e.g. "it_IT") — the publication's configured
 *                  language, also rendered by newsai-seo-meta.php. Does not affect
 *                  <html lang>, which WordPress derives from Settings → General → Site
 *                  Language; set that natively per site instead of overriding it here.
 *                • newsai_seo_title (string) — a shorter, search-result-oriented title,
 *                  distinct from the on-page headline (post_title). Overrides the <title>
 *                  tag via newsai-seo-meta.php instead of WordPress's own auto-generated
 *                  "post title — site name" tag.
 *                • newsai_article_lang (string, "en" or "it") — the language THIS story
 *                  was written in. Distinct from newsai_locale (site default for SEO /
 *                  Google News). Filled by NewsAI at publish, or detected locally by
 *                  newsai-article-i18n.php for older posts.
 *                • newsai_alt_title, newsai_alt_excerpt, newsai_alt_content (strings) —
 *                  the other-language title / excerpt / HTML body, written by
 *                  newsai-article-i18n.php with the local translator (translator/).
 *                  Alt content is post HTML (wp_kses_post), not plain text.
 *                • newsai_alt_source_hash (string) — hash of title + post_content at
 *                  translate time; a later edit with a new hash is re-translated.
 *                • newsai_alt_slug (string) — the translation's own slug, so the
 *                  English version lives at /en/<english-slug>/ instead of
 *                  /en/<italian-slug>/ (which then 301s). Made unique among
 *                  translation slugs on save; earlier values are kept in
 *                  newsai_alt_slug_old and 301 to the current one.
 *                • newsai_alt_seo_title, newsai_alt_meta_description,
 *                  newsai_alt_image_alt (strings) — the translation's SEO title,
 *                  meta description and cover alt text.
 *                • newsai_alt_origin (string, "llm") — set by NewsAI when it writes
 *                  the translation itself; the local translator then never
 *                  overwrites the alt fields, even after an edit.
 *              Default per-post auth applies: the writer needs edit_post on the target
 *              post, which the publishing account has.
 */
// The article pipeline appends its AI-matched category instead of replacing the
// list, so WordPress's auto-assigned default category (Uncategorized) sticks
// around and leaks into reader-visible category rows ("Opinion, Uncategorized").
// Whenever a post ends up with the default category PLUS at least one real one,
// drop the default. Runs after terms are saved for every publish path (REST,
// wp-admin, wp-cli).
add_action('wp_after_insert_post', function ($post_id, $post) {
    if ($post->post_type !== 'post') {
        return;
    }
    $default = (int) get_option('default_category');
    if (!$default) {
        return;
    }
    $cats = wp_get_post_categories($post_id);
    if (count($cats) > 1 && in_array($default, $cats, true)) {
        wp_set_post_categories($post_id, array_values(array_diff($cats, [$default])));
    }
}, 20, 2);

add_action('init', function () {
    register_post_meta('post', 'priority_score', [
        'type'              => 'integer',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => 0,
        'sanitize_callback' => 'absint',
    ]);
    register_post_meta('post', 'priority_refreshed_at', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    register_post_meta('post', 'origin', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    register_post_meta('post', 'newsai_meta_description', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    register_post_meta('post', 'newsai_locale', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    register_post_meta('post', 'newsai_seo_title', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    register_post_meta('post', 'newsai_article_lang', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => static function ($value) {
            $v = strtolower(trim((string) $value));
            return in_array($v, ['en', 'it'], true) ? $v : '';
        },
    ]);
    register_post_meta('post', 'newsai_alt_title', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    register_post_meta('post', 'newsai_alt_excerpt', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
    register_post_meta('post', 'newsai_alt_content', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'wp_kses_post',
    ]);
    register_post_meta('post', 'newsai_alt_slug', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_title',
    ]);
    // The translation's SEO title (≤60), meta description (140–160) and cover
    // image alt text — what newsai_seo_title / newsai_meta_description / the
    // attachment alt are on the original.
    foreach (['newsai_alt_seo_title', 'newsai_alt_meta_description', 'newsai_alt_image_alt'] as $key) {
        register_post_meta('post', $key, [
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'default'           => '',
            'sanitize_callback' => 'sanitize_text_field',
        ]);
    }
    register_post_meta('post', 'newsai_alt_origin', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => static function ($value) {
            $v = strtolower(trim((string) $value));
            return in_array($v, ['llm', 'local'], true) ? $v : '';
        },
    ]);
    register_post_meta('post', 'newsai_alt_source_hash', [
        'type'              => 'string',
        'single'            => true,
        'show_in_rest'      => true,
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ]);
});
