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

// 2. El enlace activo del menú lo marca Laravel en la plantilla (request()->routeIs)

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

// 7. Ventanas modales (editar, ver detalles) ------------------------------------------
const EMModal = (() => {
  const leerJSON = t => { try { return JSON.parse(t || '{}') || {}; } catch (e) { return {}; } };

  function llenar(dlg, campos) {
    Object.entries(campos).forEach(([nombre, valor]) => {
      if (nombre.startsWith('_')) return;
      dlg.querySelectorAll(`[name="${CSS.escape(nombre)}"]`).forEach(el => {
        if (el.type === 'checkbox' || el.type === 'radio') el.checked = String(el.value) === String(valor);
        else if (el.type !== 'file') el.value = valor ?? '';
      });
    });
  }

  function abrir(dlg, { campos = {}, acciones = {}, sub = '' } = {}) {
    if (typeof dlg === 'string') dlg = document.getElementById(dlg);
    if (!dlg) return;
    dlg.querySelectorAll('form').forEach(f => {
      f.reset();
      const url = acciones[f.dataset.form || 'principal'];
      if (url) f.action = url;
      const ocultoAcc = f.querySelector('[name="_acciones"]');
      if (ocultoAcc) ocultoAcc.value = JSON.stringify(acciones);
      const ocultoSub = f.querySelector('[name="_sub"]');
      if (ocultoSub) ocultoSub.value = sub;
    });
    llenar(dlg, campos);
    const subEl = dlg.querySelector('[data-modal-sub]');
    if (subEl) subEl.textContent = sub;
    if (!dlg.open) dlg.showModal();
    const primero = dlg.querySelector('input:not([type=hidden]):not([disabled]), select, textarea');
    if (primero) primero.focus();
  }

  // Abrir desde botones: data-abrir-modal, data-campos, data-acciones, data-sub
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-abrir-modal]');
    if (btn) {
      e.preventDefault();
      abrir(btn.dataset.abrirModal, {
        campos: leerJSON(btn.dataset.campos),
        acciones: leerJSON(btn.dataset.acciones),
        sub: btn.dataset.sub || ''
      });
      return;
    }
    const cerrar = e.target.closest('[data-cerrar-modal]');
    if (cerrar) { const d = cerrar.closest('dialog'); if (d) d.close(); }
  });

  // Cerrar al hacer clic fuera del contenido
  document.querySelectorAll('dialog.modal').forEach(d => {
    d.addEventListener('click', e => { if (e.target === d) d.close(); });
  });

  // Reabrir la ventana si el servidor devolvió un error de validación
  document.querySelectorAll('dialog.modal[data-reabrir]').forEach(d => {
    const anterior = leerJSON(d.dataset.old);
    abrir(d, { campos: anterior, acciones: leerJSON(anterior._acciones), sub: anterior._sub || '' });
  });

  return { abrir };
})();
window.EMModal = EMModal;

// 8. Confirmaciones con ventana propia (formularios con data-confirmar) ----------------
const EMConfirmar = (() => {
  let dlg, formPendiente = null;
  function crear() {
    dlg = document.createElement('dialog');
    dlg.className = 'modal modal-chico';
    dlg.setAttribute('aria-labelledby', 'confirmarTitulo');
    dlg.innerHTML = `
      <div class="modal-cabecera">
        <div><h3 id="confirmarTitulo">Confirmar acción</h3></div>
        <button type="button" class="modal-x" data-cerrar-modal aria-label="Cancelar">&times;</button>
      </div>
      <div class="modal-cuerpo">
        <p class="confirmar-texto"></p>
        <div class="modal-acciones">
          <button type="button" class="btn btn-sec" data-cerrar-modal>Cancelar</button>
          <button type="button" class="btn btn-peligro" data-confirmar-si>Sí, continuar</button>
        </div>
      </div>`;
    document.body.appendChild(dlg);
    dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
    dlg.querySelector('[data-confirmar-si]').addEventListener('click', () => {
      const f = formPendiente; formPendiente = null; dlg.close();
      if (!f) return;
      f.dataset.confirmado = '1';
      if (f.requestSubmit) f.requestSubmit(); else f.submit();
    });
  }
  function pedir(form) {
    if (!dlg) crear();
    formPendiente = form;
    dlg.querySelector('#confirmarTitulo').textContent = form.dataset.confirmarTitulo || 'Confirmar acción';
    dlg.querySelector('.confirmar-texto').textContent = form.dataset.confirmar;
    const si = dlg.querySelector('[data-confirmar-si]');
    si.textContent = form.dataset.confirmarBoton || 'Sí, continuar';
    si.className = 'btn ' + (form.dataset.confirmarTipo === 'normal' ? '' : 'btn-peligro');
    dlg.showModal();
    si.focus();
  }
  return { pedir };
})();

// 9. Envío de formularios: confirmación y estado "procesando" (evita doble envío) ------
document.addEventListener('submit', e => {
  const f = e.target;
  if (e.defaultPrevented || f.method.toLowerCase() !== 'post') return;
  if (f.dataset.confirmar && !f.dataset.confirmado) {
    e.preventDefault();
    EMConfirmar.pedir(f);
    return;
  }
  delete f.dataset.confirmado;
  const boton = e.submitter || f.querySelector('[type=submit]');
  if (boton) {
    setTimeout(() => {           // después de enviar, para que el valor del botón viaje
      boton.disabled = true;
      if (f.dataset.cargando) { boton.dataset.textoOriginal = boton.textContent; boton.textContent = f.dataset.cargando; }
    }, 0);
  }
});
// Al volver con el botón "atrás" del navegador, se reactivan los botones
window.addEventListener('pageshow', e => {
  if (!e.persisted) return;
  document.querySelectorAll('button[disabled][type=submit], form button[disabled]').forEach(b => {
    b.disabled = false;
    if (b.dataset.textoOriginal) b.textContent = b.dataset.textoOriginal;
  });
});

// 10. Avisos flotantes -------------------------------------------------------------------
document.querySelectorAll('.aviso').forEach(a => {
  const cerrar = () => { a.classList.add('saliendo'); setTimeout(() => a.remove(), 260); };
  const x = a.querySelector('.aviso-x');
  if (x) x.addEventListener('click', cerrar);
  if (a.hasAttribute('data-autocerrar')) setTimeout(cerrar, 6000);
});

// 11. Tamaño máximo de archivos ---------------------------------------------------------
// Avisa antes de enviar si el archivo supera el límite (data-max-mb), para no esperar la subida.
document.querySelectorAll('input[type=file][data-max-mb]').forEach(input => {
  const max = parseFloat(input.dataset.maxMb);
  const ayuda = input.parentElement.querySelector('[data-ayuda-archivo]');
  const textoAyuda = ayuda ? ayuda.innerHTML : '';
  input.addEventListener('change', () => {
    const f = input.files[0];
    if (ayuda) { ayuda.innerHTML = textoAyuda; ayuda.style.color = ''; }
    if (f && f.size > max * 1024 * 1024) {
      const mb = (f.size / 1024 / 1024).toFixed(1);
      input.value = '';
      if (ayuda) {
        ayuda.innerHTML = `El archivo «${f.name.replace(/[<>&"]/g, '')}» pesa ${mb} MB y el máximo es ${max} MB. Elige un archivo más liviano.`;
        ayuda.style.color = '#b42318';
      }
    }
  });
});
