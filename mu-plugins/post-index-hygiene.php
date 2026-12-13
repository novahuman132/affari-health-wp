<?php
/**
 * Plugin Name: Post Index Hygiene
 * Description: Per-post noindex for articles withdrawn from search (off-topic
 *              pieces with no search traffic). Flag a post with the
 *              `newsai_noindex` meta and it gets `noindex, follow`, and is left
 *              out of wp-sitemap.xml and news-sitemap.xml. The post stays
 *              published and reachable. Flags are set from wp-cli after the list
 *              is approved editorially:
 *                wp post meta update <id> newsai_noindex 1
 *              Not writable over REST — NewsAI cannot set or clear it.
 */

defined('ABSPATH') || exit;

add_action('init', function () {
    register_post_meta('post', 'newsai_noindex', [
        'type' => 'boolean',
        'single' => true,
        'default' => false,
        'show_in_rest' => false,
    ]);
});

/**
 * meta_query clause matching posts that are NOT flagged.
 */
function newsai_post_index_hygiene_meta_query(): array
{
    return [
        'relation' => 'OR',
        ['key' => 'newsai_noindex', 'compare' => 'NOT EXISTS'],
        ['key' => 'newsai_noindex', 'value' => '1', 'compare' => '!='],
    ];
}

function newsai_post_is_noindexed(int $post_id): bool
{
    return (bool) get_post_meta($post_id, 'newsai_noindex', true);
}

add_filter('wp_robots', function (array $robots): array {
    if (!is_singular('post') || !newsai_post_is_noindexed((int) get_queried_object_id())) {
        return $robots;
    }
    $robots['noindex'] = true;
    $robots['follow'] = true;
    return $robots;
});

add_filter('wp_sitemaps_posts_query_args', function (array $args, string $post_type): array {
    if ($post_type !== 'post') {
        return $args;
    }
    $args['meta_query'] = newsai_post_index_hygiene_meta_query();
    return $args;
}, 10, 2);
