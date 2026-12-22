{{-- Campos ocultos que permiten reabrir la ventana modal si la validación falla --}}
@props(['id'])
<input type="hidden" name="_modal" value="{{ $id }}">
<input type="hidden" name="_acciones" value="">
<input type="hidden" name="_sub" value="">
