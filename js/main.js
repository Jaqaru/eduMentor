/**
 * EduMentor RAG - Scripts de Interfaz y Comportamiento Dinámico
 * Aplicaciones Distribuidas I - Grupo 03
 */

const $ = id => document.getElementById(id);

// 1. Menú: en móviles abre la barra superior (visitantes) o la barra lateral (con sesión)
if ($('menuBtn') && $('menu')) {
  const velo = $('veloMenu');
  const cerrarMenu = () => { $('menu').classList.remove('abierto'); if (velo) velo.hidden = true; };
  $('menuBtn').addEventListener('click', () => {
    const abierto = $('menu').classList.toggle('abierto');
    if (velo) velo.hidden = !abierto;
  });
  if (velo) velo.addEventListener('click', cerrarMenu);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarMenu(); });
}

// 1b. Contraer / expandir la barra lateral en escritorio (se recuerda en el navegador)
if ($('colapsarMenu')) {
  $('colapsarMenu').addEventListener('click', () => {
    const mini = document.documentElement.classList.toggle('sidebar-mini');
    $('colapsarMenu').setAttribute('aria-label', mini ? 'Expandir menú lateral' : 'Contraer menú lateral');
    try { localStorage.setItem('em-sidebar', mini ? 'mini' : 'normal'); } catch (e) {}
  });
}

// 2. Destacar enlace activo en navegación
const rutaActual = location.pathname.split('/').pop() || 'index.php';
document.querySelectorAll('#menu a').forEach(a => {
  const href = a.getAttribute('href');
  // Solo la página actual (los enlaces a secciones con # no se marcan)
  if (href === rutaActual) {
    a.classList.add('activo');
  }
});

// 4. Mostrar / ocultar contraseña
if ($('verClave') && $('clave')) {
  $('verClave').addEventListener('change', e => {
    $('clave').type = e.target.checked ? 'text' : 'password';
  });
}

// 5. Contador de caracteres en formularios de descripción
if ($('descripcion') && $('contador')) {
  $('descripcion').addEventListener('input', e => {
    $('contador').textContent = e.target.value.length + ' / 300';
  });
}

// 6. Geolocalización HTML5 en la sección de ubicación
if ($('btnUbicacion') && $('ubicacionMsg')) {
  $('btnUbicacion').addEventListener('click', () => {
    const msg = $('ubicacionMsg');
    msg.hidden = false;
    if (!navigator.geolocation) {
      msg.textContent = 'Tu navegador no admite geolocalización.';
      return;
    }
    msg.textContent = 'Consultando satélite y red para obtener ubicación...';
    navigator.geolocation.getCurrentPosition(
      p => {
        msg.textContent = 'Tu ubicación actual: Latitud ' + p.coords.latitude.toFixed(5) + ', Longitud ' + p.coords.longitude.toFixed(5) + ' (Cerca del campus universitario).';
      },
      err => {
        msg.textContent = 'No se pudo obtener la ubicación exacta. Por favor verifica los permisos del navegador.';
      }
    );
  });
}
