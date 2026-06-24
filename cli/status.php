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
 * Read-only status of the Keycloak issuer provisioned by this plugin.
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

$cfg = \local_adipakeycloak\provisioner::config_from_settings();
cli_writeln('wwwroot:        ' . $CFG->wwwroot);
cli_writeln('redirect URI:   ' . $CFG->wwwroot . '/admin/oauth2callback.php');
cli_writeln('base_url:       ' . ($cfg['baseurl'] ?: '(vacío)'));
cli_writeln('realm:          ' . ($cfg['realm'] ?: '(vacío)'));
cli_writeln('client_id:      ' . ($cfg['clientid'] ?: '(vacío)'));
cli_writeln('client_secret:  ' . ($cfg['clientsecret'] ? '(set)' : '(vacío)'));

$enabled = array_filter(explode(',', (string) get_config('core', 'auth')));
cli_writeln('auth_oauth2:    ' . (in_array('oauth2', $enabled, true) ? 'habilitado' : 'DESHABILITADO'));

$logouton = (int) get_config('local_adipakeycloak', 'kc_logout_enabled');
$delegate = (string) get_config('local_adipakeycloak', 'kc_logout_delegate_url');
$postlogout = (string) get_config('local_adipakeycloak', 'kc_post_logout_redirect');
cli_writeln('logout federado: ' . ($logouton ? 'habilitado' : 'deshabilitado'));
if ($delegate !== '') {
    cli_writeln('logout modo:    delegado a WP (silencioso) -> ' . $delegate);
} else {
    cli_writeln('logout modo:    directo a Keycloak (con confirmación)');
    cli_writeln('post_logout:    ' . ($postlogout !== '' ? $postlogout : $CFG->wwwroot . '/ (default home)'));
}

$found = false;
foreach (\core\oauth2\issuer::get_records() as $issuer) {
    if ($issuer->get('name') === \local_adipakeycloak\provisioner::ISSUER_NAME) {
        $found = true;
        cli_writeln('');
        cli_writeln('Issuer #' . $issuer->get('id') . ' "' . $issuer->get('name') . '"');
        cli_writeln('  baseurl:         ' . $issuer->get('baseurl'));
        cli_writeln('  enabled:         ' . $issuer->get('enabled'));
        cli_writeln('  showonloginpage: ' . $issuer->get('showonloginpage'));
        cli_writeln('  loginscopes:     ' . $issuer->get('loginscopes'));
        foreach (\core\oauth2\endpoint::get_records(['issuerid' => $issuer->get('id')]) as $ep) {
            cli_writeln('  endpoint ' . $ep->get('name') . ' = ' . $ep->get('url'));
        }
        foreach (\core\oauth2\user_field_mapping::get_records(['issuerid' => $issuer->get('id')]) as $m) {
            cli_writeln('  map ' . $m->get('externalfield') . ' -> ' . $m->get('internalfield'));
        }
    }
}
if (!$found) {
    cli_writeln('');
    cli_writeln('No hay issuer "' . \local_adipakeycloak\provisioner::ISSUER_NAME . '" provisionado. Corre cli/configure.php.');
}
