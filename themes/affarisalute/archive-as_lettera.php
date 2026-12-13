<?php
/** /newsletter/archivio/ — all the issues of La lettera della direttrice. */
defined('ABSPATH') || exit;
get_header();
?>
<div class="wrap">
    <header class="arch-head">
        <a class="kick" href="<?php echo esc_url(ast_page_url('newsletter')); ?>">Newsletter</a>
        <h1>La lettera della direttrice — archivio</h1>
        <p class="dek">Tutti i numeri usciti. <a href="<?php echo esc_url(ast_page_url('newsletter')); ?>#iscrizione">Iscriviti</a> per riceverla ogni settimana.</p>
    </header>
    <?php if (have_posts()) : ?>
    <ul class="issuelist wide"><?php while (have_posts()) : the_post(); $n = (int) get_post_meta(get_the_ID(), 'as_numero', true); ?>
        <li><a href="<?php the_permalink(); ?>"><span class="day"><b><?php echo esc_html(get_the_date('j')); ?></b><span><?php echo esc_html(mb_strtoupper(get_the_date('M Y'))); ?></span></span><span class="txt"><?php if ($n) : ?><span class="lab">Numero <?php echo $n; ?></span><?php endif; ?><span class="t"><?php the_title(); ?></span><?php if (has_excerpt()) : ?><span class="d"><?php echo esc_html(get_the_excerpt()); ?></span><?php endif; ?></span></a></li>
    <?php endwhile; ?></ul>
    <?php ast_pagination(); else : ?>
    <p class="empty">Il primo numero è in arrivo.</p>
    <?php endif; ?>
</div>
<?php
get_footer();
