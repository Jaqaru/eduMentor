@extends('layouts.app')
@section('titulo', 'Gestión de usuarios')

@section('contenido')
@php $roles = \App\Models\Usuario::ROLES; @endphp
<main class="container">
  <div class="acciones-top">
    <div>
      <h2>Gestión de Usuarios</h2>
      <p class="intro">Crea cuentas de docentes y estudiantes, actualiza sus datos y activa o desactiva su acceso. Las cuentas no se eliminan para conservar su historial.</p>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
      <button type="button" class="btn" data-abrir-modal="modalNuevoUsuario" style="margin:0">+ Nueva cuenta</button>
      <form method="GET" action="{{ route('usuarios.index') }}" style="display: flex; gap: 8px; align-items: center;">
        <label for="rol" style="font-weight: 600;">Rol:</label>
        <select name="rol" id="rol" class="input-control" style="width: auto;" onchange="this.form.submit()">
          <option value="">Todos</option>
          @foreach ($roles as $valor => $etiqueta)
            <option value="{{ $valor }}" @selected($filtroRol === $valor)>{{ $etiqueta }}</option>
          @endforeach
        </select>
      </form>
    </div>
  </div>


  <h3>Usuarios registrados ({{ $usuarios->count() }})</h3>
  <div class="tabla-responsive">
    <table class="tabla">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Correo</th>
          <th>Rol</th>
          <th>Cursos</th>
          <th>Estado</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($usuarios as $u)
          <tr>
            <td>{{ $u->nombre }}</td>
            <td>{{ $u->correo }}</td>
            <td>{{ $roles[$u->rol] ?? $u->rol }}</td>
            <td>
              @if ($u->rol === 'admin')
                —
              @elseif ($u->rol === 'docente')
                {{ (int) $u->cursos_dictados }}
              @else
                {{ (int) $u->cursos_asignados }}
              @endif
            </td>
            <td>
              @if ($u->activo)
                <span class="badge badge-verde">Activa</span>
              @else
                <span class="badge badge-rojo">Desactivada</span>
              @endif
            </td>
            <td>
              <button type="button" class="btn btn-sec btn-sm"
                      data-abrir-modal="modalEditarUsuario"
                      data-sub="{{ $u->nombre }} · {{ $roles[$u->rol] ?? $u->rol }}"
                      data-campos="{{ json_encode(['nombre' => $u->nombre, 'correo' => $u->correo]) }}"
                      data-acciones="{{ json_encode(['datos' => route('usuarios.update', $u), 'clave' => route('usuarios.clave', $u)]) }}">Editar</button>
              @if ($u->id !== auth()->id())
                <form method="POST" action="{{ route('usuarios.estado', $u) }}" style="display:inline"
                      @if ($u->activo)
                        data-confirmar="¿Desactivar la cuenta de {{ $u->nombre }}? Ya no podrá iniciar sesión, pero se conserva su historial."
                        data-confirmar-titulo="Desactivar cuenta" data-confirmar-boton="Desactivar"
                      @else
                        data-confirmar="¿Activar la cuenta de {{ $u->nombre }}? Podrá volver a iniciar sesión."
                        data-confirmar-titulo="Activar cuenta" data-confirmar-boton="Activar" data-confirmar-tipo="normal"
                      @endif>
                  @csrf
                  @method('PATCH')
                  @if ($u->activo)
                    <button type="submit" class="btn btn-sm btn-peligro">Desactivar</button>
                  @else
                    <button type="submit" class="btn btn-sm">Activar</button>
                  @endif
                </form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  {{-- Ventana: crear cuenta --}}
  <x-modal id="modalNuevoUsuario" titulo="Nueva cuenta">
    <form action="{{ route('usuarios.store') }}" method="POST" class="form">
      @csrf
      <x-modal-campos id="modalNuevoUsuario"/>
      <div class="form-group">
        <label for="nombre">Nombre completo</label>
        <input class="input-control" type="text" id="nombre" name="nombre" required maxlength="100">
      </div>
      <div class="form-group">
        <label for="correo">Correo institucional</label>
        <input class="input-control" type="email" id="correo" name="correo" required maxlength="100" placeholder="nombre@uns.edu.pe">
      </div>
      <div class="grid" style="margin-bottom: 0;">
        <div class="form-group" style="flex: 1 1 160px;">
          <label for="rol_n">Rol</label>
          <select class="input-control" id="rol_n" name="rol" required>
            <option value="estudiante">Estudiante</option>
            <option value="docente">Docente</option>
          </select>
        </div>
        <div class="form-group" style="flex: 1 1 200px;">
          <label for="clave">Contraseña inicial</label>
          <input class="input-control" type="password" id="clave" name="clave" required minlength="6" autocomplete="new-password">
          <small class="ayuda">Mínimo 6 caracteres. Compártela con el usuario.</small>
        </div>
      </div>
      <div class="modal-acciones">
        <button type="button" class="btn btn-sec" data-cerrar-modal>Cancelar</button>
        <button type="submit" class="btn">Crear cuenta</button>
      </div>
    </form>
  </x-modal>

  {{-- Ventana: editar datos y restablecer contraseña --}}
  <x-modal id="modalEditarUsuario" titulo="Editar usuario">
    <form method="POST" class="form" data-form="datos">
      @csrf
      @method('PUT')
      <x-modal-campos id="modalEditarUsuario"/>
      <div class="form-group">
        <label for="nombre_e">Nombre completo</label>
        <input class="input-control" type="text" id="nombre_e" name="nombre" required maxlength="100">
      </div>
      <div class="form-group">
        <label for="correo_e">Correo institucional</label>
        <input class="input-control" type="email" id="correo_e" name="correo" required maxlength="100">
      </div>
      <div class="modal-acciones" style="border-top:none; padding-top:0; margin-top:0">
        <button type="submit" class="btn">Guardar datos</button>
      </div>
    </form>

    <form method="POST" class="form modal-seccion" data-form="clave">
      @csrf
      @method('PUT')
      <x-modal-campos id="modalEditarUsuario"/>
      <h4>Restablecer contraseña</h4>
      <div class="form-group">
        <label for="clave_e">Nueva contraseña</label>
        <input class="input-control" type="password" id="clave_e" name="clave" required minlength="6" autocomplete="new-password">
        <small class="ayuda">Mínimo 6 caracteres. La contraseña anterior dejará de funcionar.</small>
      </div>
      <div class="modal-acciones">
        <button type="button" class="btn btn-sec" data-cerrar-modal>Cerrar</button>
        <button type="submit" class="btn btn-sec">Restablecer contraseña</button>
      </div>
    </form>
  </x-modal>

  <p style="margin-top: 25px;"><a href="{{ route('panel') }}">&laquo; Volver a mi panel</a></p>
</main>
@endsection
