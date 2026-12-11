<?php
/**
 * EduMentor RAG - Cabecera común y navegación
 * Visitantes: barra superior. Usuarios con sesión: barra lateral colapsable + barra superior.
 * Control de acceso y visibilidad de opciones por rol
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../backend/auth.php';
require_once __DIR__ . '/iconos.php';

$usuarioActual = obtenerUsuarioActual();
$paginaActual = basename($_SERVER['PHP_SELF']);
$nombresRol = ['docente' => 'Docente', 'estudiante' => 'Estudiante', 'admin' => 'Administrador'];

// Devuelve la clase "activo" si la página actual está en la lista
function claseActiva($paginas) {
    global $paginaActual;
    return in_array($paginaActual, (array)$paginas, true) ? 'activo' : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <?php if ($usuarioActual): ?><meta name="csrf-token" content="<?php echo htmlspecialchars(tokenCsrf()); ?>"><?php endif; ?>
  <title><?php echo isset($tituloPagina) ? htmlspecialchars($tituloPagina) . ' | EduMentor' : 'EduMentor'; ?></title>
  <link rel="icon" type="image/svg+xml" href="img/favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,400;8..60,500&display=swap">
  <link rel="stylesheet" href="css/styles.css?v=4.0">
  <?php if ($usuarioActual): ?>
  <script>try{if(localStorage.getItem('em-sidebar')==='mini')document.documentElement.classList.add('sidebar-mini')}catch(e){}</script>
  <?php endif; ?>
</head>
<body class="<?php echo $usuarioActual ? 'con-sesion' : 'publico'; ?>">
<?php spriteIconos(); ?>

<?php if (!$usuarioActual): ?>
<!-- ================= Visitantes / público en general ================= -->
<header class="header">
  <a class="logo" href="index.php" aria-label="EduMentor, ir al inicio">
    <img src="img/logo.svg" alt="" width="36" height="36"><span class="logo-txt"><span>edu</span><b>Mentor</b></span>
  </a>
  <button class="menu-btn" id="menuBtn" aria-label="Abrir menú"><?php echo icono('menu'); ?></button>
  <nav class="nav" id="menu">
    <a href="index.php" class="<?php echo claseActiva('index.php'); ?>">Inicio</a>
    <!-- 'Registrar Curso' no se muestra aquí: solo corresponde al docente -->
    <a href="index.php#como-funciona">Cómo funciona</a>
    <a href="index.php#nosotros">Quiénes somos</a>
    <a href="index.php#ubicacion">Ubicación</a>
    <a href="login.php" class="btn-nav <?php echo claseActiva('login.php'); ?>">Ingresar</a>
  </nav>
</header>

<?php else: ?>
<!-- ================= Usuarios con sesión: aplicación ================= -->
<div class="app">
  <aside class="sidebar" id="menu" aria-label="Navegación principal">
    <div class="side-cab">
      <a class="logo" href="index.php" aria-label="EduMentor, ir al inicio">
        <img src="img/logo.svg" alt="" width="34" height="34"><span class="logo-txt"><span>edu</span><b>Mentor</b></span>
      </a>
      <button class="side-colapsar" id="colapsarMenu" type="button" aria-label="Contraer menú lateral" title="Contraer menú"><?php echo icono('colapsar'); ?></button>
    </div>

    <nav class="side-nav">
      <span class="side-grupo">General</span>
      <a href="index.php" class="<?php echo claseActiva('index.php'); ?>" title="Inicio"><?php echo icono('inicio'); ?><span>Inicio</span></a>
      <a href="dashboard.php" class="<?php echo claseActiva('dashboard.php'); ?>" title="Mi panel"><?php echo icono('panel'); ?><span>Mi panel</span></a>

      <?php if ($usuarioActual['rol'] === 'docente'): ?>
        <!-- Menú exclusivo para el DOCENTE -->
        <span class="side-grupo">Docencia</span>
        <a href="cursos.php" class="<?php echo claseActiva(['cursos.php', 'registrar_curso.php', 'editar_curso.php']); ?>" title="Mis cursos"><?php echo icono('libro'); ?><span>Mis cursos</span></a>
        <a href="materiales.php" class="<?php echo claseActiva('materiales.php'); ?>" title="Material académico"><?php echo icono('archivo'); ?><span>Material académico</span></a>
        <a href="estudiantes.php" class="<?php echo claseActiva('estudiantes.php'); ?>" title="Estudiantes"><?php echo icono('usuarios'); ?><span>Estudiantes</span></a>
        <a href="evaluaciones.php" class="<?php echo claseActiva('evaluaciones.php'); ?>" title="Banco de preguntas"><?php echo icono('lista'); ?><span>Banco preguntas</span></a>
        <span class="side-grupo">Seguimiento</span>
        <a href="historial.php" class="<?php echo claseActiva('historial.php'); ?>" title="Consultas"><?php echo icono('mensaje'); ?><span>Consultas</span></a>
        <a href="estadisticas.php" class="<?php echo claseActiva('estadisticas.php'); ?>" title="Estadísticas"><?php echo icono('grafico'); ?><span>Estadísticas</span></a>

      <?php elseif ($usuarioActual['rol'] === 'estudiante'): ?>
        <!-- Menú exclusivo para el ESTUDIANTE -->
        <span class="side-grupo">Estudio</span>
        <a href="asistente.php" class="<?php echo claseActiva('asistente.php'); ?>" title="Asistente RAG"><?php echo icono('chispa'); ?><span>Asistente RAG</span></a>
        <a href="materiales.php" class="<?php echo claseActiva('materiales.php'); ?>" title="Materiales"><?php echo icono('archivo'); ?><span>Materiales</span></a>
        <a href="evaluaciones.php" class="<?php echo claseActiva('evaluaciones.php'); ?>" title="Evaluaciones"><?php echo icono('check'); ?><span>Evaluaciones</span></a>
        <a href="historial.php" class="<?php echo claseActiva('historial.php'); ?>" title="Mi historial"><?php echo icono('historial'); ?><span>Mi historial</span></a>

      <?php elseif ($usuarioActual['rol'] === 'admin'): ?>
        <!-- Menú exclusivo para el ADMINISTRADOR -->
        <span class="side-grupo">Administración</span>
        <a href="usuarios.php" class="<?php echo claseActiva('usuarios.php'); ?>" title="Usuarios"><?php echo icono('usuarios'); ?><span>Usuarios</span></a>
      <?php endif; ?>
    </nav>

    <div class="side-pie">
      <a href="logout.php" class="btn-nav" title="Cerrar sesión"><?php echo icono('salir'); ?><span>Salir (<?php echo htmlspecialchars($nombresRol[$usuarioActual['rol']]); ?>)</span></a>
    </div>
  </aside>
  <div class="side-velo" id="veloMenu" hidden></div>

  <div class="app-main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" type="button" aria-label="Abrir menú"><?php echo icono('menu'); ?></button>
      <div class="topbar-titulo">
        <span class="miga"><?php echo htmlspecialchars($nombresRol[$usuarioActual['rol']]); ?></span>
        <strong><?php echo isset($tituloPagina) ? htmlspecialchars($tituloPagina) : 'EduMentor'; ?></strong>
      </div>
      <div class="usuario-chip">
        <span class="avatar avatar-<?php echo htmlspecialchars($usuarioActual['rol']); ?>" aria-hidden="true"><?php echo htmlspecialchars(iniciales($usuarioActual['nombre'])); ?></span>
        <span class="usuario-datos">
          <strong><?php echo htmlspecialchars($usuarioActual['nombre']); ?></strong>
          <small><?php echo htmlspecialchars($nombresRol[$usuarioActual['rol']]); ?> · Semestre 2026-I</small>
        </span>
      </div>
    </header>
<?php endif; ?>
