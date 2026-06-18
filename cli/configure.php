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
 * Idempotent CLI provisioning of the Keycloak OAuth2 issuer.
 *
 * Stores the settings (so the admin UI reflects them) and provisions the
 * issuer/endpoints/mappings. Reads values from --flags or, if omitted, from
 * environment variables — handy for repeatable deploys.
 *
 * Usage (from the Moodle root, or via docker compose exec):
 *
 *   php local/adipakeycloak/cli/configure.php \
 *       --base-url=https://auth-headless.on-forge.com \
 *       --realm=adipa-mx \
 *       --client-id=aula-mx-oidc \
 *       --client-secret=XXXX \
 *       [--show-on-login=1] [--require-confirmation=0]
 *
 * Env fallbacks: KC_BASE_URL, KC_REALM, KC_CLIENT_ID, KC_CLIENT_SECRET,
 *                KC_SHOW_ON_LOGIN, KC_REQUIRE_CONFIRMATION
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params([
    'help'                 => false,
    'base-url'             => getenv('KC_BASE_URL') ?: null,
    'realm'                => getenv('KC_REALM') ?: null,
    'client-id'            => getenv('KC_CLIENT_ID') ?: null,
    'client-secret'        => getenv('KC_CLIENT_SECRET') ?: null,
    'show-on-login'        => getenv('KC_SHOW_ON_LOGIN') !== false ? getenv('KC_SHOW_ON_LOGIN') : '1',
    'require-confirmation' => getenv('KC_REQUIRE_CONFIRMATION') !== false ? getenv('KC_REQUIRE_CONFIRMATION') : '0',
], [
    'h' => 'help',
]);

if ($options['help'] || empty($options['base-url']) || empty($options['realm'])
        || empty($options['client-id']) || empty($options['client-secret'])) {
    cli_writeln("Provisiona el issuer OAuth2 de Keycloak para esta aula.\n");
    cli_writeln("Opciones (o env KC_*):");
    cli_writeln("  --base-url=URL          Raíz del servidor Keycloak (sin realm)");
    cli_writeln("  --realm=NAME            Realm del país (ej. adipa-mx)");
    cli_writeln("  --client-id=ID          Client confidencial de esta aula");
    cli_writeln("  --client-secret=SECRET  Secret del client");
    cli_writeln("  --show-on-login=1|0     Botón en login (default 1)");
    cli_writeln("  --require-confirmation=0|1  Confirmación por email (default 0)");
    exit(empty($options['base-url']) ? 1 : 0);
}

// Persist settings so the admin UI shows what was provisioned.
set_config('kc_base_url', rtrim((string) $options['base-url'], '/'), 'local_adipakeycloak');
set_config('kc_realm', (string) $options['realm'], 'local_adipakeycloak');
set_config('kc_client_id', (string) $options['client-id'], 'local_adipakeycloak');
set_config('kc_client_secret', (string) $options['client-secret'], 'local_adipakeycloak');
set_config('show_on_login', (int) $options['show-on-login'], 'local_adipakeycloak');
set_config('require_confirmation', (int) $options['require-confirmation'], 'local_adipakeycloak');

$cfg = \local_adipakeycloak\provisioner::config_from_settings();
\local_adipakeycloak\provisioner::apply($cfg, static function (string $msg): void {
    cli_writeln('[adipakeycloak] ' . $msg);
});

cli_writeln('OK. Recuerda en Keycloak: redirect URI = ' . $CFG->wwwroot . '/admin/oauth2callback.php');
purge_all_caches();
cli_writeln('Cachés purgadas.');
