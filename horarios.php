<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_login();

$pagina_activa = 'horarios';
$titulo_pagina = 'Horarios';
$id = uid();
$error = ''; $exito = '';

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$hid    = (int)($_POST['hid'] ?? $_GET['hid'] ?? 0);

if ($accion === 'crear' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $materia = (int)$_POST['materia_id'];
    $dia     = (int)$_POST['dia_semana'];
    $hinicio = $_POST['hora_inicio'] ?? '';
    $hfin    = $_POST['hora_fin']    ?? '';
    $aula    = trim($_POST['aula']   ?? '');

    if (!$materia || !$dia || !$hinicio || !$hfin)
        $error = 'Materia, día y horas son obligatorios.';
    elseif ($hinicio >= $hfin)
        $error = 'La hora de fin debe ser mayor a la de inicio.';
    else {
        execute("INSERT INTO horarios (usuario_id,materia_id,dia_semana,hora_inicio,hora_fin,aula)
                 VALUES(?,?,?,?,?,?)", 'iiisss', [$id,$materia,$dia,$hinicio,$hfin,$aula]);
        verificar_logros($id);
        header('Location: /studybuddy/horarios.php?msg=creado'); exit;
    }
}

if ($accion === 'actualizar' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    execute("UPDATE horarios SET materia_id=?,dia_semana=?,hora_inicio=?,hora_fin=?,aula=?
             WHERE id=? AND usuario_id=?",
            'iiissii', [(int)$_POST['materia_id'],(int)$_POST['dia_semana'],
                        $_POST['hora_inicio'],$_POST['hora_fin'],
                        trim($_POST['aula']??''),$hid,$id]);
    header('Location: /studybuddy/horarios.php?msg=actualizado'); exit;
}

if ($accion === 'eliminar' && $hid) {
    verify_csrf();
    execute("DELETE FROM horarios WHERE id=? AND usuario_id=?", 'ii', [$hid, $id]);
    header('Location: /studybuddy/horarios.php?msg=eliminado'); exit;
}

$horarios = fetch_all("SELECT h.*,m.nombre AS materia,m.color,m.icono FROM horarios h
  JOIN materias m ON h.materia_id=m.id WHERE h.usuario_id=? AND h.activo=1
  ORDER BY h.dia_semana, h.hora_inicio", 'i', [$id]);

$materias = fetch_all("SELECT id,nombre,color,icono FROM materias WHERE activa=1 ORDER BY nombre");

$editando = null;
if ($accion==='editar' && $hid)
    $editando = fetch_one("SELECT * FROM horarios WHERE id=? AND usuario_id=?", 'ii', [$hid,$id]);

$por_dia = [];
foreach ($horarios as $h_) $por_dia[$h_['dia_semana']][] = $h_;

$dias = ['','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
$msg  = $_GET['msg'] ?? '';

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-calendar-week" style="color:var(--accent);"></i> Horario semanal</h1>
    <p><?= count($horarios) ?> clase(s) programada(s)</p>
  </div>
  <button onclick="toggleForm()" class="btn btn-primary">
    <i class="fas fa-plus"></i> Agregar clase
  </button>
</div>

<?php if ($msg==='creado'):     ?><div class="alert alert-success">✅ Clase agregada al horario.</div><?php endif; ?>
<?php if ($msg==='actualizado'):?><div class="alert alert-success">✅ Clase actualizada.</div><?php endif; ?>
<?php if ($msg==='eliminado'):  ?><div class="alert alert-success">🗑️ Clase eliminada.</div><?php endif; ?>
<?php if ($error):              ?><div class="alert alert-error">⚠️ <?= h($error) ?></div><?php endif; ?>

<!-- FORMULARIO -->
<div id="form-horario" style="display:<?= ($accion==='nuevo'||$accion==='editar'||$error)?'block':'none' ?>;margin-bottom:20px;">
  <div class="card">
    <h3 style="font-size:15px;font-weight:700;margin-bottom:18px;">
      <i class="fas fa-<?= $editando?'edit':'plus-circle' ?>" style="color:var(--accent);"></i>
      <?= $editando ? 'Editar clase' : 'Agregar clase' ?>
    </h3>
    <form method="POST">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="accion" value="<?= $editando?'actualizar':'crear' ?>">
      <?php if ($editando): ?><input type="hidden" name="hid" value="<?= $editando['id'] ?>"><?php endif; ?>
      <div class="form-grid">
        <div class="form-group">
          <label>Materia *</label>
          <select name="materia_id" required>
            <option value="">— Seleccionar materia —</option>
            <?php foreach ($materias as $m): ?>
              <option value="<?= $m['id'] ?>" <?= ($editando['materia_id']??'')==$m['id']?'selected':'' ?>>
                <?= h($m['icono'].' '.$m['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Día de la semana *</label>
          <select name="dia_semana" required>
            <option value="">— Seleccionar día —</option>
            <?php for ($d=1;$d<=7;$d++): ?>
              <option value="<?= $d ?>" <?= ($editando['dia_semana']??'')==$d?'selected':'' ?>><?= $dias[$d] ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Hora inicio *</label>
          <input type="time" name="hora_inicio" required value="<?= h(substr($editando['hora_inicio']??'',0,5)) ?>">
        </div>
        <div class="form-group">
          <label>Hora fin *</label>
          <input type="time" name="hora_fin" required value="<?= h(substr($editando['hora_fin']??'',0,5)) ?>">
        </div>
        <div class="form-group">
          <label>Aula / Salón</label>
          <input type="text" name="aula" placeholder="Ej. Lab. 301" value="<?= h($editando['aula']??'') ?>">
        </div>
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-<?= $editando?'save':'plus' ?>"></i> <?= $editando?'Guardar':'Agregar' ?>
        </button>
        <button type="button" onclick="toggleForm()" class="btn btn-secondary">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- VISTA SEMANAL -->
<?php if (empty($horarios)): ?>
<div class="card" style="text-align:center;padding:50px;color:var(--muted);">
  <i class="fas fa-calendar-plus" style="font-size:3.5rem;margin-bottom:14px;display:block;opacity:.25;"></i>
  <p style="font-size:15px;font-weight:600;">Aún no tienes clases en tu horario</p>
  <p style="font-size:13px;margin-top:4px;">Agrega tu primera clase para comenzar</p>
  <button onclick="toggleForm()" class="btn btn-primary" style="margin-top:16px;">
    <i class="fas fa-plus"></i> Agregar primera clase
  </button>
</div>
<?php else: ?>
  <div style="display:flex;flex-direction:column;gap:12px;">
    <?php for ($d=1;$d<=7;$d++): if (empty($por_dia[$d])) continue; ?>
    <div class="card card-sm">
      <div style="font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.8px;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
        <i class="fas fa-calendar-day" style="color:var(--accent);"></i> <?= $dias[$d] ?>
      </div>
      <div style="display:flex;flex-wrap:wrap;gap:10px;">
        <?php foreach ($por_dia[$d] as $hi): ?>
        <div style="display:flex;align-items:center;gap:10px;background:<?= h($hi['color']) ?>0d;border:1.5px solid <?= h($hi['color']) ?>44;border-left:4px solid <?= h($hi['color']) ?>;border-radius:var(--r-sm);padding:10px 14px;min-width:210px;">
          <span style="font-size:20px;"><?= h($hi['icono']) ?></span>
          <div style="flex:1;">
            <div style="font-size:13px;font-weight:600;"><?= h($hi['materia']) ?></div>
            <div style="font-size:11px;color:var(--muted);font-family:'JetBrains Mono',monospace;">
              <?= h(substr($hi['hora_inicio'],0,5)) ?>–<?= h(substr($hi['hora_fin'],0,5)) ?>
              <?= $hi['aula'] ? ' · '.h($hi['aula']) : '' ?>
            </div>
          </div>
          <div style="display:flex;gap:4px;">
            <a href="?accion=editar&hid=<?= $hi['id'] ?>" class="btn btn-secondary btn-sm" style="padding:5px 8px;"><i class="fas fa-edit"></i></a>
            <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar esta clase?')">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="hid" value="<?= $hi['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm" style="padding:5px 8px;"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endfor; ?>
  </div>
<?php endif; ?>

<script>
function toggleForm(){
  const f = document.getElementById('form-horario');
  f.style.display = f.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
