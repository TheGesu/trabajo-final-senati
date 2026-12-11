# TecnoSoluciones

Reconstrucción del proyecto académico de gestión de clientes y proyectos. Usa PHP orientado a objetos, PDO, MariaDB compatible con MySQL y Apache. Separa el controlador frontal, el acceso a datos y las vistas.

Desde la raíz del repositorio ejecuta `docker compose up -d --build gestor` y abre http://localhost:8085. Crea un usuario de demo, agrega un cliente y registra un proyecto. Los listados exportan el conjunto filtrado como PDF.

Las cuentas de la demo local comparten los registros. Para alojarla en internet, agrega control de acceso por rol y restringe el registro. No uses datos reales en esta demo.
