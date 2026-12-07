@extends('principal')

@section('contenido')
<div class="card">
    <div class="card-body">
        <h4 class="card-title">Jefaturas de unidad</h4>
        <p class="text-muted">Asigne funcionarios como jefatura titular o subrogante de una unidad.</p>
        @if (session('status'))
            <span hidden data-jefatura-success="{{ session('status') }}"></span>
        @endif
        <h5>{{ $editing ? 'Editar jefatura' : 'Agregar jefatura' }}</h5>
        <form method="POST" action="{{ $editing ? route('jefaturas.update', $editing) : route('jefaturas.store') }}" class="row g-3 mb-4" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="col-md-6">
                <label for="servicio_id" class="form-label">Unidad</label>
                <select id="servicio_id" name="servicio_id" class="form-select" data-searchable-select required>
                    <option value="">Seleccione una unidad</option>
                    @foreach ($servicios as $servicio)
                        <option value="{{ $servicio->id }}" @selected(old('servicio_id', $editing?->servicio_id) == $servicio->id)>{{ $servicio->tx_descripcion }}{{ $servicio->bo_estado ? '' : ' (inactiva)' }}</option>
                    @endforeach
                </select>
                @error('servicio_id')
                    <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="user_id" class="form-label">Funcionario</label>
                <select id="user_id" name="user_id" class="form-select" data-searchable-select required>
                    <option value="">Seleccione un funcionario</option>
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected(old('user_id', $editing?->user_id) == $usuario->id)>{{ $usuario->nombre }} — {{ $usuario->rut }}</option>
                    @endforeach
                </select>
                @error('user_id')
                    <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="estamento_id" class="form-label">Estamento</label>
                <select id="estamento_id" name="estamento_id" class="form-select" data-searchable-select required>
                    <option value="">Seleccione un estamento</option>
                    @foreach ($estamentos as $estamento)
                        <option value="{{ $estamento->id }}" @selected(old('estamento_id', $editing?->estamento_id) == $estamento->id)>{{ $estamento->tx_descripcion }}</option>
                    @endforeach
                </select>
                @error('estamento_id')
                    <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-md-6">
                <label for="tipo_jefatura_id" class="form-label">Tipo de jefatura</label>
                <select id="tipo_jefatura_id" name="tipo_jefatura_id" class="form-select" data-searchable-select required>
                    <option value="1" @selected(old('tipo_jefatura_id', $editing?->tipo_jefatura_id) == 1)>Titular</option>
                    <option value="2" @selected(old('tipo_jefatura_id', $editing?->tipo_jefatura_id) == 2)>Subrogante</option>
                </select>
                @error('tipo_jefatura_id')
                    <div class="text-danger small mt-1" role="alert">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Guardar cambios' : 'Agregar jefatura' }}</button>
                @if ($editing)<a href="{{ route('jefaturas.index') }}" class="btn btn-light">Cancelar edición</a>@endif
            </div>
        </form>
        <form method="GET" action="{{ route('jefaturas.index') }}" class="row g-2 mb-3" role="search">
            <div class="col-md-8">
                <label for="jefatura-search" class="form-label">Buscar por unidad, nombre o RUT</label>
                <input id="jefatura-search" name="q" type="search" value="{{ $search }}" maxlength="200" class="form-control">
            </div>
            <div class="col-md-4 d-flex align-items-end gap-2">
                <button class="btn btn-primary" type="submit">Buscar</button>
                <a class="btn btn-light" href="{{ route('jefaturas.index') }}">Limpiar</a>
            </div>
        </form>
        <p class="text-muted">{{ $jefaturas->total() }} jefaturas encontradas</p>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>Unidad</th><th>Funcionario</th><th>Estamento</th><th>Tipo</th><th>Acciones</th></tr></thead>
                <tbody>
                    @forelse ($jefaturas as $jefatura)
                        <tr>
                            <td>{{ $jefatura->servicio?->tx_descripcion ?? 'Sin unidad' }}</td>
                            <td>{{ $jefatura->usuario?->nombre ?? 'Usuario no disponible' }}<br><small>{{ $jefatura->usuario?->rut }}</small></td>
                            <td>{{ $jefatura->estamento?->tx_descripcion ?? 'Sin estamento' }}</td>
                            <td>{{ [1 => 'Titular', 2 => 'Subrogante'][$jefatura->tipo_jefatura_id] ?? 'Sin tipo' }}</td>
                            <td>
                                <a href="{{ route('jefaturas.index', ['editar' => $jefatura->id]) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#eliminar-jefatura-{{ $jefatura->id }}">Eliminar</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">No se encontraron jefaturas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $jefaturas->links('pagination::bootstrap-5') }}
    </div>
</div>
@foreach ($jefaturas as $jefatura)
    <div class="modal fade" id="eliminar-jefatura-{{ $jefatura->id }}" tabindex="-1" aria-labelledby="eliminar-titulo-{{ $jefatura->id }}" aria-hidden="true">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="eliminar-titulo-{{ $jefatura->id }}">Eliminar asignación de jefatura</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body">¿Eliminar la asignación de {{ $jefatura->usuario?->nombre ?? 'este funcionario' }} en {{ $jefatura->servicio?->tx_descripcion ?? 'esta unidad' }}?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <form method="POST" action="{{ route('jefaturas.destroy', $jefatura) }}">@csrf @method('DELETE')<button type="submit" class="btn btn-danger">Eliminar asignación</button></form>
            </div>
        </div></div>
    </div>
@endforeach
@endsection
