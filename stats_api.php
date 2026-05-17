<?php
// stats_api.php — Endpoint JSON de estadísticas, tareas y horarios del usuario actual
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['uid'])) {
    echo json_encode(['error' => 'no_session']);
    exit;
}

$id = uid();

$user = fetch_one("SELECT puntos, racha FROM usuarios WHERE id=?", 'i', [$id]);

$tareas_comp = (int)(fetch_one(
    "SELECT COUNT(*) c FROM tareas WHERE usuario_id=? AND estado='completada'",
    'i', [$id])['c'] ?? 0);

$pom_min = (int)(fetch_one(
    "SELECT COALESCE(SUM(duracion_min),0) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'",
    'i', [$id])['c'] ?? 0);

// Todos los logros con flag de si el usuario los tiene
$logros = fetch_all(
    "SELECT l.icono, l.nombre,
            IF(ul.usuario_id IS NOT NULL, 1, 0) AS obtenido
     FROM logros l
     LEFT JOIN usuario_logros ul ON ul.logro_id=l.id AND ul.usuario_id=?
     ORDER BY obtenido DESC, l.puntos ASC",
    'i', [$id]);

// Tareas pendientes y en progreso (para mostrar en home)
$tareas = fetch_all(
    "SELECT t.id, t.titulo, t.descripcion, t.prioridad, t.estado,
            t.fecha_limite, t.puntos_val,
            m.nombre AS materia, m.color, m.icono AS materia_icono
     FROM tareas t
     LEFT JOIN materias m ON t.materia_id = m.id
     WHERE t.usuario_id = ?
     ORDER BY t.estado='completada' ASC,
              t.prioridad='alta' DESC,
              t.fecha_limite ASC,
              t.created_at DESC",
    'i', [$id]);

// Horarios activos ordenados por día y hora
$dias_nombre = ['','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
$horarios_raw = fetch_all(
    "SELECT h.id, h.dia_semana, h.hora_inicio, h.hora_fin, h.aula,
            m.nombre AS materia, m.color, m.icono
     FROM horarios h
     JOIN materias m ON h.materia_id = m.id
     WHERE h.usuario_id = ? AND h.activo = 1
     ORDER BY h.dia_semana, h.hora_inicio",
    'i', [$id]);

$horarios = array_map(fn($h) => [
    'id'          => $h['id'],
    'dia'         => $dias_nombre[$h['dia_semana']] ?? '',
    'dia_num'     => (int)$h['dia_semana'],
    'hora_inicio' => substr($h['hora_inicio'], 0, 5),
    'hora_fin'    => substr($h['hora_fin'], 0, 5),
    'aula'        => $h['aula'],
    'materia'     => $h['materia'],
    'color'       => $h['color'],
    'icono'       => $h['icono'],
], $horarios_raw);

echo json_encode([
    'puntos'      => (int)($user['puntos'] ?? 0),
    'racha'       => (int)($user['racha']  ?? 0),
    'tareas_comp' => $tareas_comp,
    'pom_min'     => $pom_min,
    'logros'      => array_map(fn($l) => [
        'icono'    => $l['icono'],
        'nombre'   => $l['nombre'],
        'obtenido' => (bool)$l['obtenido'],
    ], $logros),
    'tareas'   => $tareas,
    'horarios' => $horarios,
]);
