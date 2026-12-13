<?php
/**
 * Plugin Name: Tag Index Hygiene
 * Description: Tag archives are internal navigation, not search landing pages:
 *              every tag archive gets `noindex, follow` and is left out of
 *              wp-sitemap.xml. A curated tag that has unique content and a clear
 *              search intent can be opted back in through the
 *              `newsai_indexable_tag_slugs` filter (it then becomes indexable
 *              and is listed in the sitemap). Categories and author archives
 *              are untouched. Do NOT block /tag/ in robots.txt: Google must
 *              crawl a page to see its noindex.
 *
 * Opt a tag back in (e.g. from a small mu-plugin or functions.php):
 *   add_filter('newsai_indexable_tag_slugs', fn($slugs) => ['made-in-italy']);
 */

defined('ABSPATH') || exit;

function newsai_indexable_tag_slugs(): array
{
    $slugs = apply_filters('newsai_indexable_tag_slugs', []);
    return array_values(array_filter(array_map('strval', (array) $slugs)));
}

/**
 * noindex, follow on tag archives (including their /page/N/ pages).
 */
add_filter('wp_robots', function (array $robots): array {
    if (!is_tag()) {
        return $robots;
    }
    $term = get_queried_object();
    if ($term instanceof WP_Term && in_array($term->slug, newsai_indexable_tag_slugs(), true)) {
        return $robots;
    }
    $robots['noindex'] = true;
    $robots['follow']  = true;
    return $robots;
});

/**
 * Sitemap: no tags, unless specific tags were opted in above.
 */
add_filter('wp_sitemaps_taxonomies', function (array $taxonomies): array {
    if (!newsai_indexable_tag_slugs()) {
        unset($taxonomies['post_tag']);
    }
    return $taxonomies;
});

add_filter('wp_sitemaps_taxonomies_query_args', function (array $args, string $taxonomy): array {
    if ($taxonomy === 'post_tag' && ($slugs = newsai_indexable_tag_slugs())) {
        $args['slug'] = $slugs;
    }
    return $args;
}, 10, 2);
