@extends('layouts.layout')

@section('main')
<div class="row">
    <div class="col-sm-12">
        <div class="page-title-box">
            <h4 class="page-title">API SISTEMA · Historial de consultas</h4>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('inicio') }}"><i data-feather="home" class="align-self-center" style="height:70%;display:block;"></i></a></li>
                <li class="breadcrumb-item"><a href="{{ route('api-sistema.keys.index') }}">API SISTEMA</a></li>
                <li class="breadcrumb-item active">Historial de consultas</li>
            </ol>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="mb-3" style="max-width:320px">
            <label class="form-label" for="key_id">Sistema</label>
            <select name="key_id" id="key_id" class="form-select" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach ($keys as $key)
                <option value="{{ $key->id }}" {{ request('key_id') == $key->id ? 'selected' : '' }}>{{ $key->nombre }}</option>
                @endforeach
            </select>
        </form>

        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Sistema</th>
                        <th>IP</th>
                        <th>Consulta</th>
                        <th>Respuesta</th>
                        <th>Registros</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->key_nombre }}</td>
                        <td class="font-monospace">{{ $log->ip }}</td>
                        <td class="font-monospace">{{ $log->ruta }}<br><small class="text-muted">{{ $log->parametros }}</small></td>
                        <td><span class="badge {{ $log->estado_http < 400 ? 'bg-success' : 'bg-danger' }}">{{ $log->estado_http }}</span></td>
                        <td>{{ $log->registros ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted">No hay consultas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
