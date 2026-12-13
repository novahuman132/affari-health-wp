<?php
/**
 * Plugin Name: NewsAI WebP
 * Description: Serves every JPEG/PNG image size as WebP, the way YOOtheme did on
 *              AA, independent of the theme.
 *                • A WebP copy is written next to each file: cover-1-768x512.jpg
 *                  gets cover-1-768x512.jpg.webp. The originals, their URLs and
 *                  the attachment metadata are never touched.
 *                • New uploads get their copies automatically; existing media is
 *                  backfilled with `wp newsai-webp generate` (run once per site).
 *                • On the front end only the srcset candidates are swapped for
 *                  their WebP copies, and only where the copy exists. `src` stays
 *                  the original (what Google Images indexes, the fallback for
 *                  browsers without srcset), and og:image / feeds / wp-admin are
 *                  unchanged.
 */

defined('ABSPATH') || exit;

const NEWSAI_WEBP_QUALITY = 82;

/** WebP sibling path/URL for an image file path/URL. */
function newsai_webp_sibling(string $path_or_url): string
{
    return $path_or_url . '.webp';
}

function newsai_webp_is_source(string $file): bool
{
    return (bool) preg_match('/\.(jpe?g|png)$/i', $file);
}

/**
 * Writes the WebP copy of one file. Skips when the copy is already newer than
 * the source. Returns true when a copy exists afterwards.
 */
function newsai_webp_make(string $file): bool
{
    if (!newsai_webp_is_source($file) || !is_readable($file)) {
        return false;
    }
    $dest = newsai_webp_sibling($file);
    if (is_file($dest) && filemtime($dest) >= filemtime($file)) {
        return true;
    }
    $editor = wp_get_image_editor($file);
    if (is_wp_error($editor)) {
        return false;
    }
    $editor->set_quality(NEWSAI_WEBP_QUALITY);
    $saved = $editor->save($dest, 'image/webp');
    if (is_wp_error($saved)) {
        return false;
    }
    // WP_Image_Editor may rename the output; keep the sibling name exact.
    if (!empty($saved['path']) && $saved['path'] !== $dest && is_file($saved['path'])) {
        rename($saved['path'], $dest);
    }
    clearstatcache(true, $dest);
    // A copy that failed (GD writes 0 bytes for palette PNGs) or is not
    // smaller than the source is useless — drop it; srcset keeps the original.
    if (is_file($dest) && (filesize($dest) === 0 || filesize($dest) >= filesize($file))) {
        wp_delete_file($dest);
    }
    return is_file($dest);
}

/**
 * Every file of an attachment that should get a copy: the original (and the
 * pre-scaling original, when WP scaled a big upload) plus each sub-size.
 *
 * @return string[] absolute paths
 */
function newsai_webp_attachment_files(int $attachment_id, ?array $meta = null): array
{
    $meta = $meta ?? wp_get_attachment_metadata($attachment_id);
    $file = get_attached_file($attachment_id);
    if (!$file || !is_array($meta)) {
        return [];
    }
    $dir   = trailingslashit(dirname($file));
    $files = [$file];
    if (!empty($meta['original_image'])) {
        $files[] = $dir . $meta['original_image'];
    }
    foreach ((array) ($meta['sizes'] ?? []) as $size) {
        if (!empty($size['file'])) {
            $files[] = $dir . $size['file'];
        }
    }
    return array_values(array_unique(array_filter($files, 'newsai_webp_is_source')));
}

/** @return array{made:int,files:int} */
function newsai_webp_generate_for(int $attachment_id, ?array $meta = null): array
{
    $files = newsai_webp_attachment_files($attachment_id, $meta);
    $made  = 0;
    foreach ($files as $f) {
        $made += newsai_webp_make($f) ? 1 : 0;
    }
    return ['made' => $made, 'files' => count($files)];
}

// New uploads (and `wp media regenerate`): runs after WP wrote the sub-sizes.
add_filter('wp_generate_attachment_metadata', function ($meta, $attachment_id) {
    if (is_array($meta) && wp_attachment_is_image($attachment_id)) {
        newsai_webp_generate_for((int) $attachment_id, $meta);
    }
    return $meta;
}, 20, 2);

// Deleting an attachment removes its copies too (WP only knows its own files).
add_action('delete_attachment', function ($attachment_id) {
    foreach (newsai_webp_attachment_files((int) $attachment_id) as $f) {
        $webp = newsai_webp_sibling($f);
        if (is_file($webp)) {
            wp_delete_file($webp);
        }
    }
});

/**
 * Front end: point each srcset candidate at its WebP copy when it exists.
 * Covers wp_get_attachment_image() (the_post_thumbnail, the theme's cards) and
 * images inside post content, which WP runs through the same srcset code.
 */
add_filter('wp_calculate_image_srcset', function ($sources, $size_array, $image_src, $image_meta, $attachment_id) {
    if (!is_array($sources) || is_admin() || is_feed() || wp_doing_ajax()
        || (defined('REST_REQUEST') && REST_REQUEST)) {
        return $sources;
    }
    $uploads = wp_get_upload_dir();
    $baseurl = set_url_scheme($uploads['baseurl']);
    foreach ($sources as $w => $src) {
        $url = set_url_scheme($src['url']);
        if (!newsai_webp_is_source($url) || !str_starts_with($url, $baseurl)) {
            continue;
        }
        $path = $uploads['basedir'] . substr($url, strlen($baseurl));
        if (is_file(newsai_webp_sibling($path))) {
            $sources[$w]['url'] = newsai_webp_sibling($src['url']);
        }
    }
    return $sources;
}, 10, 5);

if (defined('WP_CLI') && WP_CLI) {
    /**
     * Backfill WebP copies for existing media.
     *
     * ## OPTIONS
     *
     * [--dry-run]
     * : Count what would be written, write nothing.
     *
     * [--ids=<ids>]
     * : Comma-separated attachment IDs (default: every JPEG/PNG attachment).
     *
     * ## EXAMPLES
     *
     *     wp newsai-webp generate --dry-run
     *     wp newsai-webp generate
     */
    WP_CLI::add_command('newsai-webp generate', function ($args, $assoc) {
        $dry = !empty($assoc['dry-run']);
        $ids = !empty($assoc['ids'])
            ? array_map('intval', explode(',', $assoc['ids']))
            : get_posts([
                'post_type'      => 'attachment',
                'post_status'    => 'inherit',
                'post_mime_type' => ['image/jpeg', 'image/png'],
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ]);
        $files = $made = $missing = 0;
        foreach ($ids as $id) {
            $list = newsai_webp_attachment_files($id);
            foreach ($list as $f) {
                $files++;
                if (!is_readable($f)) {
                    $missing++;
                    continue;
                }
                if ($dry) {
                    continue;
                }
                $made += newsai_webp_make($f) ? 1 : 0;
            }
        }
        WP_CLI::success(sprintf(
            '%d attachments, %d files, %d source files missing on disk, %s',
            count($ids), $files, $missing,
            $dry ? 'dry run: nothing written' : "$made WebP copies present"
        ));
    });
}
