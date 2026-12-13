<?php
defined('ABSPATH') || exit;
get_header();
?>
<div class="wrap">
    <header class="arch-head"><span class="kick">Errore 404</span><h1>Questa pagina non esiste</h1><p class="dek">Forse è stata spostata. Prova a cercare o torna alla <a href="<?php echo esc_url(home_url('/')); ?>">home</a>.</p><div class="searchbig"><?php get_search_form(); ?></div></header>
</div>
<?php
get_footer();
