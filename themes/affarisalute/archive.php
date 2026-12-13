<?php
/**
 * Rubrica, area (Medicina / Affari), clinical area, country, format tag and
 * date archives. Head: kicker, title, description (category description =
 * the rubrica text from the editorial project), sub-rubriche for Medicina and
 * Affari. Body: photo cards for the first three on page 1, then list rows;
 * side column with most read and the newsletter.
 */
defined('ABSPATH') || exit;
get_header();

$obj   = get_queried_object();
$paged = max(1, (int) get_query_var('paged'));
$kick  = '';
$title = wp_strip_all_tags(get_the_archive_title());
$desc  = '';
$subs  = [];

if ($obj instanceof WP_Term) {
    $title = ast_name($obj);
    $desc  = term_description($obj);
    if ($obj->taxonomy === 'category') {
        if ($obj->parent && ($p = get_term($obj->parent, 'category')) instanceof WP_Term) {
            $kick = ast_name($p);
        } elseif (in_array($obj->slug, [AST_MEDICINA, AST_AFFARI], true)) {
            $kick = 'Area';
            $subs = ast_desks($obj->slug);
        } else {
            $kick = 'Rubrica';
        }
    } elseif ($obj->taxonomy === 'as_area_clinica') {
        $kick = 'Area clinica';
    } elseif ($obj->taxonomy === 'as_paese') {
        $kick = 'Paese';
    } elseif ($obj->taxonomy === 'post_tag') {
        $kick = in_array($obj->slug, [AST_TAG_PAESE, AST_TAG_REGOLA], true) ? 'Formato' : 'Tema';
    }
}
// This template prints the intro itself: keep newsai-archive-seo.php's automatic block out.
$GLOBALS['newsai_archive_intro_done'] = true;

$posts = $GLOBALS['wp_query']->posts;
$first = $paged === 1 ? array_slice($posts, 0, 3) : [];
$rest  = $paged === 1 ? array_slice($posts, 3) : $posts;
?>
<div class="wrap">
    <header class="arch-head">
        <?php if ($kick) : ?><span class="kick"><?php echo esc_html($kick); ?></span><?php endif; ?>
        <h1><?php echo esc_html($title); ?></h1>
        <?php if ($desc) : ?><div class="desc"><?php echo wp_kses_post($desc); ?></div><?php endif; ?>
        <?php if ($subs) : ?>
        <nav class="subs" aria-label="Rubriche di <?php echo esc_attr($title); ?>"><?php foreach ($subs as $t) : ?><a class="chip" href="<?php echo esc_url(get_category_link($t)); ?>"><?php echo esc_html(ast_name($t)); ?></a><?php endforeach; ?></nav>
        <?php endif; ?>
    </header>

    <?php if (!$posts) : ?>
        <p class="empty">Non ci sono ancora articoli in questa sezione.</p>
    <?php else : ?>
    <?php if ($first) : ?><div class="grid3 archtop"><?php foreach ($first as $p) { ast_card($p, true); } ?></div><?php endif; ?>
    <div class="cols">
        <div class="rows">
            <?php foreach ($rest as $p) { ast_row($p); } ?>
            <?php ast_pagination(); ?>
        </div>
        <aside class="col-side" aria-label="<?php echo ast_newsletter_on() ? 'Più letti e newsletter' : 'Più letti'; ?>">
            <?php $top = ast_most_read(4, wp_list_pluck($posts, 'ID')); if ($top) : ?>
            <?php ast_sechead('Più letti'); ?>
            <ul class="thumbs"><?php foreach ($top as $p) { ast_thumb($p); } ?></ul>
            <?php endif; ?>
            <?php if (ast_newsletter_on()) : ?>
            <div class="box mint" id="iscrizione">
                <span class="k">La lettera della direttrice</span>
                <p>Uno studio da leggere, una domanda aperta e il punto Affari. Ogni settimana, gratis.</p>
                <?php ast_newsletter_form('archivio', true); ?>
            </div>
            <?php endif; ?>
        </aside>
    </div>
    <?php endif; ?>
</div>
<?php
get_footer();
