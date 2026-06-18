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
