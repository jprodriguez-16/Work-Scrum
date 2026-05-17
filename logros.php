<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_login();

$pagina_activa = 'logros';
$titulo_pagina = 'Logros';
$id = uid();

$todos = fetch_all("SELECT l.*,
  ul.desbloqueado_en,
  IF(ul.usuario_id IS NOT NULL, 1, 0) AS obtenido
  FROM logros l
  LEFT JOIN usuario_logros ul ON ul.logro_id=l.id AND ul.usuario_id=?
  ORDER BY obtenido DESC, l.puntos ASC", 'i', [$id]);

$obtenidos = array_filter($todos, fn($l) => $l['obtenido']);
$user      = fetch_one("SELECT puntos, racha FROM usuarios WHERE id=?", 'i', [$id]);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-trophy" style="color:var(--amber);"></i> Logros</h1>
    <p><?= count($obtenidos) ?> de <?= count($todos) ?> desbloqueados</p>
  </div>
  <div style="display:flex;gap:10px;">
    <span class="points-pill">⭐ <?= number_format($user['puntos']??0) ?> pts</span>
    <span class="racha-pill">🔥 <?= $user['racha']??0 ?> días</span>
  </div>
</div>

<!-- BARRA DE PROGRESO GLOBAL -->
<?php $pct = count($todos)>0 ? round(count($obtenidos)/count($todos)*100) : 0; ?>
<div class="card" style="margin-bottom:24px;">
  <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:10px;">
    <span style="font-weight:700;"><i class="fas fa-medal" style="color:var(--amber);"></i> Progreso de colección</span>
    <span style="color:var(--accent);font-weight:700;"><?= $pct ?>%</span>
  </div>
  <div class="progress-bar" style="height:12px;">
    <div class="progress-fill" style="width:<?= $pct ?>%;"></div>
  </div>
  <div style="font-size:11px;color:var(--muted);margin-top:6px;"><?= count($obtenidos) ?> desbloqueados de <?= count($todos) ?> disponibles</div>
</div>

<!-- GRID DE LOGROS -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(185px,1fr));gap:14px;">
  <?php foreach ($todos as $lg): ?>
  <div class="logro-card <?= $lg['obtenido']?'obtenido':'bloqueado' ?>">
    <div class="logro-icono"><?= h($lg['icono']) ?></div>
    <div class="logro-nombre"><?= h($lg['nombre']) ?></div>
    <div class="logro-desc"><?= h($lg['descripcion']) ?></div>
    <div class="logro-pts">+<?= $lg['puntos'] ?> pts</div>
    <?php if ($lg['obtenido'] && $lg['desbloqueado_en']): ?>
      <div style="font-size:10px;color:var(--green);margin-top:5px;font-weight:600;">
        ✅ <?= h(date('d/m/Y', strtotime($lg['desbloqueado_en']))) ?>
      </div>
    <?php elseif (!$lg['obtenido']): ?>
      <div style="font-size:10px;color:var(--muted);margin-top:5px;">🔒 Por desbloquear</div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
