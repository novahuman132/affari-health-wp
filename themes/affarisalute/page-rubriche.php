<?php
/**
 * /rubriche/ — every rubrica and format of the editorial project v5.1 on one
 * page: Medicina (4 rubriche + 4 clinical areas), Affari (6 rubriche), the
 * cross-desk formats, editorials and the newsletter. Texts come from the
 * category / tag / term descriptions set at provisioning.
 */
defined('ABSPATH') || exit;
get_header();
the_post();

$block = function (string $title, string $url, string $desc, string $latest_html = ''): void { ?>
    <a class="rub" href="<?php echo esc_url($url); ?>">
        <h3><?php echo esc_html($title); ?></h3>
        <?php if ($desc !== '') : ?><p><?php echo esc_html($desc); ?></p><?php endif; ?>
        <?php echo $latest_html; ?>
    </a>
<?php };
$latest = function (array $q): string {
    $p = ast_posts(['posts_per_page' => 1] + $q);
    return $p ? '<span class="latest">Ultimo: ' . esc_html(get_the_title($p[0])) . '</span>' : '';
};
$desc = fn($t) => $t instanceof WP_Term ? wp_strip_all_tags(term_description($t)) : '';
?>
<div class="wrap">
    <header class="arch-head">
        <span class="kick">Affari e Salute</span>
        <h1><?php the_title(); ?></h1>
        <p class="dek"><?php echo esc_html(has_excerpt() ? get_the_excerpt() : 'Medicina e ricerca, protezione e previdenza, i formati che li collegano.'); ?></p>
    </header>

    <?php foreach ([AST_MEDICINA => 'Medicina e ricerca', AST_AFFARI => 'Protezione, previdenza ed economia della longevità'] as $slug => $sub) :
        $root = get_term_by('slug', $slug, 'category');
        if (!$root) { continue; } ?>
    <section class="rubsec">
        <div class="rubhead"><h2><a href="<?php echo esc_url(get_category_link($root)); ?>"><?php echo esc_html(ast_name($root)); ?></a></h2><span><?php echo esc_html($sub); ?></span></div>
        <div class="rubgrid<?php echo $slug === AST_MEDICINA ? ' four' : ''; ?>">
            <?php foreach (ast_desks($slug) as $t) { $block(ast_name($t), get_category_link($t), $desc($t), $latest(['cat' => $t->term_id])); } ?>
        </div>
        <?php if ($slug === AST_MEDICINA && taxonomy_exists('as_area_clinica')) :
            $areas = get_terms(['taxonomy' => 'as_area_clinica', 'hide_empty' => false, 'parent' => 0]); ?>
        <h3 class="minihead">Le quattro aree cliniche</h3>
        <div class="rubgrid four">
            <?php foreach (is_array($areas) ? $areas : [] as $a) { $block(ast_name($a), get_term_link($a), $desc($a)); } ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>

    <section class="rubsec">
        <div class="rubhead"><h2><?php echo ast_newsletter_on() ? 'Formati, editoriali e newsletter' : 'Formati ed editoriali'; ?></h2></div>
        <div class="rubgrid">
            <?php
            foreach ([AST_TAG_REGOLA => 'Regola in 3 minuti', AST_TAG_PAESE => 'Scheda paese'] as $slug => $name) {
                if ($t = get_term_by('slug', $slug, 'post_tag')) {
                    $block($name, get_tag_link($t), $desc($t), $latest(['tag_id' => $t->term_id]));
                }
            }
            if ($t = get_term_by('slug', AST_EDITORIALI, 'category')) {
                $block('Editoriali', get_category_link($t), $desc($t), $latest(['cat' => $t->term_id]));
            }
            if (ast_newsletter_on()) $block('La lettera della direttrice', ast_page_url('newsletter'), 'Newsletter settimanale firmata da Angela Maurizi: uno studio da leggere, una domanda clinica aperta, una lettura per approfondire e Il punto Affari.');
            $block('Healthspan Lab', ast_page_url('healthspan-lab'), 'Profilo Healthspan, Età fenotipica (demo) e Confronta i paesi: gli strumenti in arrivo.');
            ?>
        </div>
    </section>
</div>
<?php
get_footer();
