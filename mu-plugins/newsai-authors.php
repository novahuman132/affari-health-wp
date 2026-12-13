<?php
/*
Plugin Name: NewsAI Authors
Description: Local avatars for NewsAI-provisioned editorial authors and byline avatar on single posts.
*/

// REST-writable user meta holding the avatar URL, set by NewsAI at provisioning time.
add_action('init', function () {
    register_meta('user', 'newsai_avatar', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'sanitize_callback' => 'esc_url_raw',
        'auth_callback' => function () { return current_user_can('edit_users'); },
    ]);
    // Author-page fields (rendered by newsai-archive-seo.php). newsai_verified_person
    // marks a real, verified human byline: only those get schema.org Person /
    // ProfilePage markup. NewsAI sets it for contributors, never for desk personas.
    register_meta('user', 'newsai_verified_person', [
        'type' => 'boolean',
        'single' => true,
        'default' => false,
        'show_in_rest' => true,
        'auth_callback' => function () { return current_user_can('edit_users'); },
    ]);
    register_meta('user', 'newsai_job_title', [
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'sanitize_callback' => 'sanitize_text_field',
        'auth_callback' => function () { return current_user_can('edit_users'); },
    ]);
    // Per-language bio and job title, written by the editors (wp-admin, or REST
    // from NewsAI). Each one overrides the automatic translation of WordPress's
    // own "Biographical Info" / the job title above for that language.
    foreach (['newsai_bio_it', 'newsai_bio_en'] as $key) {
        register_meta('user', $key, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_textarea_field',
            'auth_callback' => function () { return current_user_can('edit_users'); },
        ]);
    }
    foreach (['newsai_job_title_it', 'newsai_job_title_en'] as $key) {
        register_meta('user', $key, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback' => function () { return current_user_can('edit_users'); },
        ]);
    }
    register_meta('user', 'newsai_social_links', [
        'type' => 'array',
        'single' => true,
        'default' => [],
        'show_in_rest' => ['schema' => ['type' => 'array', 'items' => ['type' => 'string', 'format' => 'uri']]],
        'sanitize_callback' => function ($links) {
            return array_values(array_filter(array_map('esc_url_raw', (array) $links)));
        },
        'auth_callback' => function () { return current_user_can('edit_users'); },
    ]);
});

// wp-admin profile screen: the author-page fields, editable by user managers.
// (Bio is WordPress's own "Biographical Info" field on the same screen.)
$newsai_author_fields = function ($user) {
    if (!current_user_can('edit_users')) {
        return;
    }
    $links = get_user_meta($user->ID, 'newsai_social_links', true);
    ?>
    <h2>Author page</h2>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="newsai_verified_person">Verified person</label></th>
            <td><label><input type="checkbox" name="newsai_verified_person" id="newsai_verified_person" value="1" <?php checked((bool) get_user_meta($user->ID, 'newsai_verified_person', true)); ?>>
                A real, verified journalist. Enables schema.org Person markup — never tick for NewsAI desk personas.</label></td>
        </tr>
        <tr>
            <th><label for="newsai_job_title">Job title</label></th>
            <td><input type="text" class="regular-text" name="newsai_job_title" id="newsai_job_title" value="<?php echo esc_attr(get_user_meta($user->ID, 'newsai_job_title', true)); ?>"></td>
        </tr>
        <tr>
            <th><label for="newsai_bio_it">Bio (Italiano)</label></th>
            <td><textarea name="newsai_bio_it" id="newsai_bio_it" rows="5" class="large-text"><?php echo esc_textarea((string) get_user_meta($user->ID, 'newsai_bio_it', true)); ?></textarea></td>
        </tr>
        <tr>
            <th><label for="newsai_bio_en">Bio (English)</label></th>
            <td><textarea name="newsai_bio_en" id="newsai_bio_en" rows="5" class="large-text"><?php echo esc_textarea((string) get_user_meta($user->ID, 'newsai_bio_en', true)); ?></textarea>
                <p class="description">Shown on the author page in the reader's language (EN/IT switch). Each one replaces the automatic translation of "Biographical Info" for that language. The author page stays out of Google until it has a bio.</p></td>
        </tr>
        <tr>
            <th><label for="newsai_job_title_it">Job title (Italiano)</label></th>
            <td><input type="text" class="regular-text" name="newsai_job_title_it" id="newsai_job_title_it" value="<?php echo esc_attr((string) get_user_meta($user->ID, 'newsai_job_title_it', true)); ?>"></td>
        </tr>
        <tr>
            <th><label for="newsai_job_title_en">Job title (English)</label></th>
            <td><input type="text" class="regular-text" name="newsai_job_title_en" id="newsai_job_title_en" value="<?php echo esc_attr((string) get_user_meta($user->ID, 'newsai_job_title_en', true)); ?>"></td>
        </tr>
        <tr>
            <th><label for="newsai_social_links">Profile links</label></th>
            <td><textarea name="newsai_social_links" id="newsai_social_links" rows="3" class="large-text code"><?php echo esc_textarea(implode("\n", is_array($links) ? $links : [])); ?></textarea>
                <p class="description">One URL per line (LinkedIn, X, personal site).</p></td>
        </tr>
    </table>
    <?php
};
add_action('show_user_profile', $newsai_author_fields);
add_action('edit_user_profile', $newsai_author_fields);

$newsai_author_fields_save = function ($user_id) {
    if (!current_user_can('edit_users') || !isset($_POST['newsai_job_title'])) {
        return;
    }
    update_user_meta($user_id, 'newsai_verified_person', !empty($_POST['newsai_verified_person']));
    update_user_meta($user_id, 'newsai_job_title', sanitize_text_field(wp_unslash($_POST['newsai_job_title'])));
    foreach (['newsai_bio_it', 'newsai_bio_en'] as $key) {
        update_user_meta($user_id, $key, sanitize_textarea_field(wp_unslash($_POST[$key] ?? '')));
    }
    foreach (['newsai_job_title_it', 'newsai_job_title_en'] as $key) {
        update_user_meta($user_id, $key, sanitize_text_field(wp_unslash($_POST[$key] ?? '')));
    }
    $lines = preg_split('/\R/', (string) wp_unslash($_POST['newsai_social_links'] ?? ''));
    update_user_meta($user_id, 'newsai_social_links', array_values(array_filter(array_map('esc_url_raw', array_map('trim', $lines)))));
};
add_action('personal_options_update', $newsai_author_fields_save);
add_action('edit_user_profile_update', $newsai_author_fields_save);

/**
 * An author's bio and job title in each language, for the author page.
 *
 * Per language, first match wins: the editors' field (newsai_bio_it/_en,
 * newsai_job_title_it/_en); WordPress's "Biographical Info" / the job title
 * when written in that language; their saved automatic translation
 * (newsai-article-i18n.php); else the other language's text, so a one-language
 * bio still shows in both. Empty strings when the author has no bio at all.
 *
 * @return array{bio: array{en: string, it: string}, job: array{en: string, it: string}}
 */
function newsai_author_texts(int $user_id): array
{
    $legacy_bio = trim((string) get_user_meta($user_id, 'description', true));
    $legacy_job = trim((string) get_user_meta($user_id, 'newsai_job_title', true));
    $legacy_lang = (string) get_user_meta($user_id, 'newsai_bio_lang', true);
    $alt = function_exists('newsai_article_i18n_user_bio') ? newsai_article_i18n_user_bio($user_id) : null;

    $out = ['bio' => ['en' => '', 'it' => ''], 'job' => ['en' => '', 'it' => '']];
    foreach (['it', 'en'] as $lang) {
        $bio = trim((string) get_user_meta($user_id, 'newsai_bio_' . $lang, true));
        $job = trim((string) get_user_meta($user_id, 'newsai_job_title_' . $lang, true));
        if ($bio === '' && $legacy_bio !== '') {
            if ($alt && $alt['lang'] === $lang) {
                $bio = $legacy_bio;
            } elseif ($alt && $alt['alt_lang'] === $lang) {
                $bio = $alt['alt_bio'];
            } elseif (!$alt && $legacy_lang === $lang) {
                $bio = $legacy_bio;
            }
        }
        if ($job === '' && $legacy_job !== '') {
            if ($alt && $alt['lang'] === $lang) {
                $job = $legacy_job;
            } elseif ($alt && $alt['alt_lang'] === $lang && $alt['alt_job'] !== '') {
                $job = $alt['alt_job'];
            } elseif (!$alt && $legacy_lang === $lang) {
                $job = $legacy_job;
            }
        }
        $out['bio'][$lang] = $bio;
        $out['job'][$lang] = $job;
    }
    foreach (['bio', 'job'] as $field) {
        $legacy = $field === 'bio' ? $legacy_bio : $legacy_job;
        if ($out[$field]['it'] === '' && $out[$field]['en'] === '') {
            $out[$field]['it'] = $out[$field]['en'] = $legacy; // language unknown: same text for both
        } elseif ($out[$field]['it'] === '') {
            $out[$field]['it'] = $out[$field]['en'];
        } elseif ($out[$field]['en'] === '') {
            $out[$field]['en'] = $out[$field]['it'];
        }
    }
    return $out;
}

function newsai_author_has_bio(int $user_id): bool
{
    $t = newsai_author_texts($user_id);
    return $t['bio']['it'] !== '' || $t['bio']['en'] !== '';
}

// Serve the local avatar (all sizes) for users that have one; others keep Gravatar behavior.
add_filter('pre_get_avatar_data', function ($args, $id_or_email) {
    $user = false;
    if (is_numeric($id_or_email)) {
        $user = get_user_by('id', (int) $id_or_email);
    } elseif ($id_or_email instanceof WP_User) {
        $user = $id_or_email;
    } elseif ($id_or_email instanceof WP_Post) {
        $user = get_user_by('id', (int) $id_or_email->post_author);
    } elseif ($id_or_email instanceof WP_Comment && $id_or_email->user_id) {
        $user = get_user_by('id', (int) $id_or_email->user_id);
    } elseif (is_string($id_or_email)) {
        $user = get_user_by('email', $id_or_email);
    }
    if ($user) {
        $url = get_user_meta($user->ID, 'newsai_avatar', true);
        if ($url) {
            $args['url'] = $url;
            $args['found_avatar'] = true;
        }
    }
    return $args;
}, 10, 2);

// Single-post byline: prepend the author's avatar before the author link in the meta line.
// Only for authors with a local avatar, so demo/admin posts are untouched.
add_action('wp_footer', function () {
    if (!is_single()) {
        return;
    }
    $author_id = (int) get_post_field('post_author', get_queried_object_id());
    if (!$author_id || !get_user_meta($author_id, 'newsai_avatar', true)) {
        return;
    }
    $url = esc_url(get_avatar_url($author_id, ['size' => 96]));
    ?>
    <style>.aa-byline-avatar{width:28px;height:28px;border-radius:50%;object-fit:cover;vertical-align:-8px;margin-right:6px;display:inline-block}</style>
    <script>
    (function () {
        var a = document.querySelector('article a[href*="/author/"], .uk-article a[href*="/author/"], a[href*="/author/"]');
        if (!a || a.querySelector('img')) return;
        var img = document.createElement('img');
        img.className = 'aa-byline-avatar';
        img.src = <?php echo json_encode($url); ?>;
        img.alt = a.textContent;
        a.parentNode.insertBefore(img, a);
    })();
    </script>
    <?php
});
