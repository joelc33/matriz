<?php

namespace matriz\Models\Ac;

use Illuminate\Database\Eloquent\Model;

class tab_ac_es_partida_desagregado extends Model
{
    //Nombre de la conexion que utitlizara este modelo
    protected $connection= 'local';

    //Todos los modelos deben extender la clase Eloquent
    protected $table = 'tab_ac_es_partida_desagregado';

    public static $validarDesagregado = array(
      "ac" => "required",
      "ae" => "required",
      "pa" => "required",
      "ge" => "required",
      "es" => "required",
      "se" => "required",
      "sse" => "required|min:3|max:3",
      "partida" => "required",
      "aplicacion" => "required|exists:tab_aplicacion,co_aplicacion",
      "denominacion" => "required",
      "monto" => "numeric|min:1"
    );

    public static $validarCrear = array(
      "id_tab_ejercicio_fiscal" => "required|integer",
      "td_tab_ac" => "required|integer|exists:t46_acciones_centralizadas,id",
      "id_tab_ac_ae_predefinida" => "required|integer",
      "co_partida" => "required|digits_between:9,15",
      "de_denominacion" => "required|min:1|max:600",
      "nu_aplicacion" => "max:20",
      "mo_partida" => "required|numeric|min:0"
    );

    public static $validarEditar = array(
      "id_tab_ejercicio_fiscal" => "required|integer",
      "td_tab_ac" => "required|integer|exists:t46_acciones_centralizadas,id",
      "id_tab_ac_ae_predefinida" => "required|integer",
      "co_partida" => "required|digits_between:9,15",
      "de_denominacion" => "required|min:1|max:600",
      "nu_aplicacion" => "max:20",
      "mo_partida" => "required|numeric|min:0"
    );
}
