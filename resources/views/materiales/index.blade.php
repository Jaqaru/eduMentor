@extends('layouts.app')
@section('titulo', 'Material académico')

@section('contenido')
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Material Académico Autorizado</h2>
      <p class="intro">Documentos (separatas, diapositivas y guías) que el docente registra como base de conocimiento del asistente.</p>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      @if (auth()->user()->esDocente())
        <button type="button" class="btn" data-abrir-modal="modalNuevoMaterial" style="margin:0">+ Cargar material</button>
      @endif
      <form method="GET" action="{{ route('materiales.index') }}" style="display: flex; gap: 8px; align-items: center;">
        <label for="filtroCurso" style="font-weight: 600; font-size: 0.9rem;">Filtrar curso:</label>
        <select name="curso_id" id="filtroCurso" class="input-control" style="width: auto;" onchange="this.form.submit()">
          <option value="0">Todos los cursos</option>
          @foreach ($cursos as $c)
            <option value="{{ $c['id'] }}" @selected($cursoFiltroId === (int) $c['id'])>
              {{ $c['nombre'] }}
            </option>
          @endforeach
        </select>
      </form>
    </div>
  </div>


  <!-- Listado de materiales -->
  <h3>Documentos autorizados registrados ({{ count($materiales) }})</h3>
  @if ($materiales->isEmpty())
    <p class="alerta">No hay documentos registrados para este filtro. {{ auth()->user()->esDocente() ? 'Usa el botón «+ Cargar material» para subir el primero.' : 'Tu docente aún no ha cargado materiales.' }}</p>
  @else
    <div class="tabla-responsive">
      <table class="tabla">
        <thead>
          <tr>
            <th>Documento / Título</th>
            <th>Curso</th>
            <th>Tipo</th>
            <th>Unidad</th>
            <th>Archivo</th>
            <th>Base RAG</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($materiales as $m)
            <tr>
              <td><strong>{{ $m['titulo'] }}</strong></td>
              <td>{{ $m->curso->nombre ?? '' }}</td>
              <td><span class="badge badge-azul">{{ $m['tipo'] }}</span></td>
              <td><span class="badge badge-verde">{{ $m['unidad'] }}</span></td>
              <td>
                @if (\Illuminate\Support\Facades\Storage::disk('local')->exists($m->rutaArchivo()))
                  <a href="{{ route('materiales.archivo', $m) }}" target="_blank">Ver archivo</a>
                @else
                  <code>{{ $m['archivo'] }}</code> <small>(sin archivo)</small>
                @endif
              </td>
              <td>
                @if ((int) $m['num_fragmentos'] > 0)
                  <span class="badge badge-verde">{{ (int)$m['num_fragmentos'] }} fragmentos</span>
                @else
                  <span class="badge badge-rojo">Sin procesar</span>
                @endif
              </td>
              <td>
                <button type="button" class="btn btn-sec btn-sm" data-id="{{ (int)$m['id'] }}" data-titulo="{{ $m['titulo'] }}" onclick="verFragmentos(this.dataset.id, this.dataset.titulo)" @disabled((int) $m['num_fragmentos'] === 0)>
                  Ver fragmentos
                </button>
                @if (auth()->user()->esDocente())
                  @if ((int) $m['num_fragmentos'] === 0)
                    <form method="POST" action="{{ route('materiales.procesar', $m) }}" style="display:inline" data-cargando="Procesando…">
                      @csrf
                      <button type="submit" class="btn btn-sm">Procesar archivo</button>
                    </form>
                  @endif
                  <button type="button" class="btn btn-sec btn-sm"
                          data-abrir-modal="modalEditarMaterial"
                          data-sub="{{ $m['titulo'] }}"
                          data-campos="{{ json_encode(['titulo' => $m['titulo'], 'tipo' => $m['tipo'], 'unidad' => $m['unidad']]) }}"
                          data-acciones="{{ json_encode(['principal' => route('materiales.update', $m)]) }}">Editar</button>
                  <form method="POST" action="{{ route('materiales.destroy', $m) }}" style="display:inline"
                        data-confirmar="¿Retirar «{{ $m['titulo'] }}»? Dejará de usarse en el asistente, pero podrás restaurarlo desde «Materiales retirados»."
                        data-confirmar-titulo="Retirar material" data-confirmar-boton="Retirar">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-peligro">Retirar</button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  @if (auth()->user()->esDocente() && $retirados->isNotEmpty())
    <h3 style="margin-top:28px">Materiales retirados ({{ count($retirados) }})</h3>
    <p class="intro">No se usan en el asistente. Puedes restaurarlos o, si ninguna consulta los citó, eliminarlos definitivamente.</p>
    <div class="tabla-responsive">
      <table class="tabla">
        <thead><tr><th>Documento</th><th>Curso</th><th>Unidad</th><th>Retirado el</th><th>Uso en consultas</th><th>Acción</th></tr></thead>
        <tbody>
          @foreach ($retirados as $r)
            <tr>
              <td><strong>{{ $r['titulo'] }}</strong><br><small>{{ $r['tipo'] }}</small></td>
              <td>{{ $r->curso->nombre ?? '' }}</td>
              <td><span class="badge badge-azul">{{ $r['unidad'] }}</span></td>
              <td>{{ \App\Support\Texto::fecha($r['eliminado_en']) }}</td>
              <td>
                @if ((int) $r->num_consultas > 0)
                  <span class="badge badge-amarillo" title="Se conserva para no romper el historial de consultas">Citado en {{ (int) $r->num_consultas }} consulta(s)</span>
                @else
                  <span class="badge badge-azul">Sin citas</span>
                @endif
              </td>
              <td>
                <form method="POST" action="{{ route('materiales.restaurar', $r->id) }}" style="display:inline">
                  @csrf
                  <button type="submit" class="btn btn-sec btn-sm">Restaurar</button>
                </form>
                @if ((int) $r->num_consultas === 0)
                  <form method="POST" action="{{ route('materiales.eliminar', $r->id) }}" style="display:inline"
                        data-confirmar="¿Eliminar definitivamente «{{ $r['titulo'] }}»? Se borrarán el archivo y sus {{ (int) $r->num_fragmentos }} fragmentos. Esta acción no se puede deshacer."
                        data-confirmar-titulo="Eliminar definitivamente" data-confirmar-boton="Eliminar definitivamente">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-peligro">Eliminar</button>
                  </form>
                @else
                  <small class="ayuda" style="display:inline">Se conserva por trazabilidad</small>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  {{-- Ventana: ver fragmentos procesados --}}
  <x-modal id="modalFragmentos" titulo="Fragmentos procesados" ancho="grande">
    <p class="intro" style="margin-top:0">Texto indexado que el asistente consulta para responder las preguntas de los estudiantes.</p>
    <div id="modalContenido"></div>
  </x-modal>

  @if (auth()->user()->esDocente())
    {{-- Ventana: cargar un material nuevo --}}
    <x-modal id="modalNuevoMaterial" titulo="Cargar material de estudio" ancho="grande">
      <p class="nota-info"><strong>Procesamiento automático:</strong> al subir el archivo, el sistema extrae su texto (PDF o DOCX) y lo divide en fragmentos para el asistente. Los PDF escaneados (solo imágenes) no tienen texto: en ese caso pega el contenido en «Texto adicional».</p>
      <form action="{{ route('materiales.store') }}" method="POST" class="form" enctype="multipart/form-data" data-cargando="Procesando documento…">
        @csrf
        <x-modal-campos id="modalNuevoMaterial"/>
        <div class="grid" style="margin-bottom: 0;">
          <div class="form-group" style="flex: 1 1 250px;">
            <label for="curso_id">Curso de destino</label>
            <select name="curso_id" id="curso_id" class="input-control" required>
              <option value="">-- Seleccionar curso --</option>
              @foreach ($cursos as $c)
                <option value="{{ $c['id'] }}" @selected((int) $cursoFiltroId === (int) $c['id'])>
                  {{ $c['nombre'] }} (Ciclo {{ $c['ciclo'] }})
                </option>
              @endforeach
            </select>
          </div>
          <div class="form-group" style="flex: 1 1 200px;">
            <label for="tipo">Tipo de material</label>
            <select name="tipo" id="tipo" class="input-control" required>
              @foreach (\App\Models\Material::TIPOS as $valor => $etiqueta)
                <option value="{{ $valor }}">{{ $etiqueta }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group" style="flex: 1 1 160px;">
            <label for="unidad">Unidad académica</label>
            <select name="unidad" id="unidad" class="input-control" required>
              @foreach (\App\Models\Material::UNIDADES as $u)
                <option value="{{ $u }}">{{ $u }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="titulo">Título descriptivo del documento</label>
          <input class="input-control" type="text" id="titulo" name="titulo" required maxlength="150" placeholder="Ej. Separata Unidad 3: Servicios Web y Arquitectura REST">
        </div>
        <div class="form-group">
          <label for="archivo">Archivo del documento</label>
          <input class="input-control" type="file" id="archivo" name="archivo" accept=".pdf,.docx" data-max-mb="2" required>
          <small class="ayuda" data-ayuda-archivo>Solo PDF o DOCX de <strong>hasta 2 MB</strong>. Si aparece un error, vuelve a seleccionar el archivo.</small>
        </div>
        <div class="form-group">
          <label for="contenido">Texto adicional <span style="font-weight:400; color:var(--texto-2)">(opcional)</span></label>
          <textarea class="input-control" id="contenido" name="contenido" rows="3" placeholder="Solo si el archivo es escaneado o quieres agregar texto que no está en él. Separa los párrafos con una línea en blanco."></textarea>
        </div>
        <div class="modal-acciones">
          <button type="button" class="btn btn-sec" data-cerrar-modal>Cancelar</button>
          <button type="submit" class="btn">Registrar y procesar</button>
        </div>
      </form>
    </x-modal>

    {{-- Ventana: editar datos de un material --}}
    <x-modal id="modalEditarMaterial" titulo="Editar material">
      <form method="POST" class="form" data-form="principal">
        @csrf
        @method('PUT')
        <x-modal-campos id="modalEditarMaterial"/>
        <div class="form-group">
          <label for="titulo_edit">Título descriptivo del documento</label>
          <input class="input-control" type="text" id="titulo_edit" name="titulo" required maxlength="150">
        </div>
        <div class="grid" style="margin-bottom: 0;">
          <div class="form-group" style="flex: 1 1 220px;">
            <label for="tipo_edit">Tipo de material</label>
            <select name="tipo" id="tipo_edit" class="input-control" required>
              @foreach (\App\Models\Material::TIPOS as $valor => $etiqueta)
                <option value="{{ $valor }}">{{ $etiqueta }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-group" style="flex: 1 1 160px;">
            <label for="unidad_edit">Unidad académica</label>
            <select name="unidad" id="unidad_edit" class="input-control" required>
              @foreach (\App\Models\Material::UNIDADES as $u)
                <option value="{{ $u }}">{{ $u }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <small class="ayuda" style="margin-top:-6px">El archivo y sus fragmentos no cambian; solo se actualizan estos datos.</small>
        <div class="modal-acciones">
          <button type="button" class="btn btn-sec" data-cerrar-modal>Cancelar</button>
          <button type="submit" class="btn">Guardar cambios</button>
        </div>
      </form>
    </x-modal>
  @endif

  <p style="margin-top: 20px;"><a href="{{ route('panel') }}">&laquo; Volver a mi panel</a></p>
</main>
@endsection

@push('scripts')
<script>
const URL_FRAGMENTOS = @json(route('materiales.fragmentos', '__ID__'));
function verFragmentos(materialId, titulo) {
  const contenido = document.getElementById('modalContenido');
  contenido.innerHTML = '<p>Cargando fragmentos…</p>';
  EMModal.abrir('modalFragmentos', { sub: titulo });

  fetch(URL_FRAGMENTOS.replace('__ID__', materialId), { headers: { 'Accept': 'application/json' } })
    .then(res => { if (!res.ok) throw new Error(); return res.json(); })
    .then(data => {
      contenido.innerHTML = '';
      const lista = data.fragmentos || [];
      if (!lista.length) {
        contenido.innerHTML = '<p class="nota">Este documento no tiene fragmentos de texto asociados.</p>';
        return;
      }
      const total = document.createElement('p');
      total.className = 'ayuda';
      total.style.marginTop = '0';
      total.textContent = lista.length + ' fragmentos';
      contenido.appendChild(total);
      lista.forEach((f, idx) => {
        const item = document.createElement('div');
        item.className = 'fragmento-item';
        const cab = document.createElement('strong');
        cab.textContent = 'Fragmento #' + (idx + 1);
        const texto = document.createElement('p');
        texto.textContent = f.texto;
        item.append(cab, texto);
        contenido.appendChild(item);
      });
    })
    .catch(() => {
      contenido.innerHTML = '<p class="alerta">No se pudieron cargar los fragmentos. Intenta de nuevo.</p>';
    });
}
</script>
@endpush
