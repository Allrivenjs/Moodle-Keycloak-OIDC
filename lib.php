<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Library hooks.
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Re-provision the Keycloak issuer whenever the plugin settings are saved.
 *
 * Wired via admin_setting->set_updatedcallback in settings? Moodle calls the
 * function named here after any of this plugin's settings change. We keep it
 * tolerant: a misconfiguration (e.g. blank secret mid-edit) only logs, never
 * blocks saving.
 */
function local_adipakeycloak_settings_updated(): void {
    $cfg = \local_adipakeycloak\provisioner::config_from_settings();
    if (empty($cfg['baseurl']) || empty($cfg['realm']) || empty($cfg['clientid']) || empty($cfg['clientsecret'])) {
        // Not fully configured yet — skip silently.
        return;
    }
    try {
        \local_adipakeycloak\provisioner::apply($cfg);
    } catch (\Throwable $e) {
        debugging('local_adipakeycloak provisioning failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }
}

/**
 * Federated (single) logout with Keycloak.
 *
 * The core `auth_oauth2` engine only destroys the local Moodle session on
 * logout — it never contacts Keycloak's `end_session_endpoint`, so the SSO
 * session at the realm stays alive (and any other app on the same realm, e.g.
 * the WordPress site, would silently re-authenticate). This hook closes that
 * gap without patching core or swapping the auth engine.
 *
 * Fired on every request via `get_plugins_with_function('after_config')`
 * (lib/setup.php), right after the session is started and `$USER` is set up.
 * We act only on `/login/logout.php`, for any authenticated non-admin user, and
 * only with a valid sesskey (so core still renders its own confirmation page for
 * unauthenticated/forged hits). We tear down the Moodle session first, then hand
 * the browser to Keycloak's RP-Initiated logout.
 *
 * Why not gate on `$USER->auth === 'oauth2'`: in the ADIPA topology the aula
 * login is delegated to WordPress (`$CFG->alternateloginurl`), so users arrive
 * through the WordPress→bridge SSO handoff and are provisioned with
 * `auth=manual` — yet they DO hold a live Keycloak SSO session (they signed in
 * to WP via Keycloak). Gating on the oauth2 engine would skip every real user.
 * We instead skip only site admins, to preserve emergency local login if
 * Keycloak is unreachable.
 *
 * Note on UX: core auth_oauth2 never stores the OIDC `id_token`, so we cannot
 * pass `id_token_hint`. Keycloak (>= 18) therefore shows a one-click logout
 * confirmation page. For a fully silent logout the engine would need to be
 * `auth_oidc` (which persists the id_token). See README → "Logout federado".
 */
function local_adipakeycloak_after_config(): void {
    global $CFG;

    // Never interfere with non-interactive entry points or during install/upgrade.
    if (CLI_SCRIPT
            || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)
            || (defined('WS_SERVER') && WS_SERVER)
            || (defined('PHPUNIT_TEST') && PHPUNIT_TEST)
            || during_initial_install()
            || !empty($CFG->upgraderunning)) {
        return;
    }

    // Feature flag (on by default once a logout endpoint is provisioned).
    if (!get_config('local_adipakeycloak', 'kc_logout_enabled')) {
        return;
    }

    // Only the core logout endpoint.
    $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    if (substr($script, -strlen('/login/logout.php')) !== '/login/logout.php') {
        return;
    }

    // Every authenticated, non-guest user reaches the aula with a live Keycloak
    // SSO session (directly via the OAuth2 button, or via the WordPress bridge
    // handoff — those carry auth=manual), so we federate their logout. Site
    // admins are left to the normal Moodle-only logout to preserve emergency
    // local access if Keycloak is down.
    if (!isloggedin() || isguestuser() || is_siteadmin()) {
        return;
    }

    // Mirror core's CSRF protection: act only on a valid sesskey. Otherwise let
    // core render its own logout confirmation page (and re-enter here on submit).
    if (!confirm_sesskey(optional_param('sesskey', '', PARAM_RAW))) {
        return;
    }

    // --- Preferred path: delegate the federated logout downstream ----------
    //
    // In a WordPress-fronted deployment the cleanest single-logout is to hand
    // off to the WP coordinated-logout endpoint (e.g.
    // https://adipa.mx/sesion/logout-moodle): it closes the WP session and then
    // performs a *silent* Keycloak RP-Initiated logout, because WP holds the
    // user's id_token (id_token_hint → no Keycloak confirmation page). We just
    // tear down the Moodle session and send the browser there. No Keycloak
    // config or client changes needed.
    $delegate = trim((string) get_config('local_adipakeycloak', 'kc_logout_delegate_url'));
    if ($delegate !== '') {
        require_logout();
        redirect($delegate);
    }

    // --- Fallback: RP-Initiated logout straight against Keycloak ------------
    //
    // For deployments without a WP front (or no delegate configured). Needs the
    // full issuer config. Without an id_token_hint (auth_oauth2 never stores it)
    // Keycloak shows a one-click confirmation page.
    $cfg = \local_adipakeycloak\provisioner::config_from_settings();
    if (empty($cfg['baseurl']) || empty($cfg['realm']) || empty($cfg['clientid'])) {
        return; // Not configured — fall through to the normal Moodle logout.
    }
    $endpoints = \local_adipakeycloak\provisioner::endpoints($cfg['baseurl'], $cfg['realm']);
    $endsession = $endpoints['end_session_endpoint'] ?? '';
    if ($endsession === '') {
        return;
    }

    // Where Keycloak sends the browser after killing the SSO session. Defaults
    // to the aula home. Must be whitelisted in the client's "Valid post logout
    // redirect URIs".
    $postlogout = trim((string) get_config('local_adipakeycloak', 'kc_post_logout_redirect'));
    if ($postlogout === '') {
        $postlogout = $CFG->wwwroot . '/';
    }

    // Tear down the Moodle session first (fires the normal logout events/hooks),
    // then redirect to Keycloak for the federated logout.
    require_logout();

    $url = $endsession . '?' . http_build_query([
        'client_id'                => $cfg['clientid'],
        'post_logout_redirect_uri' => $postlogout,
    ], '', '&', PHP_QUERY_RFC3986);

    redirect($url);
}
