<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_login();

$pagina_activa = 'mi_panel';
$titulo_pagina = 'Mi Panel';
$id = uid();

// Datos del usuario
$user = fetch_one("SELECT * FROM usuarios WHERE id=?", 'i', [$id]);

// Estadísticas personales
$tareas_comp   = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE usuario_id=? AND estado='completada'", 'i', [$id])['c'] ?? 0);
$tareas_pend   = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE usuario_id=? AND estado='pendiente'", 'i', [$id])['c'] ?? 0);
$pom_total     = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'", 'i', [$id])['c'] ?? 0);
$pom_min       = (int)(fetch_one("SELECT COALESCE(SUM(duracion_min),0) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'", 'i', [$id])['c'] ?? 0);
$logros_count  = (int)(fetch_one("SELECT COUNT(*) c FROM usuario_logros WHERE usuario_id=?", 'i', [$id])['c'] ?? 0);
$clases_count  = (int)(fetch_one("SELECT COUNT(*) c FROM horarios WHERE usuario_id=? AND activo=1", 'i', [$id])['c'] ?? 0);

// Logros desbloqueados
$logros = fetch_all("SELECT l.*, ul.desbloqueado_en FROM usuario_logros ul
  JOIN logros l ON ul.logro_id=l.id WHERE ul.usuario_id=? ORDER BY ul.desbloqueado_en DESC", 'i', [$id]);

// Actividad reciente (últimas tareas completadas)
$actividad = fetch_all("SELECT t.titulo, t.completada_en, m.nombre AS materia, m.color, m.icono FROM tareas t
  LEFT JOIN materias m ON t.materia_id=m.id
  WHERE t.usuario_id=? AND t.estado='completada' AND t.completada_en IS NOT NULL
  ORDER BY t.completada_en DESC LIMIT 8", 'i', [$id]);

// Formulario: actualizar datos personales
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'actualizar_perfil') {
    verify_csrf();
    $nombre_n = trim($_POST['nombre'] ?? '');
    $email_n  = trim($_POST['email']  ?? '');
    $clave_n  = trim($_POST['clave']  ?? '');

    if (!$nombre_n || !$email_n) {
        $msg = 'error:El nombre y el email son obligatorios.';
    } elseif (!filter_var($email_n, FILTER_VALIDATE_EMAIL)) {
        $msg = 'error:El correo no es válido.';
    } else {
        // Verificar que el email no esté en uso por otro usuario
        $existe = fetch_one("SELECT id FROM usuarios WHERE email=? AND id!=?", 'si', [$email_n, $id]);
        if ($existe) {
            $msg = 'error:Ese correo ya está en uso por otro usuario.';
        } else {
            if ($clave_n && strlen($clave_n) >= 6) {
                execute("UPDATE usuarios SET nombre=?,email=?,clave=? WHERE id=?",
                        'sssi', [$nombre_n, $email_n, password_hash($clave_n, PASSWORD_DEFAULT), $id]);
            } elseif ($clave_n && strlen($clave_n) < 6) {
                $msg = 'error:La contraseña debe tener al menos 6 caracteres.';
            } else {
                execute("UPDATE usuarios SET nombre=?,email=? WHERE id=?", 'ssi', [$nombre_n, $email_n, $id]);
            }
            if (!$msg) {
                $_SESSION['nombre'] = $nombre_n;
                $_SESSION['email']  = $email_n;
                $user = fetch_one("SELECT * FROM usuarios WHERE id=?", 'i', [$id]);
                $msg = 'ok:Datos actualizados correctamente.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<!-- CABECERA DEL PANEL — igual de visual que el admin panel del HTML -->
<div class="user-panel-header">
  <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
    <div style="font-size:64px;line-height:1;"><?= h($user['avatar']) ?></div>
    <div>
      <h2><?= h($user['nombre']) ?></h2>
      <p style="opacity:.85;"><?= h($user['email']) ?> · <?= rol_label(rol()) ?></p>
      <div style="display:flex;gap:10px;margin-top:10px;flex-wrap:wrap;">
        <span style="background:rgba(255,255,255,.2);border-radius:20px;padding:4px 14px;font-size:12px;font-weight:600;">
          ⭐ <?= number_format($user['puntos']) ?> puntos
        </span>
        <span style="background:rgba(255,255,255,.2);border-radius:20px;padding:4px 14px;font-size:12px;font-weight:600;">
          🔥 <?= $user['racha'] ?> días de racha
        </span>
        <span style="background:rgba(255,255,255,.2);border-radius:20px;padding:4px 14px;font-size:12px;font-weight:600;">
          🏆 <?= $logros_count ?> logros
        </span>
      </div>
    </div>
  </div>
</div>

<!-- TARJETAS RESUMEN (igual estilo que admin.html) -->
<div class="card-grid card-grid-4" style="margin-bottom:24px;">
  <div class="kpi-card kpi-accent">
    <div class="kpi-label"><i class="fas fa-check"></i> Tareas completadas</div>
    <div class="kpi-val"><?= $tareas_comp ?></div>
    <div class="kpi-sub"><?= $tareas_pend ?> pendientes</div>
  </div>
  <div class="kpi-card kpi-green">
    <div class="kpi-label"><i class="fas fa-clock"></i> Sesiones Pomodoro</div>
    <div class="kpi-val"><?= $pom_total ?></div>
    <div class="kpi-sub"><?= round($pom_min/60,1) ?> horas</div>
  </div>
  <div class="kpi-card kpi-amber">
    <div class="kpi-label"><i class="fas fa-calendar-check"></i> Clases activas</div>
    <div class="kpi-val"><?= $clases_count ?></div>
    <div class="kpi-sub">en tu horario</div>
  </div>
  <div class="kpi-card kpi-purple">
    <div class="kpi-label"><i class="fas fa-trophy"></i> Logros</div>
    <div class="kpi-val"><?= $logros_count ?></div>
    <div class="kpi-sub">de 11 disponibles</div>
  </div>
</div>

<!-- GRID PRINCIPAL: actividad + formulario edición -->
<div style="display:grid;grid-template-columns:1fr 360px;gap:20px;align-items:start;">

  <!-- ACTIVIDAD RECIENTE -->
  <div style="display:flex;flex-direction:column;gap:16px;">

    <!-- Logros desbloqueados -->
    <div class="card">
      <h2 style="font-size:15px;font-weight:700;margin-bottom:16px;">🏆 Mis Logros</h2>
      <?php if (empty($logros)): ?>
        <p style="color:var(--muted);font-size:13px;text-align:center;padding:20px;">
          Aún no has desbloqueado logros.<br>
          <a href="/studybuddy/logros.php" style="color:var(--accent);font-weight:600;">Ver todos los logros disponibles →</a>
        </p>
      <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;">
          <?php foreach ($logros as $lg): ?>
          <div class="logro-card obtenido" style="padding:14px;">
            <div class="logro-icono" style="font-size:28px;"><?= h($lg['icono']) ?></div>
            <div class="logro-nombre" style="font-size:12px;"><?= h($lg['nombre']) ?></div>
            <div class="logro-pts">+<?= $lg['puntos'] ?> pts</div>
            <div style="font-size:10px;color:var(--green);margin-top:3px;">✅ <?= h(date('d/m/Y', strtotime($lg['desbloqueado_en']))) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Actividad reciente -->
    <div class="card">
      <h2 style="font-size:15px;font-weight:700;margin-bottom:16px;">📋 Tareas completadas recientemente</h2>
      <?php if (empty($actividad)): ?>
        <p style="color:var(--muted);font-size:13px;text-align:center;padding:20px;">
          Aún no has completado tareas. <a href="/studybuddy/tareas.php" style="color:var(--accent);font-weight:600;">Ir a tareas →</a>
        </p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th></th><th>Tarea</th><th>Materia</th><th>Completada</th></tr></thead>
            <tbody>
              <?php foreach ($actividad as $a): ?>
              <tr>
                <td style="font-size:18px;"><?= h($a['icono'] ?? '📌') ?></td>
                <td style="font-weight:600;"><?= h($a['titulo']) ?></td>
                <td><span class="badge badge-completada"><?= h($a['materia'] ?? 'General') ?></span></td>
                <td style="font-size:12px;color:var(--muted);"><?= h(date('d/m/Y H:i', strtotime($a['completada_en']))) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

  </div>

  <!-- FORMULARIO DE EDICIÓN DE PERFIL (igual que el formulario de admin) -->
  <div style="display:flex;flex-direction:column;gap:16px;">

    <div class="card">
      <h3 style="font-size:15px;font-weight:700;margin-bottom:18px;">
        <i class="fas fa-user-edit" style="color:var(--accent);"></i> Editar mi perfil
      </h3>

      <?php
      [$msg_tipo, $msg_txt] = $msg ? explode(':', $msg, 2) : ['', ''];
      if ($msg_txt): ?>
        <div class="alert <?= $msg_tipo==='ok'?'alert-success':'alert-error' ?>">
          <?= $msg_tipo==='ok' ? '✅' : '⚠️' ?> <?= h($msg_txt) ?>
        </div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="csrf" value="<?= csrf() ?>">
        <input type="hidden" name="accion" value="actualizar_perfil">
        <div class="form-group">
          <label>Nombre completo *</label>
          <input type="text" name="nombre" required value="<?= h($user['nombre']) ?>">
        </div>
        <div class="form-group">
          <label>Correo electrónico *</label>
          <input type="email" name="email" required value="<?= h($user['email']) ?>">
        </div>
        <div class="form-group">
          <label>Nueva contraseña <span style="font-weight:400;text-transform:none;">(dejar vacío = no cambiar)</span></label>
          <input type="password" name="clave" placeholder="Mínimo 6 caracteres">
        </div>
        <div class="form-group">
          <label>Rol actual</label>
          <input type="text" value="<?= rol_label(rol()) ?>" disabled style="background:var(--bg);cursor:not-allowed;">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
          <i class="fas fa-save"></i> Guardar cambios
        </button>
      </form>
    </div>

    <!-- Estadísticas rápidas -->
    <div class="card">
      <h3 style="font-size:14px;font-weight:700;margin-bottom:14px;">
        <i class="fas fa-chart-bar" style="color:var(--green);"></i> Mi resumen
      </h3>
      <?php
      $items = [
        ['fas fa-tasks',       'Tareas creadas',          $tareas_comp + $tareas_pend],
        ['fas fa-check-double','Tareas completadas',       $tareas_comp],
        ['fas fa-clock',       'Sesiones Pomodoro',        $pom_total],
        ['fas fa-stopwatch',   'Minutos estudiados',       $pom_min],
        ['fas fa-fire',        'Racha actual (días)',       $user['racha']],
        ['fas fa-star',        'Puntos acumulados',        number_format($user['puntos'])],
      ];
      foreach ($items as [$ico, $label, $val]): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border);">
        <span style="color:var(--muted);font-size:13px;"><i class="fas <?= $ico ?>" style="width:18px;"></i> <?= $label ?></span>
        <span style="font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--text);"><?= $val ?></span>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
