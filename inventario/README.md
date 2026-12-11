# Inventario de almacén

Demo de Laravel 13, Blade y SQLite. Registra productos por SKU, entradas y salidas, consulta el historial y filtra existencias bajas.

Desde la raíz del repositorio ejecuta `docker compose up -d --build inventario` y abre http://localhost:8086. El contenedor instala las dependencias con Composer, crea una clave local y aplica las migraciones al iniciar.

La app está pensada para demostración local. Para uso compartido haría falta agregar autenticación y autorización de usuarios.
