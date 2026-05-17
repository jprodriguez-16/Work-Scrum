<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_admin();

$pagina_activa = 'admin_stats';
$titulo_pagina = 'Reportes del Sistema';

// Estadísticas globales
$total_usuarios  = (int)(fetch_one("SELECT COUNT(*) c FROM usuarios")['c'] ?? 0);
$total_activos   = (int)(fetch_one("SELECT COUNT(*) c FROM usuarios WHERE activo=1")['c'] ?? 0);
$total_tareas    = (int)(fetch_one("SELECT COUNT(*) c FROM tareas")['c'] ?? 0);
$tareas_comp     = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE estado='completada'")['c'] ?? 0);
$total_pom       = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE completada=1 AND tipo='trabajo'")['c'] ?? 0);
$total_logros    = (int)(fetch_one("SELECT COUNT(*) c FROM usuario_logros")['c'] ?? 0);
$total_pts       = (int)(fetch_one("SELECT SUM(puntos) c FROM usuarios")['c'] ?? 0);

// Top usuarios por puntos
$top_usuarios = fetch_all("SELECT nombre, rol, avatar, puntos, racha,
  (SELECT COUNT(*) FROM tareas WHERE usuario_id=usuarios.id AND estado='completada') AS tareas_comp,
  (SELECT COUNT(*) FROM sesiones_pomodoro WHERE usuario_id=usuarios.id AND completada=1 AND tipo='trabajo') AS pom_total
  FROM usuarios WHERE activo=1 ORDER BY puntos DESC LIMIT 10");

// Últimos registros
$ultimos_reg = fetch_all("SELECT nombre, email, rol, avatar, created_at FROM usuarios ORDER BY created_at DESC LIMIT 8");

// Tareas por estado
$tareas_estados = fetch_all("SELECT estado, COUNT(*) total FROM tareas GROUP BY estado");

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-chart-bar" style="color:var(--accent);"></i> Reportes del Sistema</h1>
    <p>Vista global de actividad en Study Buddy</p>
  </div>
</div>

<!-- KPIs GLOBALES -->
<div class="card-grid card-grid-4" style="margin-bottom:24px;">
  <div class="kpi-card kpi-accent">
    <div class="kpi-label"><i class="fas fa-users"></i> Usuarios</div>
    <div class="kpi-val"><?= $total_usuarios ?></div>
    <div class="kpi-sub"><?= $total_activos ?> activos</div>
  </div>
  <div class="kpi-card kpi-green">
    <div class="kpi-label"><i class="fas fa-tasks"></i> Tareas totales</div>
    <div class="kpi-val"><?= $total_tareas ?></div>
    <div class="kpi-sub"><?= $tareas_comp ?> completadas</div>
  </div>
  <div class="kpi-card kpi-amber">
    <div class="kpi-label"><i class="fas fa-clock"></i> Pomodoros</div>
    <div class="kpi-val"><?= $total_pom ?></div>
    <div class="kpi-sub">sesiones completadas</div>
  </div>
  <div class="kpi-card kpi-purple">
    <div class="kpi-label"><i class="fas fa-star"></i> Puntos totales</div>
    <div class="kpi-val"><?= number_format($total_pts) ?></div>
    <div class="kpi-sub"><?= $total_logros ?> logros otorgados</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

  <!-- RANKING DE USUARIOS -->
  <div class="table-wrap">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);">
      <h2 style="font-size:14px;font-weight:700;"><i class="fas fa-medal" style="color:var(--amber);"></i> Top usuarios por puntos</h2>
    </div>
    <table>
      <thead>
        <tr><th>#</th><th>Usuario</th><th>Rol</th><th>Puntos</th><th>Racha</th><th>Tareas ✓</th><th>🍅</th></tr>
      </thead>
      <tbody>
        <?php foreach ($top_usuarios as $i => $u): ?>
        <tr>
          <td style="font-weight:700;color:<?= $i===0?'#f59e0b':($i===1?'#94a3b8':($i===2?'#cd7f32':'var(--muted)')) ?>;">
            <?= $i===0?'🥇':($i===1?'🥈':($i===2?'🥉':($i+1))) ?>
          </td>
          <td>
            <div style="display:flex;align-items:center;gap:10px;">
              <span style="font-size:20px;"><?= h($u['avatar']) ?></span>
              <span style="font-weight:600;"><?= h($u['nombre']) ?></span>
            </div>
          </td>
          <td><span class="badge badge-<?= h($u['rol']) ?>"><?= h($u['rol']) ?></span></td>
          <td style="font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--accent);"><?= number_format($u['puntos']) ?></td>
          <td style="font-size:12px;">🔥 <?= $u['racha'] ?></td>
          <td style="font-size:12px;text-align:center;"><?= $u['tareas_comp'] ?></td>
          <td style="font-size:12px;text-align:center;"><?= $u['pom_total'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- PANEL LATERAL -->
  <div style="display:flex;flex-direction:column;gap:16px;">

    <!-- Tareas por estado -->
    <div class="card">
      <h3 style="font-size:14px;font-weight:700;margin-bottom:16px;">
        <i class="fas fa-tasks" style="color:var(--accent);"></i> Tareas por estado
      </h3>
      <?php
      $estados_col = ['pendiente'=>'var(--muted)','en_progreso'=>'var(--accent)','completada'=>'var(--green)'];
      $estados_emo = ['pendiente'=>'⏳','en_progreso'=>'🔄','completada'=>'✅'];
      foreach ($tareas_estados as $te):
        $pct = $total_tareas > 0 ? round($te['total']/$total_tareas*100) : 0;
        $col = $estados_col[$te['estado']] ?? 'var(--muted)';
      ?>
      <div style="margin-bottom:14px;">
        <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;">
          <span style="font-weight:600;"><?= ($estados_emo[$te['estado']]??'').' '.h(str_replace('_',' ',$te['estado'])) ?></span>
          <span style="color:var(--muted);"><?= $te['total'] ?> (<?= $pct ?>%)</span>
        </div>
        <div class="progress-bar">
          <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $col ?>;"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Últimos registros -->
    <div class="card">
      <h3 style="font-size:14px;font-weight:700;margin-bottom:14px;">
        <i class="fas fa-user-plus" style="color:var(--green);"></i> Últimos registros
      </h3>
      <?php foreach ($ultimos_reg as $u): ?>
      <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);">
        <span style="font-size:18px;"><?= h($u['avatar']) ?></span>
        <div style="flex:1;min-width:0;">
          <div style="font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= h($u['nombre']) ?></div>
          <div style="font-size:10px;color:var(--muted);"><?= h($u['rol']) ?></div>
        </div>
        <div style="font-size:10px;color:var(--muted);text-align:right;">
          <?= h(date('d/m/y', strtotime($u['created_at']))) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
