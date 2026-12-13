<?php
/**
 * Plugin Name: Google News Sitemap
 * Description: Serves /news-sitemap.xml with Google News <news:news> entries for
 *              posts published in the last 2 days. Distinct from WordPress
 *              core /wp-sitemap.xml.
 */

defined('ABSPATH') || exit;

const NEWSAI_NEWS_SITEMAP_PATH = 'news-sitemap.xml';
const NEWSAI_NEWS_SITEMAP_DAYS = 2;
const NEWSAI_NEWS_SITEMAP_PUBLICATION = 'Affari e Salute';

/**
 * Register a pretty URL that does not collide with core wp-sitemap-*.xml.
 */
add_action('init', function () {
    add_rewrite_rule(
        '^' . preg_quote(NEWSAI_NEWS_SITEMAP_PATH, '/') . '$',
        'index.php?newsai_news_sitemap=1',
        'top'
    );
});

add_filter('query_vars', function (array $vars): array {
    $vars[] = 'newsai_news_sitemap';
    return $vars;
});

/**
 * One-time rewrite flush when the plugin file version bumps (or first load).
 */
add_action('init', function () {
    $ver = '1';
    if (get_option('newsai_news_sitemap_rewrite_ver') === $ver) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('newsai_news_sitemap_rewrite_ver', $ver, true);
}, 99);

/**
 * Advertise next to the core sitemap so crawlers discover it without GSC only.
 */
add_filter('robots_txt', function (string $output, bool $public): string {
    if (!$public) {
        return $output;
    }
    $line = 'Sitemap: ' . home_url('/' . NEWSAI_NEWS_SITEMAP_PATH);
    if (str_contains($output, $line)) {
        return $output;
    }
    return rtrim($output) . "\n" . $line . "\n";
}, 20, 2);

/**
 * ISO 639-1 language for <news:language>. Prefer newsai_article_lang when set
 * (story source language); else newsai_locale on the post; otherwise the site
 * locale. newsai_locale's meaning elsewhere is unchanged — this helper only
 * feeds the news sitemap.
 */
function newsai_news_sitemap_language(?WP_Post $post = null): string
{
    if ($post instanceof WP_Post) {
        $article_lang = strtolower(trim((string) get_post_meta($post->ID, 'newsai_article_lang', true)));
        if (in_array($article_lang, ['en', 'it'], true)) {
            return $article_lang;
        }
        $meta = get_post_meta($post->ID, 'newsai_locale', true);
        if (is_string($meta) && preg_match('/^[a-z]{2}/i', $meta, $m)) {
            return strtolower($m[0]);
        }
    }
    $locale = get_locale(); // e.g. en_US
    if (preg_match('/^[a-z]{2}/i', (string) $locale, $m)) {
        return strtolower($m[0]);
    }
    return 'en';
}

/**
 * @return WP_Post[]
 */
function newsai_news_sitemap_posts(): array
{
    $q = new WP_Query([
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => 1000, // Google News sitemap hard cap
        'orderby' => 'date',
        'order' => 'DESC',
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'date_query' => [
            [
                'after' => NEWSAI_NEWS_SITEMAP_DAYS . ' days ago',
                'inclusive' => true,
            ],
        ],
        // Posts withdrawn from search (post-index-hygiene.php) stay out of the feed.
        'meta_query' => function_exists('newsai_post_index_hygiene_meta_query')
            ? newsai_post_index_hygiene_meta_query()
            : [],
    ]);
    return $q->posts;
}

/**
 * Escape text for XML element bodies (not attributes).
 */
function newsai_news_sitemap_esc(string $text): string
{
    return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Plain-text title for <news:title>. get_the_title() returns HTML (wptexturize
 * turns ' into &#8217;), so escaping it as-is double-encodes to &amp;#8217;.
 * Strip markup and decode entities first; newsai_news_sitemap_esc() re-escapes.
 */
function newsai_news_sitemap_plain_title(string $title): string
{
    return trim(html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

add_action('template_redirect', function () {
    if ((int) get_query_var('newsai_news_sitemap') !== 1) {
        return;
    }

    // Avoid theme/HTML wrappers and long-lived page cache for a freshness feed.
    nocache_headers();
    header('Content-Type: application/xml; charset=UTF-8');
    header('X-Robots-Tag: noindex, follow');

    $name = get_bloginfo('name');
    if (!is_string($name) || $name === '') {
        $name = NEWSAI_NEWS_SITEMAP_PUBLICATION;
    }
    $posts = newsai_news_sitemap_posts();

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
    echo '        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";

    foreach ($posts as $post) {
        if (!($post instanceof WP_Post)) {
            continue;
        }
        $loc = get_permalink($post);
        if (!is_string($loc) || $loc === '') {
            continue;
        }
        // Original publish time (GMT), W3C with timezone — not "now".
        $pub = get_post_time('c', true, $post);
        if (!is_string($pub) || $pub === '') {
            continue;
        }
        $title = newsai_news_sitemap_plain_title(get_the_title($post));
        if ($title === '') {
            continue;
        }
        $lang = newsai_news_sitemap_language($post);

        $emit = static function (string $loc, string $lang, string $title, string $pub, string $name): void {
            echo "  <url>\n";
            echo '    <loc>' . newsai_news_sitemap_esc($loc) . "</loc>\n";
            echo "    <news:news>\n";
            echo "      <news:publication>\n";
            echo '        <news:name>' . newsai_news_sitemap_esc($name) . "</news:name>\n";
            echo '        <news:language>' . newsai_news_sitemap_esc($lang) . "</news:language>\n";
            echo "      </news:publication>\n";
            echo '      <news:publication_date>' . newsai_news_sitemap_esc($pub) . "</news:publication_date>\n";
            echo '      <news:title>' . newsai_news_sitemap_esc($title) . "</news:title>\n";
            echo "    </news:news>\n";
            echo "  </url>\n";
        };

        $emit($loc, $lang, $title, $pub, $name);

        // Second address when a translation exists (same post, /en/ or /it/ path)
        // and that translation is indexable — NewsAI wrote it (newsai-article-i18n.php).
        if (function_exists('newsai_article_i18n_post_langs')
            && function_exists('newsai_article_i18n_url_for_lang')
            && function_exists('newsai_article_i18n_active')
            && newsai_article_i18n_active()
            && function_exists('newsai_article_i18n_alt_indexable')
            && newsai_article_i18n_alt_indexable((int) $post->ID)) {
            $info = newsai_article_i18n_post_langs((int) $post->ID);
            if ($info && $info['alt_content'] !== '' && $info['alt_title'] !== '') {
                $alt_loc = newsai_article_i18n_url_for_lang((int) $post->ID, $info['alt_lang']);
                if ($alt_loc !== '' && $alt_loc !== $loc) {
                    $emit($alt_loc, $info['alt_lang'], $info['alt_title'], $pub, $name);
                }
            }
        }
    }

    echo "</urlset>\n";
    exit;
}, 0);
