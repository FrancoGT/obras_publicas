#!/bin/bash
# Crea (o actualiza) el usuario de la aplicación con los datos de .env.docker.
#
# MySQL lo ejecuta automáticamente UNA sola vez, cuando el volumen db_data está
# vacío, después de importar 01-obras_publicas.sql.
#
# También se puede ejecutar a mano para sincronizar el usuario/contraseña con
# .env.docker sin borrar datos (ver README, "Sincronizar credenciales"):
#   docker compose up -d --force-recreate db
#   docker compose exec db bash /docker-entrypoint-initdb.d/02-crear-usuario.sh
set -euo pipefail

: "${database_default_database:=sigop_arequipa}"
: "${database_default_username:?Falta database_default_username en .env.docker}"
: "${database_default_password:?Falta database_default_password en .env.docker}"

echo "[init] Creando/actualizando usuario '${database_default_username}' con acceso a '${database_default_database}'"

mysql -uroot -p"${MYSQL_ROOT_PASSWORD}" <<-SQL
    CREATE USER IF NOT EXISTS '${database_default_username}'@'%' IDENTIFIED BY '${database_default_password}';
    ALTER USER '${database_default_username}'@'%' IDENTIFIED BY '${database_default_password}';
    GRANT SELECT, INSERT, UPDATE, DELETE ON \`${database_default_database}\`.* TO '${database_default_username}'@'%';
    FLUSH PRIVILEGES;
SQL
