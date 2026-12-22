{{--
  Ventana modal reutilizable (<dialog> nativo).
  Uso:
    <x-modal id="modalEditar" titulo="Editar material">
      <form data-form="principal" method="POST">@csrf ... <x-modal-campos id="modalEditar"/></form>
    </x-modal>
  Se abre con un botón: data-abrir-modal="modalEditar" data-campos="{...}" data-acciones="{...}" data-sub="..."
  Si la validación falla, se vuelve a abrir sola con los datos ingresados y el error.
--}}
@props(['id', 'titulo', 'ancho' => null])
@php
  $reabrir = old('_modal') === $id;
  $anterior = $reabrir ? collect(old())->except(['_token', '_method', 'clave'])->all() : [];
@endphp
<dialog id="{{ $id }}" {{ $attributes->merge(['class' => 'modal' . ($ancho ? ' modal-' . $ancho : '')]) }}
        aria-labelledby="{{ $id }}-titulo"
        @if ($reabrir) data-reabrir data-old="{{ json_encode($anterior) }}" @endif>
  <div class="modal-cabecera">
    <div>
      <h3 id="{{ $id }}-titulo">{{ $titulo }}</h3>
      <p class="modal-sub" data-modal-sub></p>
    </div>
    <button type="button" class="modal-x" data-cerrar-modal aria-label="Cerrar ventana">&times;</button>
  </div>
  @if ($reabrir && ($errors->any() || session('error')))
    <p class="alerta modal-alerta">{{ $errors->any() ? $errors->first() : session('error') }}</p>
  @endif
  <div class="modal-cuerpo">
    {{ $slot }}
  </div>
</dialog>
