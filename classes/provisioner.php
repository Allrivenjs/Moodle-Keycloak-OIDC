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

namespace local_adipakeycloak;

use core\oauth2\issuer;
use core\oauth2\endpoint;
use core\oauth2\user_field_mapping;

defined('MOODLE_INTERNAL') || die();

/**
 * Idempotently provisions a Keycloak realm as a Moodle OAuth2 issuer
 * (consumed by the core auth_oauth2 plugin) — endpoints + claim mappings.
 *
 * One issuer per Moodle site (one realm per país). Re-running apply() updates
 * the existing issuer in place; it never creates duplicates. Driven by the
 * plugin settings (admin UI) or by env via cli/configure.php.
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provisioner {

    /** Fixed issuer name so we can find-or-create idempotently. */
    public const ISSUER_NAME = 'ADIPA Keycloak';

    /** Config key (in plugin config) where we cache the provisioned issuer id. */
    private const CFG_ISSUERID = 'issuerid';

    /**
     * Build, from a Keycloak base URL + realm, the canonical OIDC endpoints.
     * Keycloak's endpoint layout is fixed, so we don't depend on live discovery
     * (which would fail at install time if the realm is briefly unreachable).
     *
     * @param string $baseurl e.g. https://auth-headless.on-forge.com (no trailing slash)
     * @param string $realm   e.g. adipa-mx
     * @return array<string,string> endpoint name => url
     */
    public static function endpoints(string $baseurl, string $realm): array {
        $base = rtrim($baseurl, '/') . '/realms/' . rawurlencode($realm) . '/protocol/openid-connect';
        return [
            'authorization_endpoint' => $base . '/auth',
            'token_endpoint'         => $base . '/token',
            'userinfo_endpoint'      => $base . '/userinfo',
            'jwks_uri'               => $base . '/certs',
            'end_session_endpoint'   => $base . '/logout',
            // OIDC discovery doc — lets Moodle refresh metadata if needed.
            'discovery_endpoint'     => rtrim($baseurl, '/') . '/realms/' . rawurlencode($realm)
                                        . '/.well-known/openid-configuration',
        ];
    }

    /**
     * Standard OIDC claim -> Moodle user field mappings.
     *
     * @return array<string,string> externalfield => internalfield
     */
    public static function field_mappings(): array {
        return [
            'email'       => 'email',
            'given_name'  => 'firstname',
            'family_name' => 'lastname',
            'name'        => 'alternatename',
            'preferred_username' => 'username',
        ];
    }

    /**
     * Read config from plugin settings into a normalized array.
     *
     * @return array{baseurl:string,realm:string,clientid:string,clientsecret:string,showonloginpage:int,requireconfirmation:int}
     */
    public static function config_from_settings(): array {
        return [
            'baseurl'             => (string) get_config('local_adipakeycloak', 'kc_base_url'),
            'realm'               => (string) get_config('local_adipakeycloak', 'kc_realm'),
            'clientid'            => (string) get_config('local_adipakeycloak', 'kc_client_id'),
            'clientsecret'        => (string) get_config('local_adipakeycloak', 'kc_client_secret'),
            'showonloginpage'     => (int) get_config('local_adipakeycloak', 'show_on_login'),
            'requireconfirmation' => (int) get_config('local_adipakeycloak', 'require_confirmation'),
        ];
    }

    /**
     * Create or update the Keycloak issuer and all its endpoints + mappings.
     *
     * @param array $cfg keys: baseurl, realm, clientid, clientsecret, showonloginpage, requireconfirmation
     * @param callable|null $log optional fn(string) for CLI feedback
     * @return issuer the provisioned issuer
     */
    public static function apply(array $cfg, ?callable $log = null): issuer {
        $log = $log ?? static function (string $m): void {};

        foreach (['baseurl', 'realm', 'clientid', 'clientsecret'] as $req) {
            if (empty($cfg[$req])) {
                throw new \moodle_exception('error_missing_config', 'local_adipakeycloak', '', $req);
            }
        }

        $issuer = self::find_or_create_issuer($cfg, $log);
        self::sync_endpoints($issuer, $cfg, $log);
        self::sync_field_mappings($issuer, $log);

        set_config(self::CFG_ISSUERID, $issuer->get('id'), 'local_adipakeycloak');

        self::ensure_oauth2_auth_enabled($log);

        $log("Issuer '" . self::ISSUER_NAME . "' provisionado (id=" . $issuer->get('id') . ").");
        return $issuer;
    }

    /**
     * Locate the existing issuer (by cached id, then by name) or create it.
     */
    private static function find_or_create_issuer(array $cfg, callable $log): issuer {
        $record = (object) [
            'name'                => self::ISSUER_NAME,
            'image'               => '', // NOT NULL column with no DB default.
            'baseurl'             => rtrim($cfg['baseurl'], '/') . '/realms/' . $cfg['realm'],
            'clientid'            => $cfg['clientid'],
            'clientsecret'        => $cfg['clientsecret'],
            'loginscopes'         => 'openid profile email',
            'loginscopesoffline'  => 'openid profile email',
            'showonloginpage'     => $cfg['showonloginpage'] ?? 1,
            'enabled'             => 1,
            'requireconfirmation' => $cfg['requireconfirmation'] ?? 0,
            'servicetype'         => 'custom',
        ];

        $existing = self::existing_issuer();
        if ($existing) {
            foreach ((array) $record as $k => $v) {
                $existing->set($k, $v);
            }
            $existing->update();
            $log("Issuer existente actualizado (id=" . $existing->get('id') . ").");
            return $existing;
        }

        $issuer = new issuer(0, $record);
        $issuer->create();
        $log("Issuer creado (id=" . $issuer->get('id') . ").");
        return $issuer;
    }

    /**
     * @return issuer|null
     */
    private static function existing_issuer(): ?issuer {
        $id = (int) get_config('local_adipakeycloak', self::CFG_ISSUERID);
        if ($id) {
            try {
                return new issuer($id);
            } catch (\dml_missing_record_exception $e) {
                // Cached id stale; fall through to name lookup.
            }
        }
        foreach (issuer::get_records() as $candidate) {
            if ($candidate->get('name') === self::ISSUER_NAME) {
                return $candidate;
            }
        }
        return null;
    }

    /**
     * Replace the issuer's endpoints with the canonical Keycloak set.
     */
    private static function sync_endpoints(issuer $issuer, array $cfg, callable $log): void {
        $issuerid = $issuer->get('id');
        // Drop existing endpoints for a clean, deterministic set.
        foreach (endpoint::get_records(['issuerid' => $issuerid]) as $ep) {
            $ep->delete();
        }
        foreach (self::endpoints($cfg['baseurl'], $cfg['realm']) as $name => $url) {
            (new endpoint(0, (object) [
                'name'     => $name,
                'url'      => $url,
                'issuerid' => $issuerid,
            ]))->create();
        }
        $log("Endpoints sincronizados (" . count(self::endpoints($cfg['baseurl'], $cfg['realm'])) . ").");
    }

    /**
     * Ensure the claim -> user field mappings exist (idempotent).
     */
    private static function sync_field_mappings(issuer $issuer, callable $log): void {
        $issuerid = $issuer->get('id');
        $have = [];
        foreach (user_field_mapping::get_records(['issuerid' => $issuerid]) as $m) {
            $have[$m->get('externalfield')] = true;
        }
        $added = 0;
        foreach (self::field_mappings() as $external => $internal) {
            if (!empty($have[$external])) {
                continue;
            }
            (new user_field_mapping(0, (object) [
                'issuerid'      => $issuerid,
                'externalfield' => $external,
                'internalfield' => $internal,
            ]))->create();
            $added++;
        }
        $log("Field mappings asegurados (+$added).");
    }

    /**
     * Make sure the core auth_oauth2 method is enabled site-wide.
     */
    private static function ensure_oauth2_auth_enabled(callable $log): void {
        $enabled = array_filter(explode(',', (string) get_config('core', 'auth')));
        if (!in_array('oauth2', $enabled, true)) {
            $enabled[] = 'oauth2';
            set_config('auth', implode(',', $enabled));
            \core_plugin_manager::reset_caches();
            $log("auth_oauth2 habilitado.");
        } else {
            $log("auth_oauth2 ya estaba habilitado.");
        }
    }
}
