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
 * English strings.
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'ADIPA Keycloak OIDC';

$string['settings_heading'] = 'Keycloak connection';
$string['settings_heading_desc'] = 'Connects this Moodle site to a Keycloak realm via OpenID Connect, using the core OAuth2 authentication method. Saving these settings (re)provisions the OAuth2 issuer automatically.';

$string['setting_base_url'] = 'Keycloak base URL';
$string['setting_base_url_desc'] = 'Server root, without realm or trailing slash. Example: https://auth-headless.on-forge.com';
$string['setting_realm'] = 'Realm';
$string['setting_realm_desc'] = 'Realm for this country/site. Example: adipa-mx';
$string['setting_client_id'] = 'Client ID';
$string['setting_client_id_desc'] = 'Confidential client created in the realm for this aula. Example: aula-mx-oidc';
$string['setting_client_secret'] = 'Client secret';
$string['setting_client_secret_desc'] = 'Client secret from Keycloak (Clients > Credentials).';
$string['setting_show_on_login'] = 'Show on login page';
$string['setting_show_on_login_desc'] = 'Display the Keycloak button on the Moodle login page.';
$string['setting_require_confirmation'] = 'Require email confirmation';
$string['setting_require_confirmation_desc'] = 'If unchecked, accounts are auto-created on first login without an email confirmation step (recommended when Keycloak is the source of truth).';

$string['settings_logout_heading'] = 'Federated logout (single logout)';
$string['settings_logout_heading_desc'] = 'When a user logs out of this aula, also end the Keycloak SSO session (RP-Initiated logout), so any other app on the same realm (e.g. the WordPress site) is no longer authenticated. Note: the core OAuth2 engine does not store the id_token, so Keycloak shows a one-click confirmation page. A fully silent logout would require the auth_oidc engine.';
$string['setting_logout_enabled'] = 'Log out of Keycloak on logout';
$string['setting_logout_enabled_desc'] = 'When enabled, the aula logout redirects to Keycloak to end the realm SSO session. Affects all authenticated users (including bridge-provisioned ones with auth=manual); site admins use the normal logout (emergency local access).';
$string['setting_logout_delegate_url'] = 'Logout delegate URL (recommended)';
$string['setting_logout_delegate_url_desc'] = 'Preferred path for WordPress-fronted deployments. When set, logging out of the aula closes the Moodle session and redirects here instead of contacting Keycloak directly. Point it at the WP coordinated-logout endpoint (e.g. https://adipa.mx/sesion/logout-moodle), which ends the WordPress session and performs a SILENT Keycloak SSO logout (WP holds the id_token). No Keycloak changes required. Leave empty to use the direct Keycloak logout (with confirmation).';
$string['setting_post_logout_redirect'] = 'Post-logout return URL (fallback only)';
$string['setting_post_logout_redirect_desc'] = 'Used only when no delegate URL is set. Where Keycloak sends the browser after ending the SSO session in the direct logout. Empty = aula home. Must be listed in the client\'s "Valid post logout redirect URIs" in Keycloak.';

$string['error_missing_config'] = 'Missing required Keycloak setting: {$a}';

$string['privacy:metadata'] = 'The ADIPA Keycloak OIDC plugin does not store any personal data; it only provisions OAuth2 issuer configuration. User accounts are handled by the core OAuth2 authentication method.';
