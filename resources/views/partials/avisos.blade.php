{{-- Avisos flotantes (éxito y error) enviados por los controladores --}}
<div class="avisos" aria-live="polite">
  @if (session('exito'))
    <div class="aviso aviso-exito" role="status" data-autocerrar>
      <span class="aviso-icono" aria-hidden="true">&#10003;</span>
      <p>{{ session('exito') }}</p>
      <button type="button" class="aviso-x" aria-label="Cerrar aviso">&times;</button>
    </div>
  @endif
  @if (session('error') && !old('_modal'))
    <div class="aviso aviso-error" role="alert">
      <span class="aviso-icono" aria-hidden="true">!</span>
      <p>{{ session('error') }}</p>
      <button type="button" class="aviso-x" aria-label="Cerrar aviso">&times;</button>
    </div>
  @endif
  @if ($errors->any() && !old('_modal'))
    <div class="aviso aviso-error" role="alert">
      <span class="aviso-icono" aria-hidden="true">!</span>
      <p>{{ $errors->first() }}</p>
      <button type="button" class="aviso-x" aria-label="Cerrar aviso">&times;</button>
    </div>
  @endif
</div>
