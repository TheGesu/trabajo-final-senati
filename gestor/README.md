# TecnoSoluciones S.A.

Reconstrucción del trabajo final de SENATI del módulo Backend Developer Web. El proyecto original se desarrolló y probó con **XAMPP, PHP orientado a objetos, MySQL, PDO y MVC**.

## Ejecutar con XAMPP en Windows

1. Instala [XAMPP con PHP 8.2](https://www.apachefriends.org/download.html). Inicia **Apache** y **MySQL** desde su panel. XAMPP incluye MariaDB, compatible con el esquema MySQL de este trabajo.
2. En phpMyAdmin crea una base llamada `bd_tecnosoluciones`, con codificación `utf8mb4`. Selecciona esa base e importa [sql/schema.sql](sql/schema.sql). Crea un usuario local `gestor` con contraseña propia y permisos de lectura, inserción, actualización y eliminación sobre esa base.
3. Copia esta carpeta `gestor` a `C:\xampp\apps\gestor_proyectos_tecno`. Copia [xampp/tecnosoluciones.conf.example](xampp/tecnosoluciones.conf.example) a `C:\xampp\apache\conf\extra\httpd-tecnosoluciones.conf` y cambia el valor de `DB_PASSWORD`. Si MySQL usa otro puerto, actualiza también `DB_PORT`. Si instalaste XAMPP en otra ruta, ajusta las rutas del ejemplo.
4. Abre `C:\xampp\apache\conf\httpd.conf` y agrega al final:

   ```apache
   Include "conf/extra/httpd-tecnosoluciones.conf"
   ```

   Este alias deja accesible solo la carpeta `public` desde el navegador y restringe el acceso al equipo local.

5. Reinicia Apache en el panel de XAMPP y abre [http://localhost/gestor_proyectos_tecno/](http://localhost/gestor_proyectos_tecno/). Si Apache escucha en el puerto 8085, como en la entrega, usa [http://localhost:8085/gestor_proyectos_tecno/](http://localhost:8085/gestor_proyectos_tecno/). Si estás usando el gestor con Docker en ese mismo puerto, detén ese contenedor primero con `docker compose stop gestor`.

Crea un usuario de demo, registra un cliente y luego un proyecto. Desde el listado puedes filtrar los registros y descargar un reporte PDF.

## Alternativa con Docker

Desde la raíz del repositorio ejecuta `docker compose up -d --build gestor` y abre [http://localhost:8085](http://localhost:8085). Usa datos ficticios. Las cuentas de la demo local comparten sus registros.
