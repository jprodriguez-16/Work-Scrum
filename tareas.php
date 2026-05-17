<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_login();

$pagina_activa = 'tareas';
$titulo_pagina = 'Tareas';
$id = uid();
$error = ''; $exito = '';

$accion   = $_POST['accion'] ?? $_GET['accion'] ?? '';
$tarea_id = (int)($_POST['tid'] ?? $_GET['tid'] ?? 0);

if ($accion === 'crear' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $titulo    = trim($_POST['titulo']      ?? '');
    $desc      = trim($_POST['descripcion'] ?? '');
    $materia   = (int)($_POST['materia_id'] ?? 0) ?: null;
    $prioridad = $_POST['prioridad'] ?? 'media';
    $limite    = $_POST['fecha_limite'] ?? '';
    $pts       = ['alta'=>20,'media'=>10,'baja'=>5][$prioridad] ?? 10;

    if (!$titulo) { $error = 'El título es obligatorio.'; }
    else {
        execute("INSERT INTO tareas (usuario_id,materia_id,titulo,descripcion,prioridad,fecha_limite,puntos_val)
                 VALUES(?,?,?,?,?,?,?)", 'iissssi', [$id,$materia,$titulo,$desc,$prioridad,$limite?:null,$pts]);
        header('Location: /studybuddy/tareas.php?msg=creada'); exit;
    }
}

if ($accion === 'actualizar' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $titulo    = trim($_POST['titulo']      ?? '');
    $desc      = trim($_POST['descripcion'] ?? '');
    $materia   = (int)($_POST['materia_id'] ?? 0) ?: null;
    $prioridad = $_POST['prioridad'] ?? 'media';
    $estado    = $_POST['estado']    ?? 'pendiente';
    $limite    = $_POST['fecha_limite'] ?? '';

    $completada_en = null;
    if ($estado === 'completada') {
        $t = fetch_one("SELECT estado, puntos_val FROM tareas WHERE id=? AND usuario_id=?", 'ii', [$tarea_id, $id]);
        if ($t && $t['estado'] !== 'completada') {
            $completada_en = date('Y-m-d H:i:s');
            execute("UPDATE usuarios SET puntos=puntos+? WHERE id=?", 'ii', [$t['puntos_val'], $id]);
            $_SESSION['puntos'] = (int)($_SESSION['puntos']??0) + $t['puntos_val'];
            verificar_logros($id);
        }
    }
    execute("UPDATE tareas SET titulo=?,descripcion=?,materia_id=?,prioridad=?,estado=?,fecha_limite=?,completada_en=? WHERE id=? AND usuario_id=?",
            'ssiissiii', [$titulo,$desc,$materia,$prioridad,$estado,$limite?:null,$completada_en,$tarea_id,$id]);
    header('Location: /studybuddy/tareas.php?msg=actualizada'); exit;
}

if ($accion === 'eliminar' && $tarea_id) {
    verify_csrf();
    execute("DELETE FROM tareas WHERE id=? AND usuario_id=?", 'ii', [$tarea_id, $id]);
    header('Location: /studybuddy/tareas.php?msg=eliminada'); exit;
}

if ($accion === 'completar' && $tarea_id) {
    $t = fetch_one("SELECT estado, puntos_val FROM tareas WHERE id=? AND usuario_id=?", 'ii', [$tarea_id, $id]);
    if ($t) {
        $nuevo = $t['estado'] === 'completada' ? 'pendiente' : 'completada';
        execute("UPDATE tareas SET estado=?, completada_en=? WHERE id=? AND usuario_id=?",
                'ssii', [$nuevo, $nuevo==='completada' ? date('Y-m-d H:i:s') : null, $tarea_id, $id]);
        if ($nuevo === 'completada') {
            execute("UPDATE usuarios SET puntos=puntos+? WHERE id=?", 'ii', [$t['puntos_val'], $id]);
            $_SESSION['puntos'] = (int)($_SESSION['puntos']??0) + $t['puntos_val'];
            verificar_logros($id);
        }
        header('Location: /studybuddy/tareas.php'); exit;
    }
}

$filtro_estado = $_GET['estado'] ?? '';
$filtro_prio   = $_GET['prio']   ?? '';

$where = 'WHERE t.usuario_id=?';
$types = 'i';
$params = [$id];
if ($filtro_estado) { $where .= ' AND t.estado=?'; $types .= 's'; $params[] = $filtro_estado; }
if ($filtro_prio)   { $where .= ' AND t.prioridad=?'; $types .= 's'; $params[] = $filtro_prio; }

$tareas   = fetch_all("SELECT t.*, m.nombre AS materia, m.color, m.icono FROM tareas t
  LEFT JOIN materias m ON t.materia_id=m.id $where ORDER BY t.prioridad='alta' DESC,
  t.estado='completada' ASC, t.fecha_limite ASC, t.created_at DESC", $types, $params);
$materias = fetch_all("SELECT id,nombre,color,icono FROM materias WHERE activa=1 ORDER BY nombre");

$editando = null;
if ($accion==='editar' && $tarea_id)
    $editando = fetch_one("SELECT * FROM tareas WHERE id=? AND usuario_id=?", 'ii', [$tarea_id, $id]);

$msg = $_GET['msg'] ?? '';

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-tasks" style="color:var(--accent);"></i> Tareas</h1>
    <p><?= count($tareas) ?> tarea(s) <?= $filtro_estado ?: 'en total' ?></p>
  </div>
  <button onclick="toggleForm()" class="btn btn-primary">
    <i class="fas fa-plus"></i> Nueva tarea
  </button>
</div>

<?php if ($msg==='creada'):     ?><div class="alert alert-success">✅ Tarea creada correctamente.</div><?php endif; ?>
<?php if ($msg==='actualizada'):?><div class="alert alert-success">✅ Tarea actualizada.</div><?php endif; ?>
<?php if ($msg==='eliminada'):  ?><div class="alert alert-success">🗑️ Tarea eliminada.</div><?php endif; ?>
<?php if ($error):              ?><div class="alert alert-error">⚠️ <?= h($error) ?></div><?php endif; ?>

<!-- FORM CREAR/EDITAR -->
<div id="form-tarea" style="display:<?= ($accion==='nueva'||$accion==='editar'||$error)?'block':'none' ?>;margin-bottom:20px;">
  <div class="card">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:18px;">
      <i class="fas fa-<?= $editando?'edit':'plus-circle' ?>" style="color:var(--accent);"></i>
      <?= $editando ? 'Editar tarea' : 'Nueva tarea' ?>
    </h3>
    <form method="POST">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="accion" value="<?= $editando?'actualizar':'crear' ?>">
      <?php if ($editando): ?><input type="hidden" name="tid" value="<?= $editando['id'] ?>"><?php endif; ?>
      <div class="form-grid">
        <div class="form-group">
          <label>Título *</label>
          <input type="text" name="titulo" required placeholder="¿Qué tienes que hacer?"
                 value="<?= h($editando['titulo']??'') ?>">
        </div>
        <div class="form-group">
          <label>Materia</label>
          <select name="materia_id">
            <option value="">— Sin materia —</option>
            <?php foreach ($materias as $m): ?>
              <option value="<?= $m['id'] ?>" <?= ($editando['materia_id']??'')==$m['id']?'selected':'' ?>>
                <?= h($m['icono'].' '.$m['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Prioridad</label>
          <select name="prioridad">
            <?php foreach (['alta'=>'🔴 Alta','media'=>'🟡 Media','baja'=>'🟢 Baja'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($editando['prioridad']??'media')===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Fecha límite</label>
          <input type="date" name="fecha_limite" value="<?= h($editando['fecha_limite']??'') ?>">
        </div>
        <?php if ($editando): ?>
        <div class="form-group">
          <label>Estado</label>
          <select name="estado">
            <?php foreach (['pendiente'=>'⏳ Pendiente','en_progreso'=>'🔄 En progreso','completada'=>'✅ Completada'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= ($editando['estado']??'pendiente')===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="form-group" style="<?= $editando?'':'grid-column:1/-1' ?>">
          <label>Descripción</label>
          <textarea name="descripcion" rows="3" placeholder="Detalles opcionales..."><?= h($editando['descripcion']??'') ?></textarea>
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-<?= $editando?'save':'plus' ?>"></i> <?= $editando?'Guardar':'Crear tarea' ?>
        </button>
        <button type="button" onclick="toggleForm()" class="btn btn-secondary">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- FILTROS -->
<div class="toolbar" style="margin-bottom:16px;">
  <a href="/studybuddy/tareas.php" class="btn <?= !$filtro_estado&&!$filtro_prio?'btn-primary':'btn-secondary' ?> btn-sm">Todas</a>
  <a href="?estado=pendiente" class="btn <?= $filtro_estado==='pendiente'?'btn-primary':'btn-secondary' ?> btn-sm">⏳ Pendientes</a>
  <a href="?estado=en_progreso" class="btn <?= $filtro_estado==='en_progreso'?'btn-primary':'btn-secondary' ?> btn-sm">🔄 En progreso</a>
  <a href="?estado=completada" class="btn <?= $filtro_estado==='completada'?'btn-primary':'btn-secondary' ?> btn-sm">✅ Completadas</a>
  <span style="color:var(--border2);">|</span>
  <a href="?prio=alta" class="btn <?= $filtro_prio==='alta'?'btn-primary':'btn-secondary' ?> btn-sm">🔴 Alta</a>
  <a href="?prio=media" class="btn <?= $filtro_prio==='media'?'btn-primary':'btn-secondary' ?> btn-sm">🟡 Media</a>
  <a href="?prio=baja" class="btn <?= $filtro_prio==='baja'?'btn-primary':'btn-secondary' ?> btn-sm">🟢 Baja</a>
</div>

<!-- LISTA DE TAREAS -->
<?php if (empty($tareas)): ?>
<div class="card" style="text-align:center;padding:50px;color:var(--muted);">
  <i class="fas fa-tasks" style="font-size:3rem;margin-bottom:12px;display:block;opacity:.3;"></i>
  <p>No tienes tareas que mostrar.</p>
  <button onclick="toggleForm()" class="btn btn-primary" style="margin-top:14px;">
    <i class="fas fa-plus"></i> Crear primera tarea
  </button>
</div>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>⬜</th><th>Tarea</th><th>Materia</th><th>Prioridad</th><th>Estado</th><th>Vence</th><th>Pts</th><th>Acciones</th></tr>
    </thead>
    <tbody>
      <?php foreach ($tareas as $t):
        $vence = $t['fecha_limite'] ? strtotime($t['fecha_limite']) : null;
        $dias  = $vence ? (int)ceil(($vence-time())/86400) : null;
        $urgente = $dias !== null && $dias <= 1 && $t['estado'] !== 'completada';
      ?>
      <tr style="<?= $t['estado']==='completada'?'opacity:.6;':'' ?>">
        <td>
          <form method="POST" style="display:inline">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <input type="hidden" name="accion" value="completar">
            <input type="hidden" name="tid" value="<?= $t['id'] ?>">
            <button type="submit" style="font-size:18px;background:none;border:none;cursor:pointer;padding:2px;">
              <?= $t['estado']==='completada' ? '✅' : '⬜' ?>
            </button>
          </form>
        </td>
        <td>
          <div style="font-weight:600;<?= $t['estado']==='completada'?'text-decoration:line-through;color:var(--muted);':'' ?>">
            <?= h($t['titulo']) ?>
          </div>
          <?php if ($t['descripcion']): ?>
            <div style="font-size:11px;color:var(--muted);margin-top:2px;"><?= h(substr($t['descripcion'],0,60)) ?>...</div>
          <?php endif; ?>
        </td>
        <td>
          <?php if ($t['materia']): ?>
            <span style="background:<?= h($t['color']) ?>22;color:<?= h($t['color']) ?>;border:1px solid <?= h($t['color']) ?>44;border-radius:20px;padding:3px 10px;font-size:11px;font-weight:600;">
              <?= h($t['icono']??'') ?> <?= h($t['materia']) ?>
            </span>
          <?php else: ?>
            <span style="color:var(--muted);font-size:12px;">—</span>
          <?php endif; ?>
        </td>
        <td><span class="<?= badge_prioridad($t['prioridad']) ?>"><?= h($t['prioridad']) ?></span></td>
        <td><span class="<?= badge_estado_tarea($t['estado']) ?>"><?= h(str_replace('_',' ',$t['estado'])) ?></span></td>
        <td style="font-size:12px;color:<?= $urgente?'#dc2626':'var(--muted)' ?>;">
          <?php if ($dias !== null): ?>
            <?= $dias<=0 ? '⚠️ Vencida' : ($dias==1 ? '⚡ Mañana' : h(date('d/m/Y', $vence))) ?>
          <?php else: ?>—<?php endif; ?>
        </td>
        <td style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--accent);">+<?= $t['puntos_val'] ?></td>
        <td style="white-space:nowrap;">
          <a href="?accion=editar&tid=<?= $t['id'] ?>" class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></a>
          <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar esta tarea?')">
            <input type="hidden" name="csrf" value="<?= csrf() ?>">
            <input type="hidden" name="accion" value="eliminar">
            <input type="hidden" name="tid" value="<?= $t['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<script>
function toggleForm(){
  const f = document.getElementById('form-tarea');
  f.style.display = f.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
