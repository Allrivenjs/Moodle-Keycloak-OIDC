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
 * Install hook. If the plugin is installed with settings already present
 * (e.g. config pushed via config.php $CFG->forced_plugin_settings), provision
 * immediately; otherwise the admin/CLI does it later.
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

function xmldb_local_adipakeycloak_install(): void {
    $cfg = \local_adipakeycloak\provisioner::config_from_settings();
    if (!empty($cfg['baseurl']) && !empty($cfg['realm']) && !empty($cfg['clientid']) && !empty($cfg['clientsecret'])) {
        try {
            \local_adipakeycloak\provisioner::apply($cfg);
        } catch (\Throwable $e) {
            debugging('local_adipakeycloak install provisioning skipped: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
