# ADIPA Keycloak OIDC (`local_adipakeycloak`)

Plugin **local de Moodle** que conecta cada aula (cl / co / mx) a un realm de
**Keycloak** vía **OpenID Connect**, de forma **directa** (el aula autentica
contra Keycloak, sin pasar por WordPress) y **reutilizable** en todos los
proyectos Moodle de ADIPA.

> WordPress es independiente: su SSO (plugin `adipa-wp-aula-bridge`) sigue
> existiendo para el sitio web. Este plugin es **solo para el login del aula**.
> La sincronización/matrícula WP→Moodle la sigue haciendo `local_adipabridge`.

---

## Cómo funciona

El plugin **no reimplementa OIDC**: usa el método de autenticación
**`auth_oauth2` del núcleo de Moodle** como motor. Lo que aporta es una capa de
**aprovisionamiento idempotente**: crea/actualiza el *issuer* OAuth2 que
representa al realm de Keycloak, con sus endpoints y el mapeo de claims, a
partir de 4 settings (o de variables de entorno en deploy).

```
Usuario → /login del aula → botón "ADIPA Keycloak"
   → auth_oauth2 redirige a Keycloak (realm del país)
   → usuario se autentica en Keycloak
   → callback /admin/oauth2callback.php
   → Moodle matchea por email (auto-crea si no existe)
   → sesión Moodle iniciada
```

Match de cuentas: **por email** (claim `email`). Si la cuenta no existe se
crea automáticamente (configurable). Esto evita acoplar ids entre entornos.

---

## Estructura del plugin

```
local/adipakeycloak/            <- el repo se monta aquí dentro del aula
  version.php                   component = local_adipakeycloak
  settings.php                  4 settings + flags; guardar re-provisiona
  lib.php                       callback de settings → provisioner::apply()
  classes/provisioner.php       crea/actualiza issuer + endpoints + mappings (idempotente)
  classes/privacy/provider.php  null provider (no guarda datos personales)
  db/install.php                provisiona en install si ya hay settings
  db/access.php                 capability local/adipakeycloak:configure
  cli/configure.php             aprovisionamiento por flags/env (deploy)
  cli/status.php                inspección read-only del issuer
  lang/{en,es}/                 cadenas
  docs/KEYCLOAK_SETUP.md        cómo crear el realm/client por país
  docs/DEPLOY.md                cómo vendorizar e instalar en cada aula
```

---

## Settings (Administración del sitio › Plugins › Plugins locales › ADIPA Keycloak OIDC)

| Setting | Ejemplo | Notas |
|---|---|---|
| `kc_base_url` | `https://auth-headless.on-forge.com` | raíz del server, **sin** realm ni `/` final |
| `kc_realm` | `adipa-mx` | un realm por país |
| `kc_client_id` | `aula-mx-oidc` | client **confidencial** de esta aula |
| `kc_client_secret` | `••••` | secret del client |
| `show_on_login` | ✓ | muestra el botón en el login |
| `require_confirmation` | ✗ | sin confirmación por email (auto-create) |

Al **guardar**, el plugin re-aprovisiona el issuer automáticamente.

---

## Endpoints aprovisionados (layout fijo de Keycloak)

Derivados de `{base}/realms/{realm}/protocol/openid-connect`:

| Moodle endpoint | URL |
|---|---|
| `authorization_endpoint` | `…/auth` |
| `token_endpoint` | `…/token` |
| `userinfo_endpoint` | `…/userinfo` |
| `jwks_uri` | `…/certs` |
| `end_session_endpoint` | `…/logout` |
| `discovery_endpoint` | `{base}/realms/{realm}/.well-known/openid-configuration` |

## Mapeo de claims → campos Moodle

`email→email`, `given_name→firstname`, `family_name→lastname`,
`name→alternatename`, `preferred_username→username`.

---

## Instalación rápida (por aula)

1. Vendorizar el repo en `local/adipakeycloak` del aula (ver `docs/DEPLOY.md`).
2. Crear el **client confidencial** en el realm del país (ver `docs/KEYCLOAK_SETUP.md`).
   Redirect URI = `<wwwroot-del-aula>/admin/oauth2callback.php`.
3. Correr el upgrade + aprovisionar:
   ```bash
   php admin/cli/upgrade.php --non-interactive
   php local/adipakeycloak/cli/configure.php \
       --base-url=https://auth-headless.on-forge.com \
       --realm=adipa-mx \
       --client-id=aula-mx-oidc \
       --client-secret=XXXX
   ```
4. Verificar: `php local/adipakeycloak/cli/status.php` y entrar a `/login`.

---

## Datos a considerar / supuestos

- **Moodle 4.1+** (usa `\core\oauth2\{issuer,endpoint,user_field_mapping}`).
- El admin local (`manual`) **se mantiene**: `auth_oauth2` *convive*, no reemplaza
  el login local — útil para administración aunque Keycloak caiga.
- **Un issuer por sitio** (nombre fijo `ADIPA Keycloak`); re-aprovisionar nunca
  duplica, actualiza en sitio.
- Detrás de proxy/Cloudflare: `$CFG->wwwroot` debe ser exacto y
  `$CFG->sslproxy = true` (el redirect URI usa `wwwroot`).
- Los **secrets** son por entorno: no se commitean; se pasan por env/CLI o se
  cargan en los settings del aula.
- Este plugin **no** toca la sincronización ni matrículas (eso es
  `local_adipabridge`); ambos conviven.

Ver detalle de problemas conocidos y verificación en `docs/DEPLOY.md`.

## Licencia
GPL-3.0-or-later.
