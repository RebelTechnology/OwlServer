<?php
/**
 * Plugin Name: OWL OIDC Claims
 * Plugin URI:  https://github.com/RebelTechnology/OwlServer
 * Description: Makes WordPress an OpenID Connect provider for the standalone patch library
 *              (patches.rebeltech.org). Registers the patch-library client and adds the claims
 *              the new API reads to identify the user.
 * Version:     1.0.0
 * Author:      Rebel Technology
 * License:     WTFPL 2.0 http://www.wtfpl.net/
 *
 * CUTOVER ONLY. Do not deploy before the patch-library cutover (see OwlPatchLibrary docs/cutover.md).
 * This plugin has no effect until the "OpenID Connect Server" plugin (Automattic) is installed and
 * active and its RSA keys are configured; on its own it changes nothing about the live site.
 *
 * Depends on: OpenID Connect Server (https://wordpress.org/plugins/openid-connect-server/),
 *   which provides the `oidc_registered_clients` and `oidc_user_claims` filters used here.
 *
 * The API's OIDC contract (OwlPatchLibrary docs/api.md, "Authentication") is the source of truth
 * for the claim NAMES. The API reads, for the WordPress provider (OIDC_WORDPRESS_CLAIM_*):
 *   - wp_user_id : the WordPress user ID, a positive integer (required). Maps to users.wpUserId,
 *                  which author.wordpressId and starList.userId hold.
 *   - name       : the display name. The OpenID Connect Server plugin already returns the WordPress
 *                  display_name as `name`, so no mapping is needed for it; it is asserted here only
 *                  to be explicit and resilient to plugin changes.
 *   - wp_admin   : whether the user is a WordPress administrator. The API treats a truthy wp_admin
 *                  (or a `roles` claim containing "administrator") as isAdmin. isAdmin is decided
 *                  from these claims on every login and never from the client.
 *   - sub        : the subject. The OpenID Connect Server plugin sets this to the WordPress user_login
 *                  (not the numeric ID: that is wp_user_id).
 * The plugin returns the profile claims (name, wp_user_id, wp_admin) from the userinfo endpoint; the ID token
 * carries only sub and the standard claims. The API fetches userinfo when the ID token lacks wp_user_id.
 * If the API's claim names are reconfigured (OIDC_WORDPRESS_CLAIM_*), change the names below to match.
 */

defined('ABSPATH') or die('No script kiddies please!');

/**
 * Registers the patch-library site as an OIDC client of this WordPress install.
 *
 * Fill in client_id, secret and redirect_uri at cutover (docs/cutover.md): the redirect_uri is
 * <PUBLIC_BASE_URL>/api/login/callback, e.g. https://patches.rebeltech.org/api/login/callback.
 * Keep the secret out of version control; set it from a constant defined in wp-config.php.
 *
 * @param array $clients
 * @return array
 */
function owl_oidc_registered_clients($clients)
{
    $clients['owl-patch-library'] = array(
        'name'         => 'OWL Patch Library',
        'secret'       => defined('OWL_OIDC_CLIENT_SECRET') ? OWL_OIDC_CLIENT_SECRET : '',
        'redirect_uri' => defined('OWL_OIDC_REDIRECT_URI')
            ? OWL_OIDC_REDIRECT_URI
            : 'https://patches.rebeltech.org/api/login/callback',
        'grant_types'  => array('authorization_code'),
        'scope'        => 'openid profile email',
    );

    return $clients;
}

add_filter('oidc_registered_clients', 'owl_oidc_registered_clients');

/**
 * Lets every WordPress user sign in to the patch library, not only those who can edit posts.
 *
 * OpenID Connect Server refuses users without the capability returned by this filter, and its default is
 * `edit_posts`, which subscribers and shop customers (most accounts on rebeltech.org) do not have: they get
 * "You don't have permission to use OpenID Connect" and cannot log in to the patch library. `read` is held by
 * every role. The filter applies to every OIDC client of this site; the patch library is the only one.
 *
 * @return string
 */
function owl_oidc_minimal_capability()
{
    return 'read';
}

add_filter('oidc_minimal_capability', 'owl_oidc_minimal_capability');

/**
 * Adds the patch-library claims to the ID token / userinfo response.
 *
 * The filter receives the claims the plugin would otherwise return and the WP_User. wp_admin is
 * derived from the WordPress role here, on the server: it is never taken from the client. This is
 * the same contract the API enforces (docs/api.md: "isAdmin comes from the provider's claims only").
 *
 * @param array    $claims
 * @param \WP_User $user
 * @return array
 */
function owl_oidc_user_claims($claims, $user)
{
    if (!$user instanceof WP_User || !$user->ID) {
        return $claims;
    }

    // Required by the API: a positive integer WordPress user id. This is users.wpUserId.
    $claims['wp_user_id'] = (int) $user->ID;

    // Display name. The plugin already sets `name`; assert it so the contract does not depend on that.
    if (empty($claims['name'])) {
        $claims['name'] = $user->display_name;
    }

    // Administrator flag, read from the WordPress capability (not from any request input).
    $claims['wp_admin'] = user_can($user, 'manage_options');

    return $claims;
}

add_filter('oidc_user_claims', 'owl_oidc_user_claims', 10, 2);

// EOF
