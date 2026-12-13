<?php
/**
 * Plugin Name: Article Priority & Origin
 * Description: Uses the NewsAI post meta:
 *   • `priority_score` — homepage article queries are ordered by a time-decayed
 *     score (priority minus an age penalty), so a fresh strong story rotates up
 *     over an older one. The stored score is unchanged; decay is applied at query
 *     time. Age uses COALESCE(priority_refreshed_at, post_date_gmt) so a boost
 *     can refresh ranking without rewriting the public publish date. A score of
 *     exactly 100 means "breaking" (backend caps everything else at 99) and,
 *     while fresh by publish date, gets an "Ultim'ora" badge on the homepage.
 *   • `origin` — on a single article, shows a small badge: "AI" when the article
 *     came from the draft queue (origin=queue), "Manual" when hand-published
 *     (origin=manual).
 */

// Priority points shed per hour of age. 0.8 → ~19 pts over 24h, so a fresh strong
// story overtakes a day-old lead. Higher = faster rotation.
const AA_PRIORITY_DECAY_PER_HOUR = '0.8';

// ── Sort homepage post queries by a time-decayed priority_score ──────────────
add_filter('posts_clauses', function ($clauses, $query) {
    if (is_admin() || $query->is_main_query() || !is_front_page()) {
        return $clauses;
    }
    $post_type = $query->get('post_type') ?: 'post';
    if (is_array($post_type)) {
        if (!in_array('post', $post_type, true)) {
            return $clauses;
        }
    } elseif ($post_type !== 'post') {
        return $clauses;
    }
    // Queries redirected to explicit hero tiles (post__in, see pre_get_posts
    // below) carry their own orderby (post__in = importance order) — replacing
    // it with the decayed expression here would stomp the placement guarantee.
    if (!empty($query->get('post__in'))) {
        return $clauses;
    }

    global $wpdb;
    if (strpos($clauses['join'], 'aa_prio') === false) {
        $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} aa_prio "
            . "ON (aa_prio.post_id = {$wpdb->posts}.ID AND aa_prio.meta_key = 'priority_score') ";
    }
    if (strpos($clauses['join'], 'aa_ref') === false) {
        $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} aa_ref "
            . "ON (aa_ref.post_id = {$wpdb->posts}.ID AND aa_ref.meta_key = 'priority_refreshed_at') ";
    }
    $decay = AA_PRIORITY_DECAY_PER_HOUR;
    $age_from = "COALESCE(CAST(aa_ref.meta_value AS DATETIME), {$wpdb->posts}.post_date_gmt)";
    $clauses['orderby'] =
        "(CAST(COALESCE(aa_prio.meta_value, '0') AS SIGNED) "
        . "- {$decay} * TIMESTAMPDIFF(HOUR, {$age_from}, UTC_TIMESTAMP())) DESC, "
        . "{$wpdb->posts}.post_date DESC";
    return $clauses;
}, 10, 2);

// ── Keep "More Coverage" lists free of stories already shown in the hero ─────
// The homepage hero's four tiles are the sitewide top-4 posts by the SAME
// decayed score the posts_clauses filter above orders by. The right column
// also shows an Editorial Box (separate category query — see editorial-box.php)
// above tiles #3–#4. The hero's More Coverage lists are the ONLY front-page
// post queries that arrive with a non-empty post__not_in — the theme excludes
// the parent post that way, while the hero/category queries never set it.
// So a non-empty post__not_in identifies a More Coverage query; merging the
// hero ids in hides hero stories from every list.
// Ordering still comes from the posts_clauses filter, which is untouched by this.

/**
 * Homepage priority tiles in IMPORTANCE order.
 * Count is 4 when the Editorial Box slot is enabled (right stack = #3–#4;
 * box sits above them), else 5 (classic right stack #3–#5).
 *
 *  1. Rank the top 30 published posts by the same decayed score as above.
 *  2. Greedy walk: take a post iff its primary category (first
 *     get_the_category() term that isn't Uncategorized — the
 *     breaking-news-skyline.php kicker convention) is not yet represented;
 *     stop at N (4 or 5).
 *  3. Fallback: fewer than N distinct categories → fill the remaining slots
 *     with the highest-ranked posts skipped by the walk (same-category
 *     duplicates now allowed).
 *  4. The final list is re-sorted by ORIGINAL rank: diversity decides WHICH
 *     posts enter, importance decides WHERE they sit — tiles[0] is always the
 *     sitewide #1, centre = #1, left = tiles[1], right stack = the rest.
 */
function aa_hero_tiles(): array
{
    static $tiles = null;
    if ($tiles !== null) {
        return $tiles;
    }

    global $wpdb;
    $decay  = AA_PRIORITY_DECAY_PER_HOUR;
    $limit  = (function_exists('aa_editorial_box_enabled') && aa_editorial_box_enabled()) ? 4 : 5;

    // Video and Editorial Box never enter the priority hero (own surfaces).
    // Resolved dynamically: absent terms leave the exclusion inert.
    $exclude_ttids = [];
    foreach (['aa_video_term_id', 'aa_editorial_box_term_id'] as $resolver) {
        if (!function_exists($resolver)) {
            continue;
        }
        $tid = (int) $resolver();
        if (!$tid) {
            continue;
        }
        $term = get_term($tid, 'category');
        if ($term instanceof WP_Term) {
            $exclude_ttids[] = (int) $term->term_taxonomy_id;
        }
    }
    $exclude_sql = '';
    if ($exclude_ttids) {
        $in = implode(',', $exclude_ttids);
        $exclude_sql = " AND p.ID NOT IN (SELECT tr.object_id FROM {$wpdb->term_relationships} tr"
            . " WHERE tr.term_taxonomy_id IN ({$in}))";
    }

    $ranked = array_map('intval', $wpdb->get_col(
        "SELECT p.ID FROM {$wpdb->posts} p"
        . " LEFT JOIN {$wpdb->postmeta} aa_prio"
        . " ON (aa_prio.post_id = p.ID AND aa_prio.meta_key = 'priority_score')"
        . " LEFT JOIN {$wpdb->postmeta} aa_ref"
        . " ON (aa_ref.post_id = p.ID AND aa_ref.meta_key = 'priority_refreshed_at')"
        . " WHERE p.post_type = 'post' AND p.post_status = 'publish'{$exclude_sql}"
        . " ORDER BY (CAST(COALESCE(aa_prio.meta_value, '0') AS SIGNED)"
        . " - {$decay} * TIMESTAMPDIFF(HOUR,"
        . " COALESCE(CAST(aa_ref.meta_value AS DATETIME), p.post_date_gmt), UTC_TIMESTAMP())) DESC,"
        . " p.post_date DESC LIMIT 30"
    ));

    $picked  = [];  // id => original rank
    $seen    = [];  // primary term_id => true
    $skipped = [];  // id => original rank (rank-ordered, PHP arrays keep order)
    foreach ($ranked as $rank => $id) {
        if (count($picked) >= $limit) {
            break;
        }
        $primary = 0;   // uncategorized-only posts share one pseudo-bucket
        foreach (get_the_category($id) as $term) {
            if ($term->slug !== 'uncategorized') {
                $primary = (int) $term->term_id;
                break;
            }
        }
        if (isset($seen[$primary])) {
            $skipped[$id] = $rank;
        } else {
            $seen[$primary] = true;
            $picked[$id]    = $rank;
        }
    }
    foreach ($skipped as $id => $rank) {        // fallback fill, by rank
        if (count($picked) >= $limit) {
            break;
        }
        $picked[$id] = $rank;
    }
    asort($picked);                             // back to pure importance order
    return $tiles = array_keys($picked);
}

/** Hero tile ids (kept as the More Coverage exclusion entry point). */
function aa_top5_hero_ids(): array
{
    return aa_hero_tiles();
}

add_action('pre_get_posts', function ($query) {
    if (is_admin() || $query->is_main_query() || !is_front_page()) {
        return;
    }
    $post_type = $query->get('post_type') ?: 'post';
    if ($post_type !== 'post' && !(is_array($post_type) && in_array('post', $post_type, true))) {
        return;
    }
    // The decayed ordering changes with TIME, not just with post updates — but a
    // persistent object cache (Object Cache Pro runs on live) only invalidates
    // query-result caches when content changes. A cached result would freeze the
    // hero/section ordering at whatever it was when first computed. Never cache
    // the results of these time-sensitive queries.
    $query->set('cache_results', false);
    $not_in = $query->get('post__not_in');
    if (!empty($not_in)) {
        $query->set('post__not_in', array_values(array_unique(array_merge(
            array_map('intval', (array) $not_in),
            aa_top5_hero_ids()
        ))));
        return;
    }

    // ── Hero tile redirection (category-diverse selection) ───────────────────
    // The hero's three fragment queries are the ONLY front-page post queries
    // with these signatures: no tax_query (category sections/Opinion always
    // filter by term), no post__not_in (returned above), no meta_query (badge
    // query), and (offset, posts_per_page) of (0,1) / (1,1) / (2,2|2,3).
    // When Editorial Box is on, right stack is 2 tiles; when off, 3 (tile #5).
    // Both (2,2) and (2,3) map to the active right-stack width.
    // Alert-anchor (0,1) is harmless.
    if (!empty($query->get('tax_query')) || !empty($query->get('meta_query'))) {
        return;
    }
    $right_n = (function_exists('aa_editorial_box_enabled') && aa_editorial_box_enabled()) ? 2 : 3;
    $slots   = [
        '0:1' => [0, 1],
        '1:1' => [1, 1],
        '2:2' => [2, $right_n],
        '2:3' => [2, $right_n],
    ];
    $key   = (int) $query->get('offset') . ':' . (int) $query->get('posts_per_page');
    if (!isset($slots[$key])) {
        return;
    }
    [$start, $count] = $slots[$key];
    $ids = array_slice(aa_hero_tiles(), $start, $count);
    if (!$ids) {        // fewer posts sitewide than the slot needs: leave the
        return;         // natural query, which is just as empty at this offset
    }
    $query->set('post__in', $ids);
    $query->set('posts_per_page', count($ids));
    $query->set('offset', 0);
    $query->set('orderby', 'post__in');
});

// ── "Ultim'ora" badge on homepage cards for breaking articles ────────────────
// Breaking is inferred with no new meta: priority_score==100 (backend pins breaking
// to 100, caps everything else at 99), origin!=manual, published in the last 24h.
// Cards are matched by permalink client-side, so an unmatched URL is a silent no-op.
add_action('wp_footer', function () {
    // Themes with their own chrome print the Breaking chip server-side.
    if (!is_front_page() || (function_exists('newsai_theme_owns_chrome') && newsai_theme_owns_chrome())) {
        return;
    }
    $q = new WP_Query([
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 10,
        'no_found_rows'  => true,
        'date_query'     => [['after' => '24 hours ago']],
        'meta_query'     => [['key' => 'priority_score', 'value' => 100, 'type' => 'UNSIGNED', 'compare' => '=']],
    ]);
    $urls = [];
    foreach ($q->posts as $p) {
        if (get_post_meta($p->ID, 'origin', true) === 'manual') {
            continue;
        }
        $urls[] = get_permalink($p);
    }
    wp_reset_postdata();
    if (!$urls) {
        return;
    }
    $json = wp_json_encode(array_values($urls));
    // Built in JS, so it never reaches newsai-i18n.php's output buffer and has to
    // carry both languages itself. "Breaking" is the canonical English key; the
    // Italian ("Ultim'ora") is what this badge showed before the switcher existed.
    $badge_json = wp_json_encode(
        function_exists('newsai_i18n_span') ? newsai_i18n_span('Breaking') : 'Ultim’ora'
    );
    echo "\n<style id=\"aa-breaking-css\">"
        . ".aa-card-rel{position:relative;display:block}"
        . ".aa-breaking-badge{background:#c1121f;color:#fff;font:700 11px/1 sans-serif;"
        . "letter-spacing:.12em;text-transform:uppercase;padding:6px 10px;border-radius:3px;"
        . "pointer-events:none}"
        . ".aa-breaking-badge--corner{position:absolute;top:10px;left:10px;z-index:5}"
        . ".aa-breaking-badge--inline{display:inline-block;margin:0 8px 0 0;vertical-align:middle}"
        . "</style>\n";
    echo "<script id=\"aa-breaking-js\">(function(){"
        . "var urls={$json}||[];"
        // Every card layout in category_section()/category_section_alt() (More
        // Coverage lists, stacked cards, alt-layout right-hand list, the
        // hero's separate image/title fragments) now repeats the same post's
        // link several times across the page — badge EVERY matching anchor
        // (querySelectorAll, not the first only), de-duped per outer card. A
        // card with an image gets the corner badge anchored to the IMAGE'S
        // OWN wrapper (not the whole card, which may have a kicker/title
        // above the image and would otherwise push the badge above it
        // instead of overlaying it); a text-only row with no image gets an
        // inline badge right before the title text.
        . "urls.forEach(function(u){"
        . "document.querySelectorAll('main a[href=\"'+u+'\"]').forEach(function(a){"
        . "var card=a.closest('.uk-panel,.el-item,.uk-card,li')||a.parentElement;if(!card)return;"
        . "if(card.querySelector('.aa-breaking-badge'))return;"
        . "var img=card.querySelector('img');"
        . "var b=document.createElement('span');b.innerHTML={$badge_json};"
        . "if(img){"
        . "var wrap=img.closest('a,picture,.uk-inline-clip')||img.parentElement;"
        . "wrap.classList.add('aa-card-rel');"
        . "b.className='aa-breaking-badge aa-breaking-badge--corner';"
        . "wrap.insertBefore(b,wrap.firstChild);"
        . "}else{"
        . "b.className='aa-breaking-badge aa-breaking-badge--inline';"
        . "a.insertBefore(b,a.firstChild);"
        . "}"
        . "});"
        . "});"
        . "})();</script>\n";
}, 6);

// ── Origin badge on single articles (eyebrow above the title) ────────────────
// The single template has no hook for it, so the badge is placed by a tiny
// inline script: into the breadcrumb row, else above the H1.
add_action('wp_footer', function () {
    // Themes with their own chrome disclose the byline type themselves.
    if (!is_singular('post') || (function_exists('newsai_theme_owns_chrome') && newsai_theme_owns_chrome())) {
        return;
    }
    $origin = get_post_meta(get_the_ID(), 'origin', true);
    $label  = $origin === 'manual' ? 'EDITOR' : ($origin === 'queue' ? 'AI' : '');
    if ($label === '') {
        return;
    }
    // Inserted by JS below, so newsai-i18n.php's output buffer never sees it —
    // emit the dual-language pair directly. ("AI" is identical in both.)
    $inner = function_exists('newsai_i18n_span') ? newsai_i18n_span($label) : esc_html($label);
    $html  = '<span class="aa-origin-wrap"><span class="aa-origin aa-origin--'
        . esc_attr($origin) . '">' . $inner . '</span></span>';
    $json = wp_json_encode($html);
    // Prefer the right end of the breadcrumb row; fall back to above the title.
    echo "\n<script id=\"aa-origin-js\">(function(){"
        . "if(document.querySelector('.aa-origin-wrap'))return;"
        . "var bc=document.querySelector('nav[aria-label=\"Breadcrumb\"]');"
        . "if(bc){bc.classList.add('aa-has-origin');bc.insertAdjacentHTML('beforeend',{$json});return;}"
        . "var h1=document.querySelector('main h1');"
        . "if(h1)h1.insertAdjacentHTML('beforebegin',{$json});"
        . "})();</script>\n";
});

add_action('wp_head', function () {
    if (!is_singular('post') || (function_exists('newsai_theme_owns_chrome') && newsai_theme_owns_chrome())) {
        return;
    }
    echo "\n<style id=\"aa-origin-css\">"
        . "nav[aria-label=\"Breadcrumb\"].aa-has-origin{display:flex;align-items:center;"
        . "justify-content:space-between;gap:12px;flex-wrap:wrap}"
        . ".aa-origin-wrap{display:inline-flex;text-align:center;margin:0}"
        . ".aa-origin{display:inline-block;padding:4px 12px;border-radius:999px;"
        . "font-size:12px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;line-height:1}"
        . ".aa-origin--queue{background:#0b1f3a;color:#fff}"
        . ".aa-origin--manual{background:#eceff3;color:#0b1f3a}"
        . "</style>\n";
});
