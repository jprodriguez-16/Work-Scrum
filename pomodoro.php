<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';
require_login();

$pagina_activa = 'pomodoro';
$titulo_pagina = 'Pomodoro';
$id = uid();

// Guardar sesión (AJAX)
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion']??'')==='guardar') {
    verify_csrf();
    $duracion   = (int)($_POST['duracion']   ?? 25);
    $tipo       = $_POST['tipo']    ?? 'trabajo';
    $tarea_id   = (int)($_POST['tarea_id'] ?? 0) ?: null;
    $completada = (int)($_POST['completada'] ?? 1);

    execute("INSERT INTO sesiones_pomodoro (usuario_id,tarea_id,duracion_min,tipo,completada,fin)
             VALUES(?,?,?,?,?,NOW())", 'iiisi', [$id,$tarea_id,$duracion,$tipo,$completada]);

    if ($completada && $tipo==='trabajo') {
        execute("UPDATE usuarios SET puntos=puntos+5 WHERE id=?", 'i', [$id]);
        $_SESSION['puntos'] = (int)($_SESSION['puntos']??0) + 5;
        verificar_logros($id);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok'=>true,'puntos'=>$_SESSION['puntos']]);
    exit;
}

$tareas_pend = fetch_all("SELECT id,titulo FROM tareas WHERE usuario_id=? AND estado!='completada' ORDER BY prioridad='alta' DESC, fecha_limite ASC", 'i', [$id]);

$hoy_pom   = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo' AND DATE(inicio)=CURDATE()", 'i', [$id])['c'] ?? 0);
$hoy_min   = (int)(fetch_one("SELECT SUM(duracion_min) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo' AND DATE(inicio)=CURDATE()", 'i', [$id])['c'] ?? 0);
$total_pom = (int)(fetch_one("SELECT COUNT(*) c FROM sesiones_pomodoro WHERE usuario_id=? AND completada=1 AND tipo='trabajo'", 'i', [$id])['c'] ?? 0);

$recientes = fetch_all("SELECT sp.*, t.titulo AS tarea FROM sesiones_pomodoro sp
  LEFT JOIN tareas t ON sp.tarea_id=t.id WHERE sp.usuario_id=?
  ORDER BY sp.inicio DESC LIMIT 8", 'i', [$id]);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1><i class="fas fa-clock" style="color:var(--red);"></i> Método Pomodoro</h1>
    <p>Sesiones de concentración cronometradas</p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <div style="text-align:center;background:var(--surface);border:1px solid var(--border);border-radius:var(--r-sm);padding:8px 18px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
      <div style="font-size:22px;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--text);"><?= $hoy_pom ?></div>
      <div style="font-size:11px;color:var(--muted);">hoy</div>
    </div>
    <div style="text-align:center;background:var(--surface);border:1px solid var(--border);border-radius:var(--r-sm);padding:8px 18px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
      <div style="font-size:22px;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--green);"><?= $total_pom ?></div>
      <div style="font-size:11px;color:var(--muted);">total</div>
    </div>
    <div style="text-align:center;background:var(--surface);border:1px solid var(--border);border-radius:var(--r-sm);padding:8px 18px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
      <div style="font-size:22px;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--amber);"><?= $hoy_min ?></div>
      <div style="font-size:11px;color:var(--muted);">min hoy</div>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">

  <!-- TIMER -->
  <div class="card" style="text-align:center;padding:40px 30px;">

    <!-- Selector de modo -->
    <div style="display:flex;gap:8px;justify-content:center;margin-bottom:36px;flex-wrap:wrap;">
      <button class="btn btn-primary" id="btn-trabajo"    onclick="setModo('trabajo',25)">
        <i class="fas fa-brain"></i> Trabajo (25m)
      </button>
      <button class="btn btn-secondary" id="btn-descanso" onclick="setModo('descanso_corto',5)">
        <i class="fas fa-coffee"></i> Descanso (5m)
      </button>
      <button class="btn btn-secondary" id="btn-largo"    onclick="setModo('descanso_largo',15)">
        <i class="fas fa-bed"></i> Largo (15m)
      </button>
    </div>

    <!-- ANILLO SVG estilo StudyBuddy -->
    <div class="pomodoro-ring" style="margin-bottom:32px;">
      <svg width="220" height="220" viewBox="0 0 220 220">
        <circle cx="110" cy="110" r="96" fill="none" stroke="#e2e8f0" stroke-width="12"/>
        <circle id="ring-progress" cx="110" cy="110" r="96" fill="none"
                stroke="var(--accent)" stroke-width="12"
                stroke-linecap="round"
                stroke-dasharray="603" stroke-dashoffset="0"
                style="transition:stroke-dashoffset .5s ease,stroke .3s;"/>
      </svg>
      <div class="time-display">
        <div class="time-text" id="timer-display">25:00</div>
        <div class="time-label" id="timer-label">Trabajo</div>
      </div>
    </div>

    <!-- Controles -->
    <div style="display:flex;gap:12px;justify-content:center;margin-bottom:22px;">
      <button class="btn btn-primary btn-lg" id="btn-start" onclick="startStop()">
        <i class="fas fa-play"></i> Iniciar
      </button>
      <button class="btn btn-secondary" onclick="resetTimer()">
        <i class="fas fa-redo"></i> Reiniciar
      </button>
    </div>

    <!-- Selector de tarea -->
    <div style="max-width:360px;margin:0 auto;">
      <select id="tarea-sel" style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:var(--r-sm);font-family:'Poppins',sans-serif;font-size:13px;color:var(--text);background:var(--surface2);outline:none;">
        <option value="">— Sin tarea asociada —</option>
        <?php foreach ($tareas_pend as $t): ?>
          <option value="<?= $t['id'] ?>"><?= h($t['titulo']) ?></option>
        <?php endforeach; ?>
      </select>
      <div style="font-size:11px;color:var(--muted);margin-top:6px;">Asocia esta sesión a una tarea (opcional)</div>
    </div>

    <div id="notif" style="margin-top:18px;font-size:13px;color:var(--green);display:none;font-weight:600;"></div>
  </div>

  <!-- PANEL LATERAL -->
  <div style="display:flex;flex-direction:column;gap:14px;">

    <!-- Instrucciones con estética StudyBuddy -->
    <div class="card">
      <h3 style="font-size:14px;font-weight:700;margin-bottom:14px;">
        <i class="fas fa-info-circle" style="color:var(--accent);"></i> Cómo funciona
      </h3>
      <?php foreach ([
        ['fas fa-1','Elige una tarea a trabajar'],
        ['fas fa-clock','25 minutos de concentración total'],
        ['fas fa-check','Al terminar, registra la sesión'],
        ['fas fa-coffee','Toma 5 min de descanso'],
        ['fas fa-sync','Cada 4 pomodoros: descanso largo'],
        ['fas fa-star','Gana +5 puntos por sesión'],
      ] as [$ico,$txt]): ?>
      <div style="display:flex;align-items:center;gap:10px;font-size:13px;padding:5px 0;">
        <span style="color:var(--accent);width:22px;text-align:center;"><i class="<?= $ico ?>"></i></span>
        <span style="color:var(--muted);"><?= $txt ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Historial reciente -->
    <div class="card">
      <h3 style="font-size:14px;font-weight:700;margin-bottom:14px;">
        <i class="fas fa-history" style="color:var(--accent);"></i> Últimas sesiones
      </h3>
      <?php if (empty($recientes)): ?>
        <p style="font-size:13px;color:var(--muted);">Aún sin sesiones registradas.</p>
      <?php else: ?>
        <?php foreach ($recientes as $s): ?>
        <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);">
          <span style="font-size:18px;"><?= $s['tipo']==='trabajo' ? '🍅' : ($s['tipo']==='descanso_corto' ? '☕' : '🛌') ?></span>
          <div style="flex:1;">
            <div style="font-size:12px;font-weight:600;"><?= $s['duracion_min'] ?>min · <?= h(str_replace('_',' ',$s['tipo'])) ?></div>
            <?php if ($s['tarea']): ?><div style="font-size:11px;color:var(--muted);"><?= h($s['tarea']) ?></div><?php endif; ?>
          </div>
          <div style="font-size:11px;color:var(--muted);"><?= h(date('H:i', strtotime($s['inicio']))) ?></div>
          <span><?= $s['completada'] ? '✅' : '⏹️' ?></span>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
const CSRF = '<?= csrf() ?>';
let modo = 'trabajo', totalSeg = 25*60, restante = totalSeg, corriendo = false, intervalo = null;
const circunf = 603;

function setModo(m, mins) {
  if (corriendo) return;
  modo = m; totalSeg = mins*60; restante = totalSeg;
  document.getElementById('timer-display').textContent = fmt(restante);
  document.getElementById('timer-label').textContent = {trabajo:'Trabajo',descanso_corto:'Descanso',descanso_largo:'Descanso largo'}[m];
  const colores = {trabajo:'var(--accent)',descanso_corto:'var(--green)',descanso_largo:'var(--amber)'};
  document.getElementById('ring-progress').style.stroke = colores[m];
  document.getElementById('ring-progress').setAttribute('stroke-dashoffset','0');
  ['trabajo','descanso','largo'].forEach(b => {
    const el = document.getElementById('btn-'+b);
    if (el) { el.className = 'btn btn-secondary'; }
  });
  const map = {trabajo:'btn-trabajo',descanso_corto:'btn-descanso',descanso_largo:'btn-largo'};
  const btn = document.getElementById(map[m]);
  if (btn) btn.className = 'btn btn-primary';
}

function fmt(s){ return `${String(Math.floor(s/60)).padStart(2,'0')}:${String(s%60).padStart(2,'0')}`; }

function tick(){
  if (restante <= 0) {
    clearInterval(intervalo); corriendo = false;
    document.getElementById('btn-start').innerHTML = '<i class="fas fa-play"></i> Iniciar';
    guardarSesion(1); return;
  }
  restante--;
  document.getElementById('timer-display').textContent = fmt(restante);
  document.getElementById('ring-progress').setAttribute('stroke-dashoffset', circunf * restante / totalSeg);
}

function startStop(){
  if (corriendo) {
    clearInterval(intervalo); corriendo = false;
    document.getElementById('btn-start').innerHTML = '<i class="fas fa-play"></i> Reanudar';
  } else {
    intervalo = setInterval(tick,1000); corriendo = true;
    document.getElementById('btn-start').innerHTML = '<i class="fas fa-pause"></i> Pausar';
  }
}

function resetTimer(){
  clearInterval(intervalo); corriendo = false; restante = totalSeg;
  document.getElementById('btn-start').innerHTML = '<i class="fas fa-play"></i> Iniciar';
  document.getElementById('timer-display').textContent = fmt(totalSeg);
  document.getElementById('ring-progress').setAttribute('stroke-dashoffset','0');
}

async function guardarSesion(completada){
  const tarea_id = document.getElementById('tarea-sel').value;
  const fd = new FormData();
  fd.append('csrf',CSRF); fd.append('accion','guardar');
  fd.append('duracion',totalSeg/60); fd.append('tipo',modo);
  fd.append('tarea_id',tarea_id); fd.append('completada',completada);
  try {
    const r = await fetch('/studybuddy/pomodoro.php',{method:'POST',body:fd});
    const d = await r.json();
    if (d.ok) {
      const n = document.getElementById('notif');
      n.style.display = 'block';
      n.textContent = completada ? `✅ ¡Sesión completada! +5 pts (Total: ${d.puntos} pts)` : 'Sesión guardada.';
      setTimeout(() => n.style.display='none', 5000);
    }
  } catch(e) { console.error(e); }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
