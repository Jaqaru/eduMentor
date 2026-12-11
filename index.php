<?php
$tituloPagina = "Inicio";
require_once __DIR__ . '/includes/header.php';
?>
<main>
  <section class="hero">
    <div class="hero-inner">
      <div class="hero-txt">
        <span class="hero-pill"><?php echo icono('chispa'); ?> Tutoría académica con fuentes verificables</span>
        <h1>Tus dudas, respondidas con el material de tu curso.</h1>
        <p>EduMentor busca la respuesta en las separatas, diapositivas y guías que registra tu docente, y te muestra de qué documento salió para que puedas verificarla.</p>
        <div class="hero-acciones">
          <?php if (!estaAutenticado()): ?>
            <a class="btn btn-grande" href="login.php">Ingresar <?php echo icono('flecha'); ?></a>
          <?php else: ?>
            <a class="btn btn-grande" href="dashboard.php">Ir a mi panel <?php echo icono('flecha'); ?></a>
          <?php endif; ?>
          <a class="btn btn-sec" href="#como-funciona">Ver cómo funciona</a>
        </div>
        <ul class="confianza">
          <li><?php echo icono('ok'); ?> Basado en el material del docente</li>
          <li><?php echo icono('ok'); ?> Cada respuesta muestra su fuente</li>
          <li><?php echo icono('ok'); ?> Si no está en el material, te lo dice</li>
        </ul>
      </div>

      <!-- Demostración: la pregunta, el pasaje que se resalta en la separata y la respuesta con su fuente -->
      <div class="demo" aria-label="Ejemplo de una consulta respondida con su fuente">
        <div class="demo-ventana">
          <div class="demo-barra"><i></i><i></i><i></i><span>Asistente · Aplicaciones Distribuidas I</span></div>
          <div class="demo-cuerpo">
            <p class="demo-pregunta">¿Qué diferencia hay entre cliente-servidor y distribuida?</p>
            <div class="demo-hoja">
              <div class="demo-cab"><span><?php echo icono('archivo'); ?> Separata Unidad 1</span><span>fragmento 4</span></div>
              <p>Los sistemas de información pueden organizarse de distintas formas según cómo se reparten sus componentes.</p>
              <p><mark>En la arquitectura cliente-servidor, un nodo central atiende las solicitudes; en una arquitectura distribuida, varios nodos cooperan a través de la red sin un único punto de fallo.</mark></p>
            </div>
            <p class="demo-respuesta">
              En cliente-servidor un nodo central atiende las solicitudes; en la distribuida, varios nodos cooperan sin un único punto de fallo.
              <span class="cita"><?php echo icono('cita'); ?> Separata Unidad 1, fragmento 4</span>
            </p>
          </div>
        </div>
        <div class="demo-flotante demo-f1"><?php echo icono('escudo'); ?><span><strong>Material autorizado</strong><small>Solo lo que subió el docente</small></span></div>
        <div class="demo-flotante demo-f2"><?php echo icono('reloj'); ?><span><strong>Respuesta inmediata</strong><small>Sin buscar en todo el PDF</small></span></div>
      </div>
    </div>
  </section>

  <section class="seccion" id="como-funciona">
    <h2>Cómo funciona</h2>
    <p class="intro">El asistente solo usa lo que el docente registró para el curso. Si el material no tiene la respuesta, lo dice en lugar de inventarla.</p>
    <ol class="pasos">
      <li>
        <span class="paso-ico ico-azul"><?php echo icono('subir'); ?></span>
        <h3>El docente sube su material</h3>
        <p>Registra el curso y carga separatas, diapositivas y guías. Cada documento se divide en fragmentos.</p>
      </li>
      <li>
        <span class="paso-ico ico-verde"><?php echo icono('mensaje'); ?></span>
        <h3>El estudiante pregunta</h3>
        <p>Elige uno de sus cursos y escribe su duda con sus propias palabras.</p>
      </li>
      <li class="clave">
        <span class="paso-ico ico-ambar"><?php echo icono('buscar'); ?></span>
        <h3>EduMentor busca y cita</h3>
        <p>Encuentra el fragmento más relacionado y responde mostrando el documento y la unidad de donde proviene.</p>
      </li>
      <li>
        <span class="paso-ico ico-violeta"><?php echo icono('check'); ?></span>
        <h3>El estudiante valora</h3>
        <p>Indica si la respuesta le sirvió o reporta un problema. El docente revisa esas valoraciones.</p>
      </li>
    </ol>
  </section>

<section class="franja">
    <div class="seccion">
      <h2>Para docentes y estudiantes</h2>
      <div class="roles">
        <article class="rol">
          <svg viewBox="0 0 72 72" aria-hidden="true">
            <rect x="14" y="10" width="38" height="48" rx="4" fill="#E5EDF5"/>
            <rect x="20" y="16" width="38" height="48" rx="4" fill="#fff" stroke="#16324F" stroke-width="2.5"/>
            <path d="M27 28h24M27 35h24M27 42h16" stroke="#9DB3C8" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="52" cy="54" r="11" fill="#1F7A6C"/>
            <path d="M52 59v-10m-4.5 4.5L52 49l4.5 4.5" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
          </svg>
          <div>
            <h3>Docente</h3>
            <ul>
              <li>Registra sus cursos y asigna a sus estudiantes.</li>
              <li>Sube el material que el asistente usará como fuente.</li>
              <li>Crea preguntas de práctica y sigue las notas de cada estudiante.</li>
              <li>Revisa qué consultan sus alumnos y cómo valoran las respuestas.</li>
            </ul>
            <?php if (esDocente()): ?><a href="cursos.php" class="btn btn-sm" style="margin-top:12px">Ir a mis cursos</a><?php endif; ?>
          </div>
        </article>
        <article class="rol">
          <svg viewBox="0 0 72 72" aria-hidden="true">
            <rect x="10" y="22" width="40" height="40" rx="4" fill="#fff" stroke="#16324F" stroke-width="2.5"/>
            <path d="M17 34h26M17 41h26" stroke="#9DB3C8" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M16 49h22" stroke="#FFD84D" stroke-width="6" stroke-linecap="round"/>
            <path d="M34 8h28a4 4 0 0 1 4 4v16a4 4 0 0 1-4 4H46l-7 6v-6h-5a4 4 0 0 1-4-4V12a4 4 0 0 1 4-4z" fill="#16324F"/>
            <path d="M44.5 16.5a3.5 3.5 0 1 1 5 3.2c-1 .5-1.5 1.2-1.5 2.3M48 26h0" stroke="#FFD84D" stroke-width="2.5" stroke-linecap="round" fill="none"/>
          </svg>
          <div>
            <h3>Estudiante</h3>
            <ul>
              <li>Pregunta sobre los cursos en los que está asignado.</li>
              <li>Ve la fuente de cada respuesta para verificarla.</li>
              <li>Repasa su historial y valora las respuestas.</li>
              <li>Practica con evaluaciones y ve su mejor nota.</li>
            </ul>
            <?php if (esEstudiante()): ?><a href="asistente.php" class="btn btn-sm" style="margin-top:12px">Abrir el asistente</a><?php endif; ?>
          </div>
        </article>
      </div>
    </div>
  </section>

  <section class="seccion" id="nosotros">
    <h2>Quiénes somos</h2>
    <div class="equipo">
      <div>
        <p class="intro">Somos el Grupo 03 de la asignatura Aplicaciones Distribuidas I (VI ciclo) de la Escuela Profesional de Ingeniería de Sistemas e Informática de la Universidad Nacional del Santa. Docente del curso: Dr. Mirko Manrique Ronceros.</p>
        <p class="intro">Este es el primer avance del producto: el asistente busca por palabras clave. En los siguientes avances se integrará un modelo de lenguaje y se evaluará si mejora la exactitud de las respuestas.</p>
      </div>
      <ul class="integrantes">
        <li>Luis Santiago Patricio Miranda<span>Coordinador</span></li>
        <li>Eddy Joseph Giraldo Barreto</li>
        <li>Diego Jeanpiere Hinostroza Melo</li>
        <li>David Jesús Valverde Maldonado</li>
        <li>Victor Rodolfo Tufinio Moreno</li>
      </ul>
    </div>
  </section>

  <section class="seccion" id="ubicacion" style="padding-top:0">
    <h2>Dónde estamos</h2>
    <p class="intro">Universidad Nacional del Santa, Av. Universitaria s/n, Urb. Bellamar, Nuevo Chimbote, Áncash, Perú.</p>
    <div class="mapa">
      <iframe title="Mapa de la Universidad Nacional del Santa"
        src="https://www.google.com/maps?q=Universidad+Nacional+del+Santa+Nuevo+Chimbote&output=embed"
        loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
    <button class="btn btn-sec" id="btnUbicacion" type="button">Ver mi ubicación actual</button>
    <p id="ubicacionMsg" class="estado" aria-live="polite" hidden></p>
  </section>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
