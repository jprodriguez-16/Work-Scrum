<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session.php';

// Si ya está logueado, redirigir a landing page
if (!empty($_SESSION['uid'])) {
    header('Location: /studybuddy/home.php'); exit;
}

$error = '';
$tab   = $_GET['tab'] ?? 'login';
$ok    = $_GET['ok']  ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'login';

    // ── REGISTRO ─────────────────────────────────────────────
    if ($accion === 'registro') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email  = trim($_POST['email']  ?? '');
        $clave  = trim($_POST['clave']  ?? '');
        $rol    = $_POST['rol'] ?? 'estudiante';

        if (!$nombre || !$email || !$clave) {
            $error = 'Todos los campos son obligatorios.'; $tab = 'registro';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo no es válido.'; $tab = 'registro';
        } elseif (strlen($clave) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres.'; $tab = 'registro';
        } elseif (fetch_one("SELECT id FROM usuarios WHERE email=?", 's', [$email])) {
            $error = 'Ese correo ya está registrado.'; $tab = 'registro';
        } else {
            $avatares = ['estudiante'=>'🎓','profesor'=>'👨‍🏫','admin'=>'⚙️'];
            $avatar   = $avatares[$rol] ?? '🎓';
            $hash     = password_hash($clave, PASSWORD_DEFAULT);
            execute("INSERT INTO usuarios (nombre,email,clave,rol,avatar) VALUES(?,?,?,?,?)",
                    'sssss', [$nombre, $email, $hash, $rol, $avatar]);
            header('Location: /studybuddy/index.php?ok=1'); exit;
        }

    // ── LOGIN ─────────────────────────────────────────────────
    } else {
        $email = trim($_POST['email'] ?? '');
        $clave = trim($_POST['clave'] ?? '');

        if (!$email || !$clave) {
            $error = 'Ingresa tu correo y contraseña.';
        } else {
            $u = fetch_one("SELECT * FROM usuarios WHERE email=? AND activo=1 LIMIT 1", 's', [$email]);
            if ($u && password_verify($clave, $u['clave'])) {
                execute("UPDATE usuarios SET ultimo_login=NOW(), racha=racha+1 WHERE id=?", 'i', [$u['id']]);
                $_SESSION['uid']    = $u['id'];
                $_SESSION['nombre'] = $u['nombre'];
                $_SESSION['email']  = $u['email'];
                $_SESSION['rol']    = $u['rol'];
                $_SESSION['avatar'] = $u['avatar'];
                $_SESSION['puntos'] = $u['puntos'];
                $_SESSION['csrf']   = bin2hex(random_bytes(32));
                verificar_logros($u['id']);
                header('Location: /studybuddy/home.php'); exit;
            }
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Study Buddy — Iniciar Sesión</title>
<link rel="stylesheet" href="/studybuddy/assets/login.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="background-animation">
  <div class="circle circle-1"></div>
  <div class="circle circle-2"></div>
  <div class="circle circle-3"></div>
</div>

<div class="login-container">

  <!-- LADO IZQUIERDO — información -->
  <div class="login-left">
    <div class="logo-section">
      <i class="fas fa-graduation-cap"></i>
      <h1>Study Buddy</h1>
      <p class="tagline">Tu compañero perfecto para alcanzar el éxito académico</p>
    </div>
    <div class="features">
      <div class="feature-item">
        <i class="fas fa-calendar-check"></i>
        <div>
          <h3>Organiza tu Tiempo</h3>
          <p>Crea horarios personalizados y gestiona tus clases fácilmente</p>
        </div>
      </div>
      <div class="feature-item">
        <i class="fas fa-clock"></i>
        <div>
          <h3>Método Pomodoro</h3>
          <p>Mejora tu concentración con sesiones de estudio efectivas</p>
        </div>
      </div>
      <div class="feature-item">
        <i class="fas fa-chart-line"></i>
        <div>
          <h3>Visualiza tu Progreso</h3>
          <p>Estadísticas y logros para mantenerte motivado cada día</p>
        </div>
      </div>
    </div>
  </div>

  <!-- LADO DERECHO — formularios -->
  <div class="login-right">
    <div class="form-container">

      <?php if ($ok): ?>
        <div class="alert alert-success">✅ ¡Cuenta creada! Ya puedes iniciar sesión.</div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-error">⚠️ <?= h($error) ?></div>
      <?php endif; ?>

      <!-- TABS -->
      <div class="tabs-nav">
        <button class="tab-btn <?= $tab==='login'?'active':'' ?>" onclick="setTab('login')">
          <i class="fas fa-sign-in-alt"></i> Iniciar sesión
        </button>
        <button class="tab-btn <?= $tab==='registro'?'active':'' ?>" onclick="setTab('registro')">
          <i class="fas fa-user-plus"></i> Crear cuenta
        </button>
      </div>

      <!-- FORM LOGIN -->
      <div class="form-container <?= $tab==='login'?'':'hidden' ?>" id="form-login">
        <h2>Bienvenido de nuevo</h2>
        <p class="form-subtitle">Inicia sesión para continuar tu aprendizaje</p>
        <form method="POST">
          <input type="hidden" name="accion" value="login">
          <div class="form-group">
            <label><i class="fas fa-envelope"></i> Correo electrónico</label>
            <input type="email" name="email" required autofocus placeholder="tu@email.com"
                   value="<?= h($_POST['email'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label><i class="fas fa-lock"></i> Contraseña</label>
            <input type="password" name="clave" required placeholder="••••••••">
          </div>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
          </button>
        </form>
        <div class="demo-accounts">
          <strong>Cuentas de prueba (contraseña: password):</strong><br>
          admin@studybuddy.edu (Admin) · ana@studybuddy.edu (Estudiante)<br>
          mendez@studybuddy.edu (Profesor)
        </div>
        <div class="form-footer">
          <p>¿No tienes cuenta? <a onclick="setTab('registro')">Regístrate aquí</a></p>
        </div>
      </div>

      <!-- FORM REGISTRO -->
      <div class="form-container <?= $tab==='registro'?'':'hidden' ?>" id="form-registro">
        <h2>Crear cuenta</h2>
        <p class="form-subtitle">Únete a Study Buddy y comienza a mejorar</p>
        <form method="POST">
          <input type="hidden" name="accion" value="registro">
          <div class="form-group">
            <label><i class="fas fa-user"></i> Nombre completo</label>
            <input type="text" name="nombre" required placeholder="Tu nombre"
                   value="<?= h($_POST['nombre'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label><i class="fas fa-envelope"></i> Correo electrónico</label>
            <input type="email" name="email" required placeholder="tu@email.com"
                   value="<?= h($_POST['email'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label><i class="fas fa-lock"></i> Contraseña</label>
            <input type="password" name="clave" required placeholder="Mínimo 6 caracteres">
          </div>
          <div class="form-group">
            <label><i class="fas fa-user-tag"></i> Tipo de cuenta</label>
            <div class="roles-grid">
              <label class="rol-card">
                <input type="radio" name="rol" value="estudiante" checked>
                <span class="ri">🎓</span><span class="rn">Estudiante</span>
              </label>
              <label class="rol-card">
                <input type="radio" name="rol" value="profesor">
                <span class="ri">👨‍🏫</span><span class="rn">Profesor</span>
              </label>
              <label class="rol-card">
                <input type="radio" name="rol" value="admin">
                <span class="ri">⚙️</span><span class="rn">Admin</span>
              </label>
            </div>
          </div>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Crear Cuenta
          </button>
        </form>
        <div class="form-footer">
          <p>¿Ya tienes cuenta? <a onclick="setTab('login')">Inicia sesión aquí</a></p>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
function setTab(t) {
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('form-login').classList.add('hidden');
  document.getElementById('form-registro').classList.add('hidden');
  document.getElementById('form-' + t).classList.remove('hidden');
  event.target.closest('.tab-btn').classList.add('active');
}
</script>
</body>
</html>
