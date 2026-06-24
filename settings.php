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
 * Admin settings. Saving any of them re-runs the provisioner (see lib.php).
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {

    $settings = new admin_settingpage(
        'local_adipakeycloak',
        get_string('pluginname', 'local_adipakeycloak')
    );

    $settings->add(new admin_setting_heading(
        'local_adipakeycloak/heading',
        get_string('settings_heading', 'local_adipakeycloak'),
        get_string('settings_heading_desc', 'local_adipakeycloak')
    ));

    // Re-provision the OAuth2 issuer whenever any value setting changes.
    // apply() is idempotent, so firing on multiple settings is safe.
    $callback = 'local_adipakeycloak_settings_updated';

    // Keycloak server base URL (no realm, no trailing slash).
    $setting = new admin_setting_configtext(
        'local_adipakeycloak/kc_base_url',
        get_string('setting_base_url', 'local_adipakeycloak'),
        get_string('setting_base_url_desc', 'local_adipakeycloak'),
        '',
        PARAM_URL
    );
    $setting->set_updatedcallback($callback);
    $settings->add($setting);

    // Realm (one per país: adipa-mx, adipa-cl, adipa-co...).
    $setting = new admin_setting_configtext(
        'local_adipakeycloak/kc_realm',
        get_string('setting_realm', 'local_adipakeycloak'),
        get_string('setting_realm_desc', 'local_adipakeycloak'),
        '',
        PARAM_TEXT
    );
    $setting->set_updatedcallback($callback);
    $settings->add($setting);

    // Confidential client id for THIS aula.
    $setting = new admin_setting_configtext(
        'local_adipakeycloak/kc_client_id',
        get_string('setting_client_id', 'local_adipakeycloak'),
        get_string('setting_client_id_desc', 'local_adipakeycloak'),
        '',
        PARAM_TEXT
    );
    $setting->set_updatedcallback($callback);
    $settings->add($setting);

    // Client secret.
    $setting = new admin_setting_configpasswordunmask(
        'local_adipakeycloak/kc_client_secret',
        get_string('setting_client_secret', 'local_adipakeycloak'),
        get_string('setting_client_secret_desc', 'local_adipakeycloak'),
        ''
    );
    $setting->set_updatedcallback($callback);
    $settings->add($setting);

    // Show the Keycloak button on the login page.
    $setting = new admin_setting_configcheckbox(
        'local_adipakeycloak/show_on_login',
        get_string('setting_show_on_login', 'local_adipakeycloak'),
        get_string('setting_show_on_login_desc', 'local_adipakeycloak'),
        1
    );
    $setting->set_updatedcallback($callback);
    $settings->add($setting);

    // Auto-create accounts on first login without email confirmation.
    $setting = new admin_setting_configcheckbox(
        'local_adipakeycloak/require_confirmation',
        get_string('setting_require_confirmation', 'local_adipakeycloak'),
        get_string('setting_require_confirmation_desc', 'local_adipakeycloak'),
        0
    );
    $setting->set_updatedcallback($callback);
    $settings->add($setting);

    // --- Logout federado (single logout con Keycloak) -----------------------

    $settings->add(new admin_setting_heading(
        'local_adipakeycloak/logout_heading',
        get_string('settings_logout_heading', 'local_adipakeycloak'),
        get_string('settings_logout_heading_desc', 'local_adipakeycloak')
    ));

    // Master switch for the federated logout hook (lib.php after_config).
    $settings->add(new admin_setting_configcheckbox(
        'local_adipakeycloak/kc_logout_enabled',
        get_string('setting_logout_enabled', 'local_adipakeycloak'),
        get_string('setting_logout_enabled_desc', 'local_adipakeycloak'),
        1
    ));

    // Preferred path: delegate federated logout to a downstream URL (e.g. the
    // WordPress coordinated-logout endpoint, which also does a silent KC logout).
    $settings->add(new admin_setting_configtext(
        'local_adipakeycloak/kc_logout_delegate_url',
        get_string('setting_logout_delegate_url', 'local_adipakeycloak'),
        get_string('setting_logout_delegate_url_desc', 'local_adipakeycloak'),
        '',
        PARAM_URL
    ));

    // Fallback only: post-logout landing URL for the direct Keycloak logout
    // (used when no delegate URL is set). Must be whitelisted in the KC client.
    $settings->add(new admin_setting_configtext(
        'local_adipakeycloak/kc_post_logout_redirect',
        get_string('setting_post_logout_redirect', 'local_adipakeycloak'),
        get_string('setting_post_logout_redirect_desc', 'local_adipakeycloak'),
        '',
        PARAM_URL
    ));

    $ADMIN->add('localplugins', $settings);
}
