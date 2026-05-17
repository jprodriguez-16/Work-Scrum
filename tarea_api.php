<?php
// tarea_api.php — Endpoint para crear tarea rápida desde home.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['uid'])) {
    echo json_encode(['ok' => false, 'error' => 'Sesión no válida']); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']); exit;
}

$titulo    = trim($_POST['titulo']    ?? '');
$prioridad = trim($_POST['prioridad'] ?? 'media');

if (!$titulo) {
    echo json_encode(['ok' => false, 'error' => 'El título es obligatorio']); exit;
}

$prioridades_validas = ['alta', 'media', 'baja'];
if (!in_array($prioridad, $prioridades_validas)) $prioridad = 'media';

$pts = ['alta' => 20, 'media' => 10, 'baja' => 5][$prioridad];
$id  = uid();

execute(
    "INSERT INTO tareas (usuario_id, titulo, prioridad, puntos_val) VALUES (?, ?, ?, ?)",
    'issi', [$id, $titulo, $prioridad, $pts]
);

echo json_encode(['ok' => true]);
