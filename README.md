# Portafolio web full stack

Dos proyectos educativos con interfaz web, lógica del servidor y persistencia de datos.

| Proyecto | Tecnologías | Qué puedes probar |
| --- | --- | --- |
| [TecnoSoluciones](gestor/) | PHP, PDO, MariaDB compatible con MySQL, Apache | Registro y acceso, clientes y proyectos, filtros, auditoría y reportes PDF |
| [Inventario de almacén](inventario/) | Laravel, Blade, SQLite | Alta de productos, entradas y salidas, alerta de stock bajo e historial |

## Ejecutar localmente

Se necesita Docker Desktop en modo de contenedores Linux, o Docker Engine con Compose. Desde la raíz del repositorio:

```sh
docker compose up -d --build
```

- TecnoSoluciones: http://localhost:8085. Crea una cuenta de demo desde «Crear una cuenta de demo», agrega un cliente y luego crea un proyecto asociado.
- Inventario: http://localhost:8086. Crea un producto y registra una entrada de unidades.

Los servicios están vinculados a localhost. Usa datos ficticios. Las bases se guardan en volúmenes de Docker. Para detener las apps y conservar los datos, corre `docker compose down`.

## Origen

TecnoSoluciones es una reconstrucción basada en el trabajo académico del curso Backend Developer Web de SENATI. El informe documenta el flujo original con XAMPP y MySQL. La versión de este repositorio usa Docker para reproducir el entorno y conserva el patrón MVC, la conexión PDO y el flujo principal. No incluye el informe, capturas con datos personales ni la base original.

Inventario de almacén es un proyecto adicional de práctica, desarrollado con Laravel. La actualización del stock y el registro del movimiento se hacen en una transacción. Una salida no puede llevar el stock por debajo de cero.
