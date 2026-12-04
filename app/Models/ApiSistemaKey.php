<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\IpUtils;

class ApiSistemaKey extends Model
{
    protected $table    = 'api_sistema_keys';
    protected $fillable = ['nombre', 'prefijo', 'key_hash', 'id_centro_mac', 'permisos', 'ips', 'activo', 'vence_el', 'ultimo_uso', 'creado_por'];
    protected $hidden   = ['key_hash'];

    protected $casts = [
        'id_centro_mac' => 'integer',
        'permisos'   => 'array',
        'ips'        => 'array',
        'activo'     => 'boolean',
        'vence_el'   => 'date',
        'ultimo_uso' => 'datetime',
    ];

    public static function generarClave(): string
    {
        return 'smk_' . bin2hex(random_bytes(32));
    }

    public function centroMac()
    {
        return $this->belongsTo(Mac::class, 'id_centro_mac', 'IDCENTRO_MAC');
    }

    public function vencida(): bool
    {
        return $this->vence_el !== null && $this->vence_el->copy()->endOfDay()->isPast();
    }

    public function permiteIp(?string $ip): bool
    {
        return empty($this->ips) || ($ip !== null && IpUtils::checkIp($ip, $this->ips));
    }

    /** Permisos vigentes de una API: permisosDe('personal') => ['basico', 'contacto'] */
    public function permisosDe(string $api): array
    {
        // Solo cuentan los que siguen definidos en config/api_sistema.php.
        $definidos = array_keys(config("api_sistema.apis.$api.permisos", []));

        return array_values(array_filter($definidos, fn ($p) => in_array("$api.$p", $this->permisos ?? [], true)));
    }
}
