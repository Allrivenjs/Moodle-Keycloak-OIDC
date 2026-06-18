# Deploy del plugin en cada aula

El repo `Moodle-Keycloak-OIDC` **es** el directorio del plugin
(`local/adipakeycloak`). Hay dos formas de consumirlo en cada aula.

## Opción A — vendorizar (recomendado, igual que `local_adipabridge`)

Copiar el contenido del repo dentro del árbol del aula, en
`local/adipakeycloak/`, y commitearlo en el repo del aula
(`adipa-ai/adipa-aula-{cl,co,mx}`) en una rama `feature/keycloak-oidc`.

```bash
# desde una copia del repo del aula
git checkout -b feature/keycloak-oidc origin/staging
mkdir -p local/adipakeycloak
rsync -a --exclude .git /ruta/Moodle-Keycloak-OIDC/ local/adipakeycloak/
git add local/adipakeycloak
git commit -m "feat(aula): vendor local_adipakeycloak (OIDC directo contra Keycloak)"
git push -u origin feature/keycloak-oidc
```

> `.gitignore` del aula: si ignora `local/*`, añadir excepción
> `!local/adipakeycloak` (mismo patrón usado con `adipabridge`).

## Opción B — submódulo git

```bash
git submodule add git@github.com:Allrivenjs/Moodle-Keycloak-OIDC.git local/adipakeycloak
```

## Instalación / aprovisionamiento (cualquiera de las dos)

Para el staging dockerizado de MX (aula-mx-dev) los comandos van **dentro del
contenedor**; para Forge nativo, directo en el server.

```bash
# 1) instalar el plugin (registra settings)
php admin/cli/upgrade.php --non-interactive

# 2) crear el client en Keycloak (ver KEYCLOAK_SETUP.md) y aprovisionar:
php local/adipakeycloak/cli/configure.php \
    --base-url=https://auth-headless.on-forge.com \
    --realm=adipa-mx \
    --client-id=aula-mx-oidc \
    --client-secret=XXXX
# (o exportando KC_BASE_URL, KC_REALM, KC_CLIENT_ID, KC_CLIENT_SECRET)

# 3) verificar
php local/adipakeycloak/cli/status.php
```

### Ejemplo dentro del contenedor (aula-mx-dev)
```bash
cd /home/forge/adipa-aula-mx.on-forge.com/current
docker compose -f docker-compose.staging.yml -p aula-mx-staging exec -T app \
  php /var/www/html/local/adipakeycloak/cli/configure.php \
  --base-url=https://auth-headless.on-forge.com --realm=adipa-mx \
  --client-id=aula-mx-oidc --client-secret=XXXX
```

## Verificación end-to-end

1. `cli/status.php` muestra el issuer "ADIPA Keycloak", endpoints y mappings,
   y `auth_oauth2: habilitado`.
2. En `<wwwroot>/login/index.php` aparece el botón **"ADIPA Keycloak"**.
3. Click → login en Keycloak → vuelve a `/admin/oauth2callback.php` → entra al
   aula. Usuario matcheado por email (auto-creado si no existía).
4. El admin local (`admin`/contraseña) sigue funcionando en paralelo.
5. `local_adipabridge` (sync/enrol/SSO desde WP) sigue operando sin cambios.

## Problemas conocidos

| Síntoma | Causa | Fix |
|---|---|---|
| `Invalid parameter: redirect_uri` | redirect URI del client no coincide con `<wwwroot>/admin/oauth2callback.php` | agregar la URI exacta del entorno en el client |
| Botón no aparece en login | issuer `showonloginpage=0` o `auth_oauth2` deshabilitado | re-correr `cli/configure.php`; revisar `cli/status.php` |
| Vuelve al login sin sesión | `wwwroot` no exacto tras proxy | fijar `$CFG->wwwroot` + `$CFG->sslproxy=true`; purgar cachés |
| No crea la cuenta | `authpreventaccountcreation` global o `require_confirmation=1` | revisar setting global; usar `--require-confirmation=0` |
| Claims vacíos (nombre) | client no emite `given_name`/`family_name` | revisar client scopes/mappers en Keycloak |

## Rollout multi-país

Repetir por aula con su realm/client:

| Aula | wwwroot (prod) | realm | client |
|---|---|---|---|
| MX | https://aula.adipa.mx | adipa-mx | aula-mx-oidc |
| CL | https://aula.adipa.cl | adipa-cl | aula-cl-oidc |
| CO | https://aula.adipa.co | adipa-co | aula-co-oidc |

(En dev usar los hosts `*-on-forge.com` correspondientes y agregar su redirect URI.)
