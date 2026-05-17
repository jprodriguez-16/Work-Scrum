<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

// Si no hay sesión, redirigir al login
if (empty($_SESSION['uid'])) {
    header('Location: /studybuddy/index.php'); exit;
}

// Datos del usuario para inyectar en JS
$u_nombre = h(nombre());
$u_email  = h($_SESSION['email'] ?? '');
$u_rol    = h(rol());
$u_avatar = h($_SESSION['avatar'] ?? '🎓');
$u_puntos = puntos();
$es_admin = es_admin() ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Buddy - Organiza tu Estudio</title>
    <link rel="stylesheet" href="/studybuddy/assets/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- NAVBAR -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
                <span>Study Buddy</span>
            </div>
            <button class="menu-toggle" id="menuToggle">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="nav-menu" id="navMenu">
                <li><a href="#home"        class="nav-link">Inicio</a></li>
                <li><a href="#horario"     class="nav-link">Horario</a></li>
                <li><a href="#pomodoro"    class="nav-link">Pomodoro</a></li>
                <li><a href="#tareas"      class="nav-link">Tareas</a></li>
                <li><a href="#motivacion"  class="nav-link">Motivación</a></li>
                <li><a href="#estadisticas" class="nav-link">Estadísticas</a></li>
                <li><a href="#contacto"    class="nav-link">Contacto</a></li>
            </ul>

            <!-- MENÚ DE USUARIO — generado con datos PHP -->
            <div style="position:relative;margin-left:1.5rem;">
                <button id="userBtn" onclick="toggleUserMenu()" class="profile-button">
                    <i class="fas fa-user-circle"></i>
                    <span><?= $u_nombre ?></span>
                    <i class="fas fa-chevron-down" style="font-size:11px;"></i>
                </button>

                <div id="userDropdown" class="profile-dropdown">
                    <!-- Info del usuario -->
                    <div class="profile-info">
                        <div class="profile-avatar" style="font-size:2.6rem;"><?= $u_avatar ?></div>
                        <div class="profile-details">
                            <strong><?= $u_nombre ?></strong>
                            <span class="user-role"><?= ucfirst($u_rol) ?></span>
                            <span class="user-email"><?= $u_email ?></span>
                        </div>
                    </div>
                    <div class="profile-divider"></div>

                    <div style="padding:0.5rem 0.75rem;display:flex;flex-direction:column;gap:5px;">

                        <!-- Mi Panel — visible para TODOS los usuarios -->
                        <a href="/studybuddy/mi_panel.php" class="profile-option" style="text-decoration:none;border-radius:10px;background:#ede9fe;">
                            <i class="fas fa-user-circle"></i>
                            <span>Mi Panel</span>
                        </a>

                        <!-- Dashboard -->
                        <a href="/studybuddy/dashboard.php" class="profile-option" style="text-decoration:none;border-radius:10px;">
                            <i class="fas fa-th-large"></i>
                            <span>Dashboard</span>
                        </a>

                        <?php if (es_admin()): ?>
                        <!-- Panel Admin — solo admins -->
                        <a href="/studybuddy/admin_usuarios.php" class="profile-option" style="text-decoration:none;border-radius:10px;background:#fee2e2;color:#dc2626;">
                            <i class="fas fa-shield-alt" style="color:#dc2626;"></i>
                            <span style="color:#dc2626;font-weight:700;">Panel Admin</span>
                        </a>
                        <?php endif; ?>

                        <div class="profile-divider" style="margin:4px 0;"></div>

                        <!-- Cerrar sesión -->
                        <a href="/studybuddy/actions/logout.php"
                           class="profile-option logout-button"
                           style="text-decoration:none;border-radius:10px;background:#ef4444;color:white;justify-content:center;"
                           onclick="return confirm('¿Estás seguro que deseas cerrar sesión?')">
                            <i class="fas fa-sign-out-alt" style="color:white;"></i>
                            <span>Cerrar Sesión</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- INICIO -->
    <section id="home" class="section home-section">
        <div class="home-overlay"></div>
        <div class="home-content">
            <h1 class="animate-fade-in">Organiza tu Estudio, Alcanza tus Metas</h1>
            <p class="animate-fade-in-delay">¡Hola <?= $u_nombre ?>! Tu compañero perfecto para mejorar tus hábitos de estudio y maximizar tu productividad</p>
            <div class="home-buttons animate-fade-in-delay-2">
                <a href="#horario" class="btn btn-primary">
                    <i class="fas fa-calendar-alt"></i> Crear Horario
                </a>
                <a href="#pomodoro" class="btn btn-secondary">
                    <i class="fas fa-clock"></i> Iniciar Pomodoro
                </a>
                <a href="/studybuddy/mi_panel.php" class="btn" style="background:rgba(255,255,255,0.15);color:white;border:2px solid rgba(255,255,255,0.6);backdrop-filter:blur(10px);">
                    <i class="fas fa-user-circle"></i> Mi Panel
                </a>
            </div>
        </div>
        <div class="scroll-indicator">
            <i class="fas fa-chevron-down"></i>
        </div>
    </section>

    <!-- HORARIO -->
    <section id="horario" class="section">
        <div class="container">
            <h2 class="section-title"><i class="fas fa-calendar-week"></i> Horario de Estudio</h2>
            <p class="section-subtitle">Organiza tu semana y distribuye tu tiempo de manera eficiente</p>
            <div class="horario-grid">
                <div class="card horario-form-card">
                    <h3><i class="fas fa-plus-circle"></i> Agregar Clase</h3>
                    <form id="horarioForm">
                        <div class="form-group">
                            <label for="materia"><i class="fas fa-book"></i> Materia</label>
                            <input type="text" id="materia" placeholder="Ej: Matemáticas" required>
                        </div>
                        <div class="form-group">
                            <label for="dia"><i class="fas fa-calendar-day"></i> Día</label>
                            <select id="dia" required>
                                <option value="">Selecciona un día</option>
                                <option>Lunes</option><option>Martes</option>
                                <option>Miércoles</option><option>Jueves</option>
                                <option>Viernes</option><option>Sábado</option><option>Domingo</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="hora"><i class="fas fa-clock"></i> Hora</label>
                            <input type="time" id="hora" required>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Clase
                        </button>
                    </form>
                    <div style="margin-top:1.5rem;padding-top:1.5rem;border-top:2px solid var(--color-gray-light);">
                        <p style="font-size:0.85rem;color:var(--color-gray);text-align:center;">
                            <i class="fas fa-info-circle" style="color:var(--color-primary);"></i>
                            También puedes gestionar tu horario completo en
                            <a href="/studybuddy/horarios.php" style="color:var(--color-primary);font-weight:600;">Mi Panel → Horarios</a>
                        </p>
                    </div>
                </div>
                <div class="card horario-display-card">
                    <h3><i class="fas fa-list"></i> Tu Horario Semanal</h3>
                    <div id="horarioList" class="horario-list">
                        <div class="empty-state">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p>Cargando horario...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- POMODORO -->
    <section id="pomodoro" class="section section-alt">
        <div class="container">
            <h2 class="section-title"><i class="fas fa-clock"></i> Temporizador Pomodoro</h2>
            <p class="section-subtitle">Técnica de estudio: 25 minutos de concentración + 5 minutos de descanso</p>
            <div class="pomodoro-container">
                <div class="card pomodoro-card">
                    <div class="pomodoro-mode">
                        <span id="pomodoroMode" class="mode-study">MODO ESTUDIO</span>
                    </div>
                    <div class="timer-circle">
                        <svg class="progress-ring" width="280" height="280">
                            <defs>
                                <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" style="stop-color:#6366f1"/>
                                    <stop offset="100%" style="stop-color:#8b5cf6"/>
                                </linearGradient>
                            </defs>
                            <circle class="progress-ring-background" cx="140" cy="140" r="120"></circle>
                            <circle class="progress-ring-progress" cx="140" cy="140" r="120" id="progressCircle"></circle>
                        </svg>
                        <div class="timer-display">
                            <span id="timerDisplay">25:00</span>
                        </div>
                    </div>
                    <div class="pomodoro-controls">
                        <button id="btnStart" class="btn btn-success btn-large">
                            <i class="fas fa-play"></i> Iniciar
                        </button>
                        <button id="btnPause" class="btn btn-warning btn-large">
                            <i class="fas fa-pause"></i> Pausar
                        </button>
                        <button id="btnReset" class="btn btn-danger">
                            <i class="fas fa-redo"></i> Reiniciar
                        </button>
                    </div>
                    <div class="pomodoro-stats">
                        <div class="stat-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Sesiones completadas: <strong id="sessionCount">0</strong></span>
                        </div>
                    </div>
                    <div style="margin-top:1.5rem;padding-top:1.5rem;border-top:2px solid var(--color-gray-light);text-align:center;">
                        <p style="font-size:0.85rem;color:var(--color-gray);">
                            <i class="fas fa-database" style="color:var(--color-primary);"></i>
                            Registra tus sesiones con persistencia en
                            <a href="/studybuddy/pomodoro.php" style="color:var(--color-primary);font-weight:600;">Pomodoro completo</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- TAREAS -->
    <section id="tareas" class="section">
        <div class="container">
            <h2 class="section-title"><i class="fas fa-tasks"></i> Tareas y Avances</h2>
            <p class="section-subtitle">Organiza tus pendientes y visualiza tu progreso</p>
            <div class="tareas-grid">
                <div class="card tareas-form-card">
                    <h3><i class="fas fa-plus-circle"></i> Nueva Tarea</h3>
                    <form id="tareasForm">
                        <div class="form-group">
                            <label for="tareaDescripcion"><i class="fas fa-pencil-alt"></i> Descripción</label>
                            <input type="text" id="tareaDescripcion" placeholder="Describe tu tarea..." required>
                        </div>
                        <div class="form-group">
                            <label for="tareaCategoria"><i class="fas fa-tag"></i> Prioridad</label>
                            <select id="tareaCategoria">
                                <option value="alta">🔴 Alta</option>
                                <option value="media" selected>🟡 Media</option>
                                <option value="baja">🟢 Baja</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary" id="btnGuardarTarea">
                            <i class="fas fa-plus"></i> Agregar Tarea
                        </button>
                    </form>
                    <div style="margin-top:1.5rem;padding-top:1.5rem;border-top:2px solid var(--color-gray-light);">
                        <p style="font-size:0.85rem;color:var(--color-gray);text-align:center;">
                            <i class="fas fa-database" style="color:var(--color-primary);"></i>
                            Gestiona tareas completas con fechas y materias en
                            <a href="/studybuddy/tareas.php" style="color:var(--color-primary);font-weight:600;">Tareas completas</a>
                        </p>
                    </div>
                </div>
                <div class="card tareas-list-card">
                    <h3><i class="fas fa-list-check"></i> Mis Tareas</h3>
                    <div class="progress-container">
                        <div class="progress-bar-container">
                            <div class="progress-bar" id="progressBar" style="width:0%"></div>
                        </div>
                        <span id="progressText">0%</span>
                    </div>
                    <div id="tareasList" class="tareas-list">
                        <div class="empty-state">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p>Cargando tareas...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- MOTIVACIÓN -->
    <section id="motivacion" class="section section-alt">
        <div class="container">
            <h2 class="section-title"><i class="fas fa-heart"></i> Motivación Diaria</h2>
            <p class="section-subtitle">Una dosis de inspiración para mantenerte enfocado</p>
            <div class="motivacion-container">
                <div class="card motivacion-card">
                    <div class="frase-container">
                        <i class="fas fa-quote-left quote-icon"></i>
                        <p id="fraseMotivacional" class="frase-texto">Cargando frase...</p>
                        <i class="fas fa-quote-right quote-icon"></i>
                    </div>
                    <button id="btnNuevaFrase" class="btn btn-primary">
                        <i class="fas fa-sync-alt"></i> Nueva Frase
                    </button>
                </div>
                <div class="consejos-grid">
                    <div class="card consejo-card">
                        <i class="fas fa-brain"></i>
                        <h4>Concentración</h4>
                        <p>Elimina distracciones y estudia en bloques de 25 minutos</p>
                    </div>
                    <div class="card consejo-card">
                        <i class="fas fa-bed"></i>
                        <h4>Descanso</h4>
                        <p>Duerme 7-8 horas para consolidar el aprendizaje</p>
                    </div>
                    <div class="card consejo-card">
                        <i class="fas fa-apple-alt"></i>
                        <h4>Nutrición</h4>
                        <p>Come saludable para mantener tu energía mental</p>
                    </div>
                    <div class="card consejo-card">
                        <i class="fas fa-running"></i>
                        <h4>Ejercicio</h4>
                        <p>30 minutos de actividad física mejoran la memoria</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ESTADÍSTICAS -->
    <section id="estadisticas" class="section">
        <div class="container">
            <h2 class="section-title"><i class="fas fa-chart-line"></i> Tus Estadísticas</h2>
            <p class="section-subtitle">Visualiza tu progreso y mantente motivado</p>
            <div class="stats-grid">
                <div class="card stat-card stat-card-blue">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="stat-horas">—</h3>
                        <p class="stat-label">Horas Estudiadas</p>
                    </div>
                </div>
                <div class="card stat-card stat-card-green">
                    <div class="stat-icon"><i class="fas fa-check-double"></i></div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="stat-tareas">—</h3>
                        <p class="stat-label">Tareas Completadas</p>
                    </div>
                </div>
                <div class="card stat-card stat-card-purple">
                    <div class="stat-icon"><i class="fas fa-fire"></i></div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="stat-racha">—</h3>
                        <p class="stat-label">Días Consecutivos</p>
                    </div>
                </div>
                <div class="card stat-card stat-card-orange">
                    <div class="stat-icon"><i class="fas fa-star"></i></div>
                    <div class="stat-content">
                        <h3 class="stat-number" id="stat-puntos">—</h3>
                        <p class="stat-label">Puntos Acumulados</p>
                    </div>
                </div>
            </div>
            <div class="logros-section">
                <h3><i class="fas fa-medal"></i> Logros Desbloqueados</h3>
                <div id="logrosGrid" class="logros-grid">
                    <p style="text-align:center;color:var(--color-gray);grid-column:1/-1;">Cargando logros...</p>
                </div>
                <div style="text-align:center;margin-top:1.5rem;">
                    <a href="/studybuddy/logros.php" class="btn btn-primary">
                        <i class="fas fa-trophy"></i> Ver todos mis logros
                    </a>
                    <a href="/studybuddy/estadisticas.php" class="btn btn-secondary" style="margin-left:1rem;">
                        <i class="fas fa-chart-bar"></i> Estadísticas detalladas
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- CONTACTO -->
    <section id="contacto" class="section section-alt">
        <div class="container">
            <h2 class="section-title"><i class="fas fa-envelope"></i> Contacto</h2>
            <p class="section-subtitle">¿Tienes dudas o sugerencias? ¡Escríbenos!</p>
            <div class="contacto-grid">
                <div class="card contacto-form-card">
                    <h3><i class="fas fa-paper-plane"></i> Envíanos un Mensaje</h3>
                    <form id="contactoForm">
                        <div class="form-group">
                            <label for="nombreContacto"><i class="fas fa-user"></i> Nombre Completo</label>
                            <input type="text" id="nombreContacto" placeholder="Tu nombre" required value="<?= $u_nombre ?>">
                        </div>
                        <div class="form-group">
                            <label for="emailContacto"><i class="fas fa-envelope"></i> Correo Electrónico</label>
                            <input type="email" id="emailContacto" placeholder="tu@email.com" required value="<?= $u_email ?>">
                        </div>
                        <div class="form-group">
                            <label for="mensajeContacto"><i class="fas fa-comment"></i> Mensaje</label>
                            <textarea id="mensajeContacto" rows="5" placeholder="Escribe tu mensaje aquí..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-large">
                            <i class="fas fa-paper-plane"></i> Enviar Mensaje
                        </button>
                    </form>
                </div>
                <div class="card info-card">
                    <h3><i class="fas fa-info-circle"></i> Sobre Study Buddy</h3>
                    <div class="info-content">
                        <p>Study Buddy es tu compañero ideal para mejorar tus hábitos de estudio y alcanzar tus metas académicas.</p>
                        <div class="info-item"><i class="fas fa-check-circle"></i><span>Organiza tu tiempo de manera eficiente</span></div>
                        <div class="info-item"><i class="fas fa-check-circle"></i><span>Mejora tu concentración con Pomodoro</span></div>
                        <div class="info-item"><i class="fas fa-check-circle"></i><span>Visualiza tu progreso en tiempo real</span></div>
                        <div class="info-item"><i class="fas fa-check-circle"></i><span>Mantente motivado cada día</span></div>
                        <div class="social-links">
                            <h4>Síguenos</h4>
                            <div class="social-icons">
                                <a href="#"><i class="fab fa-facebook"></i></a>
                                <a href="#"><i class="fab fa-twitter"></i></a>
                                <a href="#"><i class="fab fa-instagram"></i></a>
                                <a href="#"><i class="fab fa-youtube"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-logo">
                    <i class="fas fa-graduation-cap"></i>
                    <span>Study Buddy</span>
                </div>
                <p>&copy; <?= date('Y') ?> Study Buddy. Todos los derechos reservados.</p>
                <p class="footer-tagline">Tu éxito académico comienza aquí 🚀</p>
            </div>
        </div>
    </footer>

    <!-- Scroll to top -->
    <button id="scrollToTop" class="scroll-to-top">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- Datos PHP para JavaScript -->
    <script>
    const SB_USER = {
        nombre: "<?= $u_nombre ?>",
        email:  "<?= $u_email ?>",
        rol:    "<?= $u_rol ?>",
        avatar: "<?= $u_avatar ?>",
        puntos: <?= $u_puntos ?>,
        esAdmin: <?= $es_admin ?>
    };
    // URL base del panel
    const SB_PANEL_URL = "/studybuddy/mi_panel.php";
    const SB_STATS_URL = "/studybuddy/stats_api.php";
    </script>
    <script src="/studybuddy/assets/home.js"></script>
</body>
</html>
