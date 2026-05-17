<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_login();

$pagina_activa = 'estadisticas';
$titulo_pagina = 'Estadísticas';
$id = uid();

$tareas_comp  = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE usuario_id=? AND estado='completada'", 'i', [$id])['c'] ?? 0);
$tareas_total = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE usuario_id=?", 'i', [$id])['c'] ?? 0);
$pom_total    = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'", 'i', [$id])['c'] ?? 0);
$pom_min      = (int)(fetch_one("SELECT COALESCE(SUM(duracion_min),0) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'", 'i', [$id])['c'] ?? 0);
$user         = fetch_one("SELECT puntos, racha FROM usuarios WHERE id=?", 'i', [$id]);
$logros_count = (int)(fetch_one("SELECT COUNT(*) c FROM usuario_logros WHERE usuario_id=?", 'i', [$id])['c'] ?? 0);

$por_materia = fetch_all("SELECT m.nombre, m.color, COUNT(*) total, SUM(t.estado='completada') comp
  FROM tareas t JOIN materias m ON t.materia_id=m.id WHERE t.usuario_id=? GROUP BY m.id ORDER BY total DESC", 'i', [$id]);

$pom_semana = fetch_all("SELECT DATE(inicio) fecha, COUNT(*) total FROM sesiones_pomodoro
  WHERE usuario_id=? AND completada=1 AND tipo='trabajo' AND inicio >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
  GROUP BY DATE(inicio) ORDER BY fecha", 'i', [$id]);

$semana_data = [];
for ($i=6;$i>=0;$i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $semana_data[$fecha] = 0;
}
foreach ($pom_semana as $p) $semana_data[$p['fecha']] = (int)$p['total'];

$por_prio = fetch_all("SELECT prioridad, COUNT(*) total, SUM(estado='completada') comp
  FROM tareas WHERE usuario_id=? GROUP BY prioridad", 'i', [$id]);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-chart-line" style="color:var(--accent);"></i> Estadísticas</h1>
    <p>Tu progreso de estudio detallado</p>
  </div>
  <span class="points-pill">⭐ <?= number_format($user['puntos']??0) ?> puntos totales</span>
</div>

<!-- KPI CARDS -->
<div class="card-grid card-grid-4" style="margin-bottom:24px;">
  <div class="kpi-card kpi-green">
    <div class="kpi-label"><i class="fas fa-check-double"></i> Tareas completadas</div>
    <div class="kpi-val"><?= $tareas_comp ?></div>
    <div class="kpi-sub">de <?= $tareas_total ?> creadas (<?= $tareas_total>0?round($tareas_comp/$tareas_total*100):0 ?>%)</div>
  </div>
  <div class="kpi-card kpi-accent">
    <div class="kpi-label"><i class="fas fa-clock"></i> Sesiones Pomodoro</div>
    <div class="kpi-val"><?= $pom_total ?></div>
    <div class="kpi-sub"><?= round($pom_min/60,1) ?> horas de estudio</div>
  </div>
  <div class="kpi-card kpi-amber">
    <div class="kpi-label"><i class="fas fa-fire"></i> Racha actual</div>
    <div class="kpi-val"><?= $user['racha']??0 ?></div>
    <div class="kpi-sub">días consecutivos 🔥</div>
  </div>
  <div class="kpi-card kpi-purple">
    <div class="kpi-label"><i class="fas fa-trophy"></i> Logros obtenidos</div>
    <div class="kpi-val"><?= $logros_count ?></div>
    <div class="kpi-sub">de 11 disponibles</div>
  </div>
</div>

<div class="card-grid card-grid-2">

  <!-- POMODOROS POR DÍA — gráfica de barras estilo StudyBuddy -->
  <div class="card">
    <h2 style="font-size:15px;font-weight:700;margin-bottom:24px;">
      <i class="fas fa-clock" style="color:var(--red);"></i> Pomodoros — últimos 7 días
    </h2>
    <div style="display:flex;align-items:flex-end;gap:8px;height:130px;">
      <?php
      $max = max(array_values($semana_data) ?: [1]);
      foreach ($semana_data as $fecha => $total):
        $h_pct = $max > 0 ? round($total/$max*100) : 0;
        $dia_n = date('D', strtotime($fecha));
        $dias_es = ['Mon'=>'L','Tue'=>'Ma','Wed'=>'Mi','Thu'=>'J','Fri'=>'V','Sat'=>'S','Sun'=>'D'];
      ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
        <div style="font-size:11px;color:var(--muted);font-weight:600;"><?= $total ?: '' ?></div>
        <div style="width:100%;background:<?= $total>0?'var(--gradient)':'var(--surface2)' ?>;border-radius:6px 6px 0 0;height:<?= max($h_pct,4) ?>%;min-height:4px;transition:height .4s;box-shadow:<?= $total>0?'0 2px 8px rgba(99,102,241,.3)':'none' ?>;"></div>
        <div style="font-size:11px;color:var(--muted);font-weight:600;"><?= $dias_es[$dia_n]??$dia_n ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- TAREAS POR MATERIA -->
  <div class="card">
    <h2 style="font-size:15px;font-weight:700;margin-bottom:18px;">
      <i class="fas fa-book" style="color:var(--accent);"></i> Tareas por materia
    </h2>
    <?php if (empty($por_materia)): ?>
      <p style="color:var(--muted);font-size:13px;">Sin datos aún. Crea tareas con materia asignada.</p>
    <?php else: ?>
      <?php foreach ($por_materia as $m):
        $pct = $m['total']>0 ? round($m['comp']/$m['total']*100) : 0;
      ?>
      <div style="margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;align-items:center;">
          <span style="font-weight:600;display:flex;align-items:center;gap:6px;">
            <span style="width:10px;height:10px;border-radius:50%;background:<?= h($m['color']) ?>;display:inline-block;"></span>
            <?= h($m['nombre']) ?>
          </span>
          <span style="color:var(--muted);"><?= $m['comp'] ?>/<?= $m['total'] ?> (<?= $pct ?>%)</span>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= h($m['color']) ?>;"></div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- TAREAS POR PRIORIDAD -->
  <div class="card">
    <h2 style="font-size:15px;font-weight:700;margin-bottom:18px;">
      <i class="fas fa-flag" style="color:var(--amber);"></i> Tareas por prioridad
    </h2>
    <?php if (empty($por_prio)): ?>
      <p style="color:var(--muted);font-size:13px;">Sin datos aún.</p>
    <?php else: ?>
      <?php $colores=['alta'=>'#ef4444','media'=>'#f59e0b','baja'=>'#10b981']; ?>
      <?php foreach ($por_prio as $p):
        $pct = $p['total']>0 ? round($p['comp']/$p['total']*100) : 0;
        $col = $colores[$p['prioridad']] ?? '#6366f1';
      ?>
      <div style="margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;align-items:center;">
          <span class="<?= badge_prioridad($p['prioridad']) ?>"><?= h($p['prioridad']) ?></span>
          <span style="color:var(--muted);"><?= $p['comp'] ?>/<?= $p['total'] ?> completadas</span>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $col ?>;"></div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- RESUMEN GENERAL -->
  <div class="card">
    <h2 style="font-size:15px;font-weight:700;margin-bottom:18px;">
      <i class="fas fa-bolt" style="color:var(--amber);"></i> Resumen de actividad
    </h2>
    <?php $resumen = [
      ['fas fa-tasks',     'Total de tareas creadas',     $tareas_total],
      ['fas fa-check',     'Tareas completadas',           $tareas_comp],
      ['fas fa-clock',     'Sesiones Pomodoro',            $pom_total],
      ['fas fa-stopwatch', 'Minutos de estudio',           $pom_min],
      ['fas fa-trophy',    'Logros desbloqueados',         $logros_count],
      ['fas fa-star',      'Puntos acumulados',            number_format($user['puntos']??0)],
      ['fas fa-fire',      'Días de racha',               $user['racha']??0],
    ];
    foreach ($resumen as [$ico,$label,$val]): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border);">
      <span style="font-size:13px;color:var(--muted);display:flex;align-items:center;gap:8px;">
        <i class="<?= $ico ?>" style="width:16px;color:var(--accent);"></i> <?= $label ?>
      </span>
      <span style="font-size:14px;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--text);"><?= $val ?></span>
    </div>
    <?php endforeach; ?>
  </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
