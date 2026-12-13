<?php
/**
 * Plain pages (Chi siamo, Comitato scientifico, Metodo e fonti, legal…).
 * Children of /healthspan-lab/ are the tool placeholders: they get the
 * "in arrivo" box with the privacy commitments of the first version.
 */
defined('ABSPATH') || exit;
get_header();

while (have_posts()) :
    the_post();
    $post   = get_post();
    $parent = $post->post_parent ? get_post($post->post_parent) : null;
    $is_lab = $parent && $parent->post_name === 'healthspan-lab';
?>
<div class="wrap">
    <article class="page<?php echo $is_lab ? ' labtool' : ''; ?>">
        <header class="arch-head">
            <?php if ($parent) : ?><a class="kick" href="<?php echo esc_url(get_permalink($parent)); ?>"><?php echo esc_html(get_the_title($parent)); ?></a><?php endif; ?>
            <h1><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?><p class="dek"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
        </header>
        <?php if ($is_lab) : ?>
        <div class="soon">
            <span class="k">In arrivo</span>
            <p>Questo strumento è in preparazione. La prima versione funzionerà così:</p>
            <ul>
                <li>nessun account e nessuna registrazione;</li>
                <li>le risposte restano nel tuo browser: non conserviamo nessun dato;</li>
                <li>nessun dato viene passato a strumenti pubblicitari o di profilazione.</li>
            </ul>
            <?php if (ast_newsletter_on()) : ?><p>Vuoi sapere quando è pronto? <a href="<?php echo esc_url(ast_page_url('newsletter')); ?>#iscrizione">Iscriviti alla lettera della direttrice</a>.</p><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="body"><?php the_content(); ?></div>
    </article>
</div>
<?php
endwhile;
get_footer();
