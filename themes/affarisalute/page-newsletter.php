<?php
/**
 * /newsletter/ — "La lettera della direttrice": what it contains, the sign-up
 * form, and the latest issues (post type as_lettera) with a link to the archive.
 */
defined('ABSPATH') || exit;
get_header();
the_post();
$issues = post_type_exists('as_lettera') ? get_posts(['post_type' => 'as_lettera', 'posts_per_page' => 6, 'post_status' => 'publish']) : [];
$archive = post_type_exists('as_lettera') ? get_post_type_archive_link('as_lettera') : '';
?>
<div class="wrap">
    <div class="nlpage">
        <div>
            <header class="arch-head">
                <span class="kick">Newsletter settimanale</span>
                <h1>La lettera della direttrice</h1>
                <p class="dek"><?php echo esc_html(has_excerpt() ? get_the_excerpt() : 'Firmata da Angela Maurizi: uno studio da leggere, una domanda clinica aperta e una lettura per approfondire. In chiusura, Il punto Affari, curato dal redattore economico.'); ?></p>
            </header>
            <ol class="nlparts">
                <li><b>Uno studio da leggere</b><span>La ricerca della settimana spiegata in poche righe.</span></li>
                <li><b>Una domanda clinica aperta</b><span>Quello che la scienza non ha ancora chiarito.</span></li>
                <li><b>Una lettura per approfondire</b><span>Un articolo, un libro, una linea guida.</span></li>
                <li><b>Il punto Affari</b><span>Pensioni, polizze e welfare: le novità che contano per il portafoglio.</span></li>
            </ol>
            <?php if (trim(get_the_content()) !== '') : ?><div class="body"><?php the_content(); ?></div><?php endif; ?>
        </div>
        <div class="box mint big" id="iscrizione">
            <span class="k">Iscriviti</span>
            <p>Ogni settimana nella tua casella. Gratis, ti cancelli quando vuoi.</p>
            <?php ast_newsletter_form('pagina-newsletter'); ?>
        </div>
    </div>

    <section class="issues">
        <?php ast_sechead('I numeri usciti', $archive ?: ''); ?>
        <?php if ($issues) : ?>
        <ul class="issuelist"><?php foreach ($issues as $i) : $n = (int) get_post_meta($i->ID, 'as_numero', true); ?>
            <li><a href="<?php echo esc_url(get_permalink($i)); ?>"><span class="day"><b><?php echo esc_html(get_the_date('j', $i)); ?></b><span><?php echo esc_html(mb_strtoupper(get_the_date('M', $i))); ?></span></span><span class="txt"><?php if ($n) : ?><span class="lab">Numero <?php echo $n; ?></span><?php endif; ?><span class="t"><?php echo esc_html(get_the_title($i)); ?></span></span></a></li>
        <?php endforeach; ?></ul>
        <?php if ($archive) : ?><p><a class="more" href="<?php echo esc_url($archive); ?>">Tutto l’archivio ›</a></p><?php endif; ?>
        <?php else : ?>
        <p class="empty">Il primo numero è in arrivo.</p>
        <?php endif; ?>
    </section>
</div>
<?php
get_footer();
