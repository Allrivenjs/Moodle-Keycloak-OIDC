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
| `kc_logout_enabled` | ✓ | cierra la sesión SSO de Keycloak al salir del aula |
| `kc_post_logout_redirect` | (vacío) | a dónde vuelve tras el logout; vacío = home del aula |

Al **guardar**, el plugin re-aprovisiona el issuer automáticamente.

---

## Logout federado (single logout)

`auth_oauth2` del núcleo **solo destruye la sesión local de Moodle** al salir:
nunca contacta el `end_session_endpoint`, así que la sesión SSO del realm
queda viva y otras apps del mismo realm (ej. el WordPress) seguirían
autenticadas. El plugin cierra esa brecha **sin parchear el core ni cambiar de
motor**.

`lib.php` registra `local_adipakeycloak_after_config()` (callback `after_config`
de `lib/setup.php`, corre tras iniciar sesión con `$USER` listo). En el endpoint
`/login/logout.php`, para cualquier usuario autenticado **no-admin** y con
`sesskey` válido, mata la sesión Moodle y federa el logout. Hay dos modos:

### Modo A — delegación a WordPress (recomendado, silencioso)

Si `kc_logout_delegate_url` está definido (ej. el endpoint de logout coordinado
de WP), el aula delega ahí. WP cierra su sesión y hace el logout de Keycloak
**con `id_token_hint`** (lo tiene guardado), así que Keycloak **no** muestra
confirmación. SLO completo y silencioso, **sin tocar Keycloak**:

```
"Cerrar sesión" en el aula
   → require_logout()                    (sesión Moodle cerrada)
   → redirige a  https://adipa.mx/sesion/logout-moodle
       → WP cierra su sesión (wp_logout)
       → WP → Keycloak end_session  (id_token_hint → silencioso)
       → Keycloak cierra la sesión SSO del realm
       → vuelve a la home de WP
```

### Modo B — directo a Keycloak (fallback, sin WP)

Si NO hay delegate, el aula contacta Keycloak directo:

```
"Cerrar sesión" en el aula
   → require_logout()                    (sesión Moodle cerrada)
   → redirige a Keycloak end_session_endpoint
        ?client_id=<aula-...-oidc>&post_logout_redirect_uri=<retorno>
   → Keycloak cierra la sesión SSO del realm
   → vuelve a post_logout_redirect_uri (home del aula)
```

Sin `id_token_hint` (auth_oauth2 no lo guarda), Keycloak muestra una
confirmación de un clic. La `post_logout_redirect_uri` debe estar whitelisteada
en el client.

Los **administradores del sitio** (`is_siteadmin`) y los invitados **no** se ven
afectados: salen con el logout normal de Moodle (preserva el acceso local de
emergencia si Keycloak está caído).

> **Importante — topología ADIPA:** el login del aula está delegado a WordPress
> vía `$CFG->alternateloginurl`, así que los usuarios reales llegan por el
> handoff SSO del bridge y quedan con `auth=manual` (no `oauth2`), pero **sí**
> tienen sesión SSO viva en Keycloak (entraron a WP por Keycloak). Por eso el
> hook **no** filtra por `auth=oauth2`: lo haría saltarse a todos los usuarios
> reales. Filtra solo a los site admins.

### Cerrar también WordPress

Apuntar `kc_post_logout_redirect` al endpoint coordinado del bridge
(ej. `https://adipa.mx/?adipa_bridge_logout=1`) encadena el cierre de la sesión
WP. Esa URL **debe** estar en *Valid post logout redirect URIs* del client en
Keycloak.

### Limitación: confirmación de un clic

El motor `auth_oauth2` **no guarda el `id_token`**, por lo que no podemos enviar
`id_token_hint`. Keycloak (≥ 18) muestra entonces una **página de confirmación
de un clic** ("¿Cerrar sesión?"). Para un logout **silencioso** (sin esa
página) haría falta el motor contrib `auth_oidc`, que sí persiste el id_token y
soporta single sign-out nativo; el provisioner de este plugin puede convivir con
él. Mientras tanto, el cierre SSO funciona correctamente con ese clic extra.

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
