<?php
// includes/header.php
$pagina_activa = $pagina_activa ?? 'dashboard';
$titulo_pagina = $titulo_pagina ?? 'Study Buddy';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($titulo_pagina) ?> — Study Buddy</title>
<link rel="stylesheet" href="/studybuddy/assets/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <a href="/studybuddy/home.php" style="text-decoration:none;">
  <div class="sidebar-brand">
    <div class="logo-text">
      <i class="fas fa-graduation-cap"></i> Study Buddy
    </div>
    <div class="logo-sub">Tu compañero de estudio</div>
  </div>
  </a>

  <div class="nav-group">Principal</div>
  <a href="/studybuddy/dashboard.php" class="nav-item <?= $pagina_activa==='dashboard'?'active':'' ?>">
    <span class="icon"><i class="fas fa-home"></i></span> Dashboard
  </a>

  <?php if (!es_profesor()): ?>
  <div class="nav-group">Estudio</div>
  <a href="/studybuddy/horarios.php" class="nav-item <?= $pagina_activa==='horarios'?'active':'' ?>">
    <span class="icon"><i class="fas fa-calendar-week"></i></span> Horarios
  </a>
  <a href="/studybuddy/tareas.php" class="nav-item <?= $pagina_activa==='tareas'?'active':'' ?>">
    <span class="icon"><i class="fas fa-tasks"></i></span> Tareas
  </a>
  <a href="/studybuddy/pomodoro.php" class="nav-item <?= $pagina_activa==='pomodoro'?'active':'' ?>">
    <span class="icon"><i class="fas fa-clock"></i></span> Pomodoro
  </a>
  <a href="/studybuddy/estadisticas.php" class="nav-item <?= $pagina_activa==='estadisticas'?'active':'' ?>">
    <span class="icon"><i class="fas fa-chart-line"></i></span> Estadísticas
  </a>
  <a href="/studybuddy/logros.php" class="nav-item <?= $pagina_activa==='logros'?'active':'' ?>">
    <span class="icon"><i class="fas fa-trophy"></i></span> Logros
  </a>
  <?php endif; ?>

  <?php if (es_profesor()): ?>
  <div class="nav-group">Docente</div>
  <a href="/studybuddy/materias.php" class="nav-item <?= $pagina_activa==='materias'?'active':'' ?>">
    <span class="icon"><i class="fas fa-book"></i></span> Mis Materias
  </a>
  <?php endif; ?>

  <?php if (es_admin()): ?>
  <!-- Panel de Admin — equivalente al panel admin del HTML -->
  <div class="nav-group">Administración</div>
  <a href="/studybuddy/mi_panel.php" class="nav-item <?= $pagina_activa==='mi_panel'?'active':'' ?>">
    <span class="icon"><i class="fas fa-user-circle"></i></span> Mi Panel
  </a>
  <a href="/studybuddy/admin_usuarios.php" class="nav-item <?= $pagina_activa==='admin_usuarios'?'active':'' ?>">
    <span class="icon"><i class="fas fa-users"></i></span> Usuarios
  </a>
  <a href="/studybuddy/admin_materias.php" class="nav-item <?= $pagina_activa==='admin_materias'?'active':'' ?>">
    <span class="icon"><i class="fas fa-book-open"></i></span> Materias
  </a>
  <a href="/studybuddy/admin_stats.php" class="nav-item <?= $pagina_activa==='admin_stats'?'active':'' ?>">
    <span class="icon"><i class="fas fa-chart-bar"></i></span> Reportes
  </a>
  <?php elseif (!es_profesor()): ?>
  <!-- Panel de usuario (todos los usuarios tienen su panel personal) -->
  <div class="nav-group">Mi Cuenta</div>
  <a href="/studybuddy/mi_panel.php" class="nav-item <?= $pagina_activa==='mi_panel'?'active':'' ?>">
    <span class="icon"><i class="fas fa-user-circle"></i></span> Mi Panel
  </a>
  <?php else: ?>
  <div class="nav-group">Mi Cuenta</div>
  <a href="/studybuddy/mi_panel.php" class="nav-item <?= $pagina_activa==='mi_panel'?'active':'' ?>">
    <span class="icon"><i class="fas fa-user-circle"></i></span> Mi Panel
  </a>
  <?php endif; ?>

  <div class="sidebar-footer">
    <div class="user-row">
      <div class="user-avatar"><?= h($_SESSION['avatar'] ?? '🎓') ?></div>
      <div>
        <div class="user-name"><?= h(nombre()) ?></div>
        <div class="user-role-badge"><?= h(rol()) ?> · <span style="color:#fbbf24;">⭐ <?= puntos() ?> pts</span></div>
      </div>
    </div>
    <a href="/studybuddy/actions/logout.php" class="logout-link">
      <i class="fas fa-sign-out-alt"></i> Cerrar sesión
    </a>
  </div>
</aside>

<main class="main">
