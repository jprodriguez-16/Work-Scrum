<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_admin();

$pagina_activa = 'admin_materias';
$titulo_pagina = 'Gestión de Materias';
$error = ''; $exito = '';

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$mid    = (int)($_POST['mid'] ?? $_GET['mid'] ?? 0);

if ($accion === 'crear' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $nombre = trim($_POST['nombre'] ?? '');
    $color  = trim($_POST['color']  ?? '#6366f1');
    $icono  = trim($_POST['icono']  ?? '📚');
    if (!$nombre) { $error='El nombre es obligatorio.'; }
    else {
        execute("INSERT INTO materias (nombre,color,icono) VALUES(?,?,?)", 'sss', [$nombre,$color,$icono]);
        $exito="Materia '$nombre' creada.";
    }
}
if ($accion === 'actualizar' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $nombre = trim($_POST['nombre'] ?? '');
    $color  = trim($_POST['color']  ?? '#6366f1');
    $icono  = trim($_POST['icono']  ?? '📚');
    $activa = isset($_POST['activa'])?1:0;
    execute("UPDATE materias SET nombre=?,color=?,icono=?,activa=? WHERE id=?", 'sssii', [$nombre,$color,$icono,$activa,$mid]);
    $exito='Materia actualizada.';
}
if ($accion === 'eliminar' && $mid) {
    verify_csrf();
    execute("UPDATE materias SET activa=0 WHERE id=?", 'i', [$mid]);
    $exito='Materia desactivada.';
}

$materias = fetch_all("SELECT m.*, (SELECT COUNT(*) FROM tareas WHERE materia_id=m.id) AS total_tareas,
  (SELECT COUNT(*) FROM horarios WHERE materia_id=m.id AND activo=1) AS total_horarios
  FROM materias m ORDER BY m.activa DESC, m.nombre");

$editando = null;
if ($accion==='editar'&&$mid)
    $editando = fetch_one("SELECT * FROM materias WHERE id=?", 'i', [$mid]);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-book-open" style="color:var(--accent);"></i> Gestión de Materias</h1>
    <p><?= count($materias) ?> materias en el sistema</p>
  </div>
</div>

<?php if ($exito): ?><div class="alert alert-success">✅ <?= h($exito) ?></div><?php endif; ?>
<?php if ($error):  ?><div class="alert alert-error">⚠️ <?= h($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

  <!-- TABLA -->
  <div class="table-wrap">
    <table>
      <thead><tr><th>Icono</th><th>Nombre</th><th>Color</th><th>Tareas</th><th>Horarios</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody>
        <?php foreach ($materias as $m): ?>
        <tr style="<?= !$m['activa']?'opacity:.45;':'' ?>">
          <td style="font-size:20px;"><?= h($m['icono']) ?></td>
          <td style="font-weight:600;"><?= h($m['nombre']) ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px;">
              <span style="width:20px;height:20px;border-radius:50%;background:<?= h($m['color']) ?>;border:2px solid rgba(0,0,0,.1);display:inline-block;"></span>
              <span style="font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--muted);"><?= h($m['color']) ?></span>
            </div>
          </td>
          <td style="text-align:center;"><?= $m['total_tareas'] ?></td>
          <td style="text-align:center;"><?= $m['total_horarios'] ?></td>
          <td><span class="badge <?= $m['activa']?'badge-completada':'badge-pendiente' ?>"><?= $m['activa']?'Activa':'Inactiva' ?></span></td>
          <td style="white-space:nowrap;">
            <a href="?accion=editar&mid=<?= $m['id'] ?>" class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></a>
            <form method="POST" style="display:inline" onsubmit="return confirm('¿Desactivar materia?')">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="mid" value="<?= $m['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-eye-slash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- FORMULARIO -->
  <div class="card">
    <h3 style="font-size:14px;font-weight:700;margin-bottom:16px;">
      <i class="fas fa-<?= $editando?'edit':'plus' ?>" style="color:var(--accent);"></i>
      <?= $editando ? 'Editar materia' : 'Nueva materia' ?>
    </h3>
    <form method="POST">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="accion" value="<?= $editando?'actualizar':'crear' ?>">
      <?php if ($editando): ?><input type="hidden" name="mid" value="<?= $editando['id'] ?>"><?php endif; ?>
      <div class="form-group">
        <label>Nombre *</label>
        <input type="text" name="nombre" required placeholder="Ej: Matemáticas" value="<?= h($editando['nombre']??'') ?>">
      </div>
      <div class="form-group">
        <label>Icono (emoji)</label>
        <input type="text" name="icono" placeholder="📚" value="<?= h($editando['icono']??'📚') ?>" maxlength="5">
      </div>
      <div class="form-group">
        <label>Color</label>
        <div style="display:flex;gap:8px;align-items:center;">
          <input type="color" name="color" value="<?= h($editando['color']??'#6366f1') ?>" style="width:50px;height:38px;padding:2px;border-radius:var(--r-sm);border:1.5px solid var(--border);cursor:pointer;">
          <span style="font-size:12px;color:var(--muted);">Elige un color para la materia</span>
        </div>
      </div>
      <?php if ($editando): ?>
      <div class="form-group" style="display:flex;align-items:center;gap:10px;">
        <input type="checkbox" id="activa_chk" name="activa" value="1" <?= ($editando['activa']??1)?'checked':'' ?> style="width:auto;accent-color:var(--accent);">
        <label for="activa_chk" style="margin:0;text-transform:none;font-size:13px;font-weight:500;">Materia activa</label>
      </div>
      <?php endif; ?>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="fas fa-save"></i> <?= $editando?'Guardar':'Crear' ?>
        </button>
        <?php if ($editando): ?>
          <a href="/studybuddy/admin_materias.php" class="btn btn-secondary btn-sm">Cancelar</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
