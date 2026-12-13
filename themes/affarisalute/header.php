<?php
/**
 * Header as in the publisher's draft: thin top bar (topic pills, newsletter
 * line, newsletter button — no "Accedi"/"Abbonati": access is free), then the
 * logo and the six-item menu with search and the mobile menu button.
 */
defined('ABSPATH') || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main">Vai al contenuto</a>
<div class="topbar"><div class="wrap">
    <nav class="topics" aria-label="Temi">
        <svg class="trend" width="16" height="10" viewBox="0 0 16 10" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M1 9l4.5-4.5 3 3L15 1M10.5 1H15v4.5"/></svg>
        <?php
        if (has_nav_menu('topics')) {
            wp_nav_menu(['theme_location' => 'topics', 'container' => false, 'depth' => 1]);
        } else {
            ast_topics_fallback();
        }
        ?>
    </nav>
    <?php if (ast_newsletter_on()) : ?>
    <p class="nlline"><a href="<?php echo esc_url(ast_page_url('newsletter')); ?>#iscrizione">La lettera della direttrice esce ogni settimana. <svg width="14" height="10" viewBox="0 0 14 10" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M0 5h12.5M8.5 1l4 4-4 4"/></svg></a></p>
    <div class="tlinks">
        <a class="tl" href="<?php echo esc_url(ast_page_url('newsletter')); ?>">Newsletter</a>
        <a class="tl fill" href="<?php echo esc_url(ast_page_url('newsletter')); ?>#iscrizione">Iscriviti</a>
    </div>
    <?php endif; ?>
</div></div>
<header class="site-header">
    <div class="wrap hbar">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name') . ', home'); ?>"><?php ast_logo(); ?><span class="tagline"><?php echo esc_html(get_bloginfo('description') ?: 'Vivere a lungo, in salute e con i conti in ordine'); ?></span></a>
        <nav class="mainnav" id="mainnav" aria-label="Sezioni">
            <?php
            if (has_nav_menu('primary')) {
                wp_nav_menu(['theme_location' => 'primary', 'container' => false, 'depth' => 2, 'menu_class' => 'menu']);
            } else {
                ast_nav_fallback();
            }
            ?>
        </nav>
        <div class="tools">
            <button type="button" class="ico" data-toggle="search" aria-controls="hsearch" aria-expanded="false" aria-label="Cerca"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg></button>
            <button type="button" class="ico burger" data-toggle="menu" aria-controls="mainnav" aria-expanded="false" aria-label="Menu"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
        </div>
    </div>
    <div class="hsearch" id="hsearch" hidden><div class="wrap"><?php get_search_form(); ?></div></div>
</header>
<main id="main">
