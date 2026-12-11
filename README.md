# Trabajo final SENATI · TecnoSoluciones S.A.

Sistema web de gestión de proyectos y clientes para el caso práctico **TecnoSoluciones S.A.**, del módulo **Backend Developer Web** de SENATI. El caso propone pasar de registros dispersos a una aplicación web con una base de datos compartida.

## Solución del caso práctico

- **Acceso al sistema.** Registro e inicio de sesión, contraseñas con hash, validación de formularios y pausa temporal después de tres intentos fallidos.
- **Clientes.** Alta, consulta, edición y baja, con búsqueda y validación del RUC. La base impide eliminar clientes con proyectos asociados.
- **Proyectos.** Alta, consulta, edición y baja, con cliente asociado, presupuesto, fechas y estado. El listado permite buscar y filtrar.
- **Panel y reportes.** Resumen de clientes, proyectos y presupuesto, historial de actividad y exportación PDF de los listados filtrados.

El [código del gestor](gestor/) usa PHP orientado a objetos, PDO y el patrón MVC. Esta versión se reconstruyó a partir del informe académico. El entorno original usó XAMPP y MySQL; esta copia usa Apache, PHP y MariaDB compatible con MySQL en Docker para facilitar la instalación.

## Probar el trabajo final

Abre Docker Desktop y ejecuta desde la raíz del repositorio:

```sh
docker compose up -d --build gestor
```

Entra a [http://localhost:8085](http://localhost:8085), crea una cuenta de demo, registra un cliente y luego un proyecto asociado. Desde el listado puedes aplicar filtros y exportar un PDF. Usa datos ficticios. Para detener los servicios conservando los datos, ejecuta `docker compose down`.

## Proyecto adicional

[Inventario de almacén](inventario/) es una práctica independiente con Laravel, Blade y SQLite. Permite registrar productos, entradas y salidas, revisar el historial y filtrar productos con stock bajo. Se puede probar con `docker compose up -d --build inventario` en [http://localhost:8086](http://localhost:8086).
