# Obras Públicas — CodeIgniter 4 en Docker

Sistema de gestión de obras públicas (por ahora: login, bienvenida, usuarios, roles, módulos y permisos),
migrado de **CodeIgniter 3** a **CodeIgniter 4.7.6**. El despliegue se hace con
**Docker Compose**: un contenedor con PHP 8.4 + Apache para la aplicación y otro con
MySQL 8.4 que importa la base de datos automáticamente.

```
                 ┌──────────────────────────────┐        ┌──────────────────────────┐
 navegador ───►  │  app  (obras_app)            │ ─────► │  db  (obras_db)          │
 :8080           │  PHP 8.4 + Apache            │  3306  │  MySQL 8.4               │
                 │  DocumentRoot = public/      │        │  BD sigop_arequipa       │
                 └──────────────────────────────┘        └──────────────────────────┘
                   volúmenes: app_logs,                     volumen: db_data
                   app_session, app_uploads
```

La app se conecta a MySQL por el nombre de servicio **`db`** (puerto interno `3306`),
con el usuario **`obras_user`** definido en `.env.docker`. Nunca usa `localhost` ni el
puerto `3307` (ese puerto es solo para conectarse desde tu equipo con HeidiSQL/DBeaver).

## Requisitos

Solo se necesita Docker; **no** hace falta instalar PHP, Composer ni MySQL en el equipo.

| Componente | Versión |
|---|---|
| Docker Engine / Docker Desktop | 24+ (probado con 29.x) |
| Docker Compose | v2.20+ (`docker compose`, incluido en Docker Desktop) |

```powershell
docker --version
docker compose version
```

En Windows usar Docker Desktop con el backend WSL 2.

> **Sobre los comandos de este documento**
>
> - Están escritos para **PowerShell** (Windows). Todos funcionan igual en Linux/macOS,
>   salvo donde se indica.
> - Ejecutarlos siempre **desde la carpeta del proyecto** (donde está `docker-compose.yml`).
> - En Windows PowerShell 5.1 **no existe `&&`**: ejecutar los comandos uno por uno o
>   separarlos con `;`.
> - En **Git Bash**, las rutas que empiezan por `/` dentro de `docker compose exec` se
>   convierten en rutas de Windows (`C:/Program Files/Git/...`). Anteponer
>   `MSYS_NO_PATHCONV=1` al comando o usar PowerShell.

---

## 1. Primera instalación

```powershell
# 1. Entrar a la carpeta del proyecto
cd "C:\proyectos en Codeigniter\obras_publicas"

# 2. Crear el archivo de variables (si no existe todavía)
Copy-Item .env.docker.example .env.docker        # Linux/macOS: cp .env.docker.example .env.docker

# 3. EDITAR .env.docker AHORA: contraseñas (database_default_password, MYSQL_ROOT_PASSWORD)
#    Las credenciales de MySQL se graban al crear la BD por primera vez; si se cambian
#    después hay que sincronizarlas (§6).

# 4. Construir la imagen y generar la clave de cifrado
docker compose build
docker compose run --rm --no-deps app php spark key:generate --show
#    -> copiar el valor "hex2bin:..." en encryption_key dentro de .env.docker

# 5. Levantar todo y esperar a que ambos contenedores estén sanos
docker compose up -d --wait
```

`--wait` hace que el comando no termine hasta que `db` y `app` estén *healthy*. La
primera vez tarda 30–60 s porque MySQL importa `db/obras_publicas.sql` y crea `obras_user`.

Abrir **http://localhost:8080** — el correo y la clave de desarrollo están al final de
`db/obras_publicas.sql`. Cambiar esa clave antes de usarlo en un servidor real.

### Comprobar que todo funciona

```powershell
docker compose ps                                                   # (1)
docker compose exec app php spark db:table usuarios --limit-rows 1 # (2)
```

1. Deben aparecer **`obras_app`** y **`obras_db`**, ambos `Up ... (healthy)`.
2. Debe mostrar la fila del usuario administrador. Si muestra `Unable to connect to the
   database`, ir a **§7 Solución de problemas**.

---

## 2. Comandos del día a día

| Acción | Comando |
|---|---|
| Iniciar (o aplicar cambios del compose / `.env.docker`) | `docker compose up -d --wait` |
| Detener sin borrar nada | `docker compose stop` |
| Volver a encender tras `stop` | `docker compose start` |
| Apagar y eliminar contenedores (los datos se conservan) | `docker compose down` |
| Estado y healthchecks | `docker compose ps` |
| Logs de Apache/PHP | `docker compose logs -f app` |
| Logs de MySQL | `docker compose logs -f db` |
| Log de CodeIgniter (errores de la app) | `docker compose exec app sh -c "tail -n 50 writable/logs/log-*.log"` |
| Shell dentro de la app | `docker compose exec app sh` |

Reglas para no romper la conexión con la base de datos:

- **Levantar siempre los dos servicios juntos** con `docker compose up -d`. No usar
  `docker start obras_app`, `docker run ...` ni `docker compose up -d --no-deps app`:
  la app arrancaría sin el contenedor `db` en su red y fallaría con
  `getaddrinfo for db failed`.
- Tras **editar `.env.docker`** no basta con `restart`: las variables se leen al
  **crear** el contenedor. Usar `docker compose up -d --force-recreate --wait`.
- **No usar `docker compose down -v`** salvo que se quiera borrar la base de datos (§6).

### Reinicio limpio (no borra datos)

Es el "botón de reinicio" cuando algo no funciona y no se sabe por qué. Elimina
contenedores y la red, reconstruye la imagen y vuelve a crear todo; la base de datos,
los logs, las sesiones y los archivos subidos se conservan porque están en volúmenes:

```powershell
docker compose down --remove-orphans
docker compose up -d --build --wait
```

### Comandos `spark`

```powershell
docker compose exec app php spark routes            # rutas registradas y filtros
docker compose exec app php spark env               # entorno actual
docker compose exec app php spark db:table --show   # tablas de la BD
docker compose exec app php spark cache:clear
docker compose exec app php spark logs:clear
```

### Consola MySQL

```powershell
# Como root (pide MYSQL_ROOT_PASSWORD)
docker compose exec db mysql -uroot -p sigop_arequipa

# Con el mismo usuario y contraseña que usa la app
docker compose exec db sh -c 'mysql -h127.0.0.1 -u"$database_default_username" -p"$database_default_password" sigop_arequipa'
```

Desde el equipo anfitrión (HeidiSQL, DBeaver, Workbench): host `127.0.0.1`,
puerto **`3307`**, usuario `obras_user` o `root`.

### phpMyAdmin (opcional)

```powershell
docker compose --profile tools up -d        # http://localhost:8081
docker compose --profile tools stop phpmyadmin
```

---

## 3. Archivos de Docker

```
Dockerfile                      Imagen de la app: Composer (etapa 1) + php:8.4-apache (etapa 2)
docker-compose.yml              Servicios app, db y phpmyadmin (opcional)
.dockerignore                   Excluye .env, vendor/, db/, _ci3_legacy/, tests/ de la imagen
.env.docker.example             Plantilla de variables (copiar a .env.docker)
docker/
├── apache/000-default.conf     VirtualHost con DocumentRoot en public/ y mod_rewrite
├── php/app.ini                 Zona horaria, límites de subida, opcache, errores a logs
└── mysql/02-crear-usuario.sh   Crea/actualiza el usuario de la BD con permisos mínimos
```

- **Dockerfile**: la etapa `vendor` ejecuta `composer install --no-dev`, así que
  `vendor/` se genera dentro de la imagen. La etapa final es `php:8.4-apache` con
  `intl`, `mysqli` y `opcache`, `mod_rewrite` activo y `writable/` de `www-data`.
  Tiene un `HEALTHCHECK` que consulta `/login`.
- **docker-compose.yml**
  - `app`: puerto `8080`; volúmenes para `writable/logs`, `writable/session` y
    `writable/uploads`. Fija `database_default_hostname=db` y el puerto `3306`, y
    espera a que `db` esté *healthy* antes de arrancar.
  - `db`: MySQL 8.4. **Solo cuando el volumen `db_data` está vacío** ejecuta
    `01-obras_publicas.sql` (estructura y datos) y `02-crear-usuario.sh` (usuario de la app con
    `SELECT, INSERT, UPDATE, DELETE` sobre `sigop_arequipa`). Puerto expuesto solo en
    `127.0.0.1:3307`.
  - `phpmyadmin`: opcional, perfil `tools`.
- El archivo `.env` (sin Docker) **no se copia a la imagen** (`.dockerignore`); en Docker
  solo cuenta `.env.docker`. Por eso `database.default.hostname = localhost` de `.env`
  no afecta a los contenedores.

---

## 4. Variables de entorno (`.env.docker`)

Los dos contenedores leen `.env.docker`. CodeIgniter 4 acepta nombres con `_` en lugar de
`.` (`app_baseURL` equivale a `app.baseURL`), así el mismo archivo sirve para PHP y MySQL.
Formato `CLAVE=valor`, **sin espacios alrededor del `=` y sin comillas**.

| Variable | Ejemplo | Uso |
|---|---|---|
| `CI_ENVIRONMENT` | `development` | `development` muestra el error detallado en el navegador. Usar `production` en un servidor real |
| `app_baseURL` | `http://localhost:8080/` | URL pública; **debe terminar en `/`** y coincidir con el puerto/dominio |
| `encryption_key` | `hex2bin:3303a3…` | Clave de cifrado (§1, paso 4) |
| `database_default_database` | `sigop_arequipa` | Nombre de la BD (la crea el volcado SQL; no cambiar) |
| `database_default_username` | `obras_user` | Usuario de la app (lo crea `02-crear-usuario.sh`) |
| `database_default_password` | `…` | Contraseña de ese usuario |
| `MYSQL_ROOT_PASSWORD` | `…` | Contraseña de root de MySQL (no se pasa a la app) |
| `obras_idProyectoConstruccion` | `1` | Proyecto de construcción usado en Pagos |

El host (`db`) y el puerto (`3306`) de la BD ya están fijados en `docker-compose.yml`;
no agregarlos a `.env.docker`.

> **Importante:** `database_default_username`, `database_default_password` y
> `MYSQL_ROOT_PASSWORD` se graban en MySQL **solo la primera vez** que se crea el volumen
> `db_data`. Si se cambian después, la app recibirá la contraseña nueva pero MySQL
> seguirá teniendo la vieja → `Access denied for user 'obras_user'`. Ver §6.

Puertos del anfitrión configurables sin editar el compose:

| Variable | Por defecto | Servicio |
|---|---|---|
| `APP_PORT` | `8080` | Aplicación |
| `DB_PORT` | `3307` | MySQL (solo `127.0.0.1`) |
| `PMA_PORT` | `8081` | phpMyAdmin (solo `127.0.0.1`) |

```powershell
$env:APP_PORT=8090; docker compose up -d --force-recreate --wait   # PowerShell
APP_PORT=8090 docker compose up -d --force-recreate --wait         # Linux/macOS
```

Si se cambia el puerto o el dominio, actualizar también `app_baseURL` en `.env.docker`.

---

## 5. Respaldo y restauración de la base de datos

```powershell
# Respaldo (genera backup_sigop.sql en la carpeta actual)
docker compose exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" sigop_arequipa' > backup_sigop.sql

# Restauración (PowerShell no tiene la redirección "<")
Get-Content backup_sigop.sql -Raw | docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" sigop_arequipa'

# Restauración en Linux/macOS
docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" sigop_arequipa' < backup_sigop.sql
```

> En Windows PowerShell 5.1, `>` guarda el archivo en UTF-16. Si el respaldo se va a
> usar fuera de PowerShell, generarlo así:
> `docker compose exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" sigop_arequipa' | Out-File -Encoding utf8 backup_sigop.sql`

---

## 6. Actualizar, sincronizar credenciales y reinicializar

### Desplegar una nueva versión del código

```powershell
git pull
docker compose up -d --build --wait
docker compose exec app php spark cache:clear
```

Los datos de MySQL y los volúmenes de `writable/` no se tocan.

Si la versión trae cambios de esquema, aplicar una sola vez cada archivo nuevo de `db/actualizaciones/`:

```powershell
docker compose cp db/actualizaciones/001_modulos.sql db:/tmp/001_modulos.sql
docker compose exec db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" < /tmp/001_modulos.sql'
```

### Sincronizar credenciales sin borrar datos

Si se cambió `database_default_username` o `database_default_password` en `.env.docker`
después de la primera instalación:

```powershell
docker compose up -d --force-recreate --wait          # los contenedores leen el .env.docker nuevo
docker compose exec db bash /docker-entrypoint-initdb.d/02-crear-usuario.sh
docker compose exec app php spark db:table usuarios --limit-rows 1   # verificar
```

El script crea el usuario si no existe y, si existe, le pone la contraseña de
`.env.docker`. Requiere que `MYSQL_ROOT_PASSWORD` siga siendo la de la primera instalación.

> Si cambiaste `MYSQL_ROOT_PASSWORD` y ya no recuerdas la original, la única salida es
> reinstalar la base de datos (abajo).

### Reinstalar la base de datos desde cero

Borra **todos** los datos (BD, logs, sesiones y uploads) y vuelve a importar
`db/obras_publicas.sql` con las credenciales actuales de `.env.docker`:

```powershell
docker compose down -v --remove-orphans
docker compose up -d --build --wait
```

Hacer antes un respaldo (§5) si hay datos que conservar.

---

## 7. Solución de problemas

### Diagnóstico de la conexión a la base de datos, paso a paso

Ejecutar en orden; el primer paso que falle indica la causa.

```powershell
# 1. ¿Están los dos contenedores levantados y sanos?
docker compose ps
#    Esperado: obras_app y obras_db en "Up ... (healthy)"

# 2. ¿La app ve al contenedor db en la red?
docker compose exec app getent hosts db
#    Esperado: una IP seguida de "db" (p. ej. 172.19.0.2  db). Si no imprime nada -> causa A

# 3. ¿Qué credenciales recibe la app?
docker compose exec app php spark db:table usuarios --limit-rows 1
#    La primera tabla muestra hostname=db, database=sigop_arequipa, username=obras_user.
#    Si hostname no es "db" -> causa C. Si sale "Access denied" -> causa B

# 4. ¿Esas credenciales funcionan directamente en MySQL?
docker compose exec db sh -c 'mysql -h127.0.0.1 -u"$database_default_username" -p"$database_default_password" -e "select 1" sigop_arequipa'
#    Si sale "Access denied" -> causa B

# 5. Ver el error exacto que registró la app
docker compose exec app sh -c "tail -n 30 writable/logs/log-*.log"
```

| Causa | Mensaje típico | Solución |
|---|---|---|
| **A. La app está sin el contenedor `db`** (no levantado, parado, o de otra red tras reiniciar Docker Desktop / mezclar `docker start` y `docker compose`) | `getaddrinfo for db failed: Name or service not known` | Reinicio limpio (§2): `docker compose down --remove-orphans` y `docker compose up -d --build --wait` |
| **B. Credenciales distintas en `.env.docker` y en MySQL** (se editó `.env.docker` después de crear el volumen) | `Access denied for user 'obras_user'@'...'` | Sincronizar credenciales (§6) |
| **C. Se cambió `.env.docker` pero el contenedor no se recreó** | La app sigue usando valores viejos | `docker compose up -d --force-recreate --wait` |
| **D. `db` no llega a *healthy*** | `dependency failed to start: container obras_db is unhealthy` | `docker compose logs db`. Si la importación inicial falló a medias, reinstalar la BD (§6) |

### Otros problemas

| Síntoma | Solución |
|---|---|
| `port is already allocated` | El puerto 8080 o 3307 está ocupado (XAMPP, otro proyecto Docker). Detener el otro servicio o usar `$env:APP_PORT=8090` / `$env:DB_PORT=3308` (§4) |
| `Conflict. The container name "/obras_db" is already in use` | Quedó un contenedor viejo con ese nombre: `docker rm -f obras_app obras_db` y `docker compose up -d --wait` (no borra datos) |
| CSS/JS no cargan o los enlaces apuntan a otra URL | `app_baseURL` no coincide con la URL usada. Corregir y `docker compose up -d --force-recreate --wait` |
| Página en blanco / "Whoops!" | `docker compose logs app` y el log de CodeIgniter (§2). En `production` el detalle solo aparece en el log |
| `02-crear-usuario.sh: bad interpreter` o `set: pipefail\r: invalid option` | El script se guardó con fin de línea CRLF. Convertirlo a LF (VS Code: esquina inferior derecha, "CRLF" → "LF") y reinstalar la BD o sincronizar credenciales (§6) |
| En Git Bash: `C:/Program Files/Git/docker-entrypoint-initdb.d/...: No such file` | Conversión de rutas de Git Bash. Usar PowerShell o anteponer `MSYS_NO_PATHCONV=1` |

---

## 8. Despliegue en un servidor (producción)

1. Instalar Docker Engine y el plugin Compose en el servidor
   (`curl -fsSL https://get.docker.com | sh` en Debian/Ubuntu).
2. Copiar el proyecto (`git clone …`) y crear `.env.docker` **antes del primer arranque** con:
   - `CI_ENVIRONMENT=production`
   - `app_baseURL=https://obras.midominio.com/`
   - contraseñas robustas en `database_default_password` y `MYSQL_ROOT_PASSWORD`
   - `encryption_key` generada como en §1
   - `chmod 600 .env.docker`
3. `docker compose up -d --build --wait`
4. Publicar la app solo en localhost (`APP_PORT=127.0.0.1:8080` en el archivo `.env`
   que lee Compose, o en el entorno) y poner delante un proxy inverso con HTTPS:

   ```nginx
   server {
       listen 80;
       server_name obras.midominio.com;

       location / {
           proxy_pass         http://127.0.0.1:8080;
           proxy_set_header   Host              $host;
           proxy_set_header   X-Real-IP         $remote_addr;
           proxy_set_header   X-Forwarded-For   $proxy_add_x_forwarded_for;
           proxy_set_header   X-Forwarded-Proto $scheme;
       }
   }
   ```

   ```bash
   sudo nginx -t && sudo systemctl reload nginx
   sudo certbot --nginx -d obras.midominio.com
   ```

5. Los contenedores usan `restart: unless-stopped` y se levantan solos al reiniciar el
   servidor (con `sudo systemctl enable docker`).
6. Respaldos diarios (§5) con `cron`:

   ```cron
   0 2 * * * cd /opt/obras_publicas && docker compose exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" sigop_arequipa' > /opt/backups/sigop_$(date +\%F).sql
   ```

---

## 9. Estructura del proyecto

```
app/            Controladores, modelos, vistas, filtros y configuración
public/         ÚNICA carpeta pública (index.php, .htaccess, assets/, dist/)
system/         Núcleo de CodeIgniter 4 (no modificar)
writable/       Cache, logs, sesiones, uploads (volúmenes en Docker)
db/             obras_publicas.sql = esquema SIGOP + datos iniciales (se importa al crear el contenedor db)
docker/         Configuración de Apache, PHP y MySQL para los contenedores
_ci3_legacy/    Código original en CodeIgniter 3 (solo respaldo; no se copia a la imagen)
```

## 10. Esquema de la base de datos (`sigop_arequipa`)

Definido en `db/obras_publicas.sql` (23 tablas y la vista `v_contratos_resumen`).

> Ese script **borra y recrea** la base: no ejecutarlo a mano sobre datos que se quieran conservar.

| Grupo | Tablas |
|---|---|
| Organización | `entidades`, `unidades_ejecutoras`, `areas` |
| Usuarios y permisos | `usuarios`, `usuarios_entidad`, `asignaciones_area`, `roles`, `modulos`, `permisos`, `roles_permisos`, `usuarios_roles` |
| Proyectos y obras | `proyectos`, `obras`, `obra_responsables`, `avances_obra` |
| Contratos | `proveedores`, `contratos`, `contrato_participantes`, `modificaciones`, `valorizaciones`, `cartas_fianza` |
| Documentos y auditoría | `documentos`, `auditoria` |

Las fechas y horas se guardan en UTC (MySQL arranca con `--default-time-zone=+00:00`).

**Login:** por `correo`, con hash bcrypt/Argon2id. Exige usuario activo y al menos una entidad
activa. Tras 5 intentos fallidos la cuenta se bloquea 15 minutos.

**Usuarios, roles, módulos y permisos:** los gestiona solo el primer usuario creado (id más bajo). La regla está en
`es_gestor()` (`app/Helpers/app_helper.php`); para abrirla a otros, cambiarla por el permiso
`usuarios.gestionar`. Los cambios quedan en `auditoria`.

**Módulos:** catálogo de las partes del sistema (tabla `modulos`). Cada operación (`ver`, `registrar`,
`editar`, `aprobar`, `gestionar`) es una columna booleana. Es informativo: marcar una operación no crea
el permiso `modulo.accion` ni lo otorga. Para agregar una operación nueva, crear la columna y añadirla
a `ModuloModel::OPERACIONES`.

**Permisos:** el módulo administra el catálogo (tabla `permisos`); se otorgan desde Roles. Un permiso
nuevo se asigna solo a Administrador y no tiene efecto hasta que el código lo compruebe. El código
del permiso no se puede cambiar después de crearlo.

**Edición de registros:** los formularios son modales (`public/assets/orange/js/modales.js`) y el
navegador nunca recibe el id: se envía un identificador cifrado con `encryption_key`
(`cifrar_registro()` / `descifrar_registro()`), por lo que esa clave es obligatoria.

## 11. Rutas

| Método | URL | Controlador | Notas |
|---|---|---|---|
| GET | `/` | — | Redirige a `/dashboard` |
| GET/POST | `/login` | `Login::index` | |
| GET | `/logout` | `Logout::index` | |
| GET | `/dashboard` | `Dashboard::index` | Página de bienvenida, protegida con filtro `auth` |
| GET | `/usuarios` | `Usuarios::index` | Solo el primer usuario creado (filtro `gestor`) |
| POST | `/usuarios/guardar` | `Usuarios::guardar` | Crear o editar desde el modal (AJAX) |
| GET | `/roles` | `Roles::index` | Solo el primer usuario creado |
| POST | `/roles/guardar` | `Roles::guardar` | Crear o editar desde el modal (AJAX) |
| GET | `/modulos` | `Modulos::index` | Solo el primer usuario creado |
| POST | `/modulos/guardar` | `Modulos::guardar` | Crear o editar desde el modal (AJAX) |
| GET | `/permisos` | `Permisos::index` | Solo el primer usuario creado |
| POST | `/permisos/guardar` | `Permisos::guardar` | Crear o editar desde el modal (AJAX) |

`Pagos` y `Cliente` están **deshabilitados** (sin rutas ni enlaces): su código sigue en `app/`,
pero consulta las tablas `tbl_*` del esquema anterior.

---

## 12. Notas de la migración CI3 → CI4

> Histórico: describe la app con el esquema anterior (`appidea`, tablas `tbl_*`), ya reemplazado (§10).

- **Estructura**: `application/` → `app/`; `assets/` y `dist/` → `public/`. El código CI3
  original queda en `_ci3_legacy/`.
- **URLs**: ya no llevan `index.php` (`app.indexPage = ''`). Las vistas usan `site_url()`.
- **Configuración**: credenciales y `baseURL` en variables de entorno (`.env.docker` en
  Docker, `.env` sin Docker). `config/globals.php` pasó a `app/Config/Obras.php`
  (proyecto de construcción y tipos de cambio), configurable con
  `obras.idProyectoConstruccion`, `obras.ventaDolar`, `obras.ventaEthereum`.
- **Modelos**: `Admin` → `AdminModel`, `Cliente_model` → `ClienteModel`,
  `Finanza_model` → `FinanzaModel`, `Usuario_model` → `UsuarioModel` (namespace `App\Models`).
  Todas las consultas usan parámetros enlazados (antes se interpolaban variables en el SQL).
- **Autenticación**: el filtro `app/Filters/AuthFilter.php` (alias `auth`) reemplaza la
  comprobación manual en `Dashboard`. Se corrigió el login: en CI3 leía `id_usuario` y
  `nombres_apellidos`, columnas que no existen en `tbl_users`, por lo que la sesión nunca
  se iniciaba. Ahora usa `id_user` y obtiene el nombre de `tbl_persona`. Ya no se guarda la
  contraseña en la sesión.
- **Rendimiento**: `pagos/ajax_list` pasó de ~12 consultas por trabajador a 3 consultas en
  total (con 500 trabajadores: ~16 s → ~1,5 s), con resultados idénticos.
- `form_error()` de CI3 se reemplazó por el helper `form_error_alert()` (`app/Helpers/app_helper.php`).
- **Módulo Clientes / Asignación de personal** (`/cliente`): consultaba `tbl_clientes` y
  columnas de `tbl_persona` (`direccion`, `telefono`, `email`, `edad`) que solo existen en
  el esquema antiguo `db/obras_publicas.sql`, por lo que `/cliente/get_clientes` respondía
  500 (`Table 'appidea.tbl_clientes' doesn't exist`). Ahora lista los trabajadores asignados
  al proyecto activo (`tbl_proyecto_construccion_trabajador`) con el esquema real (§10).
  Además: se quitó el botón "Nuevo cliente", que abría un modal vacío sin acción; la tabla
  escapa el HTML de los datos (antes DataTables los insertaba sin escapar) y muestra un
  mensaje si la carga AJAX falla.

### Pendientes heredados de CI3 (no resueltos en la migración)

- Las vistas llaman a `tareo/actualizar_tareo`, `tareo/eliminar_tareo`, `pagos/ajax_edit`,
  `producto`, `kardex` y `operacion`, que no tienen controlador (tampoco existían en CI3).
- La protección CSRF está activa: todo formulario POST debe incluir `csrf_field()`.

---

## Anexo: ejecución sin Docker (solo desarrollo)

Requiere PHP 8.4 (`intl`, `mbstring`, `mysqli`), Composer 2 y MySQL 8.0.16+.

```bash
composer install
cp .env.example .env                 # editar baseURL y credenciales de BD
php spark key:generate
mysql -u root -p < db/obras_publicas.sql
php spark serve                      # http://localhost:8080
```
