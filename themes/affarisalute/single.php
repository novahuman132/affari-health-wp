<?php
/**
 * Article page. Content structure from the publisher's "Studio in 3 minuti"
 * model (four fixed questions, study sheet on the side), styled like the home.
 *
 * Every article shows: author (own page), reviewer, publication date, last
 * verification date, sources with links, update note when there is one.
 * Format blocks (all optional, from mu-plugins/affarisalute-site.php):
 *   studio        In una frase · 4 questions · director's comment · study sheet · prova del tempo date
 *   pubblicazione video · body (chart) · specialist + director comments · study sheet
 *   prova         verdict box with link to the original article
 *   novita        grade A–D + the four criteria
 *   regola        4 questions + legal reference
 *   paese         the six fixed entries
 *   affari / notizia / editoriale: body only.
 * When MediaForce sends only the body, the page is a normal article.
 */
defined('ABSPATH') || exit;
get_header();

while (have_posts()) :
    the_post();
    $post   = get_post();
    $uid    = (int) $post->post_author;
    $fmt    = ast_format($post);
    $desk   = ast_primary_category($post);
    $area   = ast_area($post);
    $is_ai  = ast_is_ai_author($uid);
    $is_med = $area && $area->slug === AST_MEDICINA;
    $rev    = function_exists('as_reviewer') ? as_reviewer($post) : null;
    $last   = ast_meta($post, 'as_ultima_verifica');
    $dek    = has_excerpt($post) ? wp_strip_all_tags(get_the_excerpt($post)) : '';
    $m      = fn($k) => ast_meta($post, $k);
    $study  = array_filter([
        'Rivista'       => $m('as_studio_rivista'),
        'Tipo di studio' => $m('as_studio_tipo'),
        'Partecipanti'  => $m('as_studio_partecipanti'),
        'Durata'        => $m('as_studio_durata'),
        'Finanziamento' => $m('as_studio_finanziamento'),
    ]);
    $study_url = $m('as_studio_url');
?>
<div class="wrap">
    <header class="art-head">
        <p class="kickline">
            <?php if ($area && $desk && $area->term_id !== $desk->term_id) : ?><a class="k-area" href="<?php echo esc_url(get_category_link($area)); ?>"><?php echo esc_html(ast_name($area)); ?></a><?php endif; ?>
            <?php if ($l = ast_label($post)) : ?><a class="k-desk" href="<?php echo esc_url(ast_label_link($post) ?: '#'); ?>"><?php echo esc_html($l); ?></a><?php endif; ?>
            <?php foreach (ast_clinical($post) as $a) : ?><a class="k-area" href="<?php echo esc_url(get_term_link($a)); ?>"><?php echo esc_html(ast_name($a)); ?></a><?php endforeach; ?>
            <?php $countries = taxonomy_exists('as_paese') ? get_the_terms($post, 'as_paese') : []; foreach (is_array($countries) ? $countries : [] as $c) : ?><a class="k-area" href="<?php echo esc_url(get_term_link($c)); ?>"><?php echo esc_html(ast_name($c)); ?></a><?php endforeach; ?>
        </p>
        <h1 class="h"><?php the_title(); ?></h1>
        <?php if ($dek) : ?><p class="dek"><?php echo esc_html($dek); ?></p><?php endif; ?>
    </header>

    <div class="artgrid">
    <article <?php post_class('art fmt-' . $fmt); ?>>
        <?php if ($fmt === 'pubblicazione' && ($v = $m('as_video_url'))) : ?>
        <figure class="video">
            <?php
            $embed = preg_match('/\.(mp4|webm|m4v)(\?|$)/i', $v) ? wp_video_shortcode(['src' => $v]) : wp_oembed_get($v);
            echo $embed ?: '<a href="' . esc_url($v) . '">Guarda il video della direttrice</a>';
            ?>
            <figcaption>Il video della direttrice</figcaption>
        </figure>
        <?php elseif (has_post_thumbnail()) : ?>
        <figure class="cover">
            <?php the_post_thumbnail('large', ['loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '']); ?>
            <?php if ($cap = wp_get_attachment_caption(get_post_thumbnail_id())) : ?><figcaption><?php echo esc_html($cap); ?></figcaption><?php endif; ?>
        </figure>
        <?php endif; ?>

        <div class="textcol">
        <div class="bybox">
            <p class="l1">Di <a class="au" href="<?php echo esc_url(get_author_posts_url($uid)); ?>"><?php the_author(); ?></a><?php if ($is_ai) : ?> <span class="ai" title="Redattore AI">AI</span><?php endif; ?> <span class="date"><?php echo ast_time($post, false, 'j M Y'); ?></span></p>
            <p class="l2">
                <?php if ($j = ast_job_title($uid)) : ?><span><?php echo esc_html($j); ?></span><?php endif; ?>
                <span>Revisione: <?php
                if ($rev) {
                    echo $rev['url'] ? '<a href="' . esc_url($rev['url']) . '">' . esc_html($rev['name']) . '</a>' : esc_html($rev['name']);
                } else {
                    echo '<em>non ancora revisionato</em>';
                } ?></span>
                <?php if ($last !== '') : ?><span>Ultima verifica: <time datetime="<?php echo esc_attr($last); ?>"><?php echo esc_html(ast_date_label($last)); ?></time></span><?php endif; ?>
                <span><?php echo (int) ast_reading_minutes($post); ?> min di lettura</span>
            </p>
        </div>

        <?php if (($s = $m('as_in_una_frase')) !== '') : ?>
        <div class="oneline"><span class="k">In una frase</span><p><?php echo esc_html($s); ?></p></div>
        <?php endif; ?>

        <?php
        // Numbered blocks: the four questions of Studio / Regola in 3 minuti.
        $steps = [];
        if ($fmt === 'studio') {
            $steps = ['as_q_studiato' => 'Che cosa è stato studiato', 'as_q_emerso' => 'Che cosa è emerso', 'as_q_a_chi' => 'A chi si applica', 'as_q_incerto' => 'Che cosa resta incerto'];
        } elseif ($fmt === 'regola') {
            $steps = ['as_regola_cosa' => 'Che cosa prevede', 'as_regola_chi' => 'A chi si applica', 'as_regola_quando' => 'Da quando', 'as_regola_dubbi' => 'Che cosa resta da chiarire'];
        }
        $steps = array_filter($steps, fn($k) => $m($k) !== '', ARRAY_FILTER_USE_KEY);
        if ($steps) : $n = 0; ?>
        <div class="steps">
            <?php foreach ($steps as $k => $q) : $n++; $a = $m($k); ?>
            <section class="step"><span class="num" aria-hidden="true"><?php echo (int) $n; ?></span><div><h2><?php echo esc_html($q); ?></h2><?php echo ast_paras($a); ?></div></section>
            <?php endforeach; ?>
        </div>
        <?php if ($fmt === 'regola' && ($ref = $m('as_regola_riferimento')) !== '') : $r = ast_sources($post, 'as_regola_riferimento'); ?>
        <p class="ref"><b>Riferimento normativo:</b> <?php echo $r ? ast_link_or_text($r[0]) : esc_html($ref); ?></p>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($fmt === 'prova' && (($esito = $m('as_esito')) !== '' || $m('as_studio_originale') !== '')) :
            $orig = $m('as_studio_originale');
            $orig_url = ctype_digit($orig) ? get_permalink((int) $orig) : esc_url_raw($orig);
            $orig_title = ctype_digit($orig) ? get_the_title((int) $orig) : '';
            $esiti = function_exists('as_esiti') ? as_esiti() : []; ?>
        <div class="verdict v-<?php echo esc_attr($esito ?? ''); ?>">
            <span class="k">La prova del tempo<?php if ($dopo = $m('as_prova_dopo')) : ?> · verifica a <?php echo esc_html($dopo); ?><?php endif; ?></span>
            <?php if (!empty($esito)) : ?><p class="res"><?php echo esc_html($esiti[$esito] ?? $esito); ?></p><?php endif; ?>
            <?php if ($orig_url) : ?><p>Lo studio che avevamo raccontato: <a href="<?php echo esc_url($orig_url); ?>"><?php echo esc_html($orig_title ?: 'leggi l’articolo originale'); ?></a></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($fmt === 'novita' && (($g = ast_grade($post)) !== '' || $m('as_novita_benefici') !== '')) :
            $crit = array_filter(['Benefici dimostrati' => $m('as_novita_benefici'), 'Qualità delle prove' => $m('as_novita_prove'), 'Accessibilità' => $m('as_novita_accesso'), 'Costi' => $m('as_novita_costi')]); ?>
        <div class="gradebox">
            <?php if ($g) : ?>
            <div class="gb-head"><?php echo ast_grade_badge($g, 'big'); ?><div><span class="k">Il nostro giudizio</span><p class="scale">A prove solide e beneficio chiaro · B promettente · C prove deboli · D promessa senza prove</p></div></div>
            <?php endif; ?>
            <?php if ($crit) : ?>
            <dl class="crit"><?php foreach ($crit as $k => $v) : ?><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd><?php endforeach; ?></dl>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($fmt === 'paese' && function_exists('as_country_entries')) :
            $entries = array_filter(array_map(fn($k) => $m($k), array_combine(array_keys(as_country_entries()), array_keys(as_country_entries()))));
            if ($entries) : $n = 0; ?>
        <div class="country">
            <span class="k">La scheda in sei voci<?php if ($last !== '') : ?> · aggiornata al <?php echo esc_html(ast_date_label($last)); ?><?php endif; ?></span>
            <ol>
            <?php foreach (as_country_entries() as $k => $label) : $n++; ?>
                <li><span class="num"><?php echo (int) $n; ?></span><div><h2><?php echo esc_html($label); ?></h2><?php echo $m($k) !== '' ? ast_paras($m($k)) : '<p class="na">In aggiornamento.</p>'; ?></div></li>
            <?php endforeach; ?>
            </ol>
        </div>
        <?php endif; endif; ?>

        <?php if ($fmt === 'editoriale') : ?><p class="opnote">Editoriale: esprime il punto di vista della direzione.</p><?php endif; ?>

        <?php if (trim(wp_strip_all_tags($post->post_content)) !== '' || str_contains($post->post_content, '<img')) : ?>
        <div class="body"><?php the_content(); ?></div>
        <?php endif; ?>

        <?php if (($c = $m('as_commento_specialista')) !== '') : ?>
        <div class="comment"><span class="k">Il commento dello specialista<?php if ($sp = $m('as_specialista')) : ?> · <?php echo esc_html($sp); ?><?php endif; ?></span><?php echo ast_paras($c); ?></div>
        <?php endif; ?>
        <?php if (($c = $m('as_commento_direttrice')) !== '') : ?>
        <div class="comment"><span class="k">Il commento della direttrice</span><?php echo ast_paras($c); ?></div>
        <?php endif; ?>

        <?php if ($is_med) : ?>
        <p class="disclaimer">Questo articolo spiega uno studio o un tema di salute e non sostituisce il parere del proprio medico.</p>
        <?php endif; ?>

        <footer class="art-foot">
            <?php $sources = ast_sources($post); if ($sources) : ?>
            <section>
                <h2>Fonti</h2>
                <ol class="sources"><?php foreach ($sources as $s) : ?><li><?php echo ast_link_or_text($s); ?></li><?php endforeach; ?></ol>
            </section>
            <?php endif; ?>

            <?php if (($note = $m('as_nota_aggiornamento')) !== '') : ?>
            <section class="update">
                <h2>Nota di aggiornamento</h2>
                <?php echo ast_paras($note); ?>
            </section>
            <?php endif; ?>

            <?php if ($is_ai) : ?>
            <section>
                <h2>Come è nato questo articolo</h2>
                <p><?php echo esc_html(trim((string) get_option('as_ai_note')) ?: sprintf(
                    '%s è un redattore AI di Affari e Salute. L’articolo è stato selezionato, tradotto e sintetizzato in italiano con MediaForce a partire dalle fonti indicate. Il redattore AI non conduce interviste e non riferisce esperienze dirette.',
                    get_the_author()
                )); ?></p>
            </section>
            <?php endif; ?>

            <?php $tags = array_filter((array) get_the_tags(), fn($t) => $t instanceof WP_Term); if ($tags) : ?>
            <section>
                <h2>Temi</h2>
                <div class="chips"><?php foreach ($tags as $t) : ?><a class="chip" href="<?php echo esc_url(get_tag_link($t)); ?>"><?php echo esc_html($t->name); ?></a><?php endforeach; ?></div>
            </section>
            <?php endif; ?>

            <section>
                <h2>Correzioni</h2>
                <p><?php
                if (get_the_modified_time('U') - get_the_time('U') > HOUR_IN_SECONDS) {
                    echo 'Modificato il ' . esc_html(get_the_modified_date('j F Y, H:i')) . '. ';
                }
                $corr = ast_page('correzioni');
                echo $corr
                    ? 'Hai trovato un errore? Leggi come <a href="' . esc_url(get_permalink($corr)) . '">correggiamo gli articoli</a>.'
                    : 'Hai trovato un errore? Segnalacelo: lo correggiamo e lo dichiariamo in questa pagina.';
                ?></p>
            </section>
        </footer>
        </div>
    </article>

    <aside class="art-side" aria-label="Approfondimenti">
        <?php if (ast_newsletter_on()) : ?>
        <div class="box promo-nl" id="iscrizione">
            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/monogram-160.png'); ?>" width="56" height="56" alt="" loading="lazy">
            <span class="k">Newsletter</span>
            <p class="pt">La lettera della direttrice</p>
            <p>Uno studio da leggere, una domanda aperta e il punto Affari. Ogni settimana, gratis.</p>
            <?php ast_newsletter_form('articolo', true); ?>
        </div>
        <?php endif; ?>
        <?php if ($study || $study_url) : ?>
        <div class="box">
            <h2>Scheda dello studio</h2>
            <?php if ($study) : ?><dl class="sheet"><?php foreach ($study as $k => $v) : ?><dt><?php echo esc_html($k); ?></dt><dd><?php echo esc_html($v); ?></dd><?php endforeach; ?></dl><?php endif; ?>
            <?php if ($study_url) : ?><a class="ulink" href="<?php echo esc_url($study_url); ?>" rel="nofollow noopener" target="_blank">Leggi lo studio originale<?php echo str_contains($study_url, 'doi.org') ? ' (DOI)' : ''; ?></a><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php
        // La prova del tempo: a later check of this study, or the planned date.
        $checks = $fmt === 'studio' || $fmt === 'pubblicazione'
            ? ast_posts(['posts_per_page' => 1, 'meta_query' => [['key' => 'as_studio_originale', 'value' => (string) $post->ID]]])
            : [];
        $planned = $m('as_verifica_prevista');
        if ($checks || $planned !== '') : ?>
        <div class="box dark">
            <span class="k">La prova del tempo</span>
            <?php if ($checks) : $c = $checks[0]; $e = ast_meta($c, 'as_esito'); $es = function_exists('as_esiti') ? as_esiti() : []; ?>
                <p>Abbiamo verificato questo studio<?php echo $e ? ': <b>' . esc_html(mb_strtolower($es[$e] ?? $e)) . '</b>' : ''; ?>. <a href="<?php echo esc_url(get_permalink($c)); ?>">Leggi la verifica ›</a></p>
            <?php else : ?>
                <p>Torneremo su questo studio a <?php echo esc_html(ast_date_label($planned, 'F Y')); ?> per vedere se il risultato ha retto.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="box author">
            <a href="<?php echo esc_url(get_author_posts_url($uid)); ?>" class="ah"><?php echo ast_avatar($uid, 48); ?><span><b><?php the_author(); ?></b><?php if ($j = ast_job_title($uid)) : ?><span><?php echo esc_html($j); ?></span><?php endif; ?></span></a>
            <?php if ($bio = trim((string) get_the_author_meta('description', $uid))) : ?><p><?php echo esc_html(wp_trim_words($bio, 34, '…')); ?></p><?php endif; ?>
            <a class="more" href="<?php echo esc_url(get_author_posts_url($uid)); ?>">Tutti gli articoli ›</a>
        </div>

        <?php
        $related = $desk ? ast_posts(['posts_per_page' => 3, 'cat' => $desk->term_id, 'exclude' => [$post->ID]]) : [];
        if (count($related) < 3) {
            $related = array_merge($related, ast_posts(['posts_per_page' => 3 - count($related), 'exclude' => array_merge([$post->ID], wp_list_pluck($related, 'ID'))]));
        }
        if ($related) : ?>
        <div class="box">
            <h2>Da leggere anche</h2>
            <ul class="alsoread"><?php foreach ($related as $p) : ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></li><?php endforeach; ?></ul>
        </div>
        <?php endif; ?>

        <?php $top = ast_most_read(4, [$post->ID]); if ($top) : ?>
        <div class="sidelist">
            <?php ast_sechead('Più letti'); ?>
            <ul class="thumbs"><?php foreach ($top as $p) { ast_thumb($p); } ?></ul>
        </div>
        <?php endif; ?>
    </aside>
    </div>
</div>
<?php
endwhile;
get_footer();
