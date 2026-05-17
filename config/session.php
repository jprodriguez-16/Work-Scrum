<?php
// config/session.php — Sesión, autenticación y utilidades
session_start();

function require_login(string $redirect = '/studybuddy/index.php'): void {
    if (empty($_SESSION['uid'])) { header("Location: $redirect"); exit; }
}
function require_admin(): void {
    require_login();
    if ($_SESSION['rol'] !== 'admin') {
        header('Location: /studybuddy/dashboard.php?msg=nopermiso'); exit;
    }
}
function require_rol(string $rol): void {
    require_login();
    if ($_SESSION['rol'] !== $rol && $_SESSION['rol'] !== 'admin') {
        header('Location: /studybuddy/dashboard.php?msg=nopermiso'); exit;
    }
}

function uid(): int    { return (int)($_SESSION['uid']  ?? 0); }
function rol(): string { return $_SESSION['rol'] ?? ''; }
function nombre(): string { return $_SESSION['nombre'] ?? 'Usuario'; }
function puntos(): int { return (int)($_SESSION['puntos'] ?? 0); }
function es_admin(): bool    { return rol() === 'admin'; }
function es_profesor(): bool { return rol() === 'profesor'; }

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''))
        die('Token de seguridad inválido. Vuelve atrás e intenta de nuevo.');
}

function h(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dia_nombre(int $n): string {
    return ['','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'][$n] ?? '';
}

function badge_prioridad(string $p): string {
    $map = ['alta'=>'badge-alta','media'=>'badge-media','baja'=>'badge-baja'];
    return 'badge ' . ($map[$p] ?? '');
}
function badge_estado_tarea(string $e): string {
    $map = ['pendiente'=>'badge-pendiente','en_progreso'=>'badge-progreso','completada'=>'badge-completada'];
    return 'badge ' . ($map[$e] ?? '');
}

function rol_label(string $r): string {
    return ['estudiante'=>'👨‍🎓 Estudiante','profesor'=>'👨‍🏫 Profesor','admin'=>'⚙️ Admin'][$r] ?? $r;
}

function verificar_logros(int $usuario_id): void {
    require_once __DIR__ . '/db.php';

    $u = fetch_one("SELECT puntos, racha FROM usuarios WHERE id=?", 'i', [$usuario_id]);
    if (!$u) return;

    $total_tareas    = (int)(fetch_one("SELECT COUNT(*) c FROM tareas WHERE usuario_id=? AND estado='completada'", 'i', [$usuario_id])['c'] ?? 0);
    $total_pomodoros = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'", 'i', [$usuario_id])['c'] ?? 0);
    $total_horarios  = (int)(fetch_one("SELECT COUNT(*) c FROM horarios WHERE usuario_id=? AND activo=1", 'i', [$usuario_id])['c'] ?? 0);
    $total_materias  = (int)(fetch_one("SELECT COUNT(DISTINCT materia_id) c FROM horarios WHERE usuario_id=? AND activo=1", 'i', [$usuario_id])['c'] ?? 0);
    $racha           = (int)$u['racha'];

    $condiciones = [
        'tareas_1'     => $total_tareas >= 1,
        'tareas_10'    => $total_tareas >= 10,
        'tareas_50'    => $total_tareas >= 50,
        'pomodoros_1'  => $total_pomodoros >= 1,
        'pomodoros_10' => $total_pomodoros >= 10,
        'pomodoros_50' => $total_pomodoros >= 50,
        'racha_3'      => $racha >= 3,
        'racha_7'      => $racha >= 7,
        'racha_30'     => $racha >= 30,
        'horario_1'    => $total_horarios >= 1,
        'materias_5'   => $total_materias >= 5,
    ];

    foreach ($condiciones as $cond => $cumple) {
        if (!$cumple) continue;
        $logro = fetch_one("SELECT id, puntos FROM logros WHERE condicion=?", 's', [$cond]);
        if (!$logro) continue;
        $ya = fetch_one("SELECT 1 FROM usuario_logros WHERE usuario_id=? AND logro_id=?", 'ii', [$usuario_id, $logro['id']]);
        if ($ya) continue;
        execute("INSERT INTO usuario_logros (usuario_id, logro_id) VALUES (?,?)", 'ii', [$usuario_id, $logro['id']]);
        execute("UPDATE usuarios SET puntos = puntos + ? WHERE id=?", 'ii', [$logro['puntos'], $usuario_id]);
        if ($usuario_id === uid()) $_SESSION['puntos'] = (int)($_SESSION['puntos'] ?? 0) + $logro['puntos'];
    }
}
