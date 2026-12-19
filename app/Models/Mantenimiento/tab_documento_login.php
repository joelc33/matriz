<?php

namespace matriz\Models\Mantenimiento;

use Illuminate\Database\Eloquent\Model;

class tab_documento_login extends Model
{
    protected $connection = 'local';

    protected $table = 'mantenimiento.tab_documento_login';

    protected $fillable = array(
        'de_categoria',
        'de_titulo',
        'de_descripcion',
        'nb_archivo',
        'nb_archivo_original',
        'nu_tamano',
        'nu_orden',
        'in_activo',
        'id_tab_usuarios'
    );

    public static $categorias = array(
        'MANUAL'      => 'Manuales',
        'INSTRUCTIVO' => 'Instructivos',
        'NORMATIVA'   => 'Normativas'
    );

    public static $carpetas = array(
        'MANUAL'      => 'manuales',
        'INSTRUCTIVO' => 'instructivos',
        'NORMATIVA'   => 'normativas'
    );

    public static function carpetaPorCategoria($categoria)
    {
        $cat = strtoupper(trim((string) $categoria));
        return isset(self::$carpetas[$cat]) ? self::$carpetas[$cat] : 'manuales';
    }
}
