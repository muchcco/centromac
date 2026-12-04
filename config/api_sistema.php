<?php

/*
| API SISTEMA: APIs que otros sistemas consumen con una clave (X-API-KEY).
| Para publicar una API nueva: agregarla aquí con sus permisos y registrar su ruta
| en routes/api.php con el middleware api.sistema:<codigo>.
|
| Los datos que no aparecen aquí (grupo sanguíneo, contacto de emergencia, hijos, foto)
| no se entregan por la API.
*/

return [
    'apis' => [
        'personal' => [
            'nombre'   => 'Personal',
            'permisos' => [
                'basico' => [
                    'nombre' => 'Básico: documento, nombres, estado, centro MAC, entidad y módulo',
                    'campos' => [
                        'id'               => 'p.IDPERSONAL',
                        'tipo_documento'   => 'td.TIPODOC_ABREV',
                        'num_documento'    => 'p.NUM_DOC',
                        'nombres'          => 'p.NOMBRE',
                        'apellido_paterno' => 'p.APE_PAT',
                        'apellido_materno' => 'p.APE_MAT',
                        'estado'           => 'p.FLAG',
                        'id_centro_mac'    => 'p.IDMAC',
                        'centro_mac'       => 'cm.NOMBRE_MAC',
                        'id_entidad'       => 'p.IDENTIDAD',
                        'entidad'          => 'e.NOMBRE_ENTIDAD',
                        'id_modulo'        => 'p.IDMODULO',
                        'modulo'           => 'm.N_MODULO',
                        'actualizado_el'   => 'p.UPDATED_AT',
                    ],
                ],
                'contacto' => [
                    'nombre' => 'Contacto: correos, teléfono y celular',
                    'campos' => [
                        'correo_institucional' => 'p.CORREO_INSTITUCIONAL',
                        'correo_personal'      => 'p.CORREO',
                        'telefono'             => 'p.TELEFONO',
                        'celular'              => 'p.CELULAR',
                    ],
                ],
                'laboral' => [
                    'nombre' => 'Laboral: cargo, puesto, área, jefe inmediato e ingreso',
                    'campos' => [
                        'cargo_mac'              => 'c.NOMBRE_CARGO',
                        'fecha_ingreso_mac'      => 'p.PD_FECHA_INGRESO',
                        'puesto_mac'             => 'p.PD_PUESTO_TRABAJO',
                        'fecha_ingreso_entidad'  => 'p.DLP_FECHA_INGRESO',
                        'puesto_entidad'         => 'p.DLP_PUESTO_TRABAJO',
                        'cargo_entidad'          => 'p.DLP_CARGO',
                        'area_entidad'           => 'p.DLP_AREA_TRABAJO',
                        'jefe_inmediato'         => 'p.DLP_JEFE_INMEDIATO',
                    ],
                ],
                'personal' => [
                    'nombre' => 'Datos personales: sexo, nacimiento, estado civil y dirección',
                    'campos' => [
                        'sexo'             => 'p.SEXO',
                        'fecha_nacimiento' => 'p.FECH_NACIMIENTO',
                        'estado_civil'     => 'p.ESTADO_CIVIL',
                        'direccion'        => 'p.DIRECCION',
                    ],
                ],
            ],
        ],
    ],
];
