<?php

namespace App\Http\Controllers\Api\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PersonalApiController extends Controller
{
    public function index(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'estado'            => 'nullable|in:1,2,3,todos',
            'id_centro_mac'     => 'nullable|integer',
            'id_entidad'        => 'nullable|integer',
            'actualizado_desde' => 'nullable|date',
            'pagina'            => 'nullable|integer|min:1',
            'por_pagina'        => 'nullable|integer|min:1|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'error' => 'Parámetros inválidos.', 'detalle' => $validator->errors()], 422);
        }

        $filtros = $validator->validated();
        $estado  = $filtros['estado'] ?? 'todos';

        $query = $this->query($request)
            ->when($estado !== 'todos', fn ($q) => $q->where('p.FLAG', $estado))
            ->when($filtros['id_centro_mac'] ?? null, fn ($q, $id) => $this->delCentro($q, (int) $id))
            ->when($filtros['id_entidad'] ?? null, fn ($q, $id) => $q->where('p.IDENTIDAD', $id))
            ->when($filtros['actualizado_desde'] ?? null, fn ($q, $f) => $q->where('p.UPDATED_AT', '>=', date('Y-m-d H:i:s', strtotime($f))))
            ->orderBy('p.IDPERSONAL');

        $pagina = $query->paginate((int) ($filtros['por_pagina'] ?? 100), ['*'], 'pagina', (int) ($filtros['pagina'] ?? 1));
        $request->attributes->set('api_sistema_registros', count($pagina->items()));

        return response()->json([
            'ok'         => true,
            'centro_mac' => optional($request->attributes->get('api_sistema_key')->centroMac)->NOMBRE_MAC ?? 'TODOS',
            'data'       => $pagina->items(),
            'paginacion' => [
                'pagina'        => $pagina->currentPage(),
                'por_pagina'    => $pagina->perPage(),
                'total'         => $pagina->total(),
                'ultima_pagina' => $pagina->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, string $numDoc)
    {
        $persona = $this->query($request)->where('p.NUM_DOC', $numDoc)->first();
        $request->attributes->set('api_sistema_registros', $persona ? 1 : 0);

        if (!$persona) {
            return response()->json(['ok' => false, 'error' => 'Personal no encontrado.'], 404);
        }

        return response()->json(['ok' => true, 'data' => $persona]);
    }

    /** Selecciona únicamente los campos que la clave tiene permitidos. */
    private function query(Request $request)
    {
        $grupos = config('api_sistema.apis.personal.permisos');
        $select = [];

        foreach ($request->attributes->get('api_sistema_key')->permisosDe('personal') as $permiso) {
            foreach ($grupos[$permiso]['campos'] ?? [] as $alias => $columna) {
                $select[] = "$columna as $alias";
            }
        }

        $query = DB::table('m_personal as p')
            ->leftJoin('d_personal_tipodoc as td', 'td.IDTIPO_DOC', '=', 'p.IDTIPO_DOC')
            ->leftJoin('m_centro_mac as cm', 'cm.IDCENTRO_MAC', '=', 'p.IDMAC')
            ->leftJoin('m_entidad as e', 'e.IDENTIDAD', '=', 'p.IDENTIDAD')
            ->leftJoin('m_modulo as m', 'm.IDMODULO', '=', 'p.IDMODULO')
            ->leftJoin('d_personal_cargo as c', 'c.IDCARGO_PERSONAL', '=', 'p.IDCARGO_PERSONAL')
            ->select($select);

        // Una clave de un centro MAC nunca ve personal de otro centro.
        $idCentro = $request->attributes->get('api_sistema_key')->id_centro_mac;

        return $idCentro === null ? $query : $this->delCentro($query, $idCentro);
    }

    /** Mismo criterio que las pantallas: PCM por IDMAC y asesores por d_personal_mac. */
    private function delCentro($query, int $idCentro)
    {
        return $query->where(function ($q) use ($idCentro) {
            $q->where('p.IDMAC', $idCentro)
                ->orWhereExists(function ($s) use ($idCentro) {
                    $s->selectRaw('1')->from('d_personal_mac as dpm')
                        ->whereColumn('dpm.idpersonal', 'p.IDPERSONAL')
                        ->where('dpm.idcentro_mac', $idCentro)
                        ->whereIn('dpm.status', [1, 2]);
                });
        });
    }
}
