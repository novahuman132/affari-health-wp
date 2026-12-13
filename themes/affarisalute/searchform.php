<?php defined('ABSPATH') || exit; ?>
<form role="search" method="get" class="searchform" action="<?php echo esc_url(home_url('/')); ?>">
    <?php $sid = 's-' . wp_unique_id(); ?>
    <label class="screen-reader-text" for="<?php echo esc_attr($sid); ?>">Cerca</label>
    <input id="<?php echo esc_attr($sid); ?>" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="Cerca studi, pensioni, paesi…">
    <button type="submit">Cerca</button>
</form>
