<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('api_sistema_keys')) {
            Schema::create('api_sistema_keys', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100)->comment('Sistema que consume la API');
                $table->string('prefijo', 16)->comment('Inicio de la clave, solo para identificarla');
                $table->char('key_hash', 64)->unique()->comment('sha256 de la clave, nunca texto plano');
                $table->integer('id_centro_mac')->nullable()->comment('Único centro que puede consultar; null = todos');
                $table->json('permisos')->comment('Ej: ["personal.basico"], ver config/api_sistema.php');
                $table->json('ips')->nullable()->comment('IP o rangos CIDR autorizados; null = cualquiera');
                $table->boolean('activo')->default(true);
                $table->date('vence_el')->nullable()->comment('Último día de validez');
                $table->timestamp('ultimo_uso')->nullable();
                $table->unsignedBigInteger('creado_por')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('api_sistema_logs')) {
            Schema::create('api_sistema_logs', function (Blueprint $table) {
                $table->id();
                // Sin FK: el historial se conserva aunque se elimine la clave.
                $table->unsignedBigInteger('key_id')->index();
                $table->string('key_nombre', 100);
                $table->string('ip', 45)->nullable();
                $table->string('ruta', 255);
                $table->text('parametros')->nullable();
                $table->unsignedSmallInteger('estado_http');
                $table->unsignedInteger('registros')->nullable()->comment('Registros entregados');
                $table->timestamp('created_at')->nullable()->index();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('api_sistema_logs');
        Schema::dropIfExists('api_sistema_keys');
    }
};
