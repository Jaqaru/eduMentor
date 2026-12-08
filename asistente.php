<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/datos.php';

// Solo el estudiante consulta al asistente (CU-04)
protegerPagina('estudiante');

$usuario = obtenerUsuarioActual();
$cursos = obtenerCursosDeUsuario($usuario);
$cursoSeleccionadoId = isset($_GET['curso_id']) ? (int)$_GET['curso_id'] : (int)($cursos[0]['id'] ?? 0);

$tituloPagina = "Asistente RAG";
require_once __DIR__ . '/includes/header.php';
?>
<main class="container">
  <div class="acciones-top">
    <div>
      <p><a href="dashboard.php">&laquo; Volver a mi panel</a></p>
      <h2>Asistente de Tutoría EduMentor</h2>
      <?php if (empty($cursos)): ?>
        <p class="alerta">Todavía no estás asignado a ningún curso. Solicita a tu docente que te agregue.</p>
      <?php endif; ?>
    </div>
    <div style="display: flex; gap: 8px; align-items: center;">
      <label for="cursoSel" style="font-weight: 600;">Asignatura:</label>
      <select id="cursoSel" class="input-control" style="width: auto; min-width: 240px;">
        <?php foreach ($cursos as $c): ?>
          <option value="<?php echo $c['id']; ?>" <?php echo ($cursoSeleccionadoId === (int)$c['id']) ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($c['nombre']); ?> (Ciclo <?php echo $c['ciclo']; ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <section class="chat">
    <p class="aviso">
      <strong>Prototipo (Hito 1):</strong> el asistente busca por palabras clave en el material que el docente registró para el curso seleccionado y muestra el fragmento encontrado con su fuente. Todavía no utiliza un modelo de lenguaje.
    </p>

    <!-- Contenedor interactivo de mensajes -->
    <div class="chat-msgs" id="chatMsgs" aria-live="polite">
      <div class="burbuja ia">
        <p>Hola <strong><?php echo htmlspecialchars($usuario['nombre']); ?></strong>, soy tu asistente de tutoría académica. Selecciona tu curso y pregúntame sobre las separatas, diapositivas y guías registradas por tu docente.</p>
      </div>
    </div>

    <!-- Sugerencias rápidas (chips) -->
    <div class="chips" id="chips">
      <button type="button" class="chip">¿Cuál es la diferencia entre arquitectura cliente-servidor y distribuida?</button>
      <button type="button" class="chip">¿Para qué sirve el patrón MVC?</button>
      <button type="button" class="chip">¿Cuáles son las ventajas de una API REST?</button>
      <button type="button" class="chip">¿Qué es la normalización de bases de datos?</button>
    </div>

    <!-- Formulario de pregunta -->
    <form id="chatForm" class="chat-form">
      <label for="pregunta" class="sr">Tu pregunta</label>
      <input class="input-control" type="text" id="pregunta" required maxlength="300" placeholder="Escribe tu consulta académica en lenguaje natural...">
      <button type="submit" class="btn" id="btnEnviar">Preguntar</button>
    </form>
  </section>

  <p style="margin-top: 15px; font-size: 0.9rem; color: #555;">
    ¿Deseas revisar consultas anteriores? Consulta tu <a href="historial.php">Historial de Consultas</a>.
  </p>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const msgs = document.getElementById('chatMsgs');
  const chatForm = document.getElementById('chatForm');
  const preguntaInput = document.getElementById('pregunta');
  const cursoSel = document.getElementById('cursoSel');
  const chips = document.getElementById('chips');

  // Insertar chip al hacer clic
  chips.addEventListener('click', (e) => {
    if (e.target.classList.contains('chip')) {
      preguntaInput.value = e.target.textContent;
      preguntaInput.focus();
    }
  });

  // Enviar pregunta al backend RAG
  chatForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const texto = preguntaInput.value.trim();
    const cursoId = cursoSel.value;
    if (!texto) return;

    // Mostrar burbuja del estudiante
    agregarBurbuja(texto, 'est');
    preguntaInput.value = '';

    // Burbuja de espera
    const esperando = agregarBurbuja('Buscando en el material del curso...', 'ia');

    const formData = new FormData();
    formData.append('action', 'preguntar');
    formData.append('curso_id', cursoId);
    formData.append('pregunta', texto);

    fetch('backend/api.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': tokenCsrf() },
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      esperando.remove();
      if (data.error) {
        agregarBurbuja('Error: ' + data.error, 'ia');
        return;
      }

      // Renderizar respuesta fundamentada con fuentes y panel de valoración
      mostrarRespuestaRAG(data);
    })
    .catch(err => {
      esperando.remove();
      agregarBurbuja('Ocurrió un error al conectar con el servidor RAG.', 'ia');
    });
  });

  function agregarBurbuja(texto, clase) {
    const p = document.createElement('div');
    p.className = 'burbuja ' + clase;
    const parrafo = document.createElement('p');
    parrafo.textContent = texto;
    p.appendChild(parrafo);
    msgs.appendChild(p);
    msgs.scrollTop = msgs.scrollHeight;
    return p;
  }

  function mostrarRespuestaRAG(data) {
    const contenedor = document.createElement('div');
    contenedor.className = 'burbuja ia';

    const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const id = parseInt(data.consulta_id, 10);
    let html = `<p>${esc(data.respuesta)}</p>`;

    // Fuentes recuperadas
    if (data.fuentes && data.fuentes.length > 0) {
      data.fuentes.forEach(f => {
        html += `
          <div class="fuente-box">
            <strong>Fuente:</strong> ${esc(f.documento)} &middot; <span>${esc(f.unidad)}</span> (Fragmento ${esc(f.pagina)})
            <span class="fuente-texto">"${esc(f.texto)}"</span>
          </div>
        `;
      });
    }

    // Panel de Valoración y Reporte de Alucinaciones
    html += `
      <div class="valorar" id="valBox_${id}">
        <span style="font-size:0.8rem; font-weight:600; align-self:center;">¿Fue útil la respuesta?</span>
        <button type="button" onclick="registrarValoracion(${id}, 'util')">👍 Útil</button>
        <button type="button" onclick="registrarValoracion(${id}, 'parcial')">😐 Parcialmente útil</button>
        <button type="button" onclick="registrarValoracion(${id}, 'no_util')">👎 No útil</button>
        
        <div class="reportar-box">
          <label>Reportar problema: </label>
          <select onchange="reportarProblema(${id}, this.value)">
            <option value="">-- Seleccionar observación --</option>
            <option value="incorrecta">Información incorrecta</option>
            <option value="incompleta">Información incompleta</option>
            <option value="fuente_no_relacionada">Fuente no relacionada</option>
            <option value="no_sustentada">Respuesta no sustentada</option>
          </select>
        </div>
      </div>
      <div id="valMsg_${id}" class="estado" style="display:none; padding:6px 10px; margin-top:8px; font-size:0.85rem;"></div>
    `;

    contenedor.innerHTML = html;
    msgs.appendChild(contenedor);
    msgs.scrollTop = msgs.scrollHeight;
  }
});

// Token CSRF de la sesión (meta en la cabecera)
function tokenCsrf() {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.content : '';
}

// Función para enviar la valoración de utilidad
function registrarValoracion(consultaId, tipo) {
  const fd = new FormData();
  fd.append('action', 'valorar');
  fd.append('consulta_id', consultaId);
  fd.append('utilidad', tipo);

  fetch('backend/api.php', { method: 'POST', headers: { 'X-CSRF-Token': tokenCsrf() }, body: fd })
    .then(res => res.json())
    .then(data => {
      const msgBox = document.getElementById('valMsg_' + consultaId);
      if (msgBox) {
        const etiquetas = { 'util': 'Útil', 'parcial': 'Parcialmente útil', 'no_util': 'No útil' };
        msgBox.textContent = data.status === 'ok'
          ? '✓ Valoración registrada: ' + (etiquetas[tipo] || tipo)
          : 'No se pudo registrar la valoración.';
        msgBox.style.display = 'block';
      }
    });
}

// Función para reportar calidad / alucinación
function reportarProblema(consultaId, problema) {
  if (!problema) return;
  const fd = new FormData();
  fd.append('action', 'valorar');
  fd.append('consulta_id', consultaId);
  fd.append('reporte', problema);

  fetch('backend/api.php', { method: 'POST', headers: { 'X-CSRF-Token': tokenCsrf() }, body: fd })
    .then(res => res.json())
    .then(data => {
      const msgBox = document.getElementById('valMsg_' + consultaId);
      if (msgBox) {
        msgBox.textContent = data.status === 'ok'
          ? '✓ Reporte registrado: ' + problema.replace(/_/g, ' ') + '. Gracias por ayudar a mejorar el asistente.'
          : 'No se pudo registrar el reporte.';
        msgBox.style.display = 'block';
      }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
