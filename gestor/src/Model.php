<?php
declare(strict_types=1);

final class Model
{
    public const STATES = ['Pendiente', 'En curso', 'Finalizado'];

    public function __construct(public readonly PDO $db) {}

    public function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function list(string $section, string $search = '', string $status = ''): array
    {
        $term = '%' . $search . '%';
        if ($section === 'clientes') {
            return $this->query(
                'SELECT * FROM clientes WHERE razon_social LIKE ? OR ruc LIKE ? OR contacto LIKE ? ORDER BY id DESC',
                [$term, $term, $term]
            )->fetchAll();
        }
        return $this->query(
            'SELECT p.*, c.razon_social FROM proyectos p JOIN clientes c ON c.id=p.cliente_id
             WHERE (p.nombre LIKE ? OR c.razon_social LIKE ?) AND (? = "" OR p.estado = ?) ORDER BY p.id DESC',
            [$term, $term, $status, $status]
        )->fetchAll();
    }

    public function save(string $section, int $id, array $data): void
    {
        if ($section === 'clientes') {
            $columns = ['razon_social', 'ruc', 'contacto', 'correo'];
        } else {
            $columns = ['nombre', 'cliente_id', 'presupuesto', 'inicio', 'fin', 'estado'];
        }
        $values = array_map(static fn ($key) => $data[$key], $columns);
        if ($id) {
            $assignments = implode(', ', array_map(static fn ($key) => "$key = ?", $columns));
            $this->query("UPDATE $section SET $assignments WHERE id = ?", [...$values, $id]);
            return;
        }
        $markers = implode(', ', array_fill(0, count($columns), '?'));
        $fields = implode(', ', $columns);
        $this->query("INSERT INTO $section ($fields) VALUES ($markers)", $values);
    }

    public function audit(string $action, ?int $user = null): void
    {
        $this->query('INSERT INTO auditoria (usuario_id, accion) VALUES (?, ?)', [$user, $action]);
    }
}
