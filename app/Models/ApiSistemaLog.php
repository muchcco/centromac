<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiSistemaLog extends Model
{
    const UPDATED_AT = null;

    protected $table    = 'api_sistema_logs';
    protected $fillable = ['key_id', 'key_nombre', 'ip', 'ruta', 'parametros', 'estado_http', 'registros'];
}
