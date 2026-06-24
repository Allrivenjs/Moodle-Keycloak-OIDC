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
 * Cadenas en español.
 *
 * @package   local_adipakeycloak
 * @copyright 2026 ADIPA
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'ADIPA Keycloak OIDC';

$string['settings_heading'] = 'Conexión Keycloak';
$string['settings_heading_desc'] = 'Conecta este Moodle a un realm de Keycloak vía OpenID Connect, usando el método de autenticación OAuth2 del núcleo. Al guardar estos ajustes se (re)aprovisiona el issuer OAuth2 automáticamente.';

$string['setting_base_url'] = 'URL base de Keycloak';
$string['setting_base_url_desc'] = 'Raíz del servidor, sin realm ni barra final. Ejemplo: https://auth-headless.on-forge.com';
$string['setting_realm'] = 'Realm';
$string['setting_realm_desc'] = 'Realm de este país/sitio. Ejemplo: adipa-mx';
$string['setting_client_id'] = 'Client ID';
$string['setting_client_id_desc'] = 'Cliente confidencial creado en el realm para esta aula. Ejemplo: aula-mx-oidc';
$string['setting_client_secret'] = 'Client secret';
$string['setting_client_secret_desc'] = 'Secret del cliente en Keycloak (Clients > Credentials).';
$string['setting_show_on_login'] = 'Mostrar en login';
$string['setting_show_on_login_desc'] = 'Muestra el botón de Keycloak en la página de login de Moodle.';
$string['setting_require_confirmation'] = 'Requerir confirmación por email';
$string['setting_require_confirmation_desc'] = 'Si se desmarca, las cuentas se crean automáticamente al primer login sin paso de confirmación por email (recomendado cuando Keycloak es la fuente de verdad).';

$string['settings_logout_heading'] = 'Logout federado (single logout)';
$string['settings_logout_heading_desc'] = 'Al cerrar sesión en el aula, también se cierra la sesión SSO en Keycloak (RP-Initiated logout). Así, cualquier otra app del mismo realm (por ejemplo el sitio WordPress) deja de estar autenticada. Nota: el motor OAuth2 del núcleo no guarda el id_token, por lo que Keycloak mostrará una página de confirmación de un clic. Para logout silencioso se requeriría el motor auth_oidc.';
$string['setting_logout_enabled'] = 'Cerrar sesión en Keycloak al salir';
$string['setting_logout_enabled_desc'] = 'Si está activo, el logout del aula redirige a Keycloak para cerrar la sesión SSO del realm. Afecta a todos los usuarios autenticados (incluidos los provisionados por el bridge WP con auth=manual); los administradores del sitio salen con el logout normal (acceso local de emergencia).';
$string['setting_logout_delegate_url'] = 'URL de delegación de logout (recomendado)';
$string['setting_logout_delegate_url_desc'] = 'Camino preferido en despliegues con WordPress al frente. Si se define, al salir del aula se cierra la sesión Moodle y se redirige a esta URL en vez de contactar Keycloak directo. Apuntar al endpoint de logout coordinado de WP (ej. https://adipa.mx/sesion/logout-moodle), que cierra la sesión de WordPress y hace el logout SSO de Keycloak de forma SILENCIOSA (WP tiene el id_token). No requiere cambios en Keycloak. Si se deja vacío, se usa el logout directo contra Keycloak (con confirmación).';
$string['setting_post_logout_redirect'] = 'URL de retorno tras el logout (solo fallback)';
$string['setting_post_logout_redirect_desc'] = 'Solo se usa cuando NO hay URL de delegación. A dónde manda Keycloak el navegador después de cerrar la sesión SSO en el logout directo. Vacío = home del aula. Debe estar en "Valid post logout redirect URIs" del client en Keycloak.';

$string['error_missing_config'] = 'Falta un ajuste requerido de Keycloak: {$a}';

$string['privacy:metadata'] = 'El plugin ADIPA Keycloak OIDC no almacena datos personales; solo aprovisiona la configuración del issuer OAuth2. Las cuentas de usuario las maneja el método de autenticación OAuth2 del núcleo.';
