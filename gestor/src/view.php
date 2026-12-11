<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>TecnoSoluciones</title><link rel="stylesheet" href="app.css">
</head>
<body class="<?= $user ? 'workspace' : 'welcome' ?>">
<?php if (!$user): ?>
<div class="access">
  <section class="intro"><div class="brand"><span>TS</span>TecnoSoluciones</div><h1>Sistema de gestión de proyectos</h1><p>Organiza clientes, proyectos y reportes desde un panel de trabajo.</p></section>
  <main class="auth">
    <h2><?= $section === 'registro' ? 'Registro de cuenta' : 'Iniciar sesión' ?></h2>
    <?php if ($message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($token) ?>">
      <input type="hidden" name="accion" value="<?= $section === 'registro' ? 'registro' : 'entrar' ?>">
      <?php if ($section === 'registro'): ?><label>Nombre completo<input name="nombre" required maxlength="100"></label><?php endif; ?>
      <label>Correo electrónico<input name="correo" type="email" required maxlength="190" autocomplete="username"></label>
      <label>Contraseña<input name="clave" type="password" required autocomplete="<?= $section === 'registro' ? 'new-password' : 'current-password' ?>"></label>
      <?php if ($section === 'registro'): ?><label>Confirmar contraseña<input name="confirmar" type="password" required autocomplete="new-password"></label><?php endif; ?>
      <button><?= $section === 'registro' ? 'Crear cuenta' : 'Ingresar' ?></button>
    </form>
    <p><a href="?seccion=<?= $section === 'registro' ? 'acceso' : 'registro' ?>"><?= $section === 'registro' ? 'Volver al acceso' : 'Crear una cuenta de demo' ?></a></p>
  </main>
</div>
<?php else: ?>
<aside>
  <div class="brand"><span>TS</span>TecnoSoluciones</div>
  <nav aria-label="Principal">
    <?php foreach (['panel'=>'Panel de control','clientes'=>'Clientes','proyectos'=>'Proyectos'] as $key => $label): ?>
      <a href="?seccion=<?= e($key) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="profile"><?= e($user['nombre']) ?>
    <form method="post"><input type="hidden" name="csrf" value="<?= e($token) ?>"><button name="accion" value="salir">Cerrar sesión</button></form>
  </div>
</aside>
<main class="main">
<?php if ($message): ?><p class="notice" role="status"><?= e($message) ?></p><?php endif; ?>
<?php if ($section === 'panel'):
    $counts = $model->query('SELECT (SELECT COUNT(*) FROM clientes) clientes, COUNT(*) proyectos, COALESCE(SUM(presupuesto),0) presupuesto FROM proyectos')->fetch();
    $recent = $model->query('SELECT accion, fecha FROM auditoria ORDER BY id DESC LIMIT 6')->fetchAll();
?>
  <header class="heading"><div><h1>Panel de control</h1><p>Resumen de clientes, proyectos y presupuesto.</p></div><a class="button" href="?seccion=proyectos&amp;editar=0">Nuevo proyecto</a></header>
  <div class="stats">
    <?php foreach (['clientes'=>'Clientes','proyectos'=>'Proyectos','presupuesto'=>'Presupuesto total'] as $key => $label): ?>
      <section class="card"><p><?= e($label) ?></p><strong><?= $key === 'presupuesto' ? 'S/ ' . number_format((float) $counts[$key], 2) : e($counts[$key]) ?></strong></section>
    <?php endforeach; ?>
  </div>
  <section class="card"><h2>Actividad reciente</h2>
    <?php if (!$recent): ?><p>Todavía no hay actividad.</p><?php else: ?><ul class="activity">
      <?php foreach ($recent as $row): ?><li><span><?= e($row['accion']) ?></span><time><?= e($row['fecha']) ?></time></li><?php endforeach; ?>
    </ul><?php endif; ?>
  </section>
<?php else:
    $clients = $section === 'clientes';
    $singular = $clients ? 'cliente' : 'proyecto';
    $fields = $clients ? ['razon_social'=>['Razón social','text',150], 'ruc'=>['RUC','text',11], 'contacto'=>['Contacto','text',120], 'correo'=>['Correo','email',190]]
        : ['nombre'=>['Nombre','text',150], 'presupuesto'=>['Presupuesto (S/)','number',0], 'inicio'=>['Inicio','date',0], 'fin'=>['Fin','date',0]];
?>
  <header class="heading"><div><h1><?= e(ucfirst($section)) ?></h1><p><?= $clients ? 'Directorio de clientes y datos de contacto.' : 'Seguimiento de presupuestos, fechas y estados.' ?></p></div>
    <a class="button" href="?seccion=<?= $section ?>&amp;editar=0">Nuevo <?= $singular ?></a>
  </header>
  <?php if ($edit !== null): ?>
    <section class="card"><h2><?= $edit['id'] ? 'Editar' : 'Registrar' ?> <?= $singular ?></h2>
      <form method="post" action="?seccion=<?= $section ?>">
        <input type="hidden" name="csrf" value="<?= e($token) ?>"><input type="hidden" name="id" value="<?= e($edit['id']) ?>">
        <div class="form-grid">
          <?php foreach ($fields as $name => [$label,$type,$max]): ?>
            <label><?= e($label) ?><input required name="<?= $name ?>" type="<?= $type ?>" value="<?= e($edit[$name] ?? '') ?>" <?= $max ? 'maxlength="' . $max . '"' : '' ?> <?= $type === 'number' ? 'min="0" step="0.01"' : '' ?>></label>
          <?php endforeach; ?>
          <?php if (!$clients): ?>
            <label>Cliente<select name="cliente_id" required><option value="">Elige un cliente</option>
              <?php foreach ($model->list('clientes') as $client): ?><option value="<?= e($client['id']) ?>" <?= (int) ($edit['cliente_id'] ?? 0) === (int) $client['id'] ? 'selected' : '' ?>><?= e($client['razon_social']) ?></option><?php endforeach; ?>
            </select></label>
            <label>Estado<select name="estado"><?php foreach (Model::STATES as $value): ?><option <?= ($edit['estado'] ?? '') === $value ? 'selected' : '' ?>><?= e($value) ?></option><?php endforeach; ?></select></label>
          <?php endif; ?>
        </div><button name="accion" value="guardar">Guardar</button> <a href="?seccion=<?= $section ?>">Cancelar</a>
      </form>
    </section>
  <?php endif; ?>
  <section class="card">
    <form class="filters" method="get">
      <input type="hidden" name="seccion" value="<?= $section ?>">
      <input name="q" aria-label="Buscar" placeholder="Buscar por nombre" value="<?= e($search) ?>">
      <?php if (!$clients): ?><select name="estado" aria-label="Estado"><option value="">Todos los estados</option><?php foreach (Model::STATES as $value): ?><option <?= $state === $value ? 'selected' : '' ?>><?= e($value) ?></option><?php endforeach; ?></select><?php endif; ?>
      <button>Buscar</button>
      <a class="button secondary" href="?<?= e(http_build_query(['seccion'=>$section,'q'=>$search,'estado'=>$state,'pdf'=>1])) ?>">Exportar PDF</a>
    </form>
    <?php if (!$rows): ?><p class="empty">No hay registros que mostrar.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr>
      <?php foreach (($clients ? ['Razón social','RUC','Contacto','Correo'] : ['Proyecto','Cliente','Presupuesto','Estado']) as $label): ?><th scope="col"><?= $label ?></th><?php endforeach; ?><th scope="col">Acciones</th>
    </tr></thead><tbody>
      <?php foreach ($rows as $row): ?><tr>
        <?php foreach (($clients ? ['razon_social','ruc','contacto','correo'] : ['nombre','razon_social','presupuesto','estado']) as $key): ?><td><?= e($key === 'presupuesto' ? 'S/ ' . $row[$key] : $row[$key]) ?></td><?php endforeach; ?>
        <td class="actions"><a href="?seccion=<?= $section ?>&amp;editar=<?= e($row['id']) ?>">Editar</a>
          <form method="post" onsubmit="return confirm('¿Eliminar este registro?')"><input type="hidden" name="csrf" value="<?= e($token) ?>"><input type="hidden" name="id" value="<?= e($row['id']) ?>"><button class="danger" name="accion" value="eliminar">Eliminar</button></form>
        </td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
<?php endif; ?>
</main>
<?php endif; ?>
</body></html>
