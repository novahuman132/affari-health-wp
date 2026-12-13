<?php
/**
 * Author page — every author has one (Enea's brief). Photo or initials, role,
 * bio, links; AI authors are declared as such. Lists the author's articles
 * and, for reviewers (e.g. the scientific director), the articles they reviewed.
 */
defined('ABSPATH') || exit;
get_header();

$u = get_queried_object();
if (!$u instanceof WP_User) {
    $u = get_userdata((int) get_query_var('author'));
}
$GLOBALS['newsai_archive_intro_done'] = true;
$uid   = $u ? (int) $u->ID : 0;
$is_ai = ast_is_ai_author($uid);
$bio   = $uid ? trim((string) (get_user_meta($uid, 'newsai_bio_it', true) ?: get_the_author_meta('description', $uid))) : '';
$links = ($uid && function_exists('newsai_archive_author_links')) ? newsai_archive_author_links($uid) : [];
$paged = max(1, (int) get_query_var('paged'));
$reviewed = ($uid && $paged === 1) ? ast_posts(['posts_per_page' => 6, 'meta_query' => [['key' => 'as_revisore', 'value' => (string) $uid]]]) : [];
?>
<div class="wrap">
    <header class="arch-head person">
        <?php echo ast_avatar($uid, 112); ?>
        <div>
            <span class="kick"><?php echo $is_ai ? 'Redattore AI' : 'Autore'; ?></span>
            <h1><?php echo esc_html($u ? $u->display_name : ''); ?></h1>
            <?php if ($j = ast_job_title($uid)) : ?><p class="job"><?php echo esc_html($j); ?></p><?php endif; ?>
            <?php if ($bio !== '') : ?><div class="desc"><?php echo wpautop(esc_html($bio)); ?></div><?php endif; ?>
            <?php if ($is_ai) : ?><p class="ainote">Firma AI: seleziona, traduce e sintetizza notizie dalle fonti indicate in ogni articolo, con MediaForce. Non conduce interviste e non riferisce esperienze dirette.</p><?php endif; ?>
            <?php if ($links) : ?><p class="links"><?php foreach ($links as $l) : ?><a href="<?php echo esc_url(is_array($l) ? ($l['url'] ?? '') : $l); ?>" rel="me noopener" target="_blank"><?php echo esc_html(is_array($l) ? ($l['label'] ?? wp_parse_url($l['url'] ?? '', PHP_URL_HOST)) : wp_parse_url($l, PHP_URL_HOST)); ?></a><?php endforeach; ?></p><?php endif; ?>
        </div>
    </header>

    <div class="cols">
        <div class="rows">
            <?php ast_sechead('Articoli'); ?>
            <?php if (have_posts()) : while (have_posts()) : the_post(); ast_row(get_post()); endwhile; ast_pagination(); else : ?>
            <p class="empty">Nessun articolo firmato per ora.</p>
            <?php endif; ?>
        </div>
        <aside class="col-side">
            <?php if ($reviewed) : ?>
            <?php ast_sechead('Articoli rivisti'); ?>
            <ul class="minis"><?php foreach ($reviewed as $p) { ast_mini($p); } ?></ul>
            <?php endif; ?>
            <?php if (ast_newsletter_on()) : ?>
            <div class="box mint">
                <span class="k">La lettera della direttrice</span>
                <p>Ogni settimana, gratis.</p>
                <?php ast_newsletter_form('autore', true); ?>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php
get_footer();
