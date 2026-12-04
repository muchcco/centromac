<?php

namespace App\Http\Controllers\Modulo;

use App\Http\Controllers\Controller;
use App\Models\ApiSistemaKey;
use App\Models\ApiSistemaLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ApiSistemaController extends Controller
{
    public function index()
    {
        return $this->vista(new ApiSistemaKey());
    }

    public function edit(int $id)
    {
        return $this->vista(ApiSistemaKey::findOrFail($id));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $clave = ApiSistemaKey::generarClave();

        $key = ApiSistemaKey::create($datos + [
            'prefijo'    => substr($clave, 0, 12),
            'key_hash'   => hash('sha256', $clave),
            'activo'     => true,
            'creado_por' => auth()->id(),
        ]);

        return redirect()->route('api-sistema.keys.index')->with('clave_generada', $clave)
            ->with('clave_centro', optional($key->centroMac)->NOMBRE_MAC ?? 'TODOS');
    }

    public function update(Request $request, int $id)
    {
        $key = ApiSistemaKey::findOrFail($id);
        $key->update($this->validar($request));

        return redirect()->route('api-sistema.keys.index')
            ->with('success', "Clave \"{$key->nombre}\" actualizada.");
    }

    public function toggle(int $id)
    {
        $key = ApiSistemaKey::findOrFail($id);
        $key->update(['activo' => !$key->activo]);

        return redirect()->route('api-sistema.keys.index')
            ->with('success', "Clave \"{$key->nombre}\" " . ($key->activo ? 'activada.' : 'desactivada.'));
    }

    public function destroy(int $id)
    {
        $key = ApiSistemaKey::findOrFail($id);
        $key->delete();

        return redirect()->route('api-sistema.keys.index')
            ->with('success', "Clave \"{$key->nombre}\" eliminada.");
    }

    public function logs(Request $request)
    {
        $logs = ApiSistemaLog::when($request->query('key_id'), fn ($q, $id) => $q->where('key_id', $id))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $keys = ApiSistemaKey::orderBy('nombre')->get(['id', 'nombre']);

        return view('api_sistema.logs.index', compact('logs', 'keys'));
    }

    private function vista(ApiSistemaKey $editar)
    {
        $keys = ApiSistemaKey::with('centroMac')->orderByDesc('id')->get();
        $apis = config('api_sistema.apis');
        $macs = DB::table('m_centro_mac')->where('FLAG', 1)->orderBy('NOMBRE_MAC')->get(['IDCENTRO_MAC', 'NOMBRE_MAC']);

        return view('api_sistema.keys.index', compact('keys', 'apis', 'macs', 'editar'));
    }

    private function validar(Request $request): array
    {
        $permisos = [];
        foreach (config('api_sistema.apis') as $api => $def) {
            foreach (array_keys($def['permisos']) as $permiso) {
                $permisos[] = "$api.$permiso";
            }
        }

        $datos = $request->validate([
            'nombre'     => 'required|string|max:100',
            'centro'     => ['required', Rule::in(DB::table('m_centro_mac')->pluck('IDCENTRO_MAC')->push('todos')->all())],
            'permisos'   => 'required|array|min:1',
            'permisos.*' => ['string', Rule::in($permisos)],
            'vence_el'   => 'nullable|date',
            'ips'        => ['nullable', 'string', 'max:2000', function ($attr, $valor, $fail) {
                foreach ($this->separarIps($valor) as $ip) {
                    if (!$this->ipValida($ip)) {
                        $fail("\"$ip\" no es una IP o rango CIDR válido.");
                    }
                }
            }],
        ], [
            'centro.required'   => 'Seleccione el centro MAC.',
            'permisos.required' => 'Seleccione al menos un permiso.',
        ]);

        return [
            'nombre'   => $datos['nombre'],
            'id_centro_mac' => $datos['centro'] === 'todos' ? null : (int) $datos['centro'],
            'permisos' => array_values($datos['permisos']),
            'vence_el' => $datos['vence_el'] ?? null,
            'ips'      => $this->separarIps($datos['ips'] ?? '') ?: null,
        ];
    }

    private function separarIps(?string $texto): array
    {
        return array_values(array_unique(preg_split('/[\s,;]+/', (string) $texto, -1, PREG_SPLIT_NO_EMPTY)));
    }

    private function ipValida(string $valor): bool
    {
        [$ip, $mascara] = array_pad(explode('/', $valor, 2), 2, null);

        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        $max = str_contains($ip, ':') ? 128 : 32;

        // /0 equivaldría a permitir cualquier IP
        return $mascara === null || (ctype_digit($mascara) && $mascara >= 1 && $mascara <= $max);
    }
}
