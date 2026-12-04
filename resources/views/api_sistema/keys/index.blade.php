@extends('layouts.layout')

@section('main')
<div class="row">
    <div class="col-sm-12">
        <div class="page-title-box">
            <h4 class="page-title">API SISTEMA · Claves de acceso</h4>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('inicio') }}"><i data-feather="home" class="align-self-center" style="height:70%;display:block;"></i></a></li>
                <li class="breadcrumb-item">API SISTEMA</li>
                <li class="breadcrumb-item active">Claves de acceso</li>
            </ol>
        </div>
    </div>
</div>

{{-- Clave recién creada: se muestra una sola vez --}}
@if (session('clave_generada'))
<div class="alert alert-warning border border-warning shadow-sm" role="alert">
    <strong>Clave generada: cópiela ahora, no se volverá a mostrar</strong>
    <textarea id="clave-generada" class="form-control font-monospace my-2" rows="4" readonly>
API Personal - Centro MAC: {{ session('clave_centro') }}
Link: {{ route('api.sistema.personal.index') }}
Cabecera: X-API-KEY
Clave: {{ session('clave_generada') }}</textarea>
    <button class="btn btn-outline-secondary btn-sm" type="button" onclick="copiarClave(this)">Copiar datos de acceso</button>
    <small class="d-block mt-2">Entregue estos datos por un medio privado. La clave se usa desde el servidor del otro sistema, nunca desde el navegador.</small>
</div>
@endif

@if (session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<div class="row">
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header" style="background-color:#132842">
                <h5 class="card-title mb-0 text-white">{{ $editar->exists ? 'Editar clave' : 'Nueva clave' }}</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ $editar->exists ? route('api-sistema.keys.update', $editar->id) : route('api-sistema.keys.store') }}">
                    @csrf
                    @if ($editar->exists) @method('PUT') @endif

                    @if ($errors->any())
                    <div class="alert alert-danger py-2">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                    @endif

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="nombre">Sistema que consumirá la API</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" maxlength="100"
                               placeholder="Ej: Sistema de Citas" value="{{ old('nombre', $editar->nombre) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="centro">Centro MAC que podrá consultar</label>
                        @php $centro = old('centro', $editar->exists ? ($editar->id_centro_mac ?? 'todos') : ''); @endphp
                        <select id="centro" name="centro" class="form-select" required>
                            <option value="">Seleccionar...</option>
                            @foreach ($macs as $mac)
                            <option value="{{ $mac->IDCENTRO_MAC }}" {{ (string) $centro === (string) $mac->IDCENTRO_MAC ? 'selected' : '' }}>{{ $mac->NOMBRE_MAC }}</option>
                            @endforeach
                            <option value="todos" {{ $centro === 'todos' ? 'selected' : '' }}>TODOS LOS CENTROS</option>
                        </select>
                    </div>

                    @foreach ($apis as $api => $def)
                    <div class="mb-3">
                        <label class="form-label fw-semibold">API {{ $def['nombre'] }}: datos permitidos</label>
                        @foreach ($def['permisos'] as $permiso => $info)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="permisos[]" value="{{ "$api.$permiso" }}" id="p-{{ $api }}-{{ $permiso }}"
                                   {{ in_array("$api.$permiso", old('permisos', $editar->permisos ?? ['personal.basico'])) ? 'checked' : '' }}>
                            <label class="form-check-label" for="p-{{ $api }}-{{ $permiso }}">{{ $info['nombre'] }}</label>
                        </div>
                        @endforeach
                    </div>
                    @endforeach

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="ips">IP públicas autorizadas</label>
                        <textarea id="ips" name="ips" class="form-control font-monospace" rows="3"
                                  placeholder="Una por línea. Ej:&#10;190.12.34.56&#10;190.12.34.0/28">{{ old('ips', implode("\n", $editar->ips ?? [])) }}</textarea>
                        <small class="text-muted">Recomendado. Si se deja vacío, la clave funciona desde cualquier IP.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="vence_el">Válida hasta (opcional)</label>
                        <input type="date" id="vence_el" name="vence_el" class="form-control"
                               value="{{ old('vence_el', optional($editar->vence_el)->format('Y-m-d')) }}">
                    </div>

                    <button type="submit" class="btn btn-primary">{{ $editar->exists ? 'Guardar cambios' : 'Generar clave' }}</button>
                    @if ($editar->exists)
                    <a href="{{ route('api-sistema.keys.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    @endif
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Claves registradas</h5>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Sistema</th>
                            <th>Centro MAC</th>
                            <th>Permisos</th>
                            <th>IP autorizadas</th>
                            <th>Estado</th>
                            <th>Último uso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($keys as $key)
                        <tr>
                            <td>{{ $key->nombre }}<br><small class="text-muted font-monospace">{{ $key->prefijo }}…</small></td>
                            <td>{{ $key->id_centro_mac === null ? 'TODOS' : (optional($key->centroMac)->NOMBRE_MAC ?? $key->id_centro_mac) }}</td>
                            <td>
                                @foreach ($key->permisos as $permiso)
                                <span class="badge bg-secondary">{{ $permiso }}</span>
                                @endforeach
                            </td>
                            <td>
                                @forelse ($key->ips ?? [] as $ip)
                                <div class="font-monospace">{{ $ip }}</div>
                                @empty
                                <span class="badge bg-warning text-dark">Cualquier IP</span>
                                @endforelse
                            </td>
                            <td>
                                @if (!$key->activo)
                                <span class="badge bg-danger">Inactiva</span>
                                @elseif ($key->vencida())
                                <span class="badge bg-danger">Vencida</span>
                                @else
                                <span class="badge bg-success">Activa</span>
                                @endif
                                @if ($key->vence_el)
                                <br><small class="text-muted">hasta {{ $key->vence_el->format('d/m/Y') }}</small>
                                @endif
                            </td>
                            <td><small>{{ $key->ultimo_uso ? $key->ultimo_uso->format('d/m/Y H:i') : 'Sin uso' }}</small></td>
                            <td class="text-nowrap">
                                <a href="{{ route('api-sistema.keys.edit', $key->id) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                <form action="{{ route('api-sistema.keys.toggle', $key->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning">{{ $key->activo ? 'Desactivar' : 'Activar' }}</button>
                                </form>
                                <form action="{{ route('api-sistema.keys.destroy', $key->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('¿Eliminar esta clave? El sistema que la usa dejará de tener acceso.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center text-muted">Aún no hay claves. Genere la primera con el formulario.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Cómo consumir la API Personal</h5>
            </div>
            <div class="card-body">
<pre class="bg-light p-3 mb-3"><code>curl -H "X-API-KEY: smk_..." \
  "{{ route('api.sistema.personal.index') }}?pagina=1&amp;por_pagina=100"</code></pre>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><td class="font-monospace">GET /api/sistema/v1/personal</td><td>Lista paginada del centro MAC de la clave</td></tr>
                            <tr><td class="font-monospace">GET /api/sistema/v1/personal/{num_documento}</td><td>Una persona, si pertenece al centro MAC de la clave</td></tr>
                            <tr><td class="font-monospace">estado</td><td>1 activo, 2 inactivo, 3 o <code>todos</code> (por defecto)</td></tr>
                            <tr><td class="font-monospace">id_centro_mac, id_entidad</td><td>Filtros opcionales; el centro solo es útil con claves de todos los centros</td></tr>
                            <tr><td class="font-monospace">actualizado_desde</td><td>Solo registros modificados desde esa fecha (AAAA-MM-DD)</td></tr>
                            <tr><td class="font-monospace">pagina, por_pagina</td><td>100 registros por página por defecto, máximo 500</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
function copiarClave(boton) {
    var campo = document.getElementById('clave-generada');
    campo.select();
    navigator.clipboard.writeText(campo.value).then(function () {
        boton.textContent = 'Copiado';
    });
}
</script>
@endsection
