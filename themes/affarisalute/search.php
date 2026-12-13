<?php
defined('ABSPATH') || exit;
get_header();
?>
<div class="wrap">
    <header class="arch-head">
        <span class="kick">Ricerca</span>
        <h1><?php echo get_search_query() !== '' ? 'Risultati per “' . esc_html(get_search_query()) . '”' : 'Cerca'; ?></h1>
        <div class="searchbig"><?php get_search_form(); ?></div>
    </header>
    <div class="rows solo">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ast_row(get_post()); endwhile; ast_pagination(); else : ?>
        <p class="empty">Nessun risultato. Prova con un’altra parola.</p>
        <?php endif; ?>
    </div>
</div>
<?php
get_footer();
