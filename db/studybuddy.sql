-- ============================================
-- STUDY BUDDY — Base de datos
-- ============================================
CREATE DATABASE IF NOT EXISTS studybuddy_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE studybuddy_db;

-- Usuarios
CREATE TABLE IF NOT EXISTS usuarios (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(120)  NOT NULL,
  email        VARCHAR(180)  NOT NULL UNIQUE,
  clave        VARCHAR(255)  NOT NULL,
  rol          ENUM('estudiante','profesor','admin') DEFAULT 'estudiante',
  avatar       VARCHAR(20)   DEFAULT '🎓',
  puntos       INT           DEFAULT 0,
  racha        INT           DEFAULT 0,
  activo       TINYINT(1)    DEFAULT 1,
  ultimo_login DATETIME      NULL,
  created_at   DATETIME      DEFAULT CURRENT_TIMESTAMP
);

-- Materias
CREATE TABLE IF NOT EXISTS materias (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  nombre  VARCHAR(100) NOT NULL,
  color   VARCHAR(20)  DEFAULT '#6366f1',
  icono   VARCHAR(10)  DEFAULT '📚',
  activa  TINYINT(1)   DEFAULT 1
);

-- Tareas
CREATE TABLE IF NOT EXISTS tareas (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id    INT          NOT NULL,
  materia_id    INT          NULL,
  titulo        VARCHAR(200) NOT NULL,
  descripcion   TEXT         NULL,
  prioridad     ENUM('alta','media','baja') DEFAULT 'media',
  estado        ENUM('pendiente','en_progreso','completada') DEFAULT 'pendiente',
  fecha_limite  DATE         NULL,
  completada_en DATETIME     NULL,
  puntos_val    INT          DEFAULT 10,
  created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE SET NULL
);

-- Horarios
CREATE TABLE IF NOT EXISTS horarios (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id  INT         NOT NULL,
  materia_id  INT         NOT NULL,
  dia_semana  TINYINT     NOT NULL COMMENT '1=Lunes…7=Domingo',
  hora_inicio TIME        NOT NULL,
  hora_fin    TIME        NOT NULL,
  aula        VARCHAR(80) DEFAULT '',
  activo      TINYINT(1)  DEFAULT 1,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE
);

-- Sesiones Pomodoro
CREATE TABLE IF NOT EXISTS sesiones_pomodoro (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id   INT     NOT NULL,
  tarea_id     INT     NULL,
  duracion_min INT     DEFAULT 25,
  tipo         ENUM('trabajo','descanso_corto','descanso_largo') DEFAULT 'trabajo',
  completada   TINYINT(1) DEFAULT 0,
  inicio       DATETIME   DEFAULT CURRENT_TIMESTAMP,
  fin          DATETIME   NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (tarea_id)   REFERENCES tareas(id)   ON DELETE SET NULL
);

-- Logros
CREATE TABLE IF NOT EXISTS logros (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) NOT NULL,
  icono       VARCHAR(10)  DEFAULT '🏆',
  condicion   VARCHAR(50)  NOT NULL UNIQUE,
  puntos      INT          DEFAULT 50
);

-- Logros de usuario
CREATE TABLE IF NOT EXISTS usuario_logros (
  usuario_id      INT NOT NULL,
  logro_id        INT NOT NULL,
  desbloqueado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (usuario_id, logro_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (logro_id)   REFERENCES logros(id)   ON DELETE CASCADE
);

-- ── DATOS DE EJEMPLO ─────────────────────────────────────────

-- Materias
INSERT INTO materias (nombre, color, icono) VALUES
  ('Matemáticas',  '#6366f1', '📐'),
  ('Programación', '#8b5cf6', '💻'),
  ('Historia',     '#f59e0b', '📖'),
  ('Biología',     '#10b981', '🧬'),
  ('Inglés',       '#3b82f6', '🌐')
ON DUPLICATE KEY UPDATE nombre=nombre;

-- Logros
INSERT INTO logros (nombre, descripcion, icono, condicion, puntos) VALUES
  ('Primera tarea',    'Completa tu primera tarea',         '✅', 'tareas_1',     25),
  ('Productivo',       'Completa 10 tareas',                '📋', 'tareas_10',    50),
  ('Superproductivo',  'Completa 50 tareas',                '🚀', 'tareas_50',   150),
  ('Primer Pomodoro',  'Completa tu primer Pomodoro',       '🍅', 'pomodoros_1',  25),
  ('Enfocado',         'Completa 10 sesiones Pomodoro',     '🎯', 'pomodoros_10', 75),
  ('Maestro del foco', 'Completa 50 sesiones Pomodoro',     '🏅', 'pomodoros_50',200),
  ('Racha de 3',       '3 días consecutivos estudiando',    '🔥', 'racha_3',      30),
  ('Racha de 7',       '7 días consecutivos estudiando',    '⚡', 'racha_7',      80),
  ('Racha legendaria', '30 días consecutivos estudiando',   '👑', 'racha_30',    300),
  ('Horario creado',   'Agrega tu primera clase al horario','📅', 'horario_1',    20),
  ('Políglota',        'Registra 5 materias diferentes',    '📚', 'materias_5',  100)
ON DUPLICATE KEY UPDATE nombre=nombre;

-- Usuarios de prueba
-- Contraseñas: admin123 / est123 / prof123
INSERT INTO usuarios (nombre, email, clave, rol, avatar, puntos) VALUES
  ('Administrador', 'admin@studybuddy.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',      '⚙️', 500),
  ('Ana García',    'ana@studybuddy.edu',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'estudiante', '🎓', 120),
  ('Prof. Méndez',  'mendez@studybuddy.edu','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'profesor',   '👨‍🏫',  80)
ON DUPLICATE KEY UPDATE nombre=nombre;
