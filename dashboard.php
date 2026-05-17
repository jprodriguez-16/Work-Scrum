<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_login();

$pagina_activa = 'dashboard';
$titulo_pagina = 'Dashboard';
$id = uid();

// KPIs
$tareas_pend     = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE usuario_id=? AND estado='pendiente'", 'i', [$id])['c'] ?? 0);
$tareas_comp     = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE usuario_id=? AND estado='completada'", 'i', [$id])['c'] ?? 0);
$tareas_total    = $tareas_pend + $tareas_comp;
$pomodoros_hoy   = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo' AND DATE(inicio)=CURDATE()", 'i', [$id])['c'] ?? 0);
$pomodoros_total = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'", 'i', [$id])['c'] ?? 0);
$logros_total    = (int)(fetch_one("SELECT COUNT(*) c FROM usuario_logros WHERE usuario_id=?", 'i', [$id])['c'] ?? 0);
$user            = fetch_one("SELECT puntos, racha FROM usuarios WHERE id=?", 'i', [$id]);
$dia_hoy         = (int)date('N');

// Próximas tareas
$proximas = fetch_all("SELECT t.*, m.nombre AS materia, m.color FROM tareas t
  LEFT JOIN materias m ON t.materia_id=m.id
  WHERE t.usuario_id=? AND t.estado != 'completada' AND t.fecha_limite IS NOT NULL
  ORDER BY t.fecha_limite ASC LIMIT 5", 'i', [$id]);

// Horario de hoy
$hoy = fetch_all("SELECT h.*, m.nombre AS materia, m.color, m.icono FROM horarios h
  JOIN materias m ON h.materia_id=m.id
  WHERE h.usuario_id=? AND h.dia_semana=? AND h.activo=1
  ORDER BY h.hora_inicio", 'ii', [$id, $dia_hoy]);

// Logros recientes
$logros_recientes = fetch_all("SELECT l.*, ul.desbloqueado_en FROM usuario_logros ul
  JOIN logros l ON ul.logro_id=l.id
  WHERE ul.usuario_id=? ORDER BY ul.desbloqueado_en DESC LIMIT 3", 'i', [$id]);

$dias_semana = ['','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];

require __DIR__ . '/includes/header.php';
?>

<!-- Mensaje de bienvenida al nuevo panel -->
<?php if (($_GET['msg'] ?? '') === 'nopermiso'): ?>
<div class="alert alert-error" style="margin-bottom:16px;">⛔ No tienes permisos para acceder a esa sección.</div>
<?php endif; ?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-hand-wave" style="color:var(--amber)"></i>
      Hola, <?= h(explode(' ', nombre())[0]) ?> 👋
    </h1>
    <p><?= $dias_semana[$dia_hoy] ?>, <?= date('d/m/Y') ?></p>
  </div>
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <span class="points-pill">⭐ <?= number_format($user['puntos'] ?? 0) ?> pts</span>
    <span class="racha-pill">🔥 <?= $user['racha'] ?? 0 ?> días</span>
  </div>
</div>

<!-- KPIs -->
<div class="card-grid card-grid-4" style="margin-bottom:24px;">
  <div class="kpi-card kpi-accent">
    <div class="kpi-label"><i class="fas fa-tasks"></i> Tareas pendientes</div>
    <div class="kpi-val"><?= $tareas_pend ?></div>
    <div class="kpi-sub"><?= $tareas_comp ?> completadas</div>
  </div>
  <div class="kpi-card kpi-green">
    <div class="kpi-label"><i class="fas fa-clock"></i> Pomodoros hoy</div>
    <div class="kpi-val"><?= $pomodoros_hoy ?></div>
    <div class="kpi-sub"><?= $pomodoros_total ?> en total</div>
  </div>
  <div class="kpi-card kpi-amber">
    <div class="kpi-label"><i class="fas fa-trophy"></i> Logros</div>
    <div class="kpi-val"><?= $logros_total ?></div>
    <div class="kpi-sub">de 11 disponibles</div>
  </div>
  <div class="kpi-card kpi-purple">
    <div class="kpi-label"><i class="fas fa-calendar-day"></i> Clases hoy</div>
    <div class="kpi-val"><?= count($hoy) ?></div>
    <div class="kpi-sub">materias programadas</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

  <div style="display:flex;flex-direction:column;gap:16px;">

    <!-- PRÓXIMAS TAREAS -->
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h2 style="font-size:15px;font-weight:700;"><i class="fas fa-list-check" style="color:var(--accent);"></i> Próximas entregas</h2>
        <a href="/studybuddy/tareas.php" class="btn btn-secondary btn-sm">Ver todas →</a>
      </div>
      <?php if (empty($proximas)): ?>
        <div style="text-align:center;padding:30px;color:var(--muted);">
          <i class="fas fa-check-circle" style="font-size:2.5rem;color:var(--green);margin-bottom:8px;display:block;"></i>
          <p>¡Sin tareas pendientes! 🎉</p>
        </div>
      <?php else: ?>
        <?php foreach ($proximas as $t):
          $vence   = $t['fecha_limite'] ? strtotime($t['fecha_limite']) : null;
          $dias    = $vence ? (int)ceil(($vence - time()) / 86400) : null;
          $urgente = $dias !== null && $dias <= 1;
        ?>
        <div style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--border);">
          <div style="width:4px;height:38px;border-radius:4px;background:<?= h($t['color']??'#6366f1') ?>;flex-shrink:0;"></div>
          <div style="flex:1;min-width:0;">
            <div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= h($t['titulo']) ?></div>
            <div style="font-size:11px;color:var(--muted);"><?= h($t['materia']??'Sin materia') ?></div>
          </div>
          <div style="text-align:right;flex-shrink:0;">
            <span class="<?= badge_prioridad($t['prioridad']) ?>"><?= h($t['prioridad']) ?></span>
            <?php if ($dias !== null): ?>
              <div style="font-size:11px;margin-top:3px;color:<?= $urgente?'#dc2626':'var(--muted)' ?>;">
                <?= $dias <= 0 ? '⚠️ Vencida' : ($dias == 1 ? '⚡ Mañana' : "En $dias días") ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- HORARIO DE HOY -->
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <h2 style="font-size:15px;font-weight:700;"><i class="fas fa-calendar-day" style="color:var(--accent);"></i> Clases de hoy</h2>
        <a href="/studybuddy/horarios.php" class="btn btn-secondary btn-sm">Ver horario →</a>
      </div>
      <?php if (empty($hoy)): ?>
        <p style="color:var(--muted);font-size:13px;text-align:center;padding:20px;">No tienes clases programadas hoy.</p>
      <?php else: ?>
        <?php foreach ($hoy as $hi): ?>
        <div style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--border);">
          <div style="width:38px;height:38px;border-radius:10px;background:<?= h($hi['color']) ?>22;border:2px solid <?= h($hi['color']) ?>55;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><?= h($hi['icono']) ?></div>
          <div style="flex:1;">
            <div style="font-size:13px;font-weight:600;"><?= h($hi['materia']) ?></div>
            <div style="font-size:11px;color:var(--muted);"><?= h($hi['aula']??'') ?></div>
          </div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--muted);">
            <?= h(substr($hi['hora_inicio'],0,5)) ?>–<?= h(substr($hi['hora_fin'],0,5)) ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>

  <!-- PANEL DERECHO -->
  <div style="display:flex;flex-direction:column;gap:16px;">

    <!-- ACCESOS RÁPIDOS — estética Study Buddy -->
    <div class="card">
      <h2 style="font-size:14px;font-weight:700;margin-bottom:14px;"><i class="fas fa-bolt" style="color:var(--amber);"></i> Accesos rápidos</h2>
      <div style="display:flex;flex-direction:column;gap:8px;">
        <a href="/studybuddy/pomodoro.php" class="btn btn-primary" style="justify-content:flex-start;">
          <i class="fas fa-clock"></i> Iniciar Pomodoro
        </a>
        <a href="/studybuddy/tareas.php?accion=nueva" class="btn btn-secondary" style="justify-content:flex-start;">
          <i class="fas fa-plus"></i> Nueva tarea
        </a>
        <a href="/studybuddy/horarios.php?accion=nuevo" class="btn btn-secondary" style="justify-content:flex-start;">
          <i class="fas fa-calendar-plus"></i> Agregar clase
        </a>
        <a href="/studybuddy/estadisticas.php" class="btn btn-secondary" style="justify-content:flex-start;">
          <i class="fas fa-chart-line"></i> Ver progreso
        </a>
        <?php if (es_admin()): ?>
        <a href="/studybuddy/admin_usuarios.php" class="btn btn-secondary" style="justify-content:flex-start;color:var(--purple);">
          <i class="fas fa-users-cog"></i> Gestión de Usuarios
        </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- LOGROS RECIENTES -->
    <?php if (!empty($logros_recientes)): ?>
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <h2 style="font-size:14px;font-weight:700;"><i class="fas fa-trophy" style="color:var(--amber);"></i> Logros recientes</h2>
        <a href="/studybuddy/logros.php" class="btn btn-secondary btn-sm">Ver todos</a>
      </div>
      <?php foreach ($logros_recientes as $lg): ?>
      <div style="display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid var(--border);">
        <span style="font-size:24px;"><?= h($lg['icono']) ?></span>
        <div>
          <div style="font-size:13px;font-weight:600;"><?= h($lg['nombre']) ?></div>
          <div style="font-size:11px;color:var(--accent2);">+<?= $lg['puntos'] ?> pts · <?= h(date('d/m/y', strtotime($lg['desbloqueado_en']))) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- PROGRESO GENERAL -->
    <?php $pct = $tareas_total > 0 ? round($tareas_comp/$tareas_total*100) : 0; ?>
    <div class="card">
      <h2 style="font-size:14px;font-weight:700;margin-bottom:14px;"><i class="fas fa-chart-pie" style="color:var(--green);"></i> Progreso general</h2>
      <div style="font-size:12px;color:var(--muted);margin-bottom:8px;">Tareas completadas <?= $tareas_comp ?>/<?= $tareas_total ?></div>
      <div class="progress-bar">
        <div class="progress-fill" style="width:<?= $pct ?>%;"></div>
      </div>
      <div style="font-size:16px;font-weight:700;color:var(--accent);margin-top:8px;"><?= $pct ?>%</div>
    </div>

  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
