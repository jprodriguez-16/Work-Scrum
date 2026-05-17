/* ===================================
   STUDY BUDDY — home.js
   Landing page JS (PHP session edition)
   =================================== */

let horarios     = [];
let tareas       = [];
let sessionCount = 0;
let pomodoroTimer = null;
let pomodoroTime  = 1500;
let pomodoroIsRunning   = false;
let pomodoroIsStudyMode = true;
const STUDY_TIME = 1500;
const BREAK_TIME = 300;

const frasesMotivacionales = [
    "El éxito es la suma de pequeños esfuerzos repetidos día tras día",
    "La educación es el arma más poderosa que puedes usar para cambiar el mundo",
    "No esperes el momento perfecto, toma el momento y hazlo perfecto",
    "El aprendizaje es un tesoro que seguirá a su dueño a todas partes",
    "Cuanto más estudias, más suerte tienes",
    "La disciplina es el puente entre las metas y los logros",
    "Cada día sin aprender es un día perdido",
    "El conocimiento es poder, la implementación es suprema",
    "No cuentes los días, haz que los días cuenten",
    "Tu futuro se crea con lo que haces hoy, no mañana",
    "La única manera de hacer un gran trabajo es amar lo que haces",
    "Estudia mientras otros duermen, trabaja mientras otros descansan",
    "El aprendizaje nunca agota la mente",
    "La inversión en conocimiento paga el mejor interés"
];

document.addEventListener('DOMContentLoaded', function () {
    cargarDatos();
    initNavigation();
    initUserMenu();
    initHorario();
    initPomodoro();
    initTareas();
    initMotivacion();
    initScrollEffects();
    cargarEstadisticasDesdeAPI();
});

/* ── MENÚ DE USUARIO ── */
function initUserMenu() {
    // Cerrar dropdown al hacer click fuera
    document.addEventListener('click', function (e) {
        const btn  = document.getElementById('userBtn');
        const menu = document.getElementById('userDropdown');
        if (menu && btn && !btn.contains(e.target) && !menu.contains(e.target)) {
            menu.classList.remove('active');
        }
    });
}

function toggleUserMenu() {
    const menu = document.getElementById('userDropdown');
    if (menu) menu.classList.toggle('active');
}

/* ── NAVEGACIÓN ── */
function initNavigation() {
    const toggle = document.getElementById('menuToggle');
    const nav    = document.getElementById('navMenu');
    const navbar = document.getElementById('navbar');

    if (toggle && nav) {
        toggle.addEventListener('click', () => nav.classList.toggle('active'));
    }
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => nav && nav.classList.remove('active'));
    });
    if (navbar) {
        window.addEventListener('scroll', () =>
            navbar.classList.toggle('scrolled', window.scrollY > 50));
    }
}

/* ── HORARIO (localStorage — formulario rápido) ── */
function initHorario() {
    const form = document.getElementById('horarioForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const materia = document.getElementById('materia').value.trim();
        const dia     = document.getElementById('dia').value;
        const hora    = document.getElementById('hora').value;
        if (!materia || !dia || !hora) return;
        horarios.push({ id: Date.now(), materia, dia, hora });
        guardarDatos(); renderHorarioLocal(); form.reset();
        mostrarNotificacion('✅ Clase guardada. Para persistirla en tu cuenta ve a <a href="/studybuddy/horarios.php" style="color:white;text-decoration:underline;">Horarios</a>');
    });
    // La lista principal la pinta cargarEstadisticasDesdeAPI()
    // Solo usamos renderHorarioLocal() si el usuario agrega algo localmente
}

function renderHorarioLocal() {
    const lista = document.getElementById('horarioList');
    if (!lista || !horarios.length) return; // si no hay locales, dejar el render de BD
    const orden  = ['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
    const sorted = [...horarios].sort((a, b) =>
        orden.indexOf(a.dia) - orden.indexOf(b.dia) || a.hora.localeCompare(b.hora));
    // Añadir al principio con etiqueta "local"
    const localHtml = sorted.map(h => `
        <div class="horario-item" style="background:linear-gradient(135deg,#6366f1cc,#8b5cf699);margin-bottom:6px;">
            <div class="horario-info">
                <span class="horario-dia">${h.dia}</span>
                <span class="horario-materia">${h.materia}</span>
                <span class="horario-hora"><i class="fas fa-clock"></i> ${h.hora}</span>
            </div>
            <button class="btn-delete" onclick="eliminarHorario(${h.id})">
                <i class="fas fa-trash"></i>
            </button>
        </div>`).join('');
    // Prepend local items
    lista.insertAdjacentHTML('afterbegin', `
        <div style="font-size:11px;color:#f59e0b;font-weight:600;margin-bottom:8px;">
            ⚡ Clases recién agregadas (sesión actual):
        </div>${localHtml}
        <hr style="border:none;border-top:1px dashed #e2e8f0;margin:10px 0;">
    `);
}

function eliminarHorario(id) {
    horarios = horarios.filter(h => h.id !== id);
    guardarDatos(); renderHorarioLocal();
}

/* ── POMODORO ── */
function initPomodoro() {
    const s = document.getElementById('btnStart');
    const p = document.getElementById('btnPause');
    const r = document.getElementById('btnReset');
    if (s) s.addEventListener('click', startPomodoro);
    if (p) p.addEventListener('click', pausePomodoro);
    if (r) r.addEventListener('click', resetPomodoro);
    updateTimerDisplay();
}

function startPomodoro() {
    if (pomodoroIsRunning) return;
    pomodoroIsRunning = true;
    pomodoroTimer = setInterval(() => {
        pomodoroTime--;
        updateTimerDisplay();
        if (pomodoroTime <= 0) {
            clearInterval(pomodoroTimer);
            pomodoroIsRunning    = false;
            pomodoroIsStudyMode  = !pomodoroIsStudyMode;
            pomodoroTime = pomodoroIsStudyMode ? STUDY_TIME : BREAK_TIME;
            if (!pomodoroIsStudyMode) {
                sessionCount++;
                guardarDatos();
                const sc = document.getElementById('sessionCount');
                if (sc) sc.textContent = sessionCount;
            }
            const modeEl = document.getElementById('pomodoroMode');
            if (modeEl) {
                modeEl.textContent  = pomodoroIsStudyMode ? 'MODO ESTUDIO' : 'MODO DESCANSO';
                modeEl.className    = pomodoroIsStudyMode ? 'mode-study' : 'mode-break';
            }
            updateTimerDisplay();
            mostrarNotificacion(pomodoroIsStudyMode
                ? '¡Descanso terminado! A estudiar 📚'
                : '¡Sesión completada! Descansa ☕');
        }
    }, 1000);
}

function pausePomodoro() {
    clearInterval(pomodoroTimer);
    pomodoroIsRunning = false;
}

function resetPomodoro() {
    clearInterval(pomodoroTimer);
    pomodoroIsRunning   = false;
    pomodoroIsStudyMode = true;
    pomodoroTime        = STUDY_TIME;
    const modeEl = document.getElementById('pomodoroMode');
    if (modeEl) { modeEl.textContent = 'MODO ESTUDIO'; modeEl.className = 'mode-study'; }
    updateTimerDisplay();
}

function updateTimerDisplay() {
    const min = Math.floor(pomodoroTime / 60);
    const sec = pomodoroTime % 60;
    const d   = document.getElementById('timerDisplay');
    if (d) d.textContent = (min < 10 ? '0' : '') + min + ':' + (sec < 10 ? '0' : '') + sec;
    const circle = document.getElementById('progressCircle');
    if (circle) {
        const total  = pomodoroIsStudyMode ? STUDY_TIME : BREAK_TIME;
        const circum = 2 * Math.PI * 120;
        circle.style.strokeDasharray  = circum;
        circle.style.strokeDashoffset = circum * (1 - pomodoroTime / total);
    }
}

/* ── TAREAS — formulario guarda en BD ── */
function initTareas() {
    const form = document.getElementById('tareasForm');
    if (!form) return;
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const titulo    = document.getElementById('tareaDescripcion').value.trim();
        const prioridad = document.getElementById('tareaCategoria').value;
        if (!titulo) return;

        const btn = document.getElementById('btnGuardarTarea');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...'; }

        try {
            const fd = new FormData();
            fd.append('titulo',    titulo);
            fd.append('prioridad', prioridad);
            const r = await fetch('/studybuddy/tarea_api.php', { method: 'POST', body: fd });
            const d = await r.json();
            if (d.ok) {
                mostrarNotificacion('✅ Tarea agregada correctamente');
                form.reset();
                // Recargar lista desde BD
                const r2   = await fetch('/studybuddy/stats_api.php');
                const data = await r2.json();
                if (data.tareas) renderTareasBD(data.tareas);
            } else {
                mostrarNotificacion(d.error || 'Error al guardar', 'error');
            }
        } catch (err) {
            mostrarNotificacion('Error de conexión', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-plus"></i> Agregar Tarea'; }
        }
    });
}

function toggleTarea(id) {
    tareas = tareas.map(t => { if (t.id === id) t.completada = !t.completada; return t; });
    guardarDatos();
}

function eliminarTareaLocal(id) {
    tareas = tareas.filter(t => t.id !== id);
    guardarDatos();
}

/* ── MOTIVACIÓN ── */
function initMotivacion() {
    const btn = document.getElementById('btnNuevaFrase');
    if (btn) btn.addEventListener('click', nuevaFrase);
    nuevaFrase();
}

function nuevaFrase() {
    const el  = document.getElementById('fraseMotivacional');
    if (!el) return;
    const idx = Math.floor(Math.random() * frasesMotivacionales.length);
    el.style.opacity = '0';
    setTimeout(() => {
        el.textContent        = '"' + frasesMotivacionales[idx] + '"';
        el.style.transition   = 'opacity 0.5s';
        el.style.opacity      = '1';
    }, 300);
}

/* ── DATOS DESDE BD (API PHP) ── */
async function cargarEstadisticasDesdeAPI() {
    try {
        const r    = await fetch('/studybuddy/stats_api.php');
        const data = await r.json();

        // ── KPI cards ──
        animarNumero('stat-horas',  Math.round((data.pom_min || 0) / 60));
        animarNumero('stat-tareas', data.tareas_comp  || 0);
        animarNumero('stat-racha',  data.racha        || 0);
        animarNumero('stat-puntos', data.puntos       || 0);

        // ── Logros ──
        const grid = document.getElementById('logrosGrid');
        if (grid && data.logros) {
            grid.innerHTML = data.logros.map(l => `
                <div class="logro-card ${l.obtenido ? 'achieved' : ''}">
                    <span class="logro-emoji">${l.icono}</span>
                    <span>${l.nombre}</span>
                    ${l.obtenido
                        ? '<small style="opacity:.8;font-size:.75rem;">✅ Obtenido</small>'
                        : '<small style="opacity:.6;font-size:.75rem;">🔒 Bloqueado</small>'}
                </div>`).join('');
        }

        // ── Horarios desde BD ──
        if (data.horarios) renderHorariosBD(data.horarios);

        // ── Tareas desde BD ──
        if (data.tareas) renderTareasBD(data.tareas);

    } catch (e) {
        console.warn('stats_api error:', e);
        const el = document.getElementById('stat-puntos');
        if (el && window.SB_USER) el.textContent = SB_USER.puntos;
    }
}

/* ── RENDER HORARIOS desde BD ── */
function renderHorariosBD(horarios) {
    const lista = document.getElementById('horarioList');
    if (!lista) return;

    if (!horarios.length) {
        lista.innerHTML = `<div class="empty-state">
            <i class="fas fa-calendar-plus"></i>
            <p>Aún no tienes clases programadas</p>
            <p class="small">
                <a href="/studybuddy/horarios.php" style="color:#6366f1;font-weight:600;">
                    Agregar clases →
                </a>
            </p>
        </div>`;
        return;
    }

    // Agrupar por día
    const porDia = {};
    horarios.forEach(h => {
        if (!porDia[h.dia]) porDia[h.dia] = [];
        porDia[h.dia].push(h);
    });

    const orden = ['Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
    const hoy   = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'][new Date().getDay()];

    lista.innerHTML = orden
        .filter(d => porDia[d])
        .map(dia => `
            <div style="margin-bottom:14px;">
                <div style="font-size:11px;font-weight:700;color:#6366f1;text-transform:uppercase;
                            letter-spacing:.8px;margin-bottom:7px;display:flex;align-items:center;gap:6px;">
                    ${dia === hoy ? '📍' : '📅'} ${dia}
                    ${dia === hoy ? '<span style="background:#6366f1;color:white;font-size:10px;padding:1px 7px;border-radius:20px;">Hoy</span>' : ''}
                </div>
                ${porDia[dia].map(h => `
                    <div class="horario-item" style="background:linear-gradient(135deg,${h.color}cc,${h.color}99);margin-bottom:6px;">
                        <div class="horario-info">
                            <span style="font-size:20px;">${h.icono}</span>
                            <span class="horario-materia">${h.materia}</span>
                            ${h.aula ? `<span class="horario-hora" style="opacity:.85;"><i class="fas fa-door-open"></i> ${h.aula}</span>` : ''}
                        </div>
                        <span class="horario-hora" style="font-family:monospace;font-size:.85rem;white-space:nowrap;">
                            ${h.hora_inicio}–${h.hora_fin}
                        </span>
                    </div>`).join('')}
            </div>`).join('');
}

/* ── RENDER TAREAS desde BD ── */
function renderTareasBD(tareas) {
    const lista    = document.getElementById('tareasList');
    const progBar  = document.getElementById('progressBar');
    const progText = document.getElementById('progressText');
    if (!lista) return;

    if (!tareas.length) {
        lista.innerHTML = `<div class="empty-state">
            <i class="fas fa-tasks"></i>
            <p>No tienes tareas registradas</p>
            <p class="small">
                <a href="/studybuddy/tareas.php" style="color:#6366f1;font-weight:600;">
                    Crear primera tarea →
                </a>
            </p>
        </div>`;
        if (progBar)  progBar.style.width  = '0%';
        if (progText) progText.textContent  = '0%';
        return;
    }

    const total     = tareas.length;
    const comp      = tareas.filter(t => t.estado === 'completada').length;
    const pct       = Math.round((comp / total) * 100);
    if (progBar)  progBar.style.width  = pct + '%';
    if (progText) progText.textContent  = pct + '%';

    const prioColor = { alta: '#ef4444', media: '#f59e0b', baja: '#10b981' };
    const estadoIcon = { pendiente: '⏳', en_progreso: '🔄', completada: '✅' };

    lista.innerHTML = tareas.map(t => {
        const hoy      = new Date(); hoy.setHours(0,0,0,0);
        const vence    = t.fecha_limite ? new Date(t.fecha_limite + 'T00:00:00') : null;
        const dias     = vence ? Math.ceil((vence - hoy) / 86400000) : null;
        const urgente  = dias !== null && dias <= 1 && t.estado !== 'completada';
        const tachado  = t.estado === 'completada';
        const col      = t.color || '#6366f1';

        return `
        <div class="tarea-item ${tachado ? 'completada' : ''}"
             style="border-left:4px solid ${prioColor[t.prioridad] || '#94a3b8'};">
            <span style="font-size:18px;flex-shrink:0;">${estadoIcon[t.estado] || '📌'}</span>
            <div style="flex:1;min-width:0;">
                <div class="tarea-texto" style="${tachado ? 'text-decoration:line-through;opacity:.5;' : ''}">${t.titulo}</div>
                <div style="display:flex;align-items:center;gap:8px;margin-top:3px;flex-wrap:wrap;">
                    ${t.materia
                        ? `<span style="font-size:10px;background:${col}22;color:${col};border:1px solid ${col}55;
                                        border-radius:20px;padding:1px 8px;font-weight:600;">
                                ${t.materia_icono || ''} ${t.materia}
                           </span>`
                        : ''}
                    ${vence
                        ? `<span style="font-size:10px;color:${urgente ? '#dc2626' : '#94a3b8'};font-weight:600;">
                                ${dias <= 0 ? '⚠️ Vencida' : dias === 1 ? '⚡ Mañana' : `📅 ${t.fecha_limite}`}
                           </span>`
                        : ''}
                </div>
            </div>
            <a href="/studybuddy/tareas.php" title="Gestionar"
               style="color:#94a3b8;font-size:13px;padding:4px 6px;border-radius:6px;
                      background:#f1f5f9;text-decoration:none;flex-shrink:0;">
                <i class="fas fa-external-link-alt"></i>
            </a>
        </div>`;
    }).join('');
}

function animarNumero(id, target) {
    const el = document.getElementById(id);
    if (!el) return;
    const inc = target / 80;
    let cur   = 0;
    const tick = () => {
        cur += inc;
        if (cur < target) { el.textContent = Math.floor(cur); requestAnimationFrame(tick); }
        else { el.textContent = target; }
    };
    tick();
}

/* ── SCROLL ── */
function initScrollEffects() {
    const btn = document.getElementById('scrollToTop');
    if (!btn) return;
    window.addEventListener('scroll', () =>
        btn.classList.toggle('visible', window.scrollY > 300));
    btn.addEventListener('click', () =>
        window.scrollTo({ top: 0, behavior: 'smooth' }));
}

/* ── NOTIFICACIONES ── */
function mostrarNotificacion(msg, tipo = 'success') {
    const n = document.createElement('div');
    n.className = 'sb-notif';
    n.style.background = tipo === 'error' ? '#ef4444' : '#10b981';
    n.textContent = msg;
    document.body.appendChild(n);
    setTimeout(() => { n.style.opacity = '0'; setTimeout(() => n.remove(), 400); }, 3000);
}

/* ── CONTACTO ── */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('contactoForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const email = document.getElementById('emailContacto').value;
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            mostrarNotificacion('Email inválido', 'error'); return;
        }
        mostrarNotificacion('📧 ¡Mensaje enviado! Gracias por contactarnos.');
        form.reset();
    });
});

/* ── ALMACENAMIENTO LOCAL ── */
function guardarDatos() {
    localStorage.setItem('studyBuddyData', JSON.stringify({ horarios, tareas, sessionCount }));
}

function cargarDatos() {
    try {
        const raw = localStorage.getItem('studyBuddyData');
        if (!raw) return;
        const d    = JSON.parse(raw);
        horarios     = d.horarios     || [];
        tareas       = d.tareas       || [];
        sessionCount = d.sessionCount || 0;
        const sc = document.getElementById('sessionCount');
        if (sc) sc.textContent = sessionCount;
    } catch (e) {}
}
