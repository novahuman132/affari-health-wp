<?php
/**
 * Plugin Name: NewsAI SEO Meta
 * Description: Renders meta description, Open Graph, Twitter Card, JSON-LD structured data,
 *              and the <title> tag on single posts, sourced from data NewsAI writes at
 *              publish time (newsai_meta_description, newsai_locale, newsai_seo_title post
 *              meta — registered in newsai-post-meta.php) plus native post fields. No SEO
 *              plugin (Yoast/RankMath) is installed on this site; this fills that specific
 *              gap directly rather than adding one. og:locale/JSON-LD inLanguage follow
 *              the story's language (newsai_article_lang, or the translation's on
 *              /en|/it/ — newsai-article-i18n.php), falling back to newsai_locale;
 *              <html lang> is set by newsai-i18n.php. newsai_seo_title (a shorter,
 *              search-result-oriented title distinct from the on-page headline) drives the
 *              <title> tag and og:title/twitter:title; JSON-LD's "headline" stays the actual
 *              on-page headline per schema.org's definition of that field.
 *
 *              Also emits a stable NewsMediaOrganization publisher entity (home + About).
 *              Articles embed the same entity under NewsArticle.publisher (same @id) so
 *              Rich Results Test resolves Organization/NewsMediaOrganization, not Thing.
 *
 *              Article author: a schema.org Person only for users flagged
 *              `newsai_verified_person` (real, verified bylines). NewsAI desk personas
 *              get the publication entity as author — they are never declared as people.
 *
 *              GEO/provenance: articleSection (primary category, when there is one not
 *              "uncategorized"), copyrightYear + copyrightHolder (reusing the publisher
 *              @id). keywords and citation/sourceOrganization were considered and
 *              deliberately left out — no post_tag data or source-document field exists
 *              to back them yet.
 */

/**
 * Stable @id for the site publisher entity. Uses home_url() so domain cutover
 * updates it without a code change.
 */
function newsai_seo_publisher_id(): string
{
    return home_url('/#organization');
}

/**
 * Prefer Customizer site icon, then the current theme's custom logo so
 * publisher matches the visible masthead.
 */
function newsai_seo_publisher_logo_url(): string
{
    $site_icon_id = (int) get_option('site_icon');
    if ($site_icon_id) {
        $url = wp_get_attachment_image_url($site_icon_id, 'full');
        if ($url) {
            return (string) $url;
        }
    }

    $logo_id = (int) get_theme_mod('custom_logo');
    if ($logo_id) {
        $url = wp_get_attachment_image_url($logo_id, 'full');
        if ($url) {
            return (string) $url;
        }
    }

    return '';
}

/**
 * One consistent publisher entity: the site's own brand name, with the same
 * legal publisher (Ealixir Inc., Brickell address) as every Affari site.
 *
 * @return array<string, mixed>
 */
function newsai_seo_publisher_entity(): array
{
    $entity = [
        '@type' => 'NewsMediaOrganization',
        '@id' => newsai_seo_publisher_id(),
        'name' => get_bloginfo('name') ?: 'Affari e Salute',
        'legalName' => 'Ealixir Inc.',
        'url' => home_url('/'),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => '1395 Brickell Ave, Suite 800',
            'addressLocality' => 'Miami',
            'addressRegion' => 'FL',
            'postalCode' => '33131',
            'addressCountry' => 'US',
        ],
    ];

    $logo = newsai_seo_publisher_logo_url();
    if ($logo !== '') {
        $entity['logo'] = [
            '@type' => 'ImageObject',
            'url' => $logo,
        ];
    }

    return (array) apply_filters('newsai_seo_publisher_entity', $entity);
}

/**
 * Plain text from a WordPress title. get_the_title() is HTML (wptexturize turns '
 * into &#8217;); JSON-LD strings must hold the characters, not entity text.
 */
function newsai_seo_plain_text(string $text): string
{
    return trim(html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/**
 * The post's primary category name for JSON-LD articleSection, or '' when it
 * has none worth naming (same "skip uncategorized" convention
 * article-priority-origin.php already uses).
 */
function newsai_seo_primary_category_name(int $post_id): string
{
    foreach (get_the_category($post_id) as $term) {
        if ($term->slug !== 'uncategorized') {
            return $term->name;
        }
    }
    return '';
}

/**
 * Only real, verified people are declared as schema.org Person. NewsAI desk
 * personas are not: the publication is their author entity. The flag is the
 * `newsai_verified_person` user meta (registered in newsai-authors.php).
 */
function newsai_seo_is_verified_person(int $user_id): bool
{
    return $user_id > 0 && (bool) get_user_meta($user_id, 'newsai_verified_person', true);
}

function newsai_seo_person_id(int $user_id): string
{
    return get_author_posts_url($user_id) . '#person';
}

// 1200×630 hard crop for social cards / Discover (1.91:1). Only generated for
// uploads made after this lands; older covers need `wp media regenerate`.
add_action('after_setup_theme', function () {
    add_image_size('newsai-og', 1200, 630, true);
});

/**
 * Social image for a post: the 1200×630 crop when it exists, else the original
 * upload. WordPress's "large" caps at 1024px wide, below Discover's 1200px
 * large-image threshold, so it is never used here.
 *
 * @return array{url:string,width:int,height:int}|null
 */
function newsai_seo_social_image(int $post_id): ?array
{
    $attachment_id = (int) get_post_thumbnail_id($post_id);
    if (!$attachment_id) {
        return null;
    }
    $meta = wp_get_attachment_metadata($attachment_id);
    $size = is_array($meta) && !empty($meta['sizes']['newsai-og']) ? 'newsai-og' : 'full';
    $src = wp_get_attachment_image_src($attachment_id, $size);
    if (!$src || empty($src[0])) {
        return null;
    }
    return ['url' => (string) $src[0], 'width' => (int) $src[1], 'height' => (int) $src[2]];
}

function newsai_seo_print_json_ld(array $data): void
{
    // JSON_HEX_TAG escapes < and > so a title/description containing "</script>"
    // can't break out of the script block. Google parses the escaped form identically.
    echo '<script type="application/ld+json">'
        . wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
        . '</script>' . "\n";
}

// <title> tag: WordPress's default is "post title — site name" (there is no SEO plugin here
// to override it), which is what made every page end in the site's raw blogname. Use the
// dedicated SEO title when NewsAI provided one; otherwise fall through to WordPress's default.
add_filter('pre_get_document_title', function ($title) {
    if (!is_single()) {
        return $title;
    }
    $post_id = get_queried_object_id();
    $seo_title = $post_id ? get_post_meta($post_id, 'newsai_seo_title', true) : '';
    return $seo_title ?: $title;
}, 5);

// Publisher entity on home + About — articles reference this by @id only.
add_action('wp_head', function () {
    if (!is_front_page() && !is_page('about')) {
        return;
    }

    echo "\n<!-- NewsAI publisher entity -->\n";
    newsai_seo_print_json_ld(array_merge(
        ['@context' => 'https://schema.org'],
        newsai_seo_publisher_entity()
    ));
    echo "<!-- /NewsAI publisher entity -->\n";
}, 4);

// Homepage meta description: option `newsai_home_meta_description`, else the
// site tagline. Silent when both are empty.
add_action('wp_head', function () {
    if (!is_front_page()) {
        return;
    }
    $description = trim((string) get_option('newsai_home_meta_description', ''));
    if ($description === '') {
        $description = trim((string) get_bloginfo('description'));
    }
    if ($description === '') {
        return;
    }
    printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
}, 5);

add_action('wp_head', function () {
    if (!is_single()) {
        return;
    }
    $post_id = get_queried_object_id();
    if (!$post_id) {
        return;
    }

    $description = get_post_meta($post_id, 'newsai_meta_description', true);
    if (!$description) {
        $description = wp_strip_all_tags(get_the_excerpt($post_id));
    }
    if (!$description) {
        return; // nothing usable to render — stay silent rather than emit empty tags
    }

    $headline = newsai_seo_plain_text(get_the_title($post_id)); // JSON-LD "headline" — the actual on-page headline
    $seo_title = get_post_meta($post_id, 'newsai_seo_title', true);
    $social_title = $seo_title ?: $headline; // og:title/twitter:title prefer the shorter SEO title
    $url = get_permalink($post_id);
    $social_image = newsai_seo_social_image($post_id);
    $image = $social_image['url'] ?? '';
    // Affari e Salute publishes in Italian only (no EN/IT switcher, no translations),
    // so og:locale and JSON-LD inLanguage are always Italian, whatever
    // newsai_locale a story arrives with.
    $locale = 'it_IT';
    $site_name = get_bloginfo('name');
    $author_id = (int) get_post_field('post_author', $post_id);
    $author_name = get_the_author_meta('display_name', $author_id);

    echo "\n<!-- NewsAI SEO meta -->\n";
    printf('<meta name="description" content="%s">' . "\n", esc_attr($description));

    printf('<meta property="og:type" content="article">' . "\n");
    printf('<meta property="og:title" content="%s">' . "\n", esc_attr($social_title));
    printf('<meta property="og:description" content="%s">' . "\n", esc_attr($description));
    printf('<meta property="og:url" content="%s">' . "\n", esc_url($url));
    printf('<meta property="og:site_name" content="%s">' . "\n", esc_attr($site_name));
    printf('<meta property="og:locale" content="%s">' . "\n", esc_attr($locale));
    if ($image) {
        printf('<meta property="og:image" content="%s">' . "\n", esc_url($image));
        if ($social_image['width'] > 0 && $social_image['height'] > 0) {
            printf('<meta property="og:image:width" content="%d">' . "\n", $social_image['width']);
            printf('<meta property="og:image:height" content="%d">' . "\n", $social_image['height']);
        }
    }

    printf('<meta name="twitter:card" content="%s">' . "\n", $image ? 'summary_large_image' : 'summary');
    printf('<meta name="twitter:title" content="%s">' . "\n", esc_attr($social_title));
    printf('<meta name="twitter:description" content="%s">' . "\n", esc_attr($description));
    if ($image) {
        printf('<meta name="twitter:image" content="%s">' . "\n", esc_url($image));
    }

    $json_ld = [
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => $headline,
        'description' => $description,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        // From the GMT columns: correct whatever the site timezone setting is.
        'datePublished' => get_post_time('c', true, $post_id),
        'dateModified' => get_post_modified_time('c', true, $post_id),
        'inLanguage' => str_replace('_', '-', $locale),
        // Inline full publisher on articles — Rich Results Test fetches the
        // article URL alone and won't resolve a bare @id from home/About.
        'publisher' => newsai_seo_publisher_entity(),
        // GEO/provenance (Oct 2026 editorial audit): both CreativeWork
        // properties, reusing the publisher identity exactly as the author
        // fallback below already does — no new entity introduced.
        'copyrightYear' => (int) get_post_time('Y', true, $post_id),
        'copyrightHolder' => ['@id' => newsai_seo_publisher_id()],
    ];

    $article_section = newsai_seo_primary_category_name($post_id);
    if ($article_section !== '') {
        $json_ld['articleSection'] = $article_section;
    }

    if ($author_name && newsai_seo_is_verified_person($author_id)) {
        $json_ld['author'] = [
            '@type' => 'Person',
            '@id' => newsai_seo_person_id($author_id),
            'name' => $author_name,
            'url' => get_author_posts_url($author_id),
        ];
    } else {
        // Desk personas are not declared as people: the publication is the author.
        $json_ld['author'] = [
            '@type' => 'NewsMediaOrganization',
            '@id' => newsai_seo_publisher_id(),
            'name' => $site_name,
        ];
    }
    if ($image) {
        $json_ld['image'] = [$image];
    }

    // Site rules enrich the article entity (affarisalute-site.php adds reviewedBy/lastReviewed).
    $json_ld = (array) apply_filters('newsai_seo_article_json_ld', $json_ld, $post_id);
    newsai_seo_print_json_ld($json_ld);
    echo "<!-- /NewsAI SEO meta -->\n";
}, 5);
