# Study Buddy — Versión PHP Unificada

Fusión completa entre la estética de **StudyBuddy (HTML)** y el motor funcional de **Sinergia (PHP)**.

---

## 📁 Estructura de archivos

```
studybuddy/
├── index.php              ← Login / Registro (estilo StudyBuddy)
├── dashboard.php          ← Panel principal del usuario
├── tareas.php             ← CRUD de tareas
├── horarios.php           ← Horario semanal
├── pomodoro.php           ← Temporizador Pomodoro
├── estadisticas.php       ← Gráficas y resumen personal
├── logros.php             ← Logros y gamificación
├── mi_panel.php           ← Panel personal (TODOS los roles)
├── admin_usuarios.php     ← Gestión de usuarios (admin)
├── admin_materias.php     ← Gestión de materias (admin)
├── admin_stats.php        ← Reportes del sistema (admin)
├── assets/
│   ├── style.css          ← CSS unificado (estética StudyBuddy clara)
│   └── login.css          ← CSS de la página de login/registro
├── config/
│   ├── db.php             ← Conexión MySQL + helpers
│   └── session.php        ← Sesiones, autenticación, utilidades
├── includes/
│   ├── header.php         ← Sidebar con navegación por rol
│   └── footer.php         ← Cierre HTML
├── actions/
│   └── logout.php         ← Cierre de sesión
└── db/
    └── studybuddy.sql     ← Esquema + datos de prueba
```

---

## ⚙️ Instalación

### 1. Base de datos
```sql
-- Importa el esquema completo:
mysql -u root -p < db/studybuddy.sql
```

O bien desde phpMyAdmin: importa el archivo `db/studybuddy.sql`.

### 2. Configuración de BD
Edita `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // tu usuario MySQL
define('DB_PASS', '');          // tu contraseña MySQL
define('DB_NAME', 'studybuddy_db');
define('DB_PORT', 3306);
```

### 3. Servidor web
Coloca la carpeta en:
- **XAMPP/WAMP**: `htdocs/studybuddy/`
- **Laravel Valet / LAMP**: en tu `www/studybuddy/`

Accede en: `http://localhost/studybuddy/`

### 4. Cuentas de prueba

| Email | Contraseña | Rol |
|-------|-----------|-----|
| admin@studybuddy.edu | admin123 | Administrador |
| ana@studybuddy.edu | password | Estudiante |
| mendez@studybuddy.edu | password | Profesor |

> **Nota**: Las contraseñas de prueba están hasheadas con `password_hash()`.
> Usa `password` para los usuarios de ejemplo, o registra uno nuevo.

---

## ✨ Características principales

### Todos los usuarios tienen acceso a:
- 🏠 **Dashboard** — resumen de actividad, KPIs, accesos rápidos
- 📅 **Horarios** — gestión del horario semanal por materia
- ✅ **Tareas** — CRUD completo, filtros, prioridades, gamificación
- 🍅 **Pomodoro** — temporizador con anillo SVG, registro en BD
- 📊 **Estadísticas** — gráficas de progreso personal
- 🏆 **Logros** — sistema de gamificación con 11 logros
- 👤 **Mi Panel** — panel personal con edición de perfil (igual de visual que el admin del HTML)

### Administradores además acceden a:
- 👥 **Gestión de Usuarios** — CRUD completo, filtros, búsqueda
- 📚 **Gestión de Materias** — CRUD de materias con color e icono
- 📈 **Reportes** — estadísticas globales, ranking, últimos registros

### Profesores:
- Vista de dashboard y su panel personal
- Acceso a gestión de materias (futuro: asignación de clases)

---

## 🎨 Estética
- Colores y tipografía de **StudyBuddy** (Poppins, tonos claros, gradiente violeta)
- Sidebar con gradiente igual al navbar del HTML original
- Página de login con diseño de 2 columnas del HTML original
- Todas las páginas internas con la misma estructura de tarjetas y badges

---

## 🔒 Seguridad
- Contraseñas hasheadas con `password_hash()`
- Tokens CSRF en todos los formularios
- Sanitización XSS con función `h()`
- Verificación de roles en cada página protegida
- Prepared statements contra SQL injection
