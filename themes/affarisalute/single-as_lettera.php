<?php
/** One issue of La lettera della direttrice, as published in the archive. */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) : the_post(); $n = (int) get_post_meta(get_the_ID(), 'as_numero', true); $uid = (int) get_post_field('post_author'); ?>
<div class="wrap">
    <div class="artgrid">
    <article class="art letter">
        <header class="art-head">
            <div class="chips"><a class="chip strong" href="<?php echo esc_url((string) get_post_type_archive_link('as_lettera')); ?>">La lettera della direttrice<?php echo $n ? ' · n. ' . $n : ''; ?></a></div>
            <h1 class="h"><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?><p class="dek"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
            <div class="bybar"><span class="av"><?php echo ast_avatar($uid, 44); ?></span><div class="bylines"><p class="l1"><a class="au" href="<?php echo esc_url(get_author_posts_url($uid)); ?>"><?php the_author(); ?></a></p><p class="l2"><span><?php echo ast_time(get_post(), false); ?></span></p></div></div>
        </header>
        <div class="body"><?php the_content(); ?></div>
    </article>
    <aside class="art-side">
        <div class="box mint" id="iscrizione">
            <span class="k">Ricevila ogni settimana</span>
            <?php ast_newsletter_form('numero-newsletter', true); ?>
        </div>
        <?php $prev = get_posts(['post_type' => 'as_lettera', 'posts_per_page' => 5, 'exclude' => [get_the_ID()]]); if ($prev) : ?>
        <div class="box"><h2>Altri numeri</h2><ul class="alsoread"><?php foreach ($prev as $p) : ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html(get_the_title($p)); ?></a></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
    </aside>
    </div>
</div>
<?php endwhile;
get_footer();
