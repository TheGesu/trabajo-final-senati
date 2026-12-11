<?php
declare(strict_types=1);

require __DIR__ . '/../src/Model.php';
require __DIR__ . '/../src/Pdf.php';

session_start([
    'use_strict_mode' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function go(string $route): never { header('Location: ?' . $route, true, 303); exit; }
function field(string $name, bool $trim = true): string { $value = is_string($_POST[$name] ?? null) ? $_POST[$name] : ''; return $trim ? trim($value) : $value; }
function flash(string $message): void { $_SESSION['flash'] = $message; }
function dateValid(string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

try {
    $database = new PDO(
        sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: '127.0.0.1',
            (int) (getenv('DB_PORT') ?: 3306),
            getenv('DB_NAME') ?: 'bd_tecnosoluciones'
        ),
        getenv('DB_USER') ?: 'gestor',
        getenv('DB_PASSWORD') ?: '',
        [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (PDOException) {
    http_response_code(503);
    exit('No se pudo conectar a la base. Revisa la configuración de entorno.');
}
$model = new Model($database);
$token = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$user = $_SESSION['usuario'] ?? null;
$section = $_GET['seccion'] ?? 'panel';
if (!in_array($section, ['panel','clientes','proyectos','acceso','registro'], true)) {
    http_response_code(404);
    exit('Página no encontrada.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, field('csrf'))) {
        http_response_code(403);
        exit('La sesión del formulario venció. Vuelve a abrirlo.');
    }
    $action = field('accion');
    $return = match ($action) {
        'registro' => 'seccion=registro',
        'entrar' => 'seccion=acceso',
        default => 'seccion=' . $section
    };
    try {
        if ($action === 'registro' && !$user) {
            $name = field('nombre');
            $email = strtolower(field('correo'));
            $password = field('clave', false);
            if (!$name || strlen($name) > 100 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($password) < 8 || strlen($password) > 72 || $password !== field('confirmar', false)) {
                throw new DomainException('Revisa el nombre, correo y contraseña (entre 8 y 72 caracteres, con confirmación).');
            }
            $model->query('INSERT INTO usuarios (nombre, correo, clave) VALUES (?, ?, ?)',
                [$name, $email, password_hash($password, PASSWORD_BCRYPT)]);
            flash('Cuenta creada. Ya puedes iniciar sesión.');
            go('seccion=acceso');
        }
        if ($action === 'entrar' && !$user) {
            $database->beginTransaction();
            $account = $model->query('SELECT * FROM usuarios WHERE correo = ? FOR UPDATE', [strtolower(field('correo'))])->fetch();
            if (!$account) {
                $database->rollBack();
                throw new DomainException('Correo o contraseña incorrectos.');
            }
            $id = (int) $account['id'];
            $until = $account['bloqueado_hasta'];
            if ($until && strtotime($until . ' UTC') > time()) {
                $database->rollBack();
                throw new DomainException('Acceso pausado. Inténtalo de nuevo en cinco minutos.');
            }
            if (!password_verify(field('clave', false), $account['clave'])) {
                $attempts = ($until ? 0 : (int) $account['intentos']) + 1;
                $locked = $attempts >= 3;
                $model->query('UPDATE usuarios SET intentos=?, bloqueado_hasta=? WHERE id=?',
                    [$attempts, $locked ? gmdate('Y-m-d H:i:s', time() + 300) : null, $id]);
                $model->audit($locked ? 'Acceso pausado' : 'Intento fallido', $id);
                $database->commit();
                throw new DomainException($locked ? 'Acceso pausado por cinco minutos.' : 'Correo o contraseña incorrectos.');
            }
            $model->query('UPDATE usuarios SET intentos=0, bloqueado_hasta=NULL WHERE id=?', [$id]);
            $model->audit('Inicio de sesión', $id);
            $database->commit();
            session_regenerate_id(true);
            $_SESSION['usuario'] = ['id' => $id, 'nombre' => $account['nombre']];
            unset($_SESSION['csrf']);
            go('seccion=panel');
        }
        if (!$user) { http_response_code(401); exit('Inicia sesión.'); }
        if ($action === 'salir') {
            $_SESSION = [];
            session_destroy();
            go('seccion=acceso');
        }
        if (!in_array($section, ['clientes', 'proyectos'], true)) {
            http_response_code(400);
            exit('Acción no válida.');
        }
        $id = (int) field('id');
        if ($action === 'eliminar' && $id > 0) {
            $database->beginTransaction();
            $model->query("DELETE FROM $section WHERE id = ?", [$id]);
            $model->audit('Baja en ' . $section, $user['id']);
            $database->commit();
            flash('Registro eliminado.');
        } elseif ($action === 'guardar' && $id >= 0) {
            $return .= '&editar=' . $id;
            if ($section === 'clientes') {
                $keys = ['razon_social','ruc','contacto','correo'];
                $data = array_combine($keys, array_map('field', $keys));
                if (!$data['razon_social'] || strlen($data['razon_social']) > 150
                    || !preg_match('/^\d{11}$/D', $data['ruc']) || strlen($data['contacto']) > 120
                    || strlen($data['correo']) > 190 || !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
                    throw new DomainException('Ingresa una razón social, RUC de 11 dígitos y correo válido.');
                }
            } else {
                $keys = ['nombre','cliente_id','presupuesto','inicio','fin','estado'];
                $data = array_combine($keys, array_map('field', $keys));
                if (!$data['nombre'] || strlen($data['nombre']) > 150 || (int) $data['cliente_id'] < 1
                    || !preg_match('/^\d{1,10}(\.\d{1,2})?$/D', $data['presupuesto'])
                    || !dateValid($data['inicio']) || !dateValid($data['fin']) || $data['fin'] < $data['inicio']
                    || !in_array($data['estado'], Model::STATES, true)) {
                    throw new DomainException('Revisa el cliente, el presupuesto, el estado y el orden de las fechas.');
                }
            }
            $database->beginTransaction();
            $model->save($section, $id, $data);
            $model->audit(($id ? 'Edición' : 'Alta') . ' en ' . $section, $user['id']);
            $database->commit();
            flash('Registro guardado.');
        } else {
            http_response_code(400);
            exit('Acción no válida.');
        }
        go('seccion=' . $section);
    } catch (DomainException | PDOException $exception) {
        if ($database->inTransaction()) { $database->rollBack(); }
        $message = $exception instanceof DomainException ? $exception->getMessage() : match ((int) ($exception->errorInfo[1] ?? 0)) {
            1062 => 'Ya existe un registro con ese correo o RUC.',
            1451 => 'El cliente conserva proyectos asociados.',
            1452 => 'El cliente seleccionado ya no existe.',
            default => 'No se pudo completar la operación.',
        };
        flash($message);
        if ($action === 'guardar' && isset($data)) { $_SESSION['anterior'] = $data; }
        go($return);
    }
}

if (!$user && !in_array($section, ['acceso','registro'], true)) { go('seccion=acceso'); }
if ($user && in_array($section, ['acceso','registro'], true)) { go('seccion=panel'); }
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$state = in_array($_GET['estado'] ?? '', Model::STATES, true) ? $_GET['estado'] : '';
$rows = [];
$edit = null;
if ($user && $section !== 'panel') {
    $rows = $model->list($section, $search, $state);
    if (isset($_GET['pdf'])) {
        $lines = array_map(static fn ($row) => $section === 'clientes'
            ? implode('   /   ', [$row['ruc'], $row['razon_social'], $row['correo']])
            : implode('   /   ', [$row['nombre'], $row['razon_social'], $row['estado'], 'S/ ' . $row['presupuesto']]), $rows);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $section . '.pdf"');
        echo Pdf::report(ucfirst($section), $lines);
        exit;
    }
    if (isset($_GET['editar'])) {
        $id = (int) $_GET['editar'];
        $edit = $id ? $model->query("SELECT * FROM $section WHERE id=?", [$id])->fetch() : ['id' => 0];
        if ($edit === false) { http_response_code(404); exit('Registro no encontrado.'); }
        $edit = array_replace($edit, $_SESSION['anterior'] ?? []);
    }
}
$message = $_SESSION['flash'] ?? null;
unset($_SESSION['flash'], $_SESSION['anterior']);
require __DIR__ . '/../src/view.php';
