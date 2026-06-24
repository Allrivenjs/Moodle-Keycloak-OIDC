# Changelog

## 1.2.0 — 2026-06-24

- **Logout por delegación (recomendado para despliegues con WordPress).** Nuevo
  setting `kc_logout_delegate_url`: si se define, al salir del aula se cierra la
  sesión Moodle y se redirige a esa URL (típicamente el endpoint de logout
  coordinado de WP, ej. `https://adipa.mx/sesion/logout-moodle`), que cierra WP
  y hace el logout SSO de Keycloak **silencioso** (WP tiene el id_token →
  id_token_hint → sin página de confirmación). No requiere cambios en Keycloak.
- El logout directo contra Keycloak (con confirmación de un clic) queda como
  **fallback** cuando no hay delegate configurado.
- `cli/status.php` reporta el modo de logout (delegado vs directo).

## 1.1.1 — 2026-06-24

- **Fix gating del logout federado.** El hook filtraba por `$USER->auth ===
  'oauth2'`, pero en la topología ADIPA el login del aula está delegado a
  WordPress (`$CFG->alternateloginurl`) y los usuarios llegan por el handoff
  del bridge con `auth=manual` (29k usuarios, ninguno oauth2) → el hook nunca
  disparaba. Ahora dispara para cualquier usuario autenticado no-guest; solo se
  excluye a los site admins (acceso local de emergencia).

## 1.1.0 — 2026-06-24

- **Logout federado (single logout) con Keycloak.** Nuevo hook
  `local_adipakeycloak_after_config()` en `lib.php`: al cerrar sesión en el aula
  (`/login/logout.php`), para usuarios OAuth2 y con sesskey válido, mata la
  sesión Moodle y redirige al `end_session_endpoint` de Keycloak (RP-Initiated
  logout) para cerrar la sesión SSO del realm. Así las demás apps del realm
  (ej. WordPress) dejan de estar autenticadas.
- Nuevos settings: `kc_logout_enabled` (on por defecto) y
  `kc_post_logout_redirect` (URL de retorno; vacío = home del aula; puede
  apuntar al endpoint coordinado del bridge WP).
- `cli/status.php` ahora reporta el estado del logout federado.
- Limitación conocida: `auth_oauth2` no guarda el `id_token`, por lo que
  Keycloak muestra una confirmación de un clic. Logout silencioso requeriría
  `auth_oidc`. Ver README → "Logout federado".

## 1.0.0 — 2026-06-17

- Versión inicial de `local_adipakeycloak`.
- Aprovisiona un issuer OAuth2 (Keycloak) para el motor `auth_oauth2` del núcleo:
  endpoints fijos de Keycloak + mapeo de claims (email/given_name/family_name/
  name/preferred_username), match por email con auto-create opcional.
- Settings de admin (base_url, realm, client_id, client_secret, show_on_login,
  require_confirmation); guardar re-aprovisiona idempotentemente.
- `cli/configure.php` (env/flags) y `cli/status.php` para deploy y diagnóstico.
- Habilita automáticamente el método `auth_oauth2` site-wide.
- Documentación: README + docs/KEYCLOAK_SETUP.md + docs/DEPLOY.md.
