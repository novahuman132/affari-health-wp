<?php
/**
 * Footer (petrol): logo + tagline, masthead (direction, publisher,
 * registration), rubriche, the publication's pages, AI note.
 */
defined('ABSPATH') || exit;
?>
</main>
<footer class="site-footer">
    <div class="wrap">
        <div class="fcols">
            <div class="fbrand">
                <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="Home"><?php ast_logo('footer'); ?></a>
                <p><?php echo esc_html(get_bloginfo('description') ?: 'Vivere a lungo, in salute e con i conti in ordine'); ?> · Affari Global Industry Network</p>
            </div>
            <div class="ger">
                <?php foreach (ast_gerenza_lines() as $line) : ?><p><?php echo esc_html($line); ?></p><?php endforeach; ?>
                <?php if (!get_option('as_registrazione') && !get_option('as_gerenza')) : ?><p>Registrazione in Tribunale in corso</p><?php endif; ?>
            </div>
            <div>
                <h4>Medicina</h4>
                <ul><?php foreach (ast_desks(AST_MEDICINA) as $t) : ?><li><a href="<?php echo esc_url(get_category_link($t)); ?>"><?php echo esc_html(ast_name($t)); ?></a></li><?php endforeach; ?></ul>
            </div>
            <div>
                <h4>Affari</h4>
                <ul><?php foreach (ast_desks(AST_AFFARI) as $t) : ?><li><a href="<?php echo esc_url(get_category_link($t)); ?>"><?php echo esc_html(ast_name($t)); ?></a></li><?php endforeach; ?></ul>
            </div>
            <div>
                <h4>Affari e Salute</h4>
                <?php
                if (has_nav_menu('footer')) {
                    wp_nav_menu(['theme_location' => 'footer', 'container' => false, 'depth' => 1]);
                } else {
                    echo '<ul>';
                    foreach ([
                        'chi-siamo' => 'Chi siamo', 'comitato-scientifico' => 'Comitato scientifico', 'metodo-e-fonti' => 'Metodo e fonti',
                        'correzioni' => 'Correzioni', 'newsletter' => 'Newsletter', 'healthspan-lab' => 'Healthspan Lab', 'contatti' => 'Contatti',
                        'privacy-policy' => 'Privacy', 'cookie-policy' => 'Cookie',
                    ] as $slug => $label) {
                        if (ast_page($slug) && ($slug !== 'newsletter' || ast_newsletter_on())) {
                            printf('<li><a href="%s">%s</a></li>', esc_url(home_url('/' . $slug . '/')), esc_html($label));
                        }
                    }
                    echo '</ul>';
                }
                ?>
            </div>
        </div>
        <div class="fnote">
            <p><?php echo esc_html(trim((string) get_option('as_ai_footer_note')) ?: 'Gli articoli firmati da redattori AI sono tradotti e sintetizzati con MediaForce a partire dalle fonti indicate in ciascun articolo. I contenuti di Affari e Salute hanno scopo informativo e non sostituiscono il parere del proprio medico.'); ?></p>
            <p>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?> — Healthspan</p>
        </div>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
