{{-- Campos del formulario de pregunta (se usa en las ventanas de crear y editar) --}}
@php $px = $prefijo ?? ''; @endphp
<input type="hidden" name="curso_id" value="{{ $cursoId }}">
<div class="form-group">
  <label for="{{ $px }}enunciado">Enunciado de la pregunta</label>
  <textarea class="input-control" id="{{ $px }}enunciado" name="enunciado" rows="2" required placeholder="Ej. ¿Cuál es la principal ventaja de una arquitectura orientada a servicios frente a una monolítica?"></textarea>
</div>
<div class="form-group">
  <label for="{{ $px }}opcion_correcta" style="color: var(--esmeralda-osc);">✓ Opción correcta</label>
  <input class="input-control" type="text" id="{{ $px }}opcion_correcta" name="opcion_correcta" required maxlength="255" placeholder="Escribe la respuesta correcta">
</div>
<div class="grid" style="margin-bottom: 0;">
  <div class="form-group" style="flex: 1 1 180px;">
    <label for="{{ $px }}distractor1">Opción incorrecta 1</label>
    <input class="input-control" type="text" id="{{ $px }}distractor1" name="distractor1" required maxlength="255">
  </div>
  <div class="form-group" style="flex: 1 1 180px;">
    <label for="{{ $px }}distractor2">Opción incorrecta 2 <span style="font-weight:400; color:var(--texto-2)">(opcional)</span></label>
    <input class="input-control" type="text" id="{{ $px }}distractor2" name="distractor2" maxlength="255">
  </div>
  <div class="form-group" style="flex: 1 1 180px;">
    <label for="{{ $px }}distractor3">Opción incorrecta 3 <span style="font-weight:400; color:var(--texto-2)">(opcional)</span></label>
    <input class="input-control" type="text" id="{{ $px }}distractor3" name="distractor3" maxlength="255">
  </div>
</div>
<div class="form-group">
  <label for="{{ $px }}explicacion">Fundamento / fuente <span style="font-weight:400; color:var(--texto-2)">(opcional)</span></label>
  <input class="input-control" type="text" id="{{ $px }}explicacion" name="explicacion" placeholder="Ej. Separata Unidad 2: los microservicios permiten despliegues independientes.">
  <small class="ayuda">Se muestra al estudiante después de responder.</small>
</div>
