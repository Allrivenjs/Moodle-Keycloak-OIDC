# Configuración en Keycloak (por país)

Servidor: `https://auth-headless.on-forge.com`

Cada aula usa el **realm de su país**. El WP del mismo país ya usa ese realm
(client `adipa-<pais>-themosis`); para el aula se crea un **client aparte**.

## 1. Realm

| País | Realm | Estado |
|---|---|---|
| MX | `adipa-mx` | existe (lo usa el WP) |
| CL | `adipa-cl` | verificar/crear |
| CO | `adipa-co` | verificar/crear |

Si el realm no existe, crearlo (Realm settings) y cargar los usuarios/IdP que
correspondan. El WP y el aula del mismo país **comparten realm** → mismo set de
usuarios y SSO real entre web y aula.

## 2. Client para el aula (uno por aula)

Clients › Create client:

| Campo | Valor |
|---|---|
| Client type | OpenID Connect |
| Client ID | `aula-<pais>-oidc` (ej. `aula-mx-oidc`) |
| Client authentication | **On** (confidencial) |
| Standard flow | **On** |
| Direct access grants | Off |
| Valid redirect URIs | `<wwwroot-del-aula>/admin/oauth2callback.php` |
| | dev: `https://adipa-aula-mx.on-forge.com/admin/oauth2callback.php` |
| | prod: `https://aula.adipa.mx/admin/oauth2callback.php` |
| Valid post logout redirect URIs | `<wwwroot-del-aula>/*` |
| Web origins | `<wwwroot-del-aula>` |
| Root URL / Home URL | `<wwwroot-del-aula>` |

> Agregar **una redirect URI por entorno** donde se despliegue el aula.

## 3. Secret

Clients › `aula-<pais>-oidc` › Credentials → copiar **Client secret**.
Es el `--client-secret` / `kc_client_secret` del plugin.

## 4. Client scopes / claims

El aula pide scopes `openid profile email`. Asegurar que el client emite los
claims: `email`, `given_name`, `family_name`, `preferred_username`, `name`
(son default en `profile`/`email`; si hay mappers custom, verificar).

`email_verified` debería venir `true` (si no, considerar `require_confirmation`).

## 5. PKCE / logout (opcional, ver Alternativa en el plan)

`auth_oauth2` core (client confidencial con secret) funciona sin PKCE. Si se
exige PKCE o single-logout robusto, evaluar el contrib `auth_oidc` como motor
(el plugin puede provisionar igual). Para logout federado básico, el
`end_session_endpoint` ya queda registrado en el issuer.

## Checklist por aula

- [ ] Realm del país existe.
- [ ] Client `aula-<pais>-oidc` confidencial, standard flow.
- [ ] Redirect URI = `<wwwroot>/admin/oauth2callback.php` por cada entorno.
- [ ] Secret copiado a los settings/env del aula.
- [ ] Scopes `openid profile email` y claims de email/nombre presentes.
