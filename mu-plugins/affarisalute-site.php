<?php
/**
 * Plugin Name: Affari e Salute site rules
 * Description: Behaviour only Affari e Salute — Healthspan (affariesalute.com) needs. Inert on every other site.
 *
 *   1. CONTENT TYPES. Seven formats from the editorial project v5.1:
 *        studio        Studio in 3 minuti          (category studio-in-3-minuti)
 *        pubblicazione La pubblicazione del mese   (category la-pubblicazione-del-mese)
 *        prova         La prova del tempo          (category la-prova-del-tempo)
 *        novita        Quanto vale la novità?      (category quanto-vale-la-novita), grade A–D
 *        affari        Articolo Affari             (any category under Affari)
 *        regola        Regola in 3 minuti          (tag regola-in-3-minuti, inside an Affari desk)
 *        paese         Scheda paese                (tag scheda-paese, six fixed entries)
 *      plus editoriale (category editoriali: real signatures only) and notizia (fallback).
 *      The format is derived from category/tag, so MediaForce only has to pick the
 *      right desk; meta as_formato overrides it (the wp-admin box sets it).
 *      Every field below is post meta with show_in_rest, optional: empty = block hidden.
 *
 *   2. ARTICLE INFO required on every article: author (WP author, own page),
 *      reviewer (as_revisore user id, or as_revisore_nome), publication date,
 *      last verification date (as_ultima_verifica), sources with links
 *      (newsai_sources, one per line "Label | https://url"), update note
 *      (as_nota_aggiornamento).
 *
 *   3. TAXONOMIES: as_area_clinica (4 fixed areas, hierarchical, REST base
 *      "aree-cliniche") and as_paese (countries for Schede paese, REST base "paesi").
 *
 *   4. NEWSLETTER "La lettera della direttrice": issues are the public post type
 *      as_lettera (archive /newsletter/archivio/); sign-ups from the site go to the
 *      private post type as_iscritto (wp-admin list + CSV export) through
 *      admin-post.php?action=as_iscrizione — no nonce on purpose (pages are cached
 *      for 30 days), honeypot + per-IP rate limit instead. If the option
 *      as_newsletter_action is set (an email provider's form URL), the theme posts
 *      the form there instead and nothing is stored locally.
 *      The whole reader-facing newsletter is hidden unless as_newsletter_enabled=1
 *      (pages redirect home, sign-ups refused); wp-admin is unaffected.
 *
 *   5. "PIÙ LETTI": a beacon from the theme (POST /wp-json/as/v1/letto/<id>) adds
 *      1 to a per-day counter (option as_letti_YYYYMMDD, not autoloaded, 8 days
 *      kept). No cookie, no IP, no personal data. as_piu_letti() returns the top
 *      posts of the last 7 days.
 *
 *   6. Italian only (EN/IT chrome switcher off); format tags indexable; JSON-LD
 *      publisher = Global Affairs Network LLC (options as_publisher_legal_name /
 *      as_publisher_address), reviewer + last review date added to the article
 *      JSON-LD through the newsai_seo_article_json_ld filter.
 */

defined('ABSPATH') || exit;

function newsai_is_affarisalute(): bool
{
    static $is = null;
    if ($is === null) {
        $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
        $is = str_contains($host, 'affariesalute') || get_option('newsai_site_key') === 'affarisalute';
    }
    return $is;
}

/**
 * Reader-facing newsletter switch (option as_newsletter_enabled, off when unset):
 * hidden until an email provider exists. wp-admin (issues, Iscritti, CSV) stays on.
 */
function as_newsletter_on(): bool
{
    return wp_validate_boolean(get_option('as_newsletter_enabled', false));
}

/** Bump to flush rewrite rules once after a change to the post types/taxonomies below. */
const AS_SITE_REWRITE_VER = '1';

/* =========================================================================
   1. Formats and fields
   ========================================================================= */

/** Format key => label, in editorial order. */
function as_format_labels(): array
{
    return [
        'studio'        => 'Studio in 3 minuti',
        'pubblicazione' => 'La pubblicazione del mese',
        'prova'         => 'La prova del tempo',
        'novita'        => 'Quanto vale la novità?',
        'affari'        => 'Articolo Affari',
        'regola'        => 'Regola in 3 minuti',
        'paese'         => 'Scheda paese',
        'editoriale'    => 'Editoriale',
        'notizia'       => 'Notizia',
    ];
}

/** Category slug => format, tag slug => format. */
function as_format_map(): array
{
    return [
        'cat' => [
            'studio-in-3-minuti'        => 'studio',
            'la-pubblicazione-del-mese' => 'pubblicazione',
            'la-prova-del-tempo'        => 'prova',
            'quanto-vale-la-novita'     => 'novita',
            'editoriali'                => 'editoriale',
        ],
        'tag' => [
            'regola-in-3-minuti' => 'regola',
            'scheda-paese'       => 'paese',
        ],
    ];
}

/** The six fixed entries of a Scheda paese (order and wording from the editorial project). */
function as_country_entries(): array
{
    return [
        'as_paese_sanita'       => 'Sanità',
        'as_paese_fisco'        => 'Fisco sulla pensione',
        'as_paese_previdenza'   => 'Rapporti previdenziali con l’Italia',
        'as_paese_costo_vita'   => 'Costo della vita',
        'as_paese_residenza'    => 'Residenza',
        'as_paese_collegamenti' => 'Collegamenti con l’Italia',
    ];
}

/**
 * Every site field, grouped for the wp-admin box.
 * key => [label, kind, help]; kind: text | area | url | date | month | grade | esito | user | format.
 * Group "comune" applies to all formats; the other group keys are format keys
 * (a group can serve more than one format: "scheda_studio" => studio + pubblicazione).
 */
function as_fields(): array
{
    $study = [
        'as_studio_rivista'       => ['Rivista, anno', 'text', 'es. NEJM, 2026'],
        'as_studio_tipo'          => ['Tipo di studio', 'text', 'es. sperimentazione randomizzata'],
        'as_studio_partecipanti'  => ['Partecipanti', 'text', 'numero, età'],
        'as_studio_durata'        => ['Durata', 'text', 'mesi o anni'],
        'as_studio_finanziamento' => ['Finanziamento', 'text', 'pubblico / privato / misto'],
        'as_studio_url'           => ['Studio originale (DOI o link)', 'url', 'https://doi.org/…'],
    ];
    return [
        'comune' => ['Informazioni dell’articolo', ['*'], [
            'as_formato'            => ['Tipo di contenuto', 'format', 'Vuoto = automatico dalla rubrica (e dai tag regola-in-3-minuti / scheda-paese).'],
            'as_revisore'           => ['Revisore', 'user', 'Chi ha rivisto l’articolo (utente WordPress, ha la sua pagina).'],
            'as_revisore_nome'      => ['Revisore (se non è un utente)', 'text', 'Nome e qualifica, es. Dott.ssa Angela Maurizi'],
            'as_ultima_verifica'    => ['Data di ultima verifica', 'date', 'AAAA-MM-GG'],
            'newsai_sources'        => ['Fonti con link', 'area', 'Una per riga: Etichetta | https://url'],
            'as_nota_aggiornamento' => ['Nota di aggiornamento', 'area', 'Che cosa è cambiato e quando. Vuoto = nessuna nota.'],
        ]],
        'studio' => ['Studio in 3 minuti', ['studio'], [
            'as_in_una_frase'        => ['In una frase', 'area', 'La conclusione detta in parole semplici, senza esagerare.'],
            'as_q_studiato'          => ['1. Che cosa è stato studiato', 'area', ''],
            'as_q_emerso'            => ['2. Che cosa è emerso', 'area', 'Il numero che conta in rischio assoluto, non solo relativo.'],
            'as_q_a_chi'             => ['3. A chi si applica', 'area', ''],
            'as_q_incerto'           => ['4. Che cosa resta incerto', 'area', ''],
            'as_verifica_prevista'   => ['La prova del tempo: verifica prevista', 'month', 'AAAA-MM (6 o 12 mesi dopo)'],
        ]],
        'scheda_studio' => ['Scheda dello studio', ['studio', 'pubblicazione', 'prova', 'novita'], $study],
        'commento' => ['Commenti', ['studio', 'pubblicazione'], [
            'as_commento_direttrice'  => ['Il commento della direttrice', 'area', 'Che cosa cambia nella pratica e nella vita quotidiana.'],
            'as_specialista'          => ['Specialista (nome e qualifica)', 'text', 'Solo per La pubblicazione del mese'],
            'as_commento_specialista' => ['Il commento dello specialista', 'area', ''],
            'as_video_url'            => ['Video della direttrice (URL)', 'url', 'YouTube, Vimeo o file .mp4'],
        ]],
        'prova' => ['La prova del tempo', ['prova'], [
            'as_studio_originale' => ['Articolo originale (ID o URL)', 'text', 'L’articolo in cui avevamo raccontato lo studio'],
            'as_esito'            => ['Esito della verifica', 'esito', ''],
            'as_prova_dopo'       => ['Verifica a', 'text', 'es. 12 mesi'],
        ]],
        'novita' => ['Quanto vale la novità?', ['novita'], [
            'as_giudizio'       => ['Giudizio', 'grade', 'A = prove solide e beneficio chiaro … D = promessa senza prove'],
            'as_novita_benefici' => ['Benefici dimostrati', 'area', ''],
            'as_novita_prove'    => ['Qualità delle prove', 'area', ''],
            'as_novita_accesso'  => ['Accessibilità', 'area', ''],
            'as_novita_costi'    => ['Costi', 'area', ''],
        ]],
        'regola' => ['Regola in 3 minuti', ['regola'], [
            'as_regola_cosa'        => ['Che cosa prevede', 'area', ''],
            'as_regola_chi'         => ['A chi si applica', 'area', ''],
            'as_regola_quando'      => ['Da quando', 'area', ''],
            'as_regola_dubbi'       => ['Che cosa resta da chiarire', 'area', ''],
            'as_regola_riferimento' => ['Riferimento normativo', 'text', 'Etichetta | https://url'],
        ]],
        'paese' => ['Scheda paese — sei voci fisse', ['paese'], array_map(fn($l) => [$l, 'area', ''], as_country_entries())],
    ];
}

/** Flat key => [label, kind, help]. */
function as_field_list(): array
{
    $out = [];
    foreach (as_fields() as [, , $fields]) {
        $out += $fields;
    }
    return $out;
}

function as_sanitize_field(string $kind, $value): string
{
    $value = is_scalar($value) ? (string) $value : '';
    switch ($kind) {
        case 'url':
            return esc_url_raw(trim($value));
        case 'date':
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value)) ? trim($value) : '';
        case 'month':
            $v = trim($value);
            return preg_match('/^\d{4}-\d{2}(-\d{2})?$/', $v) ? substr($v, 0, 7) : '';
        case 'grade':
            $v = strtoupper(trim($value));
            return in_array($v, ['A', 'B', 'C', 'D'], true) ? $v : '';
        case 'esito':
            $v = sanitize_key($value);
            return array_key_exists($v, as_esiti()) ? $v : '';
        case 'format':
            $v = sanitize_key($value);
            return array_key_exists($v, as_format_labels()) ? $v : '';
        case 'user':
            return (string) absint($value) ?: '';
        case 'text':
            return sanitize_text_field($value);
        default:
            return sanitize_textarea_field($value);
    }
}

function as_esiti(): array
{
    return [
        'confermato' => 'Confermato',
        'parziale'   => 'Confermato in parte',
        'smentito'   => 'Smentito',
        'incerto'    => 'Ancora incerto',
    ];
}

/** Format of a post: as_formato meta, else category/tag map, else Affari desk, else notizia. */
function as_post_format(WP_Post $post): string
{
    $set = (string) get_post_meta($post->ID, 'as_formato', true);
    if ($set !== '' && array_key_exists($set, as_format_labels())) {
        return $set;
    }
    $map = as_format_map();
    foreach (wp_get_post_tags($post->ID, ['fields' => 'slugs']) as $slug) {
        if (isset($map['tag'][$slug])) {
            return $map['tag'][$slug];
        }
    }
    $in_affari = false;
    foreach (get_the_category($post->ID) as $t) {
        if (isset($map['cat'][$t->slug])) {
            return $map['cat'][$t->slug];
        }
        $root = $t;
        while ($root->parent) {
            $p = get_term($root->parent, 'category');
            if (!$p instanceof WP_Term) {
                break;
            }
            $root = $p;
        }
        if ($root->slug === 'affari') {
            $in_affari = true;
        }
    }
    return $in_affari ? 'affari' : 'notizia';
}

/* =========================================================================
   2. Registration
   ========================================================================= */

add_action('init', function () {
    if (!newsai_is_affarisalute()) {
        return;
    }

    foreach (as_field_list() as $key => [$label, $kind]) {
        register_post_meta('post', $key, [
            'type'              => 'string',
            'single'            => true,
            'default'           => '',
            'description'       => 'Affari e Salute — ' . $label,
            'show_in_rest'      => true,
            'sanitize_callback' => fn($v) => as_sanitize_field($kind, $v),
            'auth_callback'     => fn() => current_user_can('edit_posts'),
        ]);
    }

    register_taxonomy('as_area_clinica', ['post'], [
        'labels'            => ['name' => 'Aree cliniche', 'singular_name' => 'Area clinica', 'menu_name' => 'Aree cliniche'],
        'hierarchical'      => true,
        'public'            => true,
        'show_in_rest'      => true,
        'rest_base'         => 'aree-cliniche',
        'show_admin_column' => true,
        'rewrite'           => ['slug' => 'area-clinica', 'with_front' => false],
    ]);
    register_taxonomy('as_paese', ['post'], [
        'labels'            => ['name' => 'Paesi', 'singular_name' => 'Paese', 'menu_name' => 'Paesi'],
        'hierarchical'      => false,
        'public'            => true,
        'show_in_rest'      => true,
        'rest_base'         => 'paesi',
        'show_admin_column' => true,
        'rewrite'           => ['slug' => 'paese', 'with_front' => false],
    ]);

    register_post_type('as_lettera', [
        'labels' => [
            'name' => 'Newsletter', 'singular_name' => 'Numero della newsletter', 'add_new_item' => 'Nuovo numero',
            'edit_item' => 'Modifica numero', 'all_items' => 'Tutti i numeri', 'menu_name' => 'Newsletter',
        ],
        'description'   => 'La lettera della direttrice: archivio dei numeri.',
        'public'        => true,
        'show_in_rest'  => true,
        'rest_base'     => 'lettere',
        'menu_icon'     => 'dashicons-email-alt',
        'menu_position' => 6,
        'has_archive'   => 'newsletter/archivio',
        'rewrite'       => ['slug' => 'newsletter/archivio', 'with_front' => false],
        'supports'      => ['title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions'],
    ]);
    register_post_meta('as_lettera', 'as_numero', [
        'type' => 'integer', 'single' => true, 'default' => 0, 'show_in_rest' => true,
        'sanitize_callback' => 'absint', 'auth_callback' => fn() => current_user_can('edit_posts'),
    ]);

    register_post_type('as_iscritto', [
        'labels' => [
            'name' => 'Iscritti alla newsletter', 'singular_name' => 'Iscritto', 'all_items' => 'Iscritti',
            'edit_item' => 'Iscritto', 'search_items' => 'Cerca iscritti', 'not_found' => 'Nessun iscritto',
        ],
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => 'edit.php?post_type=as_lettera',
        'show_in_rest'    => false,
        'supports'        => ['title'],
        'capability_type' => 'post',
        'capabilities'    => ['create_posts' => 'do_not_allow'],
        'map_meta_cap'    => true,
    ]);

    if (get_option('as_site_rewrite_ver') !== AS_SITE_REWRITE_VER) {
        flush_rewrite_rules(false);
        update_option('as_site_rewrite_ver', AS_SITE_REWRITE_VER, true);
    }
}, 5);

/* =========================================================================
   3. Shared-plugin integration
   ========================================================================= */

// Italian only: no EN/IT chrome switcher, even on localhost (where the AA
// dictionary's loopback gate would otherwise switch it on).
add_filter('newsai_i18n_strings', function ($strings) {
    return newsai_is_affarisalute() ? [] : $strings;
}, PHP_INT_MAX);

add_filter('newsai_indexable_tag_slugs', function ($slugs) {
    if (newsai_is_affarisalute()) {
        $slugs = array_merge((array) $slugs, ['regola-in-3-minuti', 'scheda-paese', 'longevita', 'prevenzione']);
    }
    return $slugs;
});

add_filter('newsai_seo_publisher_entity', function (array $entity): array {
    if (!newsai_is_affarisalute()) {
        return $entity;
    }
    unset($entity['legalName'], $entity['address']);
    $legal = trim((string) get_option('as_publisher_legal_name', 'Global Affairs Network LLC'));
    if ($legal !== '') {
        $entity['legalName'] = $legal;
    }
    $addr = trim((string) get_option('as_publisher_address'));
    if ($addr !== '') {
        $entity['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $addr];
    }
    return $entity;
});

/** Reviewer as [name, url|''], or null. */
function as_reviewer(WP_Post $post): ?array
{
    $uid = absint(get_post_meta($post->ID, 'as_revisore', true));
    if ($uid && ($u = get_userdata($uid))) {
        return ['name' => $u->display_name, 'url' => get_author_posts_url($uid), 'id' => $uid];
    }
    $name = trim((string) get_post_meta($post->ID, 'as_revisore_nome', true));
    return $name !== '' ? ['name' => $name, 'url' => '', 'id' => 0] : null;
}

// Health content: reviewer and last review date on the page entity (schema.org
// WebPage.reviewedBy / lastReviewed). Needs the one-line filter in newsai-seo-meta.php.
add_filter('newsai_seo_article_json_ld', function (array $ld, int $post_id): array {
    if (!newsai_is_affarisalute()) {
        return $ld;
    }
    $post = get_post($post_id);
    if (!$post instanceof WP_Post) {
        return $ld;
    }
    $page = (array) ($ld['mainEntityOfPage'] ?? []);
    if (($rev = as_reviewer($post)) !== null) {
        $page['reviewedBy'] = array_filter(['@type' => 'Person', 'name' => $rev['name'], 'url' => $rev['url']]);
    }
    $last = (string) get_post_meta($post_id, 'as_ultima_verifica', true);
    if ($last !== '') {
        $page['lastReviewed'] = $last;
    }
    if ($page) {
        $ld['mainEntityOfPage'] = $page;
    }
    return $ld;
}, 10, 2);

/* =========================================================================
   4. wp-admin box
   ========================================================================= */

add_action('add_meta_boxes_post', function () {
    if (!newsai_is_affarisalute()) {
        return;
    }
    add_meta_box('as-scheda', 'Affari e Salute — tipo di contenuto e informazioni', 'as_render_admin_box', 'post', 'normal', 'high');
});

function as_render_admin_box(WP_Post $post): void
{
    wp_nonce_field('as_scheda', 'as_scheda_nonce');
    $auto = as_post_format($post);
    echo '<p style="margin-top:0">Formato attuale: <strong>' . esc_html(as_format_labels()[$auto] ?? $auto) . '</strong>. '
        . 'Le sezioni sotto si adattano al tipo scelto; i campi vuoti non compaiono sul sito.</p>';
    foreach (as_fields() as $gkey => [$gtitle, $formats, $fields]) {
        printf('<fieldset class="as-group" data-formats="%s" style="border:1px solid #dcdcde;padding:8px 12px;margin:0 0 12px"><legend style="font-weight:600;padding:0 4px">%s</legend>',
            esc_attr(implode(' ', $formats)), esc_html($gtitle));
        foreach ($fields as $key => [$label, $kind, $help]) {
            $val = (string) get_post_meta($post->ID, $key, true);
            echo '<p><label for="' . esc_attr($key) . '"><strong>' . esc_html($label) . '</strong></label><br>';
            switch ($kind) {
                case 'area':
                    printf('<textarea id="%1$s" name="%1$s" rows="3" style="width:100%%">%2$s</textarea>', esc_attr($key), esc_textarea($val));
                    break;
                case 'format':
                    echo '<select id="as_formato" name="as_formato"><option value="">Automatico</option>';
                    foreach (as_format_labels() as $k => $l) {
                        printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($val, $k, false), esc_html($l));
                    }
                    echo '</select><input type="hidden" id="as_formato_auto" value="' . esc_attr($auto) . '">';
                    break;
                case 'grade':
                case 'esito':
                    $opts = $kind === 'grade' ? ['A' => 'A', 'B' => 'B', 'C' => 'C', 'D' => 'D'] : as_esiti();
                    printf('<select id="%1$s" name="%1$s"><option value="">—</option>', esc_attr($key));
                    foreach ($opts as $k => $l) {
                        printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($val, $k, false), esc_html($l));
                    }
                    echo '</select>';
                    break;
                case 'user':
                    wp_dropdown_users(['name' => $key, 'id' => $key, 'selected' => (int) $val, 'show_option_none' => '—', 'option_none_value' => '', 'capability' => ['edit_posts']]);
                    break;
                default:
                    $type = ['date' => 'date', 'month' => 'month', 'url' => 'url'][$kind] ?? 'text';
                    printf('<input type="%3$s" id="%1$s" name="%1$s" value="%2$s" style="width:100%%">', esc_attr($key), esc_attr($val), $type);
            }
            if ($help !== '') {
                echo '<br><span class="description">' . esc_html($help) . '</span>';
            }
            echo '</p>';
        }
        echo '</fieldset>';
    }
    ?>
    <script>
    (function () {
        var sel = document.getElementById('as_formato'), auto = document.getElementById('as_formato_auto');
        if (!sel) { return; }
        function apply() {
            var f = sel.value || auto.value;
            document.querySelectorAll('#as-scheda .as-group').forEach(function (g) {
                var list = g.getAttribute('data-formats').split(' ');
                g.style.display = (list.indexOf('*') > -1 || list.indexOf(f) > -1) ? '' : 'none';
            });
        }
        sel.addEventListener('change', apply); apply();
    })();
    </script>
    <?php
}

add_action('save_post_post', function (int $post_id) {
    if (!newsai_is_affarisalute() || !isset($_POST['as_scheda_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['as_scheda_nonce'])), 'as_scheda')
        || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
        return;
    }
    foreach (as_field_list() as $key => [, $kind]) {
        if (!array_key_exists($key, $_POST)) {
            continue;
        }
        $v = as_sanitize_field($kind, wp_unslash($_POST[$key]));
        $v === '' ? delete_post_meta($post_id, $key) : update_post_meta($post_id, $key, $v);
    }
});

/* =========================================================================
   5. Newsletter sign-up
   ========================================================================= */

// Newsletter switched off: its pages go home and drop out of the sitemap.
add_action('template_redirect', function () {
    if (!newsai_is_affarisalute() || as_newsletter_on()) {
        return;
    }
    if (is_page('newsletter') || is_post_type_archive('as_lettera') || is_singular('as_lettera')) {
        wp_safe_redirect(home_url('/'), 302);
        exit;
    }
});
add_filter('wp_sitemaps_post_types', function (array $types): array {
    if (newsai_is_affarisalute() && !as_newsletter_on()) {
        unset($types['as_lettera']);
    }
    return $types;
});
add_filter('wp_sitemaps_posts_query_args', function (array $args, string $post_type): array {
    if ($post_type === 'page' && newsai_is_affarisalute() && !as_newsletter_on() && ($p = get_page_by_path('newsletter'))) {
        $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? []), [$p->ID]);
    }
    return $args;
}, 10, 2);

add_action('admin_post_nopriv_as_iscrizione', 'as_handle_signup');
add_action('admin_post_as_iscrizione', 'as_handle_signup');

function as_handle_signup(): void
{
    $back = wp_get_referer() ?: home_url('/newsletter/');
    $back = remove_query_arg('iscrizione', $back);
    $go = function (string $status) use ($back) {
        wp_safe_redirect(add_query_arg('iscrizione', $status, $back) . '#iscrizione');
        exit;
    };
    if (!newsai_is_affarisalute() || !as_newsletter_on()) {
        $go('errore');
    }
    // Honeypot: real people never fill the hidden "sito" field.
    if (!empty($_POST['sito'])) {
        $go('ok');
    }
    $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
    if (!is_email($email) || empty($_POST['consenso'])) {
        $go('errore');
    }
    // Per-IP limit: 5 sign-ups an hour. The address is hashed and only kept in a 1-hour transient.
    $ip  = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    $key = 'as_iscr_' . md5(wp_salt() . trim(explode(',', $ip)[0]));
    $n   = (int) get_transient($key);
    if ($n >= 5) {
        $go('limite');
    }
    set_transient($key, $n + 1, HOUR_IN_SECONDS);

    $email = strtolower($email);
    $dup = get_posts(['post_type' => 'as_iscritto', 'post_status' => 'any', 'title' => $email, 'fields' => 'ids', 'posts_per_page' => 1, 'no_found_rows' => true]);
    if ($dup) {
        $go('gia');
    }
    $id = wp_insert_post([
        'post_type' => 'as_iscritto', 'post_status' => 'private', 'post_title' => $email, 'post_author' => 0,
    ]);
    if (!$id || is_wp_error($id)) {
        $go('errore');
    }
    update_post_meta($id, 'as_consenso_il', current_time('mysql', true));
    update_post_meta($id, 'as_consenso_testo', sanitize_text_field(wp_unslash($_POST['consenso_testo'] ?? '')));
    update_post_meta($id, 'as_fonte', sanitize_text_field(wp_unslash($_POST['fonte'] ?? '')));
    update_post_meta($id, 'as_stato', 'da confermare');
    do_action('as_newsletter_signup', $id, $email);
    $go('ok');
}

add_filter('manage_as_iscritto_posts_columns', fn() => ['cb' => '<input type="checkbox">', 'title' => 'Email', 'as_consenso' => 'Consenso (UTC)', 'as_fonte' => 'Da', 'as_stato' => 'Stato']);
add_action('manage_as_iscritto_posts_custom_column', function (string $col, int $id) {
    $map = ['as_consenso' => 'as_consenso_il', 'as_fonte' => 'as_fonte', 'as_stato' => 'as_stato'];
    if (isset($map[$col])) {
        echo esc_html((string) get_post_meta($id, $map[$col], true));
    }
}, 10, 2);

// CSV export (button on the list screen).
add_action('admin_notices', function () {
    $s = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($s && $s->id === 'edit-as_iscritto' && current_user_can('edit_others_posts')) {
        $url = wp_nonce_url(admin_url('admin-post.php?action=as_iscritti_csv'), 'as_iscritti_csv');
        echo '<div class="notice notice-info"><p>Iscritti raccolti dal sito, da confermare con doppio consenso quando la newsletter avrà un invio email. <a class="button" href="' . esc_url($url) . '">Esporta CSV</a></p></div>';
    }
});
add_action('admin_post_as_iscritti_csv', function () {
    if (!current_user_can('edit_others_posts') || !check_admin_referer('as_iscritti_csv')) {
        wp_die('Non consentito');
    }
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=iscritti-affariesalute-' . gmdate('Ymd') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['email', 'consenso_utc', 'testo_consenso', 'fonte', 'stato']);
    foreach (get_posts(['post_type' => 'as_iscritto', 'post_status' => 'any', 'posts_per_page' => -1, 'orderby' => 'date', 'order' => 'ASC']) as $p) {
        fputcsv($out, [$p->post_title, get_post_meta($p->ID, 'as_consenso_il', true), get_post_meta($p->ID, 'as_consenso_testo', true), get_post_meta($p->ID, 'as_fonte', true), get_post_meta($p->ID, 'as_stato', true)]);
    }
    exit;
});

/* =========================================================================
   6. "Più letti"
   ========================================================================= */

add_action('rest_api_init', function () {
    if (!newsai_is_affarisalute()) {
        return;
    }
    register_rest_route('as/v1', '/letto/(?P<id>\d+)', [
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'args'                => ['id' => ['validate_callback' => fn($v) => is_numeric($v)]],
        'callback'            => function (WP_REST_Request $r) {
            $id = (int) $r['id'];
            if (get_post_type($id) !== 'post' || get_post_status($id) !== 'publish') {
                return new WP_REST_Response(['ok' => false], 404);
            }
            $opt = 'as_letti_' . wp_date('Ymd');
            $day = get_option($opt, []);
            $day = is_array($day) ? $day : [];
            $day[$id] = (int) ($day[$id] ?? 0) + 1;
            if (!update_option($opt, $day, false)) {
                add_option($opt, $day, '', false);
            }
            // Keep 8 days.
            if (mt_rand(1, 50) === 1) {
                global $wpdb;
                $old = 'as_letti_' . wp_date('Ymd', time() - 9 * DAY_IN_SECONDS);
                $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'as\\_letti\\_%%' AND option_name < %s", $old));
            }
            return new WP_REST_Response(['ok' => true], 200);
        },
    ]);
});

/** Ids of the most read posts of the last $days days (cached 10 minutes). */
function as_piu_letti(int $n = 5, int $days = 7): array
{
    $cache = get_transient('as_piu_letti');
    if (!is_array($cache)) {
        $sum = [];
        for ($i = 0; $i < $days; $i++) {
            $day = get_option('as_letti_' . wp_date('Ymd', time() - $i * DAY_IN_SECONDS), []);
            foreach ((array) $day as $id => $c) {
                $sum[(int) $id] = ($sum[(int) $id] ?? 0) + (int) $c;
            }
        }
        arsort($sum);
        $cache = array_slice(array_keys($sum), 0, 30);
        set_transient('as_piu_letti', $cache, 10 * MINUTE_IN_SECONDS);
    }
    $ids = array_values(array_filter($cache, fn($id) => get_post_status($id) === 'publish'));
    return array_slice($ids, 0, $n);
}
