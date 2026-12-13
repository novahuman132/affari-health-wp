<?php
/**
 * Plugin Name: NewsAI Archive SEO
 * Description: Hub-page SEO for category and author archives, independent of the
 *              theme:
 *                • <meta name="description"> from the category description or the
 *                  author bio, and rel=canonical (core only prints one on singular
 *                  pages). Silent when there is no text to use.
 *                • An intro block above the post list: the category description, or
 *                  an author card (photo, name, job title, bio, social links) — only
 *                  once the author has a bio; until then the theme heading stays.
 *                  Rendered by newsai_archive_intro_html(); auto-inserted on the main
 *                  query's loop_start. A theme can call newsai_archive_intro() itself
 *                  — the auto-insert then stays out. When the loop never starts (an
 *                  archive with no posts), the block goes in after the first </h1>
 *                  instead.
 *                • Author pages without a bio or without published posts, and
 *                  categories without published posts: noindex, follow and left
 *                  out of the sitemap until they have them.
 *                • ProfilePage + Person JSON-LD on author archives — ONLY for users
 *                  flagged `newsai_verified_person`. NewsAI desk personas are never
 *                  declared as people (editorial policy).
 *              Author fields live in user meta registered in newsai-authors.php.
 */

defined('ABSPATH') || exit;

function newsai_archive_is_hub(): bool
{
    return !is_admin() && (is_category() || is_author());
}

/**
 * Page 1 of a hub is the landing page: the intro, meta description and profile
 * schema live there only, so /page/2/ onwards don't repeat the same text.
 */
function newsai_archive_is_first_page(): bool
{
    return !is_paged();
}

function newsai_archive_plain(string $html, int $max = 0): string
{
    $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($max > 0 && mb_strlen($text) > $max) {
        $cut = mb_substr($text, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');
        $text = rtrim($space ? mb_substr($cut, 0, $space) : $cut, " ,;:.") . '…';
    }
    return $text;
}

function newsai_archive_author(): ?WP_User
{
    $author = get_queried_object();
    return $author instanceof WP_User ? $author : null;
}

/**
 * @return string[] Absolute http(s) URLs.
 */
function newsai_archive_author_links(int $user_id): array
{
    $links = get_user_meta($user_id, 'newsai_social_links', true);
    $links = is_array($links) ? $links : [];
    return array_values(array_filter(array_map('esc_url_raw', $links), static function ($url) {
        return is_string($url) && preg_match('#^https?://#i', $url);
    }));
}

/**
 * Text for the archive's meta description; '' when there is nothing to say.
 */
function newsai_archive_description(): string
{
    if (!newsai_archive_is_first_page()) {
        return '';
    }
    if (is_category()) {
        return newsai_archive_plain((string) term_description(), 160);
    }
    $author = is_author() ? newsai_archive_author() : null;
    return $author ? newsai_archive_plain(newsai_archive_author_texts($author)['bio']['it'], 160) : '';
}

/**
 * The author's bio and job title per language (newsai-authors.php), or the
 * plain WordPress fields when that plugin is not loaded.
 *
 * @return array{bio: array{en: string, it: string}, job: array{en: string, it: string}}
 */
function newsai_archive_author_texts(WP_User $author): array
{
    if (function_exists('newsai_author_texts')) {
        return newsai_author_texts((int) $author->ID);
    }
    $bio = trim((string) $author->description);
    $job = trim((string) get_user_meta($author->ID, 'newsai_job_title', true));
    return ['bio' => ['en' => $bio, 'it' => $bio], 'job' => ['en' => $job, 'it' => $job]];
}

/**
 * One text in both languages for the EN/IT switch (newsai-i18n.php's CSS shows
 * one); a single copy when both are the same.
 */
function newsai_archive_dual_html(array $text, string $tag, callable $format): string
{
    if ($text['en'] === $text['it']) {
        return $format($text['it']);
    }
    return '<' . $tag . ' data-i18n="it">' . $format($text['it']) . '</' . $tag . '>'
         . '<' . $tag . ' data-i18n="en">' . $format($text['en']) . '</' . $tag . '>';
}

// An author page with no bio is only a list of headlines, and one with no
// published posts is an empty "Nothing found" page: keep both out of search
// (and out of the users sitemap) until there is a bio and at least one post.
add_filter('wp_robots', function (array $robots): array {
    $author = is_author() && !is_admin() ? newsai_archive_author() : null;
    if (!$author || (newsai_archive_author_texts($author)['bio']['it'] !== ''
        && (int) count_user_posts($author->ID, 'post', true) > 0)) {
        return $robots;
    }
    $robots['noindex'] = true;
    $robots['follow']  = true;
    return $robots;
});

add_filter('wp_sitemaps_users_query_args', function (array $args): array {
    $ids = [];
    foreach (get_users(['has_published_posts' => ['post'], 'fields' => 'ID']) as $id) {
        $user = get_userdata((int) $id);
        if ($user && newsai_archive_author_texts($user)['bio']['it'] !== '') {
            $ids[] = (int) $id;
        }
    }
    $args['include'] = $ids ?: [0];
    return $args;
});

// A category with no published posts is an empty "No articles yet" page. Core
// would keep it out of the sitemap, but footer-all-categories.php forces
// hide_empty off on the front end, so: noindex it and exclude it here, until
// its first post.
add_filter('wp_robots', function (array $robots): array {
    if (!is_category() || is_admin() || (int) $GLOBALS['wp_query']->found_posts > 0) {
        return $robots;
    }
    $robots['noindex'] = true;
    $robots['follow']  = true;
    return $robots;
});

add_filter('wp_sitemaps_taxonomies_query_args', function (array $args, string $taxonomy): array {
    if ($taxonomy !== 'category') {
        return $args;
    }
    // pad_counts: a parent whose posts all sit in subcategories is not empty.
    $terms = get_terms(['taxonomy' => 'category', 'hide_empty' => false, 'pad_counts' => true]);
    foreach (is_array($terms) ? $terms : [] as $term) {
        if ((int) $term->count === 0) {
            $args['exclude'][] = (int) $term->term_id;
        }
    }
    return $args;
}, 10, 2);

function newsai_archive_canonical(): string
{
    $paged = (int) get_query_var('paged');
    if ($paged > 1) {
        return (string) get_pagenum_link($paged);
    }
    if (is_category()) {
        $link = get_term_link(get_queried_object());
        return is_wp_error($link) ? '' : (string) $link;
    }
    $author = newsai_archive_author();
    return $author ? (string) get_author_posts_url($author->ID) : '';
}

add_action('wp_head', function () {
    if (!newsai_archive_is_hub()) {
        return;
    }
    echo "\n<!-- NewsAI archive SEO -->\n";
    $description = newsai_archive_description();
    if ($description !== '') {
        printf('<meta name="description" content="%s">' . "\n", esc_attr($description));
    }
    $canonical = newsai_archive_canonical();
    if ($canonical !== '') {
        printf('<link rel="canonical" href="%s">' . "\n", esc_url($canonical));
    }

    $author = is_author() && newsai_archive_is_first_page() ? newsai_archive_author() : null;
    if ($author && function_exists('newsai_seo_is_verified_person') && newsai_seo_is_verified_person($author->ID)) {
        $person = [
            '@type' => 'Person',
            '@id' => newsai_seo_person_id($author->ID),
            'name' => $author->display_name,
            'url' => get_author_posts_url($author->ID),
        ];
        $texts = newsai_archive_author_texts($author);
        $bio = newsai_archive_plain($texts['bio']['it']);
        if ($bio !== '') {
            $person['description'] = $bio;
        }
        $job = $texts['job']['it'];
        if ($job !== '') {
            $person['jobTitle'] = $job;
        }
        $photo = (string) get_user_meta($author->ID, 'newsai_avatar', true);
        if ($photo !== '') {
            $person['image'] = $photo;
        }
        $links = newsai_archive_author_links($author->ID);
        if ($links) {
            $person['sameAs'] = $links;
        }
        if (function_exists('newsai_seo_publisher_id')) {
            $person['worksFor'] = ['@id' => newsai_seo_publisher_id()];
        }
        newsai_seo_print_json_ld([
            '@context' => 'https://schema.org',
            '@type' => 'ProfilePage',
            'url' => get_author_posts_url($author->ID),
            'mainEntity' => $person,
        ]);
    }
    echo "<!-- /NewsAI archive SEO -->\n";
}, 5);

/**
 * The intro block for the current hub page; '' when there is nothing to show.
 */
function newsai_archive_intro_html(): string
{
    if (!newsai_archive_is_first_page()) {
        return '';
    }
    if (is_category()) {
        $description = trim((string) term_description());
        if ($description === '') {
            return '';
        }
        return '<div class="newsai-archive-intro" data-newsai-archive-intro>' . wp_kses_post($description) . '</div>';
    }

    $author = is_author() ? newsai_archive_author() : null;
    if (!$author) {
        return '';
    }
    $photo = (string) get_user_meta($author->ID, 'newsai_avatar', true);
    $texts = newsai_archive_author_texts($author);
    $links = newsai_archive_author_links($author->ID);
    if ($texts['bio']['it'] === '') {
        return ''; // no bio yet: keep the theme's "Author: Name" page exactly as it was
    }

    $out = '<div class="newsai-author-card" data-newsai-archive-intro>';
    if ($photo !== '') {
        $out .= sprintf(
            '<img class="newsai-author-card__photo" src="%s" alt="%s" width="96" height="96">',
            esc_url(get_avatar_url($author->ID, ['size' => 192])),
            esc_attr($author->display_name)
        );
    }
    $out .= '<div class="newsai-author-card__body">';
    // The card's name is the page's H1; the theme's "Author: …" heading is blanked below.
    $out .= '<h1 class="newsai-author-card__name">' . esc_html($author->display_name) . '</h1>';
    // Both languages; the EN/IT switch shows one (newsai_author_texts()).
    if ($texts['job']['it'] !== '') {
        $out .= '<p class="newsai-author-card__job">'
            . newsai_archive_dual_html($texts['job'], 'span', 'esc_html') . '</p>';
    }
    $out .= '<div class="newsai-author-card__bio">'
        . newsai_archive_dual_html($texts['bio'], 'div', static fn($t) => wpautop(esc_html($t))) . '</div>';
    if ($links) {
        $out .= '<p class="newsai-author-card__links">';
        foreach ($links as $url) {
            $host = preg_replace('/^www\./i', '', (string) wp_parse_url($url, PHP_URL_HOST));
            $out .= sprintf('<a href="%s" rel="me noopener" target="_blank">%s</a> ', esc_url($url), esc_html($host ?: $url));
        }
        $out .= '</p>';
    }
    $out .= '</div></div>';
    return $out;
}

/**
 * Template tag: print the intro block. A theme that calls this owns the
 * placement; the automatic insertion then does nothing.
 */
function newsai_archive_intro(): void
{
    $GLOBALS['newsai_archive_intro_done'] = true;
    echo newsai_archive_intro_html(); // already escaped
}

// Themes that print the_archive_description() would repeat the text the intro
// block now owns.
add_filter('get_the_archive_description', function ($description) {
    return newsai_archive_is_hub() ? '' : $description;
});

// When the author card shows, it carries the name as the page H1 — drop the
// theme's "Author: Name" heading so there is one H1 and no repeated name. The
// theme's then-empty <h1> is hidden by the h1:empty rule in the styles below.
add_filter('get_the_archive_title', function ($title) {
    return is_author() && !is_admin() && newsai_archive_intro_html() !== '' ? '' : $title;
});

// A category archive's H1 used to be rendered in both languages at once
// (newsai-i18n.php's dual <span data-i18n> pair, CSS-toggled by data-aa-lang)
// — fine for chrome, but a crawler reading raw text sees them concatenated
// with no separator: a real duplicate-heading signal. Render ONE language
// server-side instead (Italian, matching the x-default hreflang every
// translated article already points at — newsai-article-i18n.php) and carry
// the English form in a data attribute, swapped in client-side before paint
// for an English-preferring visitor (see the script below). The category
// NAME itself doesn't change between languages (it's a desk/brand noun in
// newsai_i18n_nouns), only the surrounding "Archive"/"Archivio" word does.
function newsai_archive_cat_h1_html(WP_Term $term): string
{
    $name = html_entity_decode($term->name, ENT_QUOTES);
    $en   = $name . ' Archive';
    $it   = 'Archivio ' . $name;
    return '<span class="aa-cat-h1" data-aa-cat-h1-en="' . esc_attr($en) . '"'
         . ' data-aa-cat-h1-it="' . esc_attr($it) . '">'
         . esc_html($it) . '</span>';
}

// Affari-custom's category.php calls get_the_archive_title() for its H1, so
// this filter is enough there.
add_filter('get_the_archive_title', function ($title) {
    $term = is_category() && !is_admin() && !(function_exists('newsai_theme_owns_chrome') && newsai_theme_owns_chrome()) ? get_queried_object() : null;
    return $term instanceof WP_Term ? newsai_archive_cat_h1_html($term) : $title;
});

// The H1's language swap: a script right after the first </h1>.
add_action('template_redirect', function () {
    // Themes with their own chrome print a single-language desk H1 themselves.
    if (!is_category() || is_admin() || (function_exists('newsai_theme_owns_chrome') && newsai_theme_owns_chrome())) {
        return;
    }
    $term = get_queried_object();
    if (!($term instanceof WP_Term)) {
        return;
    }
    ob_start(function ($html) {
        if (!is_string($html) || str_contains($html, 'aa-cat-h1-swap')) {
            return $html;
        }
        $pos = stripos($html, '</h1>');
        if ($pos === false) {
            return $html;
        }
        $pos += strlen('</h1>');
        // newsai-i18n.php's switcher doesn't reload the page — it fires
        // `aa:langchange` on <document> (see its setLang()). Our H1 isn't the
        // dual-span-plus-CSS pattern that event exists to cover (one language
        // only ever lives in the DOM text), so it needs its own listener, not
        // just a run-once check — otherwise the heading stayed on whichever
        // language rendered first until a hard refresh.
        $script = '<script id="aa-cat-h1-swap">'
            . "(function(){function apply(lang){"
            . "document.querySelectorAll('.aa-cat-h1[data-aa-cat-h1-en]').forEach(function(el){"
            . "el.textContent=el.getAttribute(lang==='en'?'data-aa-cat-h1-en':'data-aa-cat-h1-it');});}"
            . "apply(document.documentElement.getAttribute('data-aa-lang')||'en');"
            . "document.addEventListener('aa:langchange',function(e){apply(e.detail.lang);});"
            . '})();</script>';
        return substr($html, 0, $pos) . $script . substr($html, $pos);
    });
}, 1);

// Classic themes: above the first post of the main loop.
add_action('loop_start', function ($query) {
    if (!newsai_archive_is_hub() || !($query instanceof WP_Query) || !$query->is_main_query()) {
        return;
    }
    if (!empty($GLOBALS['newsai_archive_intro_done'])) {
        return;
    }
    newsai_archive_intro();
});

// Archives whose loop never starts (no posts, so no loop_start): put the
// block right after the page heading. Inert once the page has printed it.
add_action('template_redirect', function () {
    if (!newsai_archive_is_hub() || newsai_archive_intro_html() === '') {
        return;
    }
    ob_start(function ($html) {
        if (!empty($GLOBALS['newsai_archive_intro_done']) || !is_string($html)) {
            return $html;
        }
        $pos = stripos($html, '</h1>');
        if ($pos === false) {
            return $html;
        }
        $pos += strlen('</h1>');
        return substr($html, 0, $pos) . newsai_archive_intro_html() . substr($html, $pos);
    });
}, 1);

add_action('wp_head', function () {
    if (!newsai_archive_is_hub()) {
        return;
    }
    ?>
    <style id="newsai-archive-intro">
    .newsai-archive-intro,.newsai-author-card{box-sizing:border-box;margin:28px 0 8px}
    /* Placed right after the page H1 (no-loop fallback): category-archive-header.php lays
       the H1, "Back to News" and the divider out as one flex row — go on a row of our own
       below the divider, aligned with the title. */
    div:has(> h1) > .newsai-archive-intro,div:has(> h1) > .newsai-author-card{order:4;flex:0 0 100%;margin-left:0}
    /* A category description is a short paragraph — cap its line length for
       readability. The author card fills the page width instead (photo left,
       bio flexing to fill); it was capped at the same 780px, which stranded it
       in a narrow column with the rest of the wide .uk-container left blank. */
    .newsai-archive-intro{max-width:780px;font-size:1.125rem;line-height:1.7}
    .newsai-archive-intro p{margin:0 0 .75em}
    .newsai-archive-intro p:last-child{margin-bottom:0}
    .newsai-author-card{display:flex;gap:24px;align-items:center;width:100%}
    .newsai-author-card__body{flex:1 1 auto;min-width:0}
    .newsai-author-card__photo{width:96px;height:96px;border-radius:50%;object-fit:cover;flex:none}
    body.author h1:empty{display:none}
    /* category-archive-header.php turns any box with a direct H1 child into a flex row;
       the card body holds the name H1, so opt it back out and keep name/bio stacked. */
    .newsai-author-card .newsai-author-card__body{display:block !important}
    .newsai-author-card .newsai-author-card__name{margin:0 !important}
    .newsai-author-card__name{font-family:inherit;font-weight:700;font-size:1.15rem;line-height:1.4;letter-spacing:normal;text-transform:none;margin:0}
    .newsai-author-card__job{margin:2px 0 10px;font-size:.8rem;letter-spacing:.08em;text-transform:uppercase;opacity:.7}
    .newsai-author-card__bio{line-height:1.7}
    .newsai-author-card__bio p{margin:0 0 .6em}
    .newsai-author-card__links{margin:4px 0 0;font-size:.8rem;letter-spacing:.06em;text-transform:uppercase}
    .newsai-author-card__links a{margin-right:16px}
    /* Phones and tablets (below UIkit's 960px "m" breakpoint): stacked and centred. */
    @media (max-width:959px){.newsai-author-card{flex-direction:column;align-items:center;gap:16px;margin-left:auto;margin-right:auto;text-align:center}}
    </style>
    <?php
}, 20);
