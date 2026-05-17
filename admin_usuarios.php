<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_admin();

$pagina_activa = 'admin_usuarios';
$titulo_pagina = 'Gestión de Usuarios';
$error = ''; $exito = '';

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
$uid_e  = (int)($_POST['uid'] ?? $_GET['uid'] ?? 0);

if ($accion === 'crear' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email']  ?? '');
    $clave  = trim($_POST['clave']  ?? '');
    $rol    = $_POST['rol'] ?? 'estudiante';

    if (!$nombre||!$email||!$clave) { $error='Todos los campos son obligatorios.'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error='Email inválido.'; }
    elseif (fetch_one("SELECT id FROM usuarios WHERE email=?",'s',[$email])) { $error='Email ya registrado.'; }
    else {
        $avs=['estudiante'=>'🎓','profesor'=>'👨‍🏫','admin'=>'⚙️'];
        execute("INSERT INTO usuarios(nombre,email,clave,rol,avatar) VALUES(?,?,?,?,?)",
                'sssss',[$nombre,$email,password_hash($clave,PASSWORD_DEFAULT),$rol,$avs[$rol]??'🎓']);
        $exito="Usuario '$nombre' creado correctamente.";
    }
}

if ($accion === 'actualizar' && $_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $nombre = trim($_POST['nombre']??'');
    $email  = trim($_POST['email'] ??'');
    $rol    = $_POST['rol']??'estudiante';
    $activo = isset($_POST['activo'])?1:0;
    $clave  = trim($_POST['clave'] ??'');

    if ($clave) execute("UPDATE usuarios SET nombre=?,email=?,rol=?,activo=?,clave=? WHERE id=?",
                        'sssisi',[$nombre,$email,$rol,$activo,password_hash($clave,PASSWORD_DEFAULT),$uid_e]);
    else        execute("UPDATE usuarios SET nombre=?,email=?,rol=?,activo=? WHERE id=?",
                        'sssii',[$nombre,$email,$rol,$activo,$uid_e]);
    $exito='Usuario actualizado correctamente.';
}

if ($accion==='eliminar' && $uid_e) {
    verify_csrf();
    if ($uid_e === uid()) { $error='No puedes desactivarte a ti mismo.'; }
    else { execute("UPDATE usuarios SET activo=0 WHERE id=?",'i',[$uid_e]); $exito='Usuario desactivado.'; }
}

$usuarios = fetch_all("SELECT u.*,
  (SELECT COUNT(*) FROM tareas WHERE usuario_id=u.id AND estado='completada') AS tareas_comp,
  (SELECT COUNT(*) FROM sesiones_pomodoro WHERE usuario_id=u.id AND completada=1 AND tipo='trabajo') AS pom_total
  FROM usuarios u ORDER BY u.activo DESC, u.rol, u.nombre");

$editando = null;
if ($accion==='editar'&&$uid_e)
    $editando = fetch_one("SELECT * FROM usuarios WHERE id=?",'i',[$uid_e]);

$total_u    = count($usuarios);
$activos    = count(array_filter($usuarios,fn($u)=>$u['activo']));
$est_count  = count(array_filter($usuarios,fn($u)=>$u['rol']==='estudiante'));
$prof_count = count(array_filter($usuarios,fn($u)=>$u['rol']==='profesor'));
$adm_count  = count(array_filter($usuarios,fn($u)=>$u['rol']==='admin'));

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-users-cog" style="color:var(--accent);"></i> Gestión de Usuarios</h1>
    <p><?= $total_u ?> usuarios registrados en el sistema</p>
  </div>
</div>

<?php if ($exito): ?><div class="alert alert-success">✅ <?= h($exito) ?></div><?php endif; ?>
<?php if ($error):  ?><div class="alert alert-error">⚠️ <?= h($error) ?></div><?php endif; ?>

<!-- KPIs resumen -->
<div class="card-grid card-grid-4" style="margin-bottom:22px;">
  <div class="kpi-card kpi-accent">
    <div class="kpi-label"><i class="fas fa-users"></i> Total usuarios</div>
    <div class="kpi-val"><?= $total_u ?></div>
  </div>
  <div class="kpi-card kpi-green">
    <div class="kpi-label"><i class="fas fa-user-check"></i> Activos</div>
    <div class="kpi-val"><?= $activos ?></div>
  </div>
  <div class="kpi-card kpi-amber">
    <div class="kpi-label"><i class="fas fa-user-graduate"></i> Estudiantes</div>
    <div class="kpi-val"><?= $est_count ?></div>
  </div>
  <div class="kpi-card kpi-purple">
    <div class="kpi-label"><i class="fas fa-chalkboard-teacher"></i> Profesores</div>
    <div class="kpi-val"><?= $prof_count ?></div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start;">

  <!-- TABLA DE USUARIOS -->
  <div class="table-wrap">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
      <h2 style="font-size:14px;font-weight:700;"><i class="fas fa-table" style="color:var(--accent);"></i> Usuarios registrados</h2>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <input id="buscar" type="text" placeholder="Buscar..." oninput="filtrar()" class="search-box" style="width:170px;flex:unset;">
        <select id="filtroRol" onchange="filtrar()" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:var(--r-sm);font-family:'Poppins',sans-serif;font-size:13px;outline:none;">
          <option value="">Todos los roles</option>
          <option value="estudiante">Estudiante</option>
          <option value="profesor">Profesor</option>
          <option value="admin">Admin</option>
        </select>
      </div>
    </div>
    <table id="tablaUsuarios">
      <thead>
        <tr>
          <th>Avatar</th><th>Nombre</th><th>Email</th><th>Rol</th>
          <th>Pts</th><th>Tareas✓</th><th>🍅</th><th>Estado</th><th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $u): ?>
        <tr data-nombre="<?= h(strtolower($u['nombre'])) ?>"
            data-email="<?= h(strtolower($u['email'])) ?>"
            data-rol="<?= h($u['rol']) ?>"
            style="<?= !$u['activo']?'opacity:.45;':'' ?>">
          <td style="font-size:20px;"><?= h($u['avatar']) ?></td>
          <td style="font-weight:600;"><?= h($u['nombre']) ?></td>
          <td style="font-size:12px;color:var(--muted);"><?= h($u['email']) ?></td>
          <td><span class="badge badge-<?= h($u['rol']) ?>"><?= h($u['rol']) ?></span></td>
          <td style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--accent);"><?= number_format($u['puntos']) ?></td>
          <td style="font-size:12px;text-align:center;"><?= $u['tareas_comp'] ?></td>
          <td style="font-size:12px;text-align:center;"><?= $u['pom_total'] ?></td>
          <td><span class="badge <?= $u['activo']?'badge-completada':'badge-pendiente' ?>"><?= $u['activo']?'Activo':'Inactivo' ?></span></td>
          <td style="white-space:nowrap;">
            <a href="?accion=editar&uid=<?= $u['id'] ?>" class="btn btn-secondary btn-sm"><i class="fas fa-edit"></i></a>
            <?php if ($u['id']!==uid()): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('¿Desactivar a <?= h($u['nombre']) ?>?')">
              <input type="hidden" name="csrf" value="<?= csrf() ?>">
              <input type="hidden" name="accion" value="eliminar">
              <input type="hidden" name="uid" value="<?= $u['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-user-slash"></i></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- FORMULARIO CREAR/EDITAR -->
  <div class="card">
    <h3 style="font-size:14px;font-weight:700;margin-bottom:18px;">
      <i class="fas fa-<?= $editando?'user-edit':'user-plus' ?>" style="color:var(--accent);"></i>
      <?= $editando ? 'Editar usuario' : 'Agregar usuario' ?>
    </h3>
    <form method="POST">
      <input type="hidden" name="csrf" value="<?= csrf() ?>">
      <input type="hidden" name="accion" value="<?= $editando?'actualizar':'crear' ?>">
      <?php if ($editando): ?><input type="hidden" name="uid" value="<?= $editando['id'] ?>"><?php endif; ?>
      <div class="form-group">
        <label>Nombre completo *</label>
        <input type="text" name="nombre" required value="<?= h($editando['nombre']??'') ?>">
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" required value="<?= h($editando['email']??'') ?>">
      </div>
      <div class="form-group">
        <label>Contraseña <?= $editando?'(vacío = no cambiar)':'*' ?></label>
        <input type="password" name="clave" <?= $editando?'':'required' ?>
               placeholder="<?= $editando?'Solo si deseas cambiarla':'Mínimo 6 caracteres' ?>">
      </div>
      <div class="form-group">
        <label>Rol</label>
        <select name="rol">
          <?php foreach (['estudiante'=>'🎓 Estudiante','profesor'=>'👨‍🏫 Profesor','admin'=>'⚙️ Admin'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($editando['rol']??'estudiante')===$v?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($editando): ?>
      <div class="form-group" style="display:flex;align-items:center;gap:10px;">
        <input type="checkbox" id="activo_chk" name="activo" value="1" <?= ($editando['activo']??1)?'checked':'' ?> style="width:auto;accent-color:var(--accent);">
        <label for="activo_chk" style="margin:0;text-transform:none;font-size:13px;font-weight:500;">Usuario activo</label>
      </div>
      <?php endif; ?>
      <div style="display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="fas fa-<?= $editando?'save':'plus' ?>"></i> <?= $editando?'Guardar':'Crear' ?>
        </button>
        <?php if ($editando): ?>
          <a href="/studybuddy/admin_usuarios.php" class="btn btn-secondary btn-sm">
            <i class="fas fa-times"></i> Cancelar
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>

</div>

<script>
function filtrar() {
  const q   = document.getElementById('buscar').value.toLowerCase();
  const rol = document.getElementById('filtroRol').value;
  document.querySelectorAll('#tablaUsuarios tbody tr').forEach(tr => {
    const nombre = tr.dataset.nombre || '';
    const email  = tr.dataset.email  || '';
    const trRol  = tr.dataset.rol    || '';
    const visible = (nombre.includes(q) || email.includes(q)) && (!rol || trRol === rol);
    tr.style.display = visible ? '' : 'none';
  });
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
