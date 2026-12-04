<?php

namespace App\Http\Middleware;

use App\Models\ApiSistemaKey;
use App\Models\ApiSistemaLog;
use Closure;
use Illuminate\Http\Request;

/**
 * Valida la clave (cabecera X-API-KEY), su vigencia, la IP de origen y que tenga
 * permisos sobre la API solicitada. Uso: api.sistema:personal
 */
class VerifyApiSistemaKey
{
    public function handle(Request $request, Closure $next, string $api)
    {
        $clave = (string) $request->header('X-API-KEY', '');

        if ($clave === '') {
            return $this->error(401, 'Falta la clave. Envíe la cabecera X-API-KEY.');
        }

        $key = ApiSistemaKey::where('key_hash', hash('sha256', $clave))->first();

        if (!$key || !$key->activo || $key->vencida()) {
            $response = $this->error(401, 'Clave inválida, inactiva o vencida.');
        } elseif (!$key->permiteIp($request->ip())) {
            $response = $this->error(403, 'IP no autorizada para esta clave: ' . $request->ip());
        } elseif (!$key->permisosDe($api)) {
            $response = $this->error(403, 'La clave no tiene permiso para esta API.');
        } else {
            $key->update(['ultimo_uso' => now()]);
            $request->attributes->set('api_sistema_key', $key);
            $response = $next($request);
        }

        if ($key) {
            ApiSistemaLog::create([
                'key_id'      => $key->id,
                'key_nombre'  => $key->nombre,
                'ip'          => $request->ip(),
                'ruta'        => mb_substr($request->path(), 0, 255),
                'parametros'  => $request->query() ? mb_substr(json_encode($request->query(), JSON_UNESCAPED_UNICODE), 0, 1000) : null,
                'estado_http' => $response->getStatusCode(),
                'registros'   => $request->attributes->get('api_sistema_registros'),
            ]);
        }

        return $response;
    }

    private function error(int $status, string $mensaje)
    {
        return response()->json(['ok' => false, 'error' => $mensaje], $status);
    }
}
