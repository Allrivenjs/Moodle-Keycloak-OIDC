# Changelog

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
