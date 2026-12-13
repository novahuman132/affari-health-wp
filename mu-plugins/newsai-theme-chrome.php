<?php
/**
 * Plugin Name: NewsAI Theme Chrome Switch
 * Description: Lets a theme opt out of the Affari header chrome that other
 *   mu-plugins inject into every site — the skyline/marquee band
 *   (breaking-news-skyline.php), the TradingView stock tape (stock-ticker.php)
 *   the JS-injected Breaking / origin badges (article-priority-origin.php)
 *   the bilingual "Archivio <desk>" H1 rewrite (newsai-archive-seo.php)
 *   and the homepage tidy-up + its Google Fonts import (hide-empty-sections.php).
 *   Those were written for affari-custom, whose markup they target. A theme with its own design (Telekabul, Affari e Salute) declares
 *       add_theme_support('newsai-own-chrome');
 *   and draws its own equivalents. Themes that don't declare it see no change.
 */

defined('ABSPATH') || exit;

function newsai_theme_owns_chrome(): bool
{
    return current_theme_supports('newsai-own-chrome');
}
