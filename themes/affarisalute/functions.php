<?php
/**
 * Affari e Salute — Healthspan: theme bootstrap and template helpers.
 *
 * Standalone theme built from the publisher's home draft (December 2026),
 * which adapts the layout of statnews.com: logo and menu on top, three columns
 * (latest left, lead with the big photo centre, most read + newsletters right),
 * then photo cards labelled with their rubrica. Brand: petrol #073F46, mint
 * #94F0CE (background only, never text on white), label green #0B6E66, text
 * #1D2A27. Type follows the reference site: Figtree (free stand-in for STAT's
 * Circular) for headlines/menu/labels, Heuristica (free Utopia) for standfirsts
 * and article text. Italian only.
 *
 * Same NewsAI contract as every other site in this repo:
 *   - categories are the rubriche, under two parents: Medicina and Affari
 *     (names and slugs: see scripts/provision-affarisalute.sh);
 *   - post_excerpt = standfirst; newsai_kicker = optional label override;
 *   - authors are NewsAI personas; not newsai_verified_person => AI byline.
 * Site-only data (formats, reviewer, verification date, study sheet, country
 * entries, newsletter, most-read counter) lives in mu-plugins/affarisalute-site.php.
 */

defined('ABSPATH') || exit;

const AST_MEDICINA = 'medicina';
const AST_AFFARI   = 'affari';
const AST_EDITORIALI = 'editoriali';
const AST_TAG_PAESE  = 'scheda-paese';
const AST_TAG_REGOLA = 'regola-in-3-minuti';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('automatic-feed-links');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('custom-logo', ['height' => 224, 'width' => 760, 'flex-height' => true, 'flex-width' => true]);
    // The theme draws its own header/footer: Affari skyline, stock tape and JS
    // badges stay off (mu-plugins/newsai-theme-chrome.php).
    add_theme_support('newsai-own-chrome');
    add_post_type_support('page', 'excerpt');
    add_image_size('ast-card', 800, 450, true);   // 16:9 cards and lead
    add_image_size('ast-thumb', 160, 160, true);  // most read
    register_nav_menus([
        'primary' => 'Menu principale (sei voci)',
        'topics'  => 'Barra in alto — temi',
        'footer'  => 'Piede pagina — testata',
        'legal'   => 'Piede pagina — note legali',
    ]);
});

/**
 * Italian dates even before the it_IT language pack is installed (provisioning
 * installs it; this keeps staging and local replicas from printing "December").
 */
add_action('init', function () {
    global $wp_locale;
    if (!$wp_locale instanceof WP_Locale || ($wp_locale->month['01'] ?? '') !== 'January') {
        return;
    }
    $m = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    foreach ($m as $i => $name) {
        $k = sprintf('%02d', $i + 1);
        $wp_locale->month[$k] = $name;
        $wp_locale->month_genitive[$k] = $name;
        $wp_locale->month_abbrev[$name] = mb_substr($name, 0, 3);
    }
    foreach (['domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato'] as $i => $name) {
        $wp_locale->weekday[$i] = $name;
        $wp_locale->weekday_abbrev[$name] = mb_substr($name, 0, 3);
    }
}, 1);

add_action('wp_enqueue_scripts', function () {
    $ver = wp_get_theme()->get('Version');
    $dir = get_template_directory_uri();
    wp_enqueue_style('ast-fonts', $dir . '/assets/fonts/fonts.css', [], $ver);
    wp_enqueue_style('ast', get_stylesheet_uri(), ['ast-fonts'], $ver);
    wp_enqueue_script('ast', $dir . '/assets/js/site.js', [], $ver, ['in_footer' => true, 'strategy' => 'defer']);
    wp_localize_script('ast', 'AST', [
        'letto' => is_singular('post') ? esc_url_raw(rest_url('as/v1/letto/' . get_queried_object_id())) : '',
    ]);
});

add_action('wp_head', function () {
    $dir = get_template_directory_uri();
    foreach (['figtree-latin-wght-normal.woff2', 'heuristica-latin-400-normal.woff2'] as $f) {
        printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($dir . '/assets/fonts/' . $f));
    }
    if (!has_site_icon()) {
        printf('<link rel="icon" href="%s" sizes="64x64">' . "\n", esc_url($dir . '/assets/img/favicon-64.png'));
        printf('<link rel="apple-touch-icon" href="%s">' . "\n", esc_url($dir . '/assets/img/apple-touch-icon.png'));
    }
    echo '<meta name="theme-color" content="#073F46">' . "\n";
}, 2);

/* =========================================================================
   Rubriche and formats
   ========================================================================= */

function ast_name($t): string
{
    return $t instanceof WP_Term ? html_entity_decode($t->name, ENT_QUOTES, 'UTF-8') : '';
}

/** Children of Medicina / Affari, in the editorial order of provisioning (term_order fallback: name). */
function ast_desks(string $parent): array
{
    $p = get_term_by('slug', $parent, 'category');
    if (!$p instanceof WP_Term) {
        return [];
    }
    $order = [
        AST_MEDICINA => ['studio-in-3-minuti', 'la-pubblicazione-del-mese', 'la-prova-del-tempo', 'quanto-vale-la-novita'],
        AST_AFFARI   => ['assicurazioni-vita-e-salute', 'pensioni-e-previdenza', 'pensione-all-estero', 'non-autosufficienza-e-famiglia', 'welfare-e-sanita-integrativa', 'investimenti-nella-longevita'],
    ][$parent] ?? [];
    $terms = get_terms(['taxonomy' => 'category', 'parent' => $p->term_id, 'hide_empty' => false]);
    if (!is_array($terms)) {
        return [];
    }
    usort($terms, function ($a, $b) use ($order) {
        $ia = array_search($a->slug, $order, true);
        $ib = array_search($b->slug, $order, true);
        return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib) ?: strcmp($a->name, $b->name);
    });
    return $terms;
}

/** The most specific category of a post (a rubrica rather than its parent). */
function ast_primary_category(WP_Post $post): ?WP_Term
{
    $cats = array_values(array_filter(get_the_category($post->ID), fn($t) => !in_array($t->slug, ['uncategorized', 'senza-categoria'], true)));
    if (!$cats) {
        return null;
    }
    foreach ($cats as $t) {
        if ($t->parent) {
            return $t;
        }
    }
    return $cats[0];
}

/** Medicina / Affari (root category) of a post, or null. */
function ast_area(WP_Post $post): ?WP_Term
{
    $t = ast_primary_category($post);
    while ($t instanceof WP_Term && $t->parent) {
        $p = get_term($t->parent, 'category');
        if (!$p instanceof WP_Term) {
            break;
        }
        $t = $p;
    }
    return $t;
}

function ast_format(WP_Post $post): string
{
    return function_exists('as_post_format') ? as_post_format($post) : 'notizia';
}

function ast_format_label(string $f): string
{
    $l = function_exists('as_format_labels') ? as_format_labels() : [];
    return $l[$f] ?? '';
}

/**
 * The label on photo cards: newsai_kicker if set, the format for cross-desk
 * formats (Regola in 3 minuti, Scheda paese), otherwise the rubrica.
 */
function ast_label(WP_Post $post): string
{
    $k = trim((string) get_post_meta($post->ID, 'newsai_kicker', true));
    if ($k !== '') {
        return $k;
    }
    $f = ast_format($post);
    if (in_array($f, ['regola', 'paese'], true)) {
        return ast_format_label($f);
    }
    $c = ast_primary_category($post);
    return $c ? ast_name($c) : '';
}

function ast_label_link(WP_Post $post): string
{
    $f = ast_format($post);
    if ($f === 'paese' && ($t = get_term_by('slug', AST_TAG_PAESE, 'post_tag'))) {
        return get_tag_link($t);
    }
    if ($f === 'regola' && ($t = get_term_by('slug', AST_TAG_REGOLA, 'post_tag'))) {
        return get_tag_link($t);
    }
    $c = ast_primary_category($post);
    return $c ? get_category_link($c) : '';
}

/** Grade A–D for "Quanto vale la novità?". */
function ast_grade(WP_Post $post): string
{
    $g = strtoupper(trim((string) get_post_meta($post->ID, 'as_giudizio', true)));
    return in_array($g, ['A', 'B', 'C', 'D'], true) ? $g : '';
}

function ast_grade_badge(string $g, string $cls = ''): string
{
    return $g === '' ? '' : '<b class="grade' . ($cls ? ' ' . esc_attr($cls) : '') . '" title="Giudizio ' . esc_attr($g) . '">' . esc_html($g) . '</b>';
}

/** Clinical areas of a post. @return WP_Term[] */
function ast_clinical(WP_Post $post): array
{
    $t = taxonomy_exists('as_area_clinica') ? get_the_terms($post->ID, 'as_area_clinica') : [];
    return is_array($t) ? $t : [];
}

/* =========================================================================
   Authors
   ========================================================================= */

function ast_is_ai_author(int $user_id): bool
{
    return $user_id > 0 && !get_user_meta($user_id, 'newsai_verified_person', true);
}

function ast_initials(string $name): string
{
    $out = '';
    foreach (preg_split('/\s+/u', trim(preg_replace('/^(dott\.?ssa|dott\.?|prof\.?ssa|prof\.?)\s+/iu', '', $name))) ?: [] as $p) {
        if ($p !== '') {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        if (mb_strlen($out) >= 2) {
            break;
        }
    }
    return $out ?: 'AS';
}

function ast_avatar(int $user_id, int $size = 40): string
{
    $photo = (string) get_user_meta($user_id, 'newsai_avatar', true);
    if ($photo !== '') {
        return '<span class="avatar" style="--s:' . $size . 'px"><img src="' . esc_url($photo) . '" alt="" width="' . $size . '" height="' . $size . '" loading="lazy"></span>';
    }
    return '<span class="avatar" style="--s:' . $size . 'px" aria-hidden="true">' . esc_html(ast_initials(get_the_author_meta('display_name', $user_id))) . '</span>';
}

function ast_job_title(int $user_id): string
{
    $j = trim((string) get_user_meta($user_id, 'newsai_job_title_it', true));
    return $j !== '' ? $j : trim((string) get_user_meta($user_id, 'newsai_job_title', true));
}

/* =========================================================================
   Post pieces
   ========================================================================= */

function ast_dek(WP_Post $post, int $max = 200): string
{
    if (has_excerpt($post)) {
        return wp_strip_all_tags(get_the_excerpt($post));
    }
    $text = html_entity_decode(wp_strip_all_tags(strip_shortcodes($post->post_content)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
}

/**
 * <time> with the absolute date as text; site.js turns data-rel times into
 * "2 ore fa" / "Ieri" in the browser, so cached pages never show a stale age.
 */
function ast_time(WP_Post $post, bool $rel = true, string $fmt = 'j F Y'): string
{
    return '<time datetime="' . esc_attr(get_post_time('c', true, $post)) . '"' . ($rel ? ' data-rel' : '') . '>'
        . esc_html(get_the_date($fmt, $post)) . '</time>';
}

function ast_date_label(string $ymd, string $fmt = 'j F Y'): string
{
    $ts = strtotime($ymd . (strlen($ymd) === 7 ? '-01' : '') . ' 12:00:00');
    return $ts ? wp_date($fmt, $ts) : $ymd;
}

/** "Di Nome" (link to the author page). */
function ast_by(WP_Post $post): string
{
    $uid = (int) $post->post_author;
    return '<span class="by">Di <a href="' . esc_url(get_author_posts_url($uid)) . '">' . esc_html(get_the_author_meta('display_name', $uid)) . '</a></span>';
}

/** Cover with the rubrica tab at the bottom-left (as in the draft), or a neutral frame with the monogram. */
function ast_cover(WP_Post $post, string $size = 'ast-card', bool $eager = false, string $label = ''): string
{
    $inner = '';
    if (has_post_thumbnail($post)) {
        $attrs = ['alt' => ''];
        if ($eager) {
            $attrs['loading'] = 'eager';
            $attrs['fetchpriority'] = 'high';
        }
        $inner = get_the_post_thumbnail($post, $size, $attrs);
    } else {
        $inner = '<span class="ph" aria-hidden="true"></span>';
    }
    $tab = $label !== '' ? '<span class="tab">' . esc_html($label) . '</span>' : '';
    return '<span class="cov">' . $inner . $tab . '</span>';
}

/** Sources: newsai_sources, one per line, "Label | https://url" or "Label" or a bare URL. */
function ast_sources(WP_Post $post, string $key = 'newsai_sources'): array
{
    $out = [];
    foreach (preg_split('/\R/', (string) get_post_meta($post->ID, $key, true)) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $label = $line;
        $url = '';
        if (str_contains($line, '|')) {
            [$label, $url] = array_map('trim', explode('|', $line, 2));
        } elseif (preg_match('#^https?://\S+$#', $line)) {
            $url = $line;
            $label = (string) wp_parse_url($line, PHP_URL_HOST);
        }
        $out[] = ['label' => $label, 'url' => esc_url_raw($url)];
    }
    return $out;
}

function ast_link_or_text(array $s): string
{
    return $s['url'] ? '<a href="' . esc_url($s['url']) . '" rel="nofollow noopener" target="_blank">' . esc_html($s['label']) . '</a>' : esc_html($s['label']);
}

function ast_meta(WP_Post $post, string $key): string
{
    return trim((string) get_post_meta($post->ID, $key, true));
}

/** Paragraphs from a plain-text field. */
function ast_paras(string $text): string
{
    return $text === '' ? '' : wpautop(esc_html($text));
}

function ast_reading_minutes(WP_Post $post): int
{
    $words = str_word_count(wp_strip_all_tags($post->post_content));
    foreach (['as_in_una_frase', 'as_q_studiato', 'as_q_emerso', 'as_q_a_chi', 'as_q_incerto', 'as_regola_cosa', 'as_regola_chi', 'as_regola_quando', 'as_regola_dubbi'] as $k) {
        $words += str_word_count(ast_meta($post, $k));
    }
    return max(1, (int) round($words / 220));
}

/* =========================================================================
   Cards
   ========================================================================= */

/** Photo card: 16:9 cover with rubrica tab, headline, "Di …", grade for novità. */
function ast_card(WP_Post $p, bool $dek = false): void
{
    $u = get_permalink($p);
    $g = ast_grade($p); ?>
    <article class="card">
        <a class="img" href="<?php echo esc_url($u); ?>" tabindex="-1" aria-hidden="true"><?php echo ast_cover($p, 'ast-card', false, ast_label($p)); ?></a>
        <h3 class="t"><a href="<?php echo esc_url($u); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h3>
        <?php if ($dek && ($d = ast_dek($p, 150))) : ?><p class="dek"><?php echo esc_html($d); ?></p><?php endif; ?>
        <p class="meta"><?php echo ast_by($p); ?><?php if ($g) : ?> · Giudizio <?php echo ast_grade_badge($g); ?><?php endif; ?></p>
    </article>
    <?php
}

/** Text item for "Ultime": age label + headline. */
function ast_mini(WP_Post $p): void
{ ?>
    <li class="mini"><a href="<?php echo esc_url(get_permalink($p)); ?>"><span class="when"><?php echo ast_time($p, true, 'j M'); ?></span><span class="t"><?php echo esc_html(get_the_title($p)); ?></span></a></li>
    <?php
}

/** Thumb item for "Più letti": square photo + rubrica + headline. */
function ast_thumb(WP_Post $p, int $rank = 0): void
{ ?>
    <li class="thumb"><a href="<?php echo esc_url(get_permalink($p)); ?>">
        <span class="sq"><?php echo has_post_thumbnail($p) ? get_the_post_thumbnail($p, 'ast-thumb', ['alt' => '']) : '<span class="ph" aria-hidden="true"></span>'; ?><?php if ($rank) : ?><b class="rank"><?php echo (int) $rank; ?></b><?php endif; ?></span>
        <span class="txt"><span class="lab"><?php echo esc_html(ast_label($p)); ?></span><span class="t"><?php echo esc_html(get_the_title($p)); ?></span></span>
    </a></li>
    <?php
}

/** "Più letti" carousel slide (as the reference): photo, rubrica, headline. */
function ast_slide(WP_Post $p): void
{ ?>
    <li class="slide"><a href="<?php echo esc_url(get_permalink($p)); ?>">
        <span class="sq"><?php echo has_post_thumbnail($p) ? get_the_post_thumbnail($p, 'ast-card', ['alt' => '', 'loading' => 'lazy']) : '<span class="ph" aria-hidden="true"></span>'; ?></span>
        <span class="lab"><?php echo esc_html(ast_label($p)); ?></span>
        <span class="t"><?php echo esc_html(get_the_title($p)); ?></span>
    </a></li>
    <?php
}

/** Horizontal carousel with a "next" arrow over the photo (native scroller; arrows in site.js). */
function ast_carousel(array $posts, string $label): void
{
    if (!$posts) {
        return;
    } ?>
    <div class="carousel" data-carousel>
        <ul class="track" tabindex="0" aria-label="<?php echo esc_attr($label); ?>"><?php foreach ($posts as $p) { ast_slide($p); } ?></ul>
        <button type="button" class="arr prev" data-dir="-1" aria-label="Precedente" hidden><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20 12H4m6-6-6 6 6 6"/></svg></button>
        <button type="button" class="arr next" data-dir="1" aria-label="Successivo"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg></button>
    </div>
    <?php
}

/** List row for archives and search: cover left, text right. */
function ast_row(WP_Post $p): void
{
    $u = get_permalink($p);
    $g = ast_grade($p); ?>
    <article class="row">
        <a class="img" href="<?php echo esc_url($u); ?>" tabindex="-1" aria-hidden="true"><?php echo ast_cover($p); ?></a>
        <div class="txt">
            <?php if ($l = ast_label($p)) : ?><span class="lab"><?php echo esc_html($l); ?></span><?php endif; ?>
            <h2 class="t"><a href="<?php echo esc_url($u); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h2>
            <?php if ($d = ast_dek($p, 220)) : ?><p class="dek"><?php echo esc_html($d); ?></p><?php endif; ?>
            <p class="meta"><?php echo ast_by($p); ?> · <?php echo ast_time($p, false); ?><?php if ($g) : ?> · Giudizio <?php echo ast_grade_badge($g); ?><?php endif; ?></p>
        </div>
    </article>
    <?php
}

function ast_sechead(string $title, string $link = '', string $tag = 'h2', string $id = ''): void
{
    $chev = '<svg class="chev" width="8" height="12" viewBox="0 0 8 12" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m1.5 1.5 4.5 4.5-4.5 4.5"/></svg>';
    $t = $link !== '' ? '<a href="' . esc_url($link) . '">' . esc_html($title) . ' ' . $chev . '</a>' : esc_html($title);
    printf('<div class="sechead"><%1$s%3$s>%2$s</%1$s><span class="rule" aria-hidden="true"></span></div>', $tag, $t, $id !== '' ? ' id="' . esc_attr($id) . '"' : '');
}

/* =========================================================================
   Queries
   ========================================================================= */

/**
 * Published posts for a slot. Filters become a tax_query and exclusions are
 * applied in PHP: the shared article-priority-origin.php rewrites tax-less
 * front-page queries with (offset, per_page) = (0,1)/(1,1)/(2,2|3) into hero
 * tiles and widens any non-empty post__not_in (see themes/telekabul tk_posts()).
 * $chrono = true keeps pure date order (suppress_filters skips its
 * time-decayed priority ORDER BY): used for "Ultime" and archives-like blocks.
 *
 * @return WP_Post[]
 */
function ast_posts(array $args, bool $chrono = true): array
{
    $exclude = array_map('intval', (array) ($args['exclude'] ?? []));
    unset($args['exclude']);
    $want = (int) ($args['posts_per_page'] ?? 10);
    if ($want > 0) {
        $args['posts_per_page'] = $want + count($exclude) + 1; // +1: never (x,1)/(x,2)/(x,3) signatures
    }
    $tax = (array) ($args['tax_query'] ?? []);
    if (!empty($args['cat'])) {
        $tax[] = ['taxonomy' => 'category', 'terms' => [(int) $args['cat']], 'include_children' => true];
        unset($args['cat']);
    }
    if (!empty($args['tag_id'])) {
        $tax[] = ['taxonomy' => 'post_tag', 'terms' => [(int) $args['tag_id']]];
        unset($args['tag_id']);
    }
    if ($tax) {
        $args['tax_query'] = $tax;
    }
    $args += ['post_type' => 'post', 'post_status' => 'publish', 'ignore_sticky_posts' => true, 'no_found_rows' => true];
    if ($chrono) {
        $args['suppress_filters'] = true;
        $args += ['orderby' => 'date', 'order' => 'DESC'];
    }
    $q = new WP_Query($args);
    $posts = array_values(array_filter($q->posts, fn($p) => !in_array((int) $p->ID, $exclude, true)));
    wp_reset_postdata();
    return $want > 0 ? array_slice($posts, 0, $want) : $posts;
}

/** Ids already printed on the page (homepage de-duplication). */
function ast_shown(array $add = []): array
{
    static $ids = [];
    foreach ($add as $p) {
        $ids[] = $p instanceof WP_Post ? $p->ID : (int) $p;
    }
    return array_values(array_unique($ids));
}

function ast_term_id(string $slug, string $tax = 'category'): int
{
    $t = get_term_by('slug', $slug, $tax);
    return $t instanceof WP_Term ? (int) $t->term_id : 0;
}

function ast_page(string $path): ?WP_Post
{
    $p = get_page_by_path($path);
    return ($p instanceof WP_Post && $p->post_status === 'publish') ? $p : null;
}

function ast_page_url(string $path, string $fallback = ''): string
{
    $p = ast_page($path);
    return $p ? get_permalink($p) : ($fallback !== '' ? $fallback : home_url('/' . trim($path, '/') . '/'));
}

/** Lead + four cards: priority hero tiles when the shared plugin provides them, otherwise the latest. */
function ast_front_lead(int $n = 5): array
{
    $ids = [];
    if (function_exists('aa_hero_tiles')) {
        global $wpdb;
        $prev = $wpdb->suppress_errors(true); // SQLite replicas lack TIMESTAMPDIFF: fall back quietly
        $ids = (array) aa_hero_tiles();
        $wpdb->suppress_errors($prev);
    }
    $ed = ast_term_id(AST_EDITORIALI);
    $posts = [];
    foreach ($ids as $id) {
        $p = get_post((int) $id);
        if ($p instanceof WP_Post && $p->post_status === 'publish' && !($ed && has_category($ed, $p))) {
            $posts[] = $p;
        }
    }
    if (count($posts) < $n) {
        $more = ast_posts([
            'posts_per_page' => $n - count($posts),
            'exclude'        => wp_list_pluck($posts, 'ID'),
            'tax_query'      => $ed ? [['taxonomy' => 'category', 'terms' => [$ed], 'operator' => 'NOT IN']] : [],
        ]);
        $posts = array_merge($posts, $more);
    }
    return array_slice($posts, 0, $n);
}

/** Most read of the week (mu-plugin counter), topped up with recent posts while the counter is young. */
function ast_most_read(int $n = 3, array $exclude = []): array
{
    $ids = function_exists('as_piu_letti') ? as_piu_letti($n + count($exclude)) : [];
    $posts = [];
    foreach ($ids as $id) {
        if (!in_array((int) $id, $exclude, true) && ($p = get_post($id))) {
            $posts[] = $p;
        }
    }
    if (count($posts) < $n) {
        $posts = array_merge($posts, ast_posts(['posts_per_page' => $n - count($posts), 'exclude' => array_merge($exclude, wp_list_pluck($posts, 'ID')), 'offset' => 0]));
    }
    return array_slice($posts, 0, $n);
}

/* =========================================================================
   Chrome
   ========================================================================= */

function ast_logo(string $variant = 'header'): void
{
    $logo_id = (int) get_theme_mod('custom_logo');
    if ($variant === 'header' && $logo_id && has_custom_logo()) {
        echo wp_get_attachment_image($logo_id, 'full', false, ['class' => 'logo', 'alt' => get_bloginfo('name') . ' — Healthspan']);
        return;
    }
    [$file, $w, $h] = $variant === 'footer' ? ['logo-footer.png', 640, 97] : ['logo-header.png', 760, 224];
    printf('<img class="logo" src="%s" width="%d" height="%d" alt="%s">',
        esc_url(get_template_directory_uri() . '/assets/img/' . $file), $w, $h, esc_attr(get_bloginfo('name') . ' — Healthspan'));
}

/**
 * The six-item menu from the editorial project (p. 7): Medicina, Affari,
 * Rubriche, Healthspan Lab, Newsletter, Chi siamo. Used when no "primary"
 * menu is assigned; provisioning creates the same structure as a WP menu.
 */
function ast_menu_tree(): array
{
    $cat = fn($slug, $label = '') => ($t = get_term_by('slug', $slug, 'category')) ? ['label' => $label ?: ast_name($t), 'url' => get_category_link($t), 'term' => $t->term_id] : null;
    $tag = fn($slug, $label) => ($t = get_term_by('slug', $slug, 'post_tag')) ? ['label' => $label, 'url' => get_tag_link($t)] : null;
    $page = fn($path, $label) => ['label' => $label, 'url' => ast_page_url($path)];
    $med = $cat(AST_MEDICINA, 'Medicina');
    $aff = $cat(AST_AFFARI, 'Affari');
    $tree = [];
    if ($med) {
        $med['children'] = array_map(fn($t) => ['label' => ast_name($t), 'url' => get_category_link($t), 'term' => $t->term_id], ast_desks(AST_MEDICINA));
        $areas = taxonomy_exists('as_area_clinica') ? get_terms(['taxonomy' => 'as_area_clinica', 'hide_empty' => false, 'parent' => 0]) : [];
        foreach (is_array($areas) ? $areas : [] as $a) {
            $med['children'][] = ['label' => ast_name($a), 'url' => get_term_link($a), 'class' => 'menu-area'];
        }
        $tree[] = $med;
    }
    if ($aff) {
        $aff['children'] = array_map(fn($t) => ['label' => ast_name($t), 'url' => get_category_link($t), 'term' => $t->term_id], ast_desks(AST_AFFARI));
        $tree[] = $aff;
    }
    $rub = $page('rubriche', 'Rubriche');
    $rub['children'] = array_values(array_filter([
        $cat(AST_EDITORIALI, 'Editoriali'),
        $tag(AST_TAG_REGOLA, 'Regola in 3 minuti'),
        $tag(AST_TAG_PAESE, 'Schede paese'),
    ]));
    $tree[] = $rub;
    $lab = $page('healthspan-lab', 'Healthspan Lab');
    $lab['class'] = 'menu-lab';
    $lab['children'] = [
        $page('healthspan-lab/profilo-healthspan', 'Profilo Healthspan'),
        $page('healthspan-lab/eta-fenotipica', 'Età fenotipica (demo)'),
        $page('healthspan-lab/confronta-i-paesi', 'Confronta i paesi'),
    ];
    $tree[] = $lab;
    if (ast_newsletter_on()) {
        $nl = $page('newsletter', 'Newsletter');
        $nl['children'] = [['label' => 'Archivio dei numeri', 'url' => post_type_exists('as_lettera') ? (string) get_post_type_archive_link('as_lettera') : home_url('/newsletter/archivio/')]];
        $tree[] = $nl;
    }
    $chi = $page('chi-siamo', 'Chi siamo');
    $chi['children'] = array_values(array_filter([
        ast_page('comitato-scientifico') ? $page('comitato-scientifico', 'Comitato scientifico') : null,
        ast_page('metodo-e-fonti') ? $page('metodo-e-fonti', 'Metodo e fonti') : null,
        ast_page('correzioni') ? $page('correzioni', 'Correzioni') : null,
    ]));
    $tree[] = $chi;
    return $tree;
}

function ast_nav_fallback(): void
{
    $cur = trailingslashit(home_url(add_query_arg([])));
    $here = is_category() ? (int) get_queried_object_id() : 0;
    echo '<ul class="menu">';
    foreach (ast_menu_tree() as $i) {
        $kids = $i['children'] ?? [];
        $cls = array_filter([
            $kids ? 'menu-item-has-children' : '',
            $i['class'] ?? '',
            (trailingslashit($i['url']) === $cur || ($here && isset($i['term']) && ($here === $i['term'] || term_is_ancestor_of($i['term'], $here, 'category')))) ? 'current-menu-item' : '',
        ]);
        printf('<li class="%s"><a href="%s">%s</a>', esc_attr(implode(' ', $cls)), esc_url($i['url']), esc_html($i['label']));
        if ($kids) {
            echo '<ul class="sub-menu">';
            foreach ($kids as $k) {
                printf('<li%s><a href="%s">%s</a></li>', !empty($k['class']) ? ' class="' . esc_attr($k['class']) . '"' : '', esc_url($k['url']), esc_html($k['label']));
            }
            echo '</ul>';
        }
        echo '</li>';
    }
    echo '</ul>';
}

function ast_topics_fallback(): void
{
    $items = [];
    foreach ([['longevita', 'post_tag', 'Longevità'], ['prevenzione', 'post_tag', 'Prevenzione'], ['pensioni-e-previdenza', 'category', 'Previdenza']] as [$slug, $tax, $label]) {
        if ($t = get_term_by('slug', $slug, $tax)) {
            $items[] = sprintf('<li><a href="%s">%s</a></li>', esc_url(get_term_link($t)), esc_html($label));
        }
    }
    echo '<ul class="menu">' . implode('', $items) . '</ul>';
}

function ast_pagination(): void
{
    $links = paginate_links(['type' => 'array', 'prev_text' => '‹ Precedenti', 'next_text' => 'Successivi ›', 'mid_size' => 2]);
    if ($links) {
        echo '<nav class="pagination" aria-label="Pagine">' . implode('', $links) . '</nav>';
    }
}

/** Masthead lines for the footer (option as_gerenza overrides, one line per row). */
function ast_gerenza_lines(): array
{
    $custom = trim((string) get_option('as_gerenza'));
    if ($custom !== '') {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $custom))));
    }
    $reg = trim((string) get_option('as_registrazione'));
    return array_values(array_filter([
        'Direttrice scientifica ed editoriale: Dott.ssa Angela Maurizi',
        'Direttore responsabile: Marco Bernardini',
        'Editore: ' . (trim((string) get_option('as_publisher_legal_name')) ?: 'Global Affairs Network LLC'),
        $reg !== '' ? $reg : '',
    ]));
}

/** Reader-facing newsletter on? The switch lives in the site mu-plugin (option as_newsletter_enabled). */
function ast_newsletter_on(): bool
{
    return function_exists('as_newsletter_on') ? as_newsletter_on() : wp_validate_boolean(get_option('as_newsletter_enabled', false));
}

// Newsletter off: drop its menu items (page, issues archive) and their children from every menu.
add_filter('wp_nav_menu_objects', function (array $items): array {
    if (ast_newsletter_on()) {
        return $items;
    }
    $page = ast_page('newsletter');
    $path = fn($u) => untrailingslashit((string) wp_parse_url((string) $u, PHP_URL_PATH));
    $paths = array_unique([$path(ast_page_url('newsletter')), $path(home_url('/newsletter/archivio/')),
        post_type_exists('as_lettera') ? $path(get_post_type_archive_link('as_lettera')) : '/newsletter/archivio']);
    $drop = [];
    foreach ($items as $i) {
        if (in_array($path($i->url), $paths, true) || ($page && $i->object === 'page' && (int) $i->object_id === $page->ID)
            || in_array((int) $i->menu_item_parent, $drop, true)) {
            $drop[] = (int) $i->ID;
        }
    }
    return array_values(array_filter($items, fn($i) => !in_array((int) $i->ID, $drop, true)));
});

/** Newsletter sign-up form. Posts to the provider when as_newsletter_action is set, else to the local list. */
function ast_newsletter_form(string $source = 'sito', bool $compact = false): void
{
    $provider = trim((string) get_option('as_newsletter_action'));
    $field    = trim((string) get_option('as_newsletter_email_field', 'EMAIL')) ?: 'EMAIL';
    $privacy  = ast_page('privacy-policy');
    $consent  = 'Ho letto l’informativa privacy e accetto di ricevere La lettera della direttrice.';
    $id = 'nl-' . sanitize_key($source); ?>
    <form class="nlform<?php echo $compact ? ' compact' : ''; ?>" method="post" action="<?php echo esc_url($provider !== '' ? $provider : admin_url('admin-post.php')); ?>" data-nl>
        <?php if ($provider === '') : ?>
            <input type="hidden" name="action" value="as_iscrizione">
            <input type="hidden" name="fonte" value="<?php echo esc_attr($source); ?>">
            <input type="hidden" name="consenso_testo" value="<?php echo esc_attr($consent); ?>">
            <p class="hp" aria-hidden="true"><label>Sito <input type="text" name="sito" tabindex="-1" autocomplete="off"></label></p>
        <?php endif; ?>
        <label class="screen-reader-text" for="<?php echo esc_attr($id); ?>">La tua email</label>
        <div class="nlrow">
            <input id="<?php echo esc_attr($id); ?>" type="email" name="<?php echo esc_attr($provider !== '' ? $field : 'email'); ?>" placeholder="La tua email" required autocomplete="email">
            <button type="submit">Iscriviti</button>
        </div>
        <label class="consent"><input type="checkbox" name="consenso" value="1" required> <span><?php
            echo $privacy
                ? 'Ho letto l’<a href="' . esc_url(get_permalink($privacy)) . '">informativa privacy</a> e accetto di ricevere La lettera della direttrice.'
                : esc_html($consent); ?></span></label>
        <p class="nlmsg" role="status" aria-live="polite" hidden></p>
    </form>
    <?php
}

/** The three Healthspan Lab tools (placeholders until the first version ships). */
function ast_lab_tools(): array
{
    return [
        ['healthspan-lab/profilo-healthspan', 'Profilo Healthspan', 'Un questionario su movimento, sonno, abitudini e autonomia percepita, con una restituzione per aree e gli articoli da leggere.'],
        ['healthspan-lab/eta-fenotipica', 'Età fenotipica — demo', 'Il modello spiegato con casi di esempio: che cosa misura, che cosa significa e quali sono i suoi limiti.'],
        ['healthspan-lab/confronta-i-paesi', 'Confronta i paesi', 'Le destinazioni messe a confronto sulle sei voci delle Schede paese, con fonti e date di aggiornamento.'],
    ];
}

/* =========================================================================
   Archives
   ========================================================================= */

add_action('pre_get_posts', function (WP_Query $q) {
    if (is_admin() || !$q->is_main_query()) {
        return;
    }
    if ($q->is_category() || $q->is_tag() || $q->is_author() || $q->is_tax()) {
        $q->set('posts_per_page', 12);
    }
    if ($q->is_post_type_archive('as_lettera')) {
        $q->set('posts_per_page', 20);
    }
    if ($q->is_search()) {
        $q->set('post_type', ast_newsletter_on() ? ['post', 'as_lettera'] : ['post']);
    }
});

add_filter('excerpt_more', fn() => '…');
add_filter('get_the_archive_title_prefix', '__return_empty_string');

/** Cover photo credit: MediaForce sends it as HTML with links (Unsplash, Pixabay…); keep only safe links. */
function ast_cover_caption(int $attachment_id): string
{
    // Escape a bare "<" first, or kses eats "<12 months" and everything after it.
    $caption = (string) preg_replace('/<(?![a-zA-Z\/!?])/', '&lt;', trim((string) wp_get_attachment_caption($attachment_id)));
    $caption = (string) preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $caption);
    $html    = wp_kses($caption, ['a' => ['href' => true, 'target' => true, 'rel' => true]], ['http', 'https']);
    $visible = trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($visible === '' || in_array($visible, ['—', '–', '-'], true)) {
        return '';
    }
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('a')) {
        // kses turns "javascript:x" into a relative "x" rather than dropping it.
        if (!preg_match('#^https?://#i', (string) $tags->get_attribute('href'))) {
            $tags->remove_attribute('href');
        }
        $rel = preg_split('/\s+/', strtolower((string) $tags->get_attribute('rel')), -1, PREG_SPLIT_NO_EMPTY);
        $tags->set_attribute('rel', implode(' ', array_unique([...$rel, 'noopener'])));
    }
    return $tags->get_updated_html();
}
