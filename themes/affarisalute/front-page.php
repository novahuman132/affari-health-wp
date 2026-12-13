<?php
/**
 * Home, in the order of the reference site (statnews.com) as adapted by the
 * publisher's draft:
 *   1. three columns — Ultime + Healthspan Lab (left) · In primo piano: lead
 *      with the big photo + 4 photo cards (centre) · Più letti carousel +
 *      Newsletter list (right). On phones the centre comes first.
 *   2. Editoriali (only when the direction has published one).
 *   3. Healthspan Lab box (the reference's STAT+ box).
 *   4. "Pensione all'estero" band (the reference's "More from STAT" band): Schede paese.
 *   5. "Altre storie": tabs Affari / Medicina / Più letti / Aree cliniche, six
 *      photo cards, "Tutte le storie" button.
 *   6. Newsletter box with the sign-up form.
 * Empty blocks hide themselves, so a young site still looks complete.
 */
defined('ABSPATH') || exit;
get_header();

$hero  = ast_front_lead(5);
$lead  = $hero[0] ?? null;
$cards = array_slice($hero, 1, 4);
ast_shown($hero);

$latest  = ast_posts(['posts_per_page' => 6]);
$top     = ast_most_read(5);
$nl_url  = ast_page_url('newsletter');
$lab_url = ast_page_url('healthspan-lab');
$chev    = '<svg class="chev" width="7" height="10" viewBox="0 0 8 12" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m1.5 1.5 4.5 4.5-4.5 4.5"/></svg>';
?>
<div class="wrap">
<?php if (!$lead) : ?>
    <section class="empty"><h1>Affari e Salute — Healthspan</h1><p>I primi articoli sono in arrivo.</p></section>
<?php else : ?>
<div class="home3">
    <aside class="col-latest" aria-label="Ultime">
        <?php ast_sechead('Ultime', ast_page_url('rubriche')); ?>
        <ul class="minis"><?php foreach ($latest as $p) { ast_mini($p); } ?></ul>
        <a class="more" href="<?php echo esc_url(ast_page_url('rubriche')); ?>">Tutte le rubriche <?php echo $chev; ?></a>

        <div class="promo">
            <?php ast_sechead('Healthspan Lab', '', 'h2', 'lab'); ?>
            <a class="promo-img" href="<?php echo esc_url($lab_url); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/monogram-160.png'); ?>" width="120" height="120" alt="" loading="lazy"></a>
            <p>Profilo Healthspan, età fenotipica e confronto fra paesi: gli strumenti in arrivo</p>
            <a class="more" href="<?php echo esc_url($lab_url); ?>">Scopri il Lab <?php echo $chev; ?></a>
        </div>
    </aside>

    <section class="col-lead" aria-label="In primo piano">
        <?php ast_sechead('In primo piano'); ?>
        <?php $u = get_permalink($lead); $g = ast_grade($lead); $uid = (int) $lead->post_author; ?>
        <article class="lead">
            <a class="img" href="<?php echo esc_url($u); ?>" tabindex="-1" aria-hidden="true"><?php echo ast_cover($lead, 'large', true, ast_label($lead)); ?></a>
            <h1 class="t"><a href="<?php echo esc_url($u); ?>"><?php echo esc_html(get_the_title($lead)); ?></a></h1>
            <?php if ($d = ast_dek($lead, 240)) : ?><p class="dek"><?php echo esc_html($d); ?></p><?php endif; ?>
            <div class="leadmeta">
                <span class="who"><?php echo ast_avatar($uid, 32); ?><span><?php echo ast_by($lead); ?> <span class="ago"><?php echo ast_time($lead); ?></span></span></span>
                <span class="chips">
                    <?php foreach (array_slice(ast_clinical($lead), 0, 2) as $a) : ?><a class="chip" href="<?php echo esc_url(get_term_link($a)); ?>"><?php echo esc_html(ast_name($a)); ?></a><?php endforeach; ?>
                    <?php if (ast_meta($lead, 'as_video_url') !== '') : ?><span class="chip">Video</span><?php endif; ?>
                    <?php if ($g) : ?><span class="chip">Giudizio <?php echo ast_grade_badge($g); ?></span><?php endif; ?>
                </span>
            </div>
        </article>
        <?php if ($cards) : ?>
        <div class="grid2"><?php foreach ($cards as $p) { ast_card($p); } ?></div>
        <?php endif; ?>
    </section>

    <aside class="col-side" aria-label="<?php echo ast_newsletter_on() ? 'Più letti e newsletter' : 'Più letti'; ?>">
        <?php if ($top) : ?>
            <?php ast_sechead('Più letti'); ?>
            <?php ast_carousel($top, 'Più letti'); ?>
        <?php endif; ?>
        <?php if (ast_newsletter_on()) : ?>
        <?php ast_sechead('Newsletter', $nl_url, 'h2', 'newsletter'); ?>
        <ul class="minis nl">
            <li class="mini"><a href="<?php echo esc_url($nl_url); ?>"><span class="when">La lettera della direttrice</span><span class="t">Uno studio da leggere, una domanda aperta, il punto Affari. Ogni settimana.</span></a></li>
            <li class="mini"><a href="<?php echo esc_url($nl_url); ?>"><span class="when">Il punto Affari</span><span class="t">Pensioni, polizze e welfare: le novità che contano per il portafoglio.</span></a></li>
        </ul>
        <a class="more" href="<?php echo esc_url($nl_url); ?>#iscrizione">Iscriviti alla newsletter <?php echo $chev; ?></a>
        <?php endif; ?>
    </aside>
</div>

<?php
$eds = ($ed = ast_term_id(AST_EDITORIALI)) ? ast_posts(['posts_per_page' => 2, 'cat' => $ed]) : [];
if ($eds) : ?>
<section class="editoriali" aria-labelledby="h-ed">
    <?php ast_sechead('Editoriali', get_category_link($ed), 'h2', 'h-ed'); ?>
    <div class="edgrid">
    <?php foreach ($eds as $p) : $uid = (int) $p->post_author; ?>
        <article class="ed">
            <a href="<?php echo esc_url(get_author_posts_url($uid)); ?>" tabindex="-1" aria-hidden="true"><?php echo ast_avatar($uid, 64); ?></a>
            <div>
                <span class="lab"><?php echo esc_html(get_the_author_meta('display_name', $uid)); ?><?php if ($j = ast_job_title($uid)) : ?> · <?php echo esc_html($j); ?><?php endif; ?></span>
                <h3 class="t"><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h3>
                <?php if ($d = ast_dek($p, 160)) : ?><p class="dek"><?php echo esc_html($d); ?></p><?php endif; ?>
            </div>
        </article>
    <?php endforeach; ast_shown($eds); ?>
    </div>
</section>
<?php endif; ?>

<section class="labbox" aria-label="Healthspan Lab">
    <span class="lt">Healthspan <b>Lab</b></span>
    <p class="l1">Gli strumenti di Affari e Salute per capire come stai invecchiando e dove vivere la pensione. <a href="<?php echo esc_url($lab_url); ?>">Scopri il Lab.</a></p>
    <p class="l2">Profilo Healthspan · Età fenotipica (demo) · Confronta i paesi</p>
</section>
<?php endif; ?>
</div>

<?php
// Pensione all'estero band: Schede paese first, then the desk.
$pae_tag = ast_term_id(AST_TAG_PAESE, 'post_tag');
$pae_cat = ast_term_id('pensione-all-estero');
$band = $pae_tag ? ast_posts(['posts_per_page' => 4, 'tag_id' => $pae_tag, 'exclude' => ast_shown()]) : [];
if (count($band) < 4 && $pae_cat) {
    $band = array_merge($band, ast_posts(['posts_per_page' => 4 - count($band), 'cat' => $pae_cat, 'exclude' => array_merge(ast_shown(), wp_list_pluck($band, 'ID'))]));
}
if ($band) :
    $feat = array_shift($band);
    ast_shown([$feat]);
    ast_shown($band);
    $all_url = $pae_tag ? get_tag_link($pae_tag) : ($pae_cat ? get_category_link($pae_cat) : '');
    $ver = ast_meta($feat, 'as_ultima_verifica');
    $countries = taxonomy_exists('as_paese') ? get_the_terms($feat, 'as_paese') : [];
?>
<section class="band" id="paesi" aria-labelledby="h-paesi">
    <span class="ghost" aria-hidden="true">Pensione all’estero</span>
    <div class="wrap bandin">
        <div class="intro">
            <span class="kick">Pensione all’estero</span>
            <h2 id="h-paesi">Le Schede paese</h2>
            <p>Dove vivere la pensione: ogni destinazione sulle stesse sei voci, dalla sanità al fisco, dai contributi ai collegamenti con l’Italia.</p>
            <?php if ($all_url) : ?><a class="more" href="<?php echo esc_url($all_url); ?>">Tutte le schede <?php echo $chev; ?></a><?php endif; ?>
        </div>
        <div class="bandmain">
            <a class="feat" href="<?php echo esc_url(get_permalink($feat)); ?>">
                <span class="fimg"><?php echo ast_cover($feat); ?><span class="day"><b><?php echo esc_html(get_the_date('j', $feat)); ?></b><span><?php echo esc_html(mb_strtoupper(get_the_date('M', $feat))); ?></span></span></span>
                <span class="txt">
                    <span class="t"><?php echo esc_html(get_the_title($feat)); ?></span>
                    <span class="m"><?php
                        $bits = [];
                        if (is_array($countries) && $countries) { $bits[] = esc_html(ast_name($countries[0])); }
                        $bits[] = $ver !== '' ? 'Aggiornata al ' . esc_html(ast_date_label($ver)) : esc_html(get_the_date('j F Y', $feat));
                        echo implode('<i aria-hidden="true">|</i>', $bits); ?></span>
                </span>
            </a>
            <?php if ($band) : ?>
            <ul class="dated">
                <?php foreach ($band as $p) : ?>
                <li><a href="<?php echo esc_url(get_permalink($p)); ?>"><span class="day"><b><?php echo esc_html(get_the_date('j', $p)); ?></b><span><?php echo esc_html(mb_strtoupper(get_the_date('M', $p))); ?></span></span><span class="txt"><span class="t"><?php echo esc_html(get_the_title($p)); ?></span><span class="m"><?php echo esc_html(ast_label($p)); ?></span></span></a></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
// Altre storie: tabs Affari / Medicina / Più letti / Aree cliniche, six cards each.
$tabs = [];
foreach ([[AST_AFFARI, 'Affari'], [AST_MEDICINA, 'Medicina']] as [$slug, $label]) {
    if ($id = ast_term_id($slug)) {
        $ps = ast_posts(['posts_per_page' => 6, 'cat' => $id, 'exclude' => ast_shown()]);
        if ($ps) {
            $tabs[$slug] = [$label, $ps, get_category_link($id)];
        }
    }
}
$more_read = ast_most_read(6, ast_shown());
if ($more_read) {
    $tabs['piu-letti'] = ['Più letti', $more_read, ''];
}
$areas = taxonomy_exists('as_area_clinica') ? get_terms(['taxonomy' => 'as_area_clinica', 'hide_empty' => true, 'parent' => 0]) : [];
$areas = is_array($areas) ? $areas : [];
if ($tabs || $areas) : ?>
<section class="tabsec wrap" aria-labelledby="h-altre">
    <h2 class="centerhead" id="h-altre">Altre storie</h2>
    <div class="tabs" role="tablist">
        <?php $first = true; foreach ($tabs as $k => [$label]) : ?>
        <button type="button" role="tab" id="tab-<?php echo esc_attr($k); ?>" aria-controls="pan-<?php echo esc_attr($k); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo esc_html($label); ?></button>
        <?php $first = false; endforeach; ?>
        <?php if ($areas) : ?><button type="button" role="tab" id="tab-aree" aria-controls="pan-aree" aria-selected="<?php echo $first ? 'true' : 'false'; ?>">Aree cliniche</button><?php endif; ?>
    </div>
    <?php $first = true; foreach ($tabs as $k => [$label, $ps, $link]) : ?>
    <div class="panel" role="tabpanel" id="pan-<?php echo esc_attr($k); ?>" aria-labelledby="tab-<?php echo esc_attr($k); ?>"<?php echo $first ? '' : ' hidden'; ?>>
        <div class="grid3"><?php foreach ($ps as $p) { ast_card($p); } ?></div>
        <?php if ($link) : ?><p class="panmore"><a class="btn" href="<?php echo esc_url($link); ?>">Tutte le storie di <?php echo esc_html($label); ?></a></p><?php endif; ?>
    </div>
    <?php $first = false; endforeach; ?>
    <?php if ($areas) : ?>
    <div class="panel" role="tabpanel" id="pan-aree" aria-labelledby="tab-aree"<?php echo $first ? '' : ' hidden'; ?>>
        <div class="areas">
        <?php foreach ($areas as $a) : $ap = ast_posts(['posts_per_page' => 1, 'tax_query' => [['taxonomy' => 'as_area_clinica', 'terms' => [$a->term_id]]]]); ?>
            <div class="area">
                <h3><a href="<?php echo esc_url(get_term_link($a)); ?>"><?php echo esc_html(ast_name($a)); ?> <?php echo $chev; ?></a></h3>
                <?php if ($a->description) : ?><p><?php echo esc_html($a->description); ?></p><?php endif; ?>
                <?php if ($ap) : ?><a class="latest" href="<?php echo esc_url(get_permalink($ap[0])); ?>"><?php echo esc_html(get_the_title($ap[0])); ?></a><?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (ast_newsletter_on()) : ?>
<div class="wrap">
<section class="nlbox" aria-labelledby="h-nlbox" id="iscrizione">
    <h2 class="boxhead" id="h-nlbox"><a href="<?php echo esc_url($nl_url); ?>">Newsletter <?php echo $chev; ?></a></h2>
    <div class="nlbox-in">
        <a class="nlbrand" href="<?php echo esc_url($nl_url); ?>"><img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/monogram-160.png'); ?>" width="64" height="64" alt="" loading="lazy"><span>La lettera<br>della direttrice</span></a>
        <div class="nlwhat"><span class="kick">Ogni settimana</span><p>Uno studio da leggere, una domanda clinica aperta, una lettura e il punto Affari. Firmata da Angela Maurizi.</p></div>
        <?php ast_newsletter_form('home-box'); ?>
    </div>
</section>
</div>
<?php endif; ?>
<?php
get_footer();
