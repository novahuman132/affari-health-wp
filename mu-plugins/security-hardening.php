<?php
/**
 * Plugin Name: Security Hardening
 * Description: Stops anonymous user enumeration. Logged-out visitors can no
 *              longer list accounts through the REST API (/wp/v2/users) or map
 *              user IDs to login slugs through ?author=N. Authenticated requests
 *              are untouched — NewsAI provisions authors over REST with an
 *              application password, so it keeps full access. Author archive
 *              pages (/author/<slug>/) stay public: bylines link to them.
 */

defined('ABSPATH') || exit;

add_filter('rest_endpoints', function (array $endpoints): array {
    if (is_user_logged_in()) {
        return $endpoints;
    }
    foreach (array_keys($endpoints) as $route) {
        if (preg_match('#^/wp/v2/users(?:/|$)#', $route)) {
            unset($endpoints[$route]);
        }
    }
    return $endpoints;
});

// ?author=N resolves to the numeric author query var, which core then 301s to
// /author/<login-slug>/ — a free ID→username lookup. Answer it with a 404 instead.
add_filter('request', function (array $query_vars): array {
    if (is_admin() || !isset($_GET['author']) || is_user_logged_in()) {
        return $query_vars;
    }
    return ['error' => '404'];
});
