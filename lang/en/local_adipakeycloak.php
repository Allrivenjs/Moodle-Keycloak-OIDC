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

$string['error_missing_config'] = 'Missing required Keycloak setting: {$a}';

$string['privacy:metadata'] = 'The ADIPA Keycloak OIDC plugin does not store any personal data; it only provisions OAuth2 issuer configuration. User accounts are handled by the core OAuth2 authentication method.';
