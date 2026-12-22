{{-- Mensajes de éxito, error y validación enviados por los controladores --}}
@if (session('exito'))
  <div class="alerta-exito">{{ session('exito') }}</div>
@endif
@if (session('error'))
  <p class="alerta">{{ session('error') }}</p>
@endif
@if ($errors->any())
  <p class="alerta">{{ $errors->first() }}</p>
@endif
