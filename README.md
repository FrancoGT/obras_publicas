# Obras Públicas — CodeIgniter 4 en Docker

Sistema de gestión de obras (pagos semanales a trabajadores, tareo y clientes),
migrado de **CodeIgniter 3** a **CodeIgniter 4.7.6**. El despliegue se hace con
**Docker Compose**: un contenedor con PHP 8.4 + Apache para la aplicación y otro con
MySQL 8.4 que importa la base de datos automáticamente.

```
                 ┌──────────────────────────────┐        ┌──────────────────────────┐
 navegador ───►  │  app  (obras_app)            │ ─────► │  db  (obras_db)          │
 :8080           │  PHP 8.4 + Apache            │  3306  │  MySQL 8.4               │
                 │  DocumentRoot = public/      │        │  BD appidea              │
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
primera vez tarda 30–60 s porque MySQL importa `db/appidea.sql` y crea `obras_user`.

Abrir **http://localhost:8080** — usuario de prueba: **admin / admin**.

### Comprobar que todo funciona

```powershell
docker compose ps                                                   # (1)
docker compose exec app php spark db:table tbl_users --limit-rows 1 # (2)
```

1. Deben aparecer **`obras_app`** y **`obras_db`**, ambos `Up ... (healthy)`.
2. Debe mostrar la fila del usuario `admin`. Si muestra `Unable to connect to the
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
docker compose exec db mysql -uroot -p appidea

# Con el mismo usuario y contraseña que usa la app
docker compose exec db sh -c 'mysql -h127.0.0.1 -u"$database_default_username" -p"$database_default_password" appidea'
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
    `01-appidea.sql` (estructura y datos) y `02-crear-usuario.sh` (usuario de la app con
    `SELECT, INSERT, UPDATE, DELETE` sobre `appidea`). Puerto expuesto solo en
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
| `database_default_database` | `appidea` | Nombre de la BD (la crea el volcado SQL; no cambiar) |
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
# Respaldo (genera backup_appidea.sql en la carpeta actual)
docker compose exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" appidea' > backup_appidea.sql

# Restauración (PowerShell no tiene la redirección "<")
Get-Content backup_appidea.sql -Raw | docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" appidea'

# Restauración en Linux/macOS
docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" appidea' < backup_appidea.sql
```

> En Windows PowerShell 5.1, `>` guarda el archivo en UTF-16. Si el respaldo se va a
> usar fuera de PowerShell, generarlo así:
> `docker compose exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" appidea' | Out-File -Encoding utf8 backup_appidea.sql`

---

## 6. Actualizar, sincronizar credenciales y reinicializar

### Desplegar una nueva versión del código

```powershell
git pull
docker compose up -d --build --wait
docker compose exec app php spark cache:clear
```

Los datos de MySQL y los volúmenes de `writable/` no se tocan.

### Sincronizar credenciales sin borrar datos

Si se cambió `database_default_username` o `database_default_password` en `.env.docker`
después de la primera instalación:

```powershell
docker compose up -d --force-recreate --wait          # los contenedores leen el .env.docker nuevo
docker compose exec db bash /docker-entrypoint-initdb.d/02-crear-usuario.sh
docker compose exec app php spark db:table tbl_users --limit-rows 1   # verificar
```

El script crea el usuario si no existe y, si existe, le pone la contraseña de
`.env.docker`. Requiere que `MYSQL_ROOT_PASSWORD` siga siendo la de la primera instalación.

> Si cambiaste `MYSQL_ROOT_PASSWORD` y ya no recuerdas la original, la única salida es
> reinstalar la base de datos (abajo).

### Reinstalar la base de datos desde cero

Borra **todos** los datos (BD, logs, sesiones y uploads) y vuelve a importar
`db/appidea.sql` con las credenciales actuales de `.env.docker`:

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
docker compose exec app php spark db:table tbl_users --limit-rows 1
#    La primera tabla muestra hostname=db, database=appidea, username=obras_user.
#    Si hostname no es "db" -> causa C. Si sale "Access denied" -> causa B

# 4. ¿Esas credenciales funcionan directamente en MySQL?
docker compose exec db sh -c 'mysql -h127.0.0.1 -u"$database_default_username" -p"$database_default_password" -e "select 1" appidea'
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
   0 2 * * * cd /opt/obras_publicas && docker compose exec -T db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" appidea' > /opt/backups/appidea_$(date +\%F).sql
   ```

---

## 9. Estructura del proyecto

```
app/            Controladores, modelos, vistas, filtros y configuración
public/         ÚNICA carpeta pública (index.php, .htaccess, assets/, dist/)
system/         Núcleo de CodeIgniter 4 (no modificar)
writable/       Cache, logs, sesiones, uploads (volúmenes en Docker)
db/             Volcados SQL (appidea.sql = BD principal, se importa al crear el contenedor db;
                obras_publicas.sql = esquema antiguo, NO lo usa la aplicación)
docker/         Configuración de Apache, PHP y MySQL para los contenedores
_ci3_legacy/    Código original en CodeIgniter 3 (solo respaldo; no se copia a la imagen)
```

## 10. Esquema de la base de datos (`appidea`)

Esquema **real** que usa la aplicación, obtenido de `information_schema` de la BD creada
por `db/appidea.sql` en MySQL 8.4 (21 tablas, todas InnoDB). Las PK son `INT AUTO_INCREMENT`
(el `INT(150)` del volcado es solo ancho de visualización y MySQL 8 lo ignora).

> `db/obras_publicas.sql` es un esquema anterior e **incompatible**: tiene `tbl_clientes`
> y una `tbl_persona` con `documento`, `direccion`, `telefono`, `email`, `gender` y `edad`.
> Ninguna de esas tablas/columnas existe en `appidea`; no importar ese archivo.

### Diagrama de relaciones

```mermaid
erDiagram
    tbl_persona ||--o{ tbl_users : "id_persona"
    tbl_persona ||--o{ tbl_trabajador : "id_persona"
    tbl_area_cargo |o--o{ tbl_trabajador : "id_area_cargo"
    tbl_trabajador ||--o{ tbl_cuenta : "id_trabajador"
    tbl_proyecto_construccion ||--o{ tbl_proyecto_construccion_trabajador : ""
    tbl_trabajador ||--o{ tbl_proyecto_construccion_trabajador : ""
    tbl_proyecto_construccion ||--o{ tbl_sueldo_semanal : ""
    tbl_trabajador ||--o{ tbl_sueldo_semanal : ""
    tbl_control_horas ||--o{ tbl_control_horas_trabajador : ""
    tbl_trabajador ||--o{ tbl_control_horas_trabajador : ""
    tbl_proyecto_construccion ||--o{ tbl_control_horas_trabajador : ""
    tbl_proyecto_construccion ||--o{ tbl_detalle_adelanto_semanal : ""
    tbl_adelanto_semanal ||--o{ tbl_detalle_adelanto_semanal : ""
    tbl_deposito ||--o{ tbl_detalle_deposito : ""
    tbl_trabajador ||--o{ tbl_detalle_deposito : ""
    tbl_proyecto_construccion ||--o{ tbl_detalle_deposito : ""
    tbl_proyecto_construccion ||--o{ tbl_detalle_proyecto_obra : ""
    tbl_obra ||--o{ tbl_detalle_proyecto_obra : ""
    tbl_obra ||--o{ tbl_material_obra_costo : ""
    tbl_material ||--o{ tbl_material_obra_costo : ""
    tbl_costo ||--o{ tbl_material_obra_costo : ""
    tbl_costo_adicional ||--o{ tbl_material_obra_costo : ""
```

### Personas, usuarios y trabajadores

| Tabla | Columnas | Notas |
|---|---|---|
| `tbl_persona` | `id_persona` PK · `nombres` varchar(100) · `apellidos` varchar(100) NULL | Solo nombre y apellidos |
| `tbl_users` | `id_user` PK · `id_persona` FK→persona · `username` varchar(150) · `password` varchar(150) · `tipo` tinyint(1) · `estado_usuario` tinyint(1) | `password` en MD5. El login exige `estado_usuario = 1` |
| `tbl_area_cargo` | `id_area_cargo` PK · `cod_area_cargo` varchar(100) NULL · `area` varchar(100) · `cargo` varchar(100) NULL · `estado_area_cargo` tinyint(1) | Ej.: Obra / Obrero |
| `tbl_trabajador` | `id_trabajador` PK · `cod_trabajador` varchar(100) NULL **UNIQUE** · `id_persona` FK→persona · `id_area_cargo` FK→area_cargo NULL · `estado_trabajador` tinyint(1) | `1` = activo |
| `tbl_cuenta` | `id_cuenta` PK · `id_trabajador` FK→trabajador · `email` varchar(50) NULL · `cod_metamask` varchar(50) NULL | Cuenta de pago (Ethereum) del trabajador |

### Proyecto y personal asignado

| Tabla | Columnas | Notas |
|---|---|---|
| `tbl_proyecto_construccion` | `id_proyecto_construccion` PK · `nombre_proyecto` varchar(45) · `fecha_inicio` date · `fecha_fin` date NULL · `estado_proyecto` tinyint(1) | El proyecto activo se elige con `obras.idProyectoConstruccion` |
| `tbl_proyecto_construccion_trabajador` | `id_proyecto_construccion_trabajador` PK · `id_proyecto_construccion` FK · `id_trabajador` FK | Asignación de personal a un proyecto (módulo `/cliente`) |
| `tbl_sueldo_semanal` | `id_sueldo_semanal` PK · `id_proyecto_construccion` FK · `id_trabajador` FK · `monto_sueldo_semanal` decimal(10,2) = 0.00 | Sueldo semanal del trabajador en el proyecto |
| `tbl_control_horas` | `id_control_horas` PK · `fecha_control_horas` date | Un registro por día de tareo |
| `tbl_control_horas_trabajador` | `id_control_horas_trabajador` PK · `id_trabajador` FK · `id_control_horas` FK · `id_proyecto_construccion` FK · `horas` decimal(10,2) = 0.00 | Horas trabajadas por día (tareo lun–sáb) |
| `tbl_adelanto_semanal` | `id_adelanto_semanal` PK · `monto_adelanto_semanal` decimal(10,2) = 0.00 · `fecha_adelanto_semanal` date | |
| `tbl_detalle_adelanto_semanal` | `id_detalle_adelanto_semanal` PK · `id_proyecto_construccion` FK · `id_adelanto_semanal` FK | Adelantos del proyecto (no por trabajador) |
| `tbl_deposito` | `id_deposito` PK · `amount` varchar(100) · `divisa` varchar(100) NULL · `medio_pago` varchar(100) NULL | `amount` es texto, no numérico |
| `tbl_detalle_deposito` | `id_detalle_deposito` PK · `id_deposito` FK · `id_trabajador` FK · `id_proyecto_construccion` FK · `estado_deposito` tinyint(1) | Pagos realizados a cada trabajador |
| `tbl_tasa` | `id_tasa` PK · `soles_dolares` varchar(100) · `dolares_ethereum` varchar(100) | La app usa en su lugar `Config\Obras` (`ventaDolar`, `ventaEthereum`) |

### Obras, materiales y costos

| Tabla | Columnas | Notas |
|---|---|---|
| `tbl_obra` | `id_obra` PK · `tipo` tinyint(1) · `estado_obra` tinyint(1) | `tipo`: 1 = casco gris, 2 = casco rojo / acabados |
| `tbl_detalle_proyecto_obra` | `id_detalle_proyecto_obra` PK · `id_proyecto_construccion` FK · `id_obra` FK | Obras de cada proyecto |
| `tbl_material` | `id_material` PK · `nombre_material` varchar(45) · `unidad` varchar(45) · `estado_material` tinyint(1) | |
| `tbl_costo` | `id_costo` PK · `precio_unitario` decimal(10,2) · `cantidad` decimal(10,2) · `estado_costo` tinyint(1) | |
| `tbl_costo_adicional` | `id_costo_adicional` PK · `precio` decimal(10,2) · `estado_costo_adicional` tinyint(1) | |
| `tbl_material_obra_costo` | `id_material_obra` PK · `id_obra` FK · `id_material` FK · `id_costo` FK · `fecha_costo` date · `estado_material_obra_costo` tinyint(1) · `id_costo_adicional` FK | Materiales usados en cada obra y su costo |

Todas las columnas son `NOT NULL` salvo las marcadas `NULL`. Las FK no tienen
`ON DELETE`/`ON UPDATE` (comportamiento `RESTRICT`).

### Datos de ejemplo que carga `appidea.sql`

| Tabla | Filas | | Tabla | Filas |
|---|---|---|---|---|
| `tbl_persona` | 501 | | `tbl_control_horas` | 6 (una semana) |
| `tbl_trabajador` | 500 | | `tbl_control_horas_trabajador` | 3000 |
| `tbl_proyecto_construccion_trabajador` | 500 | | `tbl_material` | 76 |
| `tbl_sueldo_semanal` | 500 | | `tbl_material_obra_costo` | 147 |
| `tbl_users` | 2 | | `tbl_area_cargo` | 2 |
| `tbl_proyecto_construccion` | 1 | | `tbl_cuenta` | 1 |

`tbl_deposito` y `tbl_detalle_deposito` empiezan vacías.

Para revisar el esquema en un contenedor en marcha:

```bash
docker compose exec app php spark db:table --show
docker compose exec app php spark db:table tbl_trabajador --metadata
```

## 11. Rutas

| Método | URL | Controlador | Notas |
|---|---|---|---|
| GET | `/` , `/pagos` | `Pagos::index` | Página por defecto |
| GET | `/pagos/ajax_list` | `Pagos::ajaxList` | JSON para DataTables |
| POST | `/pagos/actualizar_control_semanal` | `Pagos::actualizarControlSemanal` | Actualiza horas lun–sáb |
| GET/POST | `/login` | `Login::index` | |
| GET | `/logout` | `Logout::index` | |
| GET | `/dashboard` | `Dashboard::index` | Protegida con filtro `auth` |
| GET | `/cliente` | `Cliente::index` | Asignación de personal del proyecto activo |
| GET | `/cliente/get_clientes` | `Cliente::getClientes` | JSON para DataTables: trabajadores asignados (código, nombres, apellidos, área, cargo, email, estado) |

---

## 12. Notas de la migración CI3 → CI4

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
- Las contraseñas se guardan en **MD5**. Se recomienda migrar a `password_hash()` /
  `password_verify()`.
- La protección CSRF está desactivada (igual que en CI3). Para activarla, descomentar
  `'csrf'` en `$globals` de `app/Config/Filters.php` y enviar el token en los formularios/AJAX.

---

## Anexo: ejecución sin Docker (solo desarrollo)

Requiere PHP 8.4 (`intl`, `mbstring`, `mysqli`), Composer 2 y MySQL 5.7+/MariaDB 10.3+.

```bash
composer install
cp .env.example .env                 # editar baseURL y credenciales de BD
php spark key:generate
mysql -u root -p < db/appidea.sql
php spark serve                      # http://localhost:8080
```
