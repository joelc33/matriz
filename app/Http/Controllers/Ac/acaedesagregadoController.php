<?php

namespace matriz\Http\Controllers\Ac;

//*******agregar esta linea******//
use matriz\Models\Ac\tab_ac_es_partida_desagregado;
use matriz\Models\Mantenimiento\tab_ac_ae_partida as mmt_ac_ae_partida;
use matriz\Models\Mantenimiento\tab_ac_ae_predefinida;
use matriz\Models\Mantenimiento\tab_aplicacion;
use matriz\Models\Mantenimiento\tab_ejercicio_fiscal;
use matriz\Models\Ac\tab_ac_ae;
use matriz\Models\Ac\tab_ac;
use matriz\Models\Mantenimiento\tab_partidas;
use View;
use Validator;
use Input;
use Response;
use DB;
use Session;
use PHPExcel_IOFactory;
use PHPExcel;
use PHPExcel_Settings;
use PHPExcel_Writer_Excel2007;
use PHPExcel_Style_Alignment;
use PHPExcel_Style_Border;
use PHPExcel_Style_Fill;
use PHPExcel_Cell_DataType;
use Maatwebsite\Excel\Facades\Excel;
//*******************************//
use Illuminate\Http\Request;

use matriz\Http\Requests;
use matriz\Http\Controllers\Controller;

class acaedesagregadoController extends Controller
{
    protected $tab_ac_es_partida_desagregado;

    public function __construct(tab_ac_es_partida_desagregado $tab_ac_es_partida_desagregado)
    {
        $this->middleware('auth');
        $this->tab_ac_es_partida_desagregado = $tab_ac_es_partida_desagregado;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function storeLista()
    {
        try {
            $start  = Input::get('start', 0);
            $limit  = Input::get('limit', 30);
            $variable = Input::get('variable');
            $ac = Input::get('ac');
            $ae = Input::get('ae');

            $tab_ac_es_partida_desagregado = $this->tab_ac_es_partida_desagregado
            ->select(
                'id',
                'td_tab_ac',
                'id_tab_ac_ae_predefinida',
                'co_partida',
                'id_tab_ejercicio_fiscal',
                'de_denominacion',
                'nu_aplicacion',
                'mo_partida',
                'in_activo'
            )
            ->where('td_tab_ac', '=', $ac)
            ->where('id_tab_ac_ae_predefinida', '=', $ae);

            if (Input::get("BuscarBy")=="true") {

                if($variable!="") {
                    $tab_ac_es_partida_desagregado->where('de_denominacion', 'ILIKE', "%$variable%");
                }

                $response['success']  = 'true';
                $response['total'] = $tab_ac_es_partida_desagregado->count();
                $tab_ac_es_partida_desagregado->skip($start)->take($limit);
                $response['data']  = $tab_ac_es_partida_desagregado->orderby('id', 'ASC')->get()->toArray();
            } else {
                $response['success']  = 'true';
                $response['total'] = $tab_ac_es_partida_desagregado->count();
                $tab_ac_es_partida_desagregado->skip($start)->take($limit);
                $response['data']  = $tab_ac_es_partida_desagregado->orderby('id', 'ASC')->get()->toArray();
            }

            return Response::json($response, 200);
        } catch (\Illuminate\Database\QueryException $e) {
            return Response::json(array('success' => false, 'message' => utf8_encode($e->getMessage())), 200);
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function procesarDesagregado()
    {

        $ac = Input::get('ac');
        $ae = Input::get('ae');

        $file = Input::file('archivo');

        $validator = Validator::make(
            ['file'      => $file, 'extension' => strtolower($file->getClientOriginalExtension()),],
            ['file'=> 'required', 'extension' => 'required|in:xls,xlsx', ]
        );

        if ($validator->fails()) {
            $data = json_encode(array('success' => false, 'msg' => $validator->getMessageBag()->toArray()));
            $response = Response::make($data);
            $response->header('Content-Type', 'text/html');
            return $response;
        } else {
            try {
                //*************Inicio de Carga Masiva*************//
                $path = Input::file('archivo')->getRealPath();

                $data = Excel::load($path, function ($reader) { })->get();

                //dd($data);

                if(!empty($data) && $data->count()) {
                    foreach ($data as $key => $value) {

                        $insert[] = [
                            'ac' => $ac,
              'ae' => $ae,
                            'pa' => $value->pa,
                            'ge' => $value->ge,
                            'es' => $value->es,
                            'se' => $value->se,
                            'sse' => $value->sse,
              'partida' => $value->pa.$value->ge.$value->es.$value->se.$value->sse,
                            'aplicacion' => $value->aplicacion,
                            'denominacion' => $value->denominacion,
              'monto' => $value->monto
                             ];
                    }

                    //dd($insert);

                    if(!empty($insert)) {
                        DB::beginTransaction();

                        //Actualizar todos los registros a false
                        $borrar_ac_ae_partida = tab_ac_es_partida_desagregado::where('td_tab_ac', '=', $ac)
                        ->where('id_tab_ac_ae_predefinida', '=', $ae)
                        ->delete();

                        try {
                            $i=0;
                            $acumulado=0;

                            $consulta_ac_ae = tab_ac_ae::select('monto')
                            ->where('id_accion_centralizada', '=', $ac)
                            ->where('id_accion', '=', $ae)
                            ->first();

                            foreach ($insert as $key => $valor) {
                                $i++;
                                $validarDetalle = Validator::make($valor, tab_ac_es_partida_desagregado::$validarDesagregado);
                                if ($validarDetalle->fails()) {

                                    DB::rollback();

                                    $mensaje_error = array_merge_recursive($validarDetalle->getMessageBag()->toArray(), array('linea' => 'Ubicado en linea N°: '.$i ));
                                    $data = json_encode(array('success' => false, 'msg' => $mensaje_error));
                                    $response = Response::make($data);
                                    $response->header('Content-Type', 'text/html');
                                    return $response;

                                } else {

                                    $acumulado = $acumulado + floatval($valor['monto']);

                                    $partidaCrear = $valor['pa'].$valor['ge'].$valor['es'].$valor['se'].$valor['sse'];

                                    /*if (tab_partidas::where('id_tab_ejercicio_fiscal', '=', Session::get('ejercicio'))
                                    ->where('co_partida', '=', $partidaCrear)
                                    ->exists()) {

                                    }else{

                                      $tabla = new tab_partidas;
                                      $tabla->id_tab_ejercicio_fiscal = Session::get('ejercicio');
                                      $tabla->co_partida = $partidaCrear;
                                      $tabla->tx_nombre = $valor['denominacion'];
                                      $tabla->ace_mov = TRUE;
                                      $tabla->in_activo = TRUE;
                                      $tabla->save();

                                    }*/

                                    $partida = new tab_ac_es_partida_desagregado();
                                    $partida->td_tab_ac = $valor['ac'];
                                    $partida->id_tab_ac_ae_predefinida = $valor['ae'];
                                    $partida->id_tab_ejercicio_fiscal = Session::get('ejercicio');
                                    $partida->nu_aplicacion = $valor['aplicacion'];
                                    $partida->de_denominacion = $valor['denominacion'];
                                    $partida->co_partida = $partidaCrear;
                                    $partida->mo_partida = floatval($valor['monto']);
                                    $partida->in_activo = true;
                                    $partida->save();

                                }
                            }

                            if($acumulado<>$consulta_ac_ae->monto) {

                                DB::rollback();

                                $mensaje_ae_partida = array(
                                  'in'=>'*El monto de la Accion Especifica, no Coincide con el total de sus partidas. <br>Monto Accion Esp.: '.number_format($consulta_ac_ae->monto, 2, ',', '.').''.'<br>Monto Partidas: '.number_format($acumulado, 2, ',', '.').''.'<br>Diferencia: '.number_format(($consulta_ac_ae->monto - $acumulado), 2, ',', '.').''
                                );

                                $data = json_encode(array('success' => false, 'msg' => $mensaje_ae_partida));
                                $response = Response::make($data);
                                $response->header('Content-Type', 'text/html');
                                return $response;

                            }

                            DB::commit();

                            $data = json_encode(array('success' => true, 'msg' => 'Archivo procesado exitosamente!'));
                            $response = Response::make($data);
                            $response->header('Content-Type', 'text/html');
                            return $response;

                        } catch (\Illuminate\Database\QueryException $e) {
                            DB::rollback();

                            $data = json_encode(array('success' => false, 'msg' => array('ERROR ('.$e->getCode().'):'=> $e->getMessage())));
                            $response = Response::make($data);
                            $response->header('Content-Type', 'text/html');
                            return $response;
                        }
                    }
                } else {

                    $data = json_encode(array('success' => false, 'msg' => array('ERROR (error):'=> 'El Archivo no contiene registros')));
                    $response = Response::make($data);
                    $response->header('Content-Type', 'text/html');
                    return $response;

                }

            } catch (\Exception $e) {
                $data = json_encode(array('success' => false, 'msg' => array('ERROR ('.$e->getCode().'):'=> $e->getMessage())));
                $response = Response::make($data);
                $response->header('Content-Type', 'text/html');
                return $response;
            }
        }
    }

    /**
     * Verifica si el rol actual tiene permiso de escritura en el módulo.
     *
     * @return bool
     */
    private function puedeEditar()
    {
        return !in_array((int) Session::get('rol'), array(12, 13));
    }

    /**
     * Verifica si el rol actual está restringido a su unidad ejecutora.
     *
     * @return bool
     */
    private function esPlanificadorLocal()
    {
        return in_array((int) Session::get('rol'), array(3, 8));
    }

    /**
     * Vista principal del módulo de menú: Partidas Desagregadas (Acciones Centralizadas).
     *
     * @return Response
     */
    public function lista()
    {
        $ejercicio = Session::get('ejercicio');
        if (empty($ejercicio)) {
            $ef = tab_ejercicio_fiscal::orderBy('id', 'DESC')->first();
            $ejercicio = $ef ? $ef->id : date('Y');
        }

        return View::make('ac.ae.desagregado.lista')
            ->with('ejercicio', $ejercicio)
            ->with('puedeEditar', $this->puedeEditar());
    }

    /**
     * Store paginado del listado general de partidas desagregadas con filtros.
     *
     * @return Response
     */
    public function storeListaGeneral()
    {
        try {
            $start     = (int) Input::get('start', 0);
            $limit     = (int) Input::get('limit', 30);
            $variable  = trim((string) Input::get('variable', ''));
            $ejercicio = Input::get('ejercicio', Session::get('ejercicio'));
            $ac        = Input::get('ac', '');
            $ae        = Input::get('ae', '');

            $query = DB::table('public.tab_ac_es_partida_desagregado as d')
                ->join('public.t46_acciones_centralizadas as ac', 'ac.id', '=', 'd.td_tab_ac')
                ->join('mantenimiento.tab_ejecutores as ej', 'ej.id_ejecutor', '=', 'ac.id_ejecutor')
                ->join('mantenimiento.tab_ac_predefinida as acp', 'acp.id', '=', 'ac.id_accion')
                ->join('mantenimiento.tab_ac_ae_predefinida as aep', 'aep.id', '=', 'd.id_tab_ac_ae_predefinida')
                ->leftJoin('public.t47_ac_accion_especifica as ae', function ($join) {
                    $join->on('ae.id_accion_centralizada', '=', 'd.td_tab_ac')
                         ->on('ae.id_accion', '=', 'd.id_tab_ac_ae_predefinida');
                })
                ->leftJoin('mantenimiento.tab_aplicacion as ap', 'ap.co_aplicacion', '=', 'd.nu_aplicacion')
                ->select(
                    'd.id',
                    'd.td_tab_ac',
                    'd.id_tab_ac_ae_predefinida',
                    'd.co_partida',
                    'd.id_tab_ejercicio_fiscal',
                    'd.de_denominacion',
                    'd.nu_aplicacion',
                    'd.mo_partida',
                    'd.in_activo',
                    'ac.id_ejecutor',
                    'ej.tx_ejecutor',
                    'acp.de_nombre as de_ac',
                    'aep.nu_numero as nu_ae',
                    'aep.de_nombre as de_ae',
                    'ap.de_aplicacion',
                    DB::raw("COALESCE(ae.monto, 0) as monto_ae"),
                    DB::raw("'AC' || ac.id_ejecutor || ac.id_ejercicio || lpad(ac.id_accion::text, 5, '0') as codigo_ac")
                );

            if ($ejercicio !== '' && $ejercicio !== null && (int) $ejercicio > 0) {
                $query->where('d.id_tab_ejercicio_fiscal', '=', (int) $ejercicio);
            }

            if ($ac !== '' && $ac !== null && (int) $ac > 0) {
                $query->where('d.td_tab_ac', '=', (int) $ac);
            }

            if ($ae !== '' && $ae !== null && (int) $ae > 0) {
                $query->where('d.id_tab_ac_ae_predefinida', '=', (int) $ae);
            }

            if ($this->esPlanificadorLocal()) {
                $query->where('ac.id_ejecutor', '=', Session::get('ejecutor'));
            }

            if ($variable !== '') {
                $like = '%' . $variable . '%';
                $query->where(function ($q) use ($like) {
                    $q->where(DB::raw("d.co_partida::text"), 'ILIKE', $like)
                      ->orWhere('d.de_denominacion', 'ILIKE', $like)
                      ->orWhere('d.nu_aplicacion', 'ILIKE', $like)
                      ->orWhere('ac.id_ejecutor', 'ILIKE', $like)
                      ->orWhere('ej.tx_ejecutor', 'ILIKE', $like)
                      ->orWhere('aep.de_nombre', 'ILIKE', $like)
                      ->orWhere(DB::raw("'AC' || ac.id_ejecutor || ac.id_ejercicio || lpad(ac.id_accion::text, 5, '0')"), 'ILIKE', $like);
                });
            }

            $queryCount = clone $query;
            $total = $queryCount->count();

            $querySum = clone $query;
            $totalMonto = (float) $querySum->sum('d.mo_partida');

            $montoAe = null;
            if ($ac !== '' && (int) $ac > 0 && $ae !== '' && (int) $ae > 0) {
                $aeRow = DB::table('public.t47_ac_accion_especifica')
                    ->select('monto')
                    ->where('id_accion_centralizada', '=', (int) $ac)
                    ->where('id_accion', '=', (int) $ae)
                    ->first();
                if ($aeRow) {
                    $montoAe = (float) $aeRow->monto;
                }
            }

            $rows = $query
                ->orderBy('ac.id_ejecutor', 'ASC')
                ->orderBy('d.td_tab_ac', 'ASC')
                ->orderBy('aep.nu_numero', 'ASC')
                ->orderBy('d.co_partida', 'ASC')
                ->orderBy('d.id', 'ASC')
                ->skip($start)
                ->take($limit)
                ->get();

            $data = array();
            foreach ($rows as $row) {
                $data[] = (array) $row;
            }

            return Response::json(array(
                'success' => true,
                'total'   => $total,
                'data'    => $data,
                'resumen' => array(
                    'total_monto' => $totalMonto,
                    'monto_ae'    => $montoAe,
                    'diferencia'  => ($montoAe !== null) ? ($montoAe - $totalMonto) : null
                )
            ), 200);
        } catch (\Illuminate\Database\QueryException $e) {
            return Response::json(array('success' => false, 'message' => utf8_encode($e->getMessage())), 200);
        }
    }

    /**
     * Combo de Acciones Centralizadas filtradas por ejercicio fiscal.
     *
     * @return Response
     */
    public function comboAc()
    {
        try {
            $ejercicio = Input::get('ejercicio', Session::get('ejercicio'));

            $query = DB::table('public.t46_acciones_centralizadas as ac')
                ->join('mantenimiento.tab_ejecutores as ej', 'ej.id_ejecutor', '=', 'ac.id_ejecutor')
                ->join('mantenimiento.tab_ac_predefinida as acp', 'acp.id', '=', 'ac.id_accion')
                ->select(
                    'ac.id',
                    'ac.id_ejercicio',
                    'ac.id_ejecutor',
                    'ej.tx_ejecutor',
                    'acp.de_nombre',
                    'ac.monto',
                    DB::raw("'AC' || ac.id_ejecutor || ac.id_ejercicio || lpad(ac.id_accion::text, 5, '0') as codigo"),
                    DB::raw("'AC' || ac.id_ejecutor || ac.id_ejercicio || lpad(ac.id_accion::text, 5, '0') || ' - ' || trim(ac.id_ejecutor) || ' ' || trim(ej.tx_ejecutor) || ' (' || trim(acp.de_nombre) || ')' as de_combo")
                )
                ->where('ac.edo_reg', '=', true);

            if ($ejercicio !== '' && $ejercicio !== null && (int) $ejercicio > 0) {
                $query->where('ac.id_ejercicio', '=', (int) $ejercicio);
            }

            if ($this->esPlanificadorLocal()) {
                $query->where('ac.id_ejecutor', '=', Session::get('ejecutor'));
            }

            $rows = $query->orderBy('ac.id_ejecutor', 'ASC')->orderBy('ac.id_accion', 'ASC')->get();
            $data = array();
            foreach ($rows as $r) {
                $data[] = (array) $r;
            }

            return Response::json(array('success' => true, 'data' => $data), 200);
        } catch (\Illuminate\Database\QueryException $e) {
            return Response::json(array('success' => false, 'message' => utf8_encode($e->getMessage())), 200);
        }
    }

    /**
     * Combo de Acciones Específicas de una Acción Centralizada.
     *
     * @return Response
     */
    public function comboAe()
    {
        try {
            $ac = (int) Input::get('ac', 0);
            if ($ac <= 0) {
                return Response::json(array('success' => true, 'data' => array()), 200);
            }

            $rows = DB::table('public.t47_ac_accion_especifica as ae')
                ->join('mantenimiento.tab_ac_ae_predefinida as aep', 'aep.id', '=', 'ae.id_accion')
                ->select(
                    'ae.id_accion as id',
                    'aep.nu_numero',
                    'aep.de_nombre',
                    'ae.monto',
                    DB::raw("lpad(aep.nu_numero::text, 2, '0') || ' - ' || trim(aep.de_nombre) as de_combo")
                )
                ->where('ae.id_accion_centralizada', '=', $ac)
                ->where('ae.edo_reg', '=', true)
                ->orderBy('aep.nu_numero', 'ASC')
                ->get();

            $data = array();
            foreach ($rows as $r) {
                $data[] = (array) $r;
            }

            return Response::json(array('success' => true, 'data' => $data), 200);
        } catch (\Illuminate\Database\QueryException $e) {
            return Response::json(array('success' => false, 'message' => utf8_encode($e->getMessage())), 200);
        }
    }

    /**
     * Combo de Aplicaciones activas.
     *
     * @return Response
     */
    public function comboAplicacion()
    {
        try {
            $rows = tab_aplicacion::select(
                'co_aplicacion',
                'de_aplicacion',
                DB::raw("trim(co_aplicacion) || ' - ' || trim(de_aplicacion) as de_combo")
            )
            ->where('in_activo', '=', true)
            ->orderBy('co_aplicacion', 'ASC')
            ->get()
            ->toArray();

            return Response::json(array('success' => true, 'data' => $rows), 200);
        } catch (\Illuminate\Database\QueryException $e) {
            return Response::json(array('success' => false, 'message' => utf8_encode($e->getMessage())), 200);
        }
    }

    /**
     * Busca la denominación de una partida en mantenimiento.tab_partidas
     * (por código exacto o por sus primeros 9 dígitos).
     *
     * @return Response
     */
    public function buscarPartida()
    {
        $codigo    = preg_replace('/\D/', '', (string) Input::get('co_partida', ''));
        $ejercicio = (int) Input::get('id_tab_ejercicio_fiscal', Session::get('ejercicio'));

        if (strlen($codigo) < 3) {
            return Response::json(array(
                'success' => false,
                'msg'     => 'Ingrese al menos 3 dígitos de la partida para buscar.'
            ), 200);
        }

        $partida = tab_partidas::select('co_partida', 'tx_nombre')
            ->where('id_tab_ejercicio_fiscal', '=', $ejercicio)
            ->where('co_partida', '=', $codigo)
            ->first();

        if (!$partida && strlen($codigo) > 9) {
            $codigoBase = substr($codigo, 0, 9);
            $partida = tab_partidas::select('co_partida', 'tx_nombre')
                ->where('id_tab_ejercicio_fiscal', '=', $ejercicio)
                ->where('co_partida', '=', $codigoBase)
                ->first();
        }

        if (!$partida && strlen($codigo) > 7) {
            $codigoBase7 = substr($codigo, 0, 7);
            $partida = tab_partidas::select('co_partida', 'tx_nombre')
                ->where('id_tab_ejercicio_fiscal', '=', $ejercicio)
                ->where('co_partida', '=', $codigoBase7)
                ->first();
        }

        if (!$partida) {
            return Response::json(array(
                'success' => false,
                'msg'     => 'No se encontró la partida ' . $codigo . ' en el catálogo del ejercicio ' . $ejercicio . '. Puede escribir la denominación manualmente.'
            ), 200);
        }

        return Response::json(array(
            'success' => true,
            'data'    => $partida->toArray()
        ), 200);
    }

    /**
     * Formulario para crear una nueva partida desagregada.
     *
     * @return Response
     */
    public function nuevo()
    {
        $ejercicio = Input::get('ejercicio', Session::get('ejercicio'));
        $ac        = Input::get('ac', '');
        $ae        = Input::get('ae', '');

        $data = json_encode(array(
            'id'                       => '',
            'id_tab_ejercicio_fiscal'  => $ejercicio,
            'td_tab_ac'                => $ac,
            'id_tab_ac_ae_predefinida' => $ae,
            'co_partida'               => '',
            'de_denominacion'          => '',
            'nu_aplicacion'            => '',
            'mo_partida'               => '',
            'in_activo'                => true
        ));

        return View::make('ac.ae.desagregado.editar')
            ->with('data', $data)
            ->with('registroId', '');
    }

    /**
     * Formulario para editar una partida desagregada existente.
     *
     * @param  int  $id
     * @return Response
     */
    public function editar($id)
    {
        $registro = tab_ac_es_partida_desagregado::select(
            'id',
            'td_tab_ac',
            'id_tab_ac_ae_predefinida',
            'co_partida',
            'id_tab_ejercicio_fiscal',
            'de_denominacion',
            'nu_aplicacion',
            'mo_partida',
            'in_activo'
        )
        ->where('id', '=', (int) $id)
        ->first();

        $data = $registro ? json_encode($registro->toArray()) : json_encode(array('id' => ''));

        return View::make('ac.ae.desagregado.editar')
            ->with('data', $data)
            ->with('registroId', $registro ? $registro->id : '');
    }

    /**
     * Guarda (crea o actualiza) un registro individual en tab_ac_es_partida_desagregado.
     *
     * @param  int|null  $id
     * @return Response
     */
    public function guardar($id = null)
    {
        if (!$this->puedeEditar()) {
            return Response::json(array(
                'success' => false,
                'msg'     => array('permiso' => 'Su rol no tiene permisos para modificar partidas desagregadas.')
            ), 200);
        }

        $input = array(
            'id_tab_ejercicio_fiscal'  => Input::get('id_tab_ejercicio_fiscal'),
            'td_tab_ac'                => Input::get('td_tab_ac'),
            'id_tab_ac_ae_predefinida' => Input::get('id_tab_ac_ae_predefinida'),
            'co_partida'               => preg_replace('/\D/', '', (string) Input::get('co_partida', '')),
            'de_denominacion'          => trim((string) Input::get('de_denominacion', '')),
            'nu_aplicacion'            => trim((string) Input::get('nu_aplicacion', '')),
            'mo_partida'               => str_replace(',', '.', (string) Input::get('mo_partida', '0'))
        );

        $rules = ($id !== '' && $id !== null)
            ? tab_ac_es_partida_desagregado::$validarEditar
            : tab_ac_es_partida_desagregado::$validarCrear;

        $messages = array(
            'id_tab_ejercicio_fiscal.required'  => 'Debe seleccionar el Ejercicio Fiscal.',
            'td_tab_ac.required'                => 'Debe seleccionar la Acción Centralizada.',
            'td_tab_ac.exists'                  => 'La Acción Centralizada seleccionada no existe.',
            'id_tab_ac_ae_predefinida.required' => 'Debe seleccionar la Acción Específica.',
            'co_partida.required'               => 'Debe indicar el código de la partida desagregada.',
            'co_partida.digits_between'         => 'El código de partida debe tener entre 9 y 15 dígitos numéricos.',
            'de_denominacion.required'          => 'Debe indicar la denominación de la partida.',
            'mo_partida.required'               => 'Debe indicar el monto de la partida.',
            'mo_partida.numeric'                => 'El monto debe ser un valor numérico válido.',
            'mo_partida.min'                    => 'El monto no puede ser negativo.'
        );

        $validator = Validator::make($input, $rules, $messages);
        if ($validator->fails()) {
            return Response::json(array(
                'success' => false,
                'msg'     => $validator->getMessageBag()->toArray()
            ), 200);
        }

        // Verificar que la Acción Específica pertenece a la AC seleccionada
        $aeExiste = DB::table('public.t47_ac_accion_especifica')
            ->where('id_accion_centralizada', '=', (int) $input['td_tab_ac'])
            ->where('id_accion', '=', (int) $input['id_tab_ac_ae_predefinida'])
            ->where('edo_reg', '=', true)
            ->exists();

        if (!$aeExiste) {
            return Response::json(array(
                'success' => false,
                'msg'     => array('ae' => 'La Acción Específica seleccionada no corresponde a la Acción Centralizada indicada.')
            ), 200);
        }

        // Si es planificador local, verificar que la AC pertenece a su unidad ejecutora
        if ($this->esPlanificadorLocal()) {
            $acPropia = DB::table('public.t46_acciones_centralizadas')
                ->where('id', '=', (int) $input['td_tab_ac'])
                ->where('id_ejecutor', '=', Session::get('ejecutor'))
                ->exists();
            if (!$acPropia) {
                return Response::json(array(
                    'success' => false,
                    'msg'     => array('ac' => 'No tiene permiso para registrar partidas en otra Unidad Ejecutora.')
                ), 200);
            }
        }

        DB::beginTransaction();
        try {
            $inActivo = Input::get('in_activo');
            $activoBool = ($inActivo === null || $inActivo === '' || $inActivo === 'on' || $inActivo === 'true' || $inActivo === true || $inActivo === '1' || $inActivo === 1);
            if ($id !== '' && $id !== null) {
                $tabla = tab_ac_es_partida_desagregado::find((int) $id);
                if (!$tabla) {
                    DB::rollback();
                    return Response::json(array(
                        'success' => false,
                        'msg'     => array('id' => 'No se encontró el registro especificado.')
                    ), 200);
                }
                $activoBool = Input::has('in_activo') ? true : false;
                $mensaje = 'Partida desagregada actualizada con éxito.';
            } else {
                $tabla = new tab_ac_es_partida_desagregado();
                $activoBool = true;
                $mensaje = 'Partida desagregada registrada con éxito.';
            }

            $tabla->id_tab_ejercicio_fiscal  = (int) $input['id_tab_ejercicio_fiscal'];
            $tabla->td_tab_ac                = (int) $input['td_tab_ac'];
            $tabla->id_tab_ac_ae_predefinida = (int) $input['id_tab_ac_ae_predefinida'];
            $tabla->co_partida               = $input['co_partida'];
            $tabla->de_denominacion          = $input['de_denominacion'];
            $tabla->nu_aplicacion            = ($input['nu_aplicacion'] !== '') ? $input['nu_aplicacion'] : null;
            $tabla->mo_partida               = floatval($input['mo_partida']);
            $tabla->in_activo                = $activoBool;
            $tabla->save();

            DB::commit();

            return Response::json(array(
                'success' => true,
                'msg'     => $mensaje,
                'id'      => $tabla->id
            ), 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollback();
            return Response::json(array(
                'success' => false,
                'msg'     => array('ERROR (' . $e->getCode() . '):' => $e->getMessage())
            ), 200);
        }
    }

    /**
     * Elimina un registro de tab_ac_es_partida_desagregado.
     *
     * @return Response
     */
    public function eliminar()
    {
        if (!$this->puedeEditar()) {
            return Response::json(array(
                'success' => 'false',
                'msg'     => 'Su rol no tiene permisos para eliminar partidas desagregadas.'
            ), 200);
        }

        DB::beginTransaction();
        try {
            $id = (int) Input::get('id', 0);
            $tabla = tab_ac_es_partida_desagregado::find($id);
            if (!$tabla) {
                DB::rollback();
                return Response::json(array(
                    'success' => 'false',
                    'msg'     => 'Registro no encontrado.'
                ), 200);
            }

            if ($this->esPlanificadorLocal()) {
                $acPropia = DB::table('public.t46_acciones_centralizadas')
                    ->where('id', '=', $tabla->td_tab_ac)
                    ->where('id_ejecutor', '=', Session::get('ejecutor'))
                    ->exists();
                if (!$acPropia) {
                    DB::rollback();
                    return Response::json(array(
                        'success' => 'false',
                        'msg'     => 'No tiene permiso para eliminar partidas de otra Unidad Ejecutora.'
                    ), 200);
                }
            }

            $tabla->delete();
            DB::commit();

            return Response::json(array(
                'success' => 'true',
                'msg'     => 'Partida desagregada eliminada con éxito.'
            ), 200);
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollback();
            return Response::json(array(
                'success' => 'false',
                'msg'     => 'ERROR (' . $e->getCode() . '): ' . $e->getMessage()
            ), 200);
        }
    }

    /**
     * Muestra la ventana de Carga Masiva por Excel usando el ejercicio fiscal activo del sistema.
     *
     * @return Response
     */
    public function cargaMasiva()
    {
        $ejercicio = Session::get('ejercicio');
        if (empty($ejercicio)) {
            $ef = tab_ejercicio_fiscal::orderBy('id', 'DESC')->first();
            $ejercicio = $ef ? $ef->id : date('Y');
        }

        $data = json_encode(array(
            'id_tab_ejercicio_fiscal' => $ejercicio
        ));

        return View::make('ac.ae.desagregado.cargar')->with('data', $data);
    }

    /**
     * Convierte letras de columna de Excel (A, B, ..., Z, AA, ...) a índice base 0.
     *
     * @param  string  $letters
     * @return int
     */
    private function colLettersToIndex($letters)
    {
        $letters = strtoupper((string) $letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return $index - 1;
    }

    /**
     * Parsea un monto numérico desde Excel soportando floats, formato 12,776,520.00 y 12.776.520,00.
     *
     * @param  mixed  $raw
     * @return float|null
     */
    private function parseMonto($raw)
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }

        $clean = preg_replace('/[^0-9.,-]/', '', $str);
        if ($clean === '' || $clean === '-' || $clean === '.' || $clean === ',') {
            return null;
        }

        $hasComma = (strpos($clean, ',') !== false);
        $hasDot   = (strpos($clean, '.') !== false);

        if ($hasComma && $hasDot) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                // Formato europeo/venezolano: 12.776.520,00
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // Formato inglés: 12,776,520.00
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($hasComma) {
            if (preg_match('/^-?\d{1,3}(,\d{3})+$/', $clean)) {
                $clean = str_replace(',', '', $clean);
            } else {
                $clean = str_replace(',', '.', $clean);
            }
        } elseif ($hasDot) {
            if (preg_match('/^-?\d{1,3}(\.\d{3}){2,}$/', $clean)) {
                $clean = str_replace('.', '', $clean);
            }
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    /**
     * Lee la primera hoja de un archivo .xlsx usando PclZip + SimpleXML sin depender
     * de la extensión ZipArchive de PHP (compatible con PHP 5.6 y PHP 7.4).
     *
     * @param  string  $filePath
     * @return array
     * @throws \Exception
     */
    private function leerXlsxConPclZip($filePath)
    {
        if (!class_exists('PclZip')) {
            $pclZipPath = base_path('vendor/phpoffice/phpexcel/Classes/PHPExcel/Shared/PCLZip/pclzip.lib.php');
            if (!file_exists($pclZipPath)) {
                throw new \Exception('No se encontró la librería PclZip para leer archivos .xlsx.');
            }
            require_once $pclZipPath;
        }

        $zip = new \PclZip($filePath);
        $list = $zip->listContent();
        if (!is_array($list) || empty($list)) {
            throw new \Exception('No se pudo abrir el archivo .xlsx (archivo corrupto o formato inválido).');
        }

        // Mapa case-insensitive de rutas internas dentro del ZIP
        $entriesByLower = array();
        foreach ($list as $entry) {
            if (!empty($entry['filename'])) {
                $entriesByLower[strtolower(ltrim($entry['filename'], '/'))] = $entry['filename'];
            }
        }

        $extractEntry = function ($targetPath) use ($zip, $entriesByLower) {
            $key = strtolower(ltrim($targetPath, '/'));
            if (!isset($entriesByLower[$key])) {
                return null;
            }
            $res = $zip->extract(PCLZIP_OPT_BY_NAME, $entriesByLower[$key], PCLZIP_OPT_EXTRACT_AS_STRING);
            if (!is_array($res) || empty($res) || !isset($res[0]['content'])) {
                return null;
            }
            return $res[0]['content'];
        };

        // 1. Leer tabla de cadenas compartidas (xl/sharedStrings.xml)
        $sharedStrings = array();
        $ssXmlStr = $extractEntry('xl/sharedStrings.xml');
        if ($ssXmlStr !== null && $ssXmlStr !== '') {
            $prevXmlErrors = libxml_use_internal_errors(true);
            $ssXml = simplexml_load_string($ssXmlStr);
            libxml_clear_errors();
            libxml_use_internal_errors($prevXmlErrors);

            if ($ssXml !== false) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $txt = '';
                        foreach ($si->r as $run) {
                            if (isset($run->t)) {
                                $txt .= (string) $run->t;
                            }
                        }
                        $sharedStrings[] = $txt;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Determinar la ruta XML de la primera hoja
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $wbXmlStr = $extractEntry('xl/workbook.xml');
        $relsXmlStr = $extractEntry('xl/_rels/workbook.xml.rels');

        if ($wbXmlStr !== null && $relsXmlStr !== null) {
            $prevXmlErrors = libxml_use_internal_errors(true);
            $wbXml = simplexml_load_string($wbXmlStr);
            $relsXml = simplexml_load_string($relsXmlStr);
            libxml_clear_errors();
            libxml_use_internal_errors($prevXmlErrors);

            if ($wbXml !== false && $relsXml !== false && isset($wbXml->sheets->sheet[0])) {
                $firstSheet = $wbXml->sheets->sheet[0];
                $rAttrs = $firstSheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = isset($rAttrs['id']) ? (string) $rAttrs['id'] : '';

                if ($rId !== '') {
                    foreach ($relsXml->Relationship as $rel) {
                        if ((string) $rel['Id'] === $rId) {
                            $target = ltrim((string) $rel['Target'], '/');
                            if (stripos($target, 'xl/') !== 0) {
                                $target = 'xl/' . $target;
                            }
                            $sheetPath = $target;
                            break;
                        }
                    }
                }
            }
        }

        $sheetXmlStr = $extractEntry($sheetPath);
        if ($sheetXmlStr === null || $sheetXmlStr === '') {
            // Fallback: primera hoja disponible bajo xl/worksheets/
            foreach ($entriesByLower as $lowerPath => $realPath) {
                if (strpos($lowerPath, 'xl/worksheets/sheet') === 0 && substr($lowerPath, -4) === '.xml') {
                    $sheetXmlStr = $extractEntry($realPath);
                    if ($sheetXmlStr !== null && $sheetXmlStr !== '') {
                        break;
                    }
                }
            }
        }

        if ($sheetXmlStr === null || $sheetXmlStr === '') {
            throw new \Exception('No se pudo encontrar la hoja de datos dentro del archivo .xlsx.');
        }

        $prevXmlErrors = libxml_use_internal_errors(true);
        $sheetXml = simplexml_load_string($sheetXmlStr);
        libxml_clear_errors();
        libxml_use_internal_errors($prevXmlErrors);

        if ($sheetXml === false || !isset($sheetXml->sheetData)) {
            throw new \Exception('La hoja principal del archivo .xlsx no tiene un formato XML válido.');
        }

        $rows = array();
        $maxCol = 0;

        foreach ($sheetXml->sheetData->row as $rowNode) {
            $excelRowNum = isset($rowNode['r']) ? (int) $rowNode['r'] : (count($rows) + 1);
            $cells = array();
            $nextCol = 0;

            foreach ($rowNode->c as $cell) {
                $ref = isset($cell['r']) ? (string) $cell['r'] : '';
                if ($ref !== '' && preg_match('/^([A-Z]+)/i', $ref, $m)) {
                    $colIdx = $this->colLettersToIndex($m[1]);
                } else {
                    $colIdx = $nextCol;
                }
                $nextCol = $colIdx + 1;
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = isset($cell['t']) ? (string) $cell['t'] : '';
                $val = '';
                if ($type === 's') {
                    $idx = isset($cell->v) ? (int) $cell->v : -1;
                    $val = isset($sharedStrings[$idx]) ? $sharedStrings[$idx] : '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $val = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            if (isset($run->t)) {
                                $val .= (string) $run->t;
                            }
                        }
                    }
                } elseif ($type === 'b') {
                    $val = (isset($cell->v) && (string) $cell->v === '1') ? '1' : '0';
                } else {
                    $val = isset($cell->v) ? (string) $cell->v : '';
                }

                $cells[$colIdx] = $val;
            }

            $rows[] = array(
                'excel_row' => $excelRowNum,
                'cells'     => $cells
            );
        }

        // Normalizar todas las filas al mismo ancho de columnas
        for ($i = 0; $i < count($rows); $i++) {
            $normalized = array();
            for ($c = 0; $c <= $maxCol; $c++) {
                $normalized[$c] = isset($rows[$i]['cells'][$c]) ? $rows[$i]['cells'][$c] : '';
            }
            $rows[$i]['cells'] = $normalized;
        }

        return $rows;
    }

    /**
     * Lee las filas de la primera hoja de un archivo Excel (.xls o .xlsx) detectando
     * el formato real por firma binaria para evitar invocar PHPExcel_Reader_Excel2007
     * (que requiere ZipArchive) sobre archivos .xls o en entornos sin php-zip.
     *
     * @param  string  $filePath
     * @param  string  $ext
     * @return array
     * @throws \Exception
     */
    private function leerFilasExcel($filePath, $ext)
    {
        $magic = @file_get_contents($filePath, false, null, 0, 4);
        $esZip = ($magic !== false && substr($magic, 0, 4) === "PK\x03\x04");
        $esOle = ($magic !== false && substr($magic, 0, 4) === "\xD0\xCF\x11\xE0");

        if ($esZip || (!$esOle && $ext === 'xlsx')) {
            return $this->leerXlsxConPclZip($filePath);
        }

        // Archivo binario .xls (BIFF8): usar directamente PHPExcel_Reader_Excel5 sin pasar por Excel2007
        $reader = PHPExcel_IOFactory::createReader('Excel5');
        $reader->setReadDataOnly(true);
        $objPHPExcel = $reader->load($filePath);
        $sheet       = $objPHPExcel->getSheet(0);
        $highestRow  = $sheet->getHighestRow();
        $highestCol  = $sheet->getHighestColumn();
        $rawRows     = $sheet->rangeToArray('A1:' . $highestCol . $highestRow, null, true, false);

        $rows = array();
        for ($i = 0; $i < count($rawRows); $i++) {
            $rows[] = array(
                'excel_row' => $i + 1,
                'cells'     => $rawRows[$i]
            );
        }
        return $rows;
    }

    /**
     * Construye una respuesta JSON segura para envíos de formularios con fileUpload:true en ExtJS 3.
     * Envuelve el JSON en <textarea> (soporte nativo de Ext.data.Connection.doFormUpload)
     * para evitar que el navegador parsee etiquetas HTML (<b>, <br>, etc.) en doc.body.innerHTML
     * y corrompa el JSON.
     *
     * @param  array  $payload
     * @return \Illuminate\Http\Response
     */
    private function respuestaIframeJson(array $payload)
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $body = '<textarea>' . htmlspecialchars($json, ENT_NOQUOTES, 'UTF-8') . '</textarea>';
        $resp = Response::make($body, 200);
        $resp->header('Content-Type', 'text/html; charset=utf-8');
        return $resp;
    }

    /**
     * Procesa la carga masiva desde archivo Excel (.xls / .xlsx) sin bloquear por
     * diferencia con el monto de la Acción Específica.
     * Utiliza el año fiscal seleccionado en el sistema (Session::get('ejercicio')).
     *
     * @return Response
     */
    public function procesarCargaMasiva()
    {
        if (!$this->puedeEditar()) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('permiso' => 'Su rol no tiene permisos para cargar partidas desagregadas.')
            ));
        }

        $ejercicio     = (int) Session::get('ejercicio');
        if ($ejercicio <= 0) {
            $ejercicio = (int) Input::get('id_tab_ejercicio_fiscal', 0);
        }
        $acForm        = (int) Input::get('td_tab_ac', 0);
        $aeForm        = (int) Input::get('id_tab_ac_ae_predefinida', 0);
        $reemplazar    = Input::has('reemplazar');
        $soloDilig     = Input::has('solo_diligenciadas');
        $file          = Input::file('archivo');

        if ($ejercicio <= 0) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('ejercicio' => 'Debe seleccionar el Ejercicio Fiscal.')
            ));
        }

        if (!$file) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('archivo' => 'Debe seleccionar un archivo Excel (.xls o .xlsx).')
            ));
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, array('xls', 'xlsx'))) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('extension' => 'Formato no permitido. Solo se aceptan archivos .xls o .xlsx.')
            ));
        }

        try {
            @set_time_limit(180);
            $prevReporting = error_reporting();
            error_reporting($prevReporting & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_NOTICE & ~E_WARNING);
            set_error_handler(function ($errno, $errstr) {
                if ($errno === E_DEPRECATED || $errno === E_USER_DEPRECATED || $errno === E_NOTICE || $errno === E_WARNING) {
                    return true;
                }
                return false;
            });

            try {
                $rows = $this->leerFilasExcel($file->getRealPath(), $ext);
            } finally {
                restore_error_handler();
                error_reporting($prevReporting);
            }

            if (count($rows) < 2) {
                return $this->respuestaIframeJson(array(
                    'success' => false,
                    'msg'     => array('archivo' => 'El archivo Excel no contiene filas de datos.')
                ));
            }

            // Mapear encabezados (normalizados a minúsculas sin acentos ni espacios)
            $headers = array();
            foreach ($rows[0]['cells'] as $colIdx => $colVal) {
                $norm = strtolower(trim((string) $colVal));
                $norm = str_replace(
                    array('á', 'é', 'í', 'ó', 'ú', 'ñ', 'Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ', ' '),
                    array('a', 'e', 'i', 'o', 'u', 'n', 'a', 'e', 'i', 'o', 'u', 'n', '_'),
                    $norm
                );
                if ($norm !== '') {
                    $headers[$norm] = $colIdx;
                }
            }

            $getCol = function ($cells, $names) use ($headers) {
                foreach ($names as $n) {
                    if (isset($headers[$n]) && isset($cells[$headers[$n]])) {
                        return trim((string) $cells[$headers[$n]]);
                    }
                }
                return '';
            };

            $getColRaw = function ($cells, $names) use ($headers) {
                foreach ($names as $n) {
                    if (isset($headers[$n]) && isset($cells[$headers[$n]])) {
                        return $cells[$headers[$n]];
                    }
                }
                return '';
            };

            $tieneColAcAe = (isset($headers['id_accion_centralizada']) || isset($headers['id_ac']) || isset($headers['td_tab_ac']))
                         && (isset($headers['id_accion']) || isset($headers['id_ae']) || isset($headers['id_tab_ac_ae_predefinida']));

            if (!$tieneColAcAe && ($acForm <= 0 || $aeForm <= 0)) {
                return $this->respuestaIframeJson(array(
                    'success' => false,
                    'msg'     => array('seleccion' => 'El archivo no contiene las columnas id_accion_centralizada e id_accion. Descargue el Catálogo Excel (t54) y conserve esas columnas.')
                ));
            }

            // Cargar mapa de pares válidos (AC, AE) del ejercicio (y ejecutor si aplica)
            $validQuery = DB::table('public.t47_ac_accion_especifica as ae')
                ->join('public.t46_acciones_centralizadas as ac', 'ac.id', '=', 'ae.id_accion_centralizada')
                ->select('ae.id_accion_centralizada', 'ae.id_accion', 'ae.monto')
                ->where('ac.id_ejercicio', '=', $ejercicio)
                ->where('ac.edo_reg', '=', true)
                ->where('ae.edo_reg', '=', true);

            if ($this->esPlanificadorLocal()) {
                $validQuery->where('ac.id_ejecutor', '=', Session::get('ejecutor'));
            }

            $validPairs = array();
            foreach ($validQuery->get() as $vp) {
                $validPairs[$vp->id_accion_centralizada . ':' . $vp->id_accion] = (float) $vp->monto;
            }

            // Precargar catálogo de denominaciones de mantenimiento.tab_partidas para autocompletar celdas vacías o con fórmula
            $partidasMap = array();
            $partidasRows = DB::table('mantenimiento.tab_partidas')
                ->select('co_partida', 'tx_nombre')
                ->where('id_tab_ejercicio_fiscal', '=', $ejercicio)
                ->get();
            foreach ($partidasRows as $pr) {
                $cpKey = preg_replace('/\D/', '', (string) $pr->co_partida);
                $txNom = trim(preg_replace('/\s+/', ' ', (string) $pr->tx_nombre));
                if ($cpKey !== '' && $txNom !== '') {
                    $partidasMap[$cpKey] = $txNom;
                }
            }

            $registros = array();
            $paresIncluidos = array();
            $omitidasSinDiligenciar = 0;

            for ($r = 1; $r < count($rows); $r++) {
                $excelRow = $rows[$r]['excel_row'];
                $row      = $rows[$r]['cells'];

                $acRowRaw = $getCol($row, array('id_accion_centralizada', 'id_ac', 'td_tab_ac'));
                $aeRowRaw = $getCol($row, array('id_accion', 'id_ae', 'id_tab_ac_ae_predefinida'));
                $acRow = ($acRowRaw !== '') ? (int) $acRowRaw : $acForm;
                $aeRow = ($aeRowRaw !== '') ? (int) $aeRowRaw : $aeForm;

                $sseRaw = preg_replace('/\D/', '', $getCol($row, array('sse', 'numero_desagregado', 'desagregado', 'sub_especifica')));
                $aplicacion = $getCol($row, array('aplicacion', 'nu_aplicacion', 'co_aplicacion', 'cod_aplicacion', 'nro_aplicacion', 'codigo_aplicacion', 'apliacacion'));

                // Conservar SSE de 3 o más dígitos (ej: 0000..1072) y completar con ceros a la izquierda si tiene 1-2 dígitos
                $sseFormateado = ($sseRaw !== '')
                    ? (strlen($sseRaw) < 3 ? str_pad($sseRaw, 3, '0', STR_PAD_LEFT) : $sseRaw)
                    : '000';

                $partidaUnica = preg_replace('/\D/', '', $getCol($row, array('co_partida', 'partida')));
                if ($partidaUnica !== '' && strlen($partidaUnica) >= 9) {
                    if (strlen($partidaUnica) === 9) {
                        $coPartida = $partidaUnica . $sseFormateado;
                    } else {
                        $coPartida = $partidaUnica;
                    }
                } else {
                    $rawPa = preg_replace('/\D/', '', $getCol($row, array('pa')));
                    $rawGe = preg_replace('/\D/', '', $getCol($row, array('ge')));
                    $rawEs = preg_replace('/\D/', '', $getCol($row, array('es')));
                    $rawSe = preg_replace('/\D/', '', $getCol($row, array('se')));
                    if ($rawPa === '' && $rawGe === '' && $rawEs === '') {
                        continue; // fila vacía
                    }
                    $pa = str_pad($rawPa, 3, '0', STR_PAD_LEFT);
                    $ge = str_pad($rawGe, 2, '0', STR_PAD_LEFT);
                    $es = str_pad($rawEs, 2, '0', STR_PAD_LEFT);
                    $se = str_pad($rawSe, 2, '0', STR_PAD_LEFT);
                    $coPartida = $pa . $ge . $es . $se . $sseFormateado;
                }

                $denominacion = trim(preg_replace('/[\r\n]+/', ' ', $getCol($row, array('denominacion', 'de_denominacion', 'descripcion'))));
                $montoRaw     = $getColRaw($row, array('monto', 'mo_partida'));
                $montoVal     = $this->parseMonto($montoRaw);

                if ($coPartida === '' && $denominacion === '' && $montoVal === null) {
                    continue;
                }

                if ($soloDilig && $aplicacion === '' && $sseRaw === '') {
                    $omitidasSinDiligenciar++;
                    continue;
                }

                $pairKey = $acRow . ':' . $aeRow;
                if (!isset($validPairs[$pairKey])) {
                    return $this->respuestaIframeJson(array(
                        'success' => false,
                        'msg'     => array('linea' => 'Fila ' . $excelRow . ': la Acción Centralizada (' . $acRow . ') y Acción Específica (' . $aeRow . ') no corresponden al ejercicio ' . $ejercicio . ' o a su Unidad Ejecutora.')
                    ));
                }

                if (strlen($coPartida) < 9 || strlen($coPartida) > 15) {
                    return $this->respuestaIframeJson(array(
                        'success' => false,
                        'msg'     => array('linea' => 'Fila ' . $excelRow . ': código de partida inválido (' . $coPartida . '). Debe tener entre 9 y 15 dígitos.')
                    ));
                }

                // Completar denominación si viene vacía o con fórmula sin evaluar (ej. =+UPPER(...)) desde el catálogo de partidas
                if ($denominacion === '' || substr($denominacion, 0, 1) === '=') {
                    $base9 = substr($coPartida, 0, 9);
                    $base7 = substr($coPartida, 0, 7);
                    if (isset($partidasMap[$coPartida])) {
                        $denominacion = $partidasMap[$coPartida];
                    } elseif (isset($partidasMap[$base9])) {
                        $denominacion = $partidasMap[$base9];
                    } elseif (isset($partidasMap[$base7])) {
                        $denominacion = $partidasMap[$base7];
                    } else {
                        $denominacion = 'PARTIDA ' . $coPartida;
                    }
                }

                if ($montoVal === null || $montoVal < 0) {
                    return $this->respuestaIframeJson(array(
                        'success' => false,
                        'msg'     => array('linea' => 'Fila ' . $excelRow . ': el monto debe ser numérico y mayor o igual a 0.')
                    ));
                }

                $paresIncluidos[$pairKey] = array('ac' => $acRow, 'ae' => $aeRow);
                $registros[] = array(
                    'td_tab_ac'                => $acRow,
                    'id_tab_ac_ae_predefinida' => $aeRow,
                    'id_tab_ejercicio_fiscal'  => $ejercicio,
                    'co_partida'               => $coPartida,
                    'de_denominacion'          => $denominacion,
                    'nu_aplicacion'            => ($aplicacion !== '') ? $aplicacion : null,
                    'mo_partida'               => $montoVal,
                    'in_activo'                => true
                );
            }

            if (empty($registros)) {
                $msgVacio = $soloDilig
                    ? 'No se encontraron filas con Aplicación o Número Desagregado (SSE) diligenciado.'
                    : 'No se encontraron filas válidas en el archivo Excel.';
                return $this->respuestaIframeJson(array(
                    'success' => false,
                    'msg'     => array('archivo' => $msgVacio)
                ));
            }

            DB::beginTransaction();

            if ($reemplazar) {
                foreach ($paresIncluidos as $par) {
                    tab_ac_es_partida_desagregado::where('id_tab_ejercicio_fiscal', '=', $ejercicio)
                        ->where('td_tab_ac', '=', $par['ac'])
                        ->where('id_tab_ac_ae_predefinida', '=', $par['ae'])
                        ->delete();
                }
            }

            $ahora = date('Y-m-d H:i:s');
            $acumulado = 0;
            $batch = array();
            foreach ($registros as $reg) {
                $reg['created_at'] = $ahora;
                $reg['updated_at'] = $ahora;
                $acumulado += $reg['mo_partida'];
                $batch[] = $reg;

                if (count($batch) >= 500) {
                    DB::table('public.tab_ac_es_partida_desagregado')->insert($batch);
                    $batch = array();
                }
            }
            if (!empty($batch)) {
                DB::table('public.tab_ac_es_partida_desagregado')->insert($batch);
            }

            DB::commit();

            $montoRefAe = 0;
            foreach ($paresIncluidos as $pairKey => $par) {
                $montoRefAe += isset($validPairs[$pairKey]) ? $validPairs[$pairKey] : 0;
            }

            $msg = 'Se cargaron <b>' . count($registros) . '</b> partidas desagregadas en <b>' . count($paresIncluidos) . '</b> Acción(es) Específica(s) del ejercicio ' . $ejercicio . '.<br>'
                 . 'Total cargado: <b>Bs. ' . number_format($acumulado, 2, ',', '.') . '</b><br>'
                 . 'Monto referencial de las AE incluidas: <b>Bs. ' . number_format($montoRefAe, 2, ',', '.') . '</b>';
            if ($omitidasSinDiligenciar > 0) {
                $msg .= '<br>Filas omitidas sin Aplicación/SSE: <b>' . $omitidasSinDiligenciar . '</b>';
            }

            return $this->respuestaIframeJson(array('success' => true, 'msg' => $msg));
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollback();
            }
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('ERROR:' => $e->getMessage())
            ));
        }
    }

    /**
     * Descarga el archivo Excel con el catálogo de partidas de la tabla t54_ac_ae_partidas
     * del año fiscal seleccionado (y opcionalmente filtrado por AC y/o AE), listo para
     * completar el Número Desagregado (SSE) y la Aplicación.
     *
     * @return void
     */
    public function plantillaExcel()
    {
        @set_time_limit(180);
        $ejercicio = (int) Input::get('ejercicio', Session::get('ejercicio'));
        $ac        = (int) Input::get('ac', 0);
        $ae        = (int) Input::get('ae', 0);

        if ($ejercicio <= 0) {
            $ef = tab_ejercicio_fiscal::orderBy('id', 'DESC')->first();
            $ejercicio = $ef ? (int) $ef->id : (int) date('Y');
        }

        $query = DB::table('public.t54_ac_ae_partidas as t54')
            ->join('public.t46_acciones_centralizadas as ac', 'ac.id', '=', 't54.id_accion_centralizada')
            ->join('mantenimiento.tab_ejecutores as ej', 'ej.id_ejecutor', '=', 'ac.id_ejecutor')
            ->join('mantenimiento.tab_ac_ae_predefinida as aep', 'aep.id', '=', 't54.id_accion')
            ->leftJoin('mantenimiento.tab_partidas as p', function ($j) {
                $j->on(DB::raw('trim(p.co_partida)'), '=', DB::raw('trim(t54.co_partida)'))
                  ->on('p.id_tab_ejercicio_fiscal', '=', 'ac.id_ejercicio');
            })
            ->select(
                't54.id_accion_centralizada',
                DB::raw("'AC' || ac.id_ejecutor || ac.id_ejercicio || lpad(ac.id_accion::text, 5, '0') as codigo_ac"),
                DB::raw("trim(ac.id_ejecutor) || ' - ' || trim(ej.tx_ejecutor) as ejecutor"),
                't54.id_accion',
                DB::raw("lpad(aep.nu_numero::text, 2, '0') || ' - ' || trim(aep.de_nombre) as accion_especifica"),
                DB::raw("trim(t54.co_partida) as co_partida"),
                DB::raw("COALESCE(NULLIF(trim(t54.nu_aplicacion), ''), '') as nu_aplicacion"),
                DB::raw("CASE WHEN t54.de_denominacion IS NOT NULL AND trim(t54.de_denominacion) <> '' AND left(trim(t54.de_denominacion), 1) <> '=' THEN trim(t54.de_denominacion) ELSE COALESCE(NULLIF(trim(p.tx_nombre), ''), '') END as denominacion"),
                't54.monto'
            )
            ->where('ac.id_ejercicio', '=', $ejercicio)
            ->where('ac.edo_reg', '=', true)
            ->where('t54.edo_reg', '=', true);

        if ($ac > 0) {
            $query->where('t54.id_accion_centralizada', '=', $ac);
        }
        if ($ae > 0) {
            $query->where('t54.id_accion', '=', $ae);
        }
        if ($this->esPlanificadorLocal()) {
            $query->where('ac.id_ejecutor', '=', Session::get('ejecutor'));
        }

        $filas = $query
            ->orderBy('ac.id_ejecutor', 'ASC')
            ->orderBy('t54.id_accion_centralizada', 'ASC')
            ->orderBy('t54.id_accion', 'ASC')
            ->orderBy('t54.co_partida', 'ASC')
            ->get();

        $aplicaciones = tab_aplicacion::select('co_aplicacion', 'de_aplicacion')
            ->where('in_activo', '=', true)
            ->orderBy('co_aplicacion', 'ASC')
            ->get();

        $prevReporting = error_reporting();
        error_reporting($prevReporting & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_NOTICE & ~E_WARNING);
        set_error_handler(function ($errno) {
            if ($errno === E_DEPRECATED || $errno === E_USER_DEPRECATED || $errno === E_NOTICE || $errno === E_WARNING) {
                return true;
            }
            return false;
        });

        try {
            if (!class_exists('ZipArchive')) {
                PHPExcel_Settings::setZipClass(PHPExcel_Settings::PCLZIP);
            }

            $objPHPExcel = new PHPExcel();
            $objPHPExcel->getProperties()
                ->setCreator('POA - Matriz de Seguimiento')
                ->setTitle('Catálogo Partidas t54 para Desagregado - Ejercicio ' . $ejercicio);

            // Hoja 1: Catálogo de partidas desde t54_ac_ae_partidas
            $sheet = $objPHPExcel->setActiveSheetIndex(0);
            $sheet->setTitle('PARTIDAS_T54_' . $ejercicio);

            $headers = array(
                'A1' => 'id_accion_centralizada',
                'B1' => 'CODIGO_AC',
                'C1' => 'EJECUTOR',
                'D1' => 'id_accion',
                'E1' => 'ACCION_ESPECIFICA',
                'F1' => 'PA',
                'G1' => 'GE',
                'H1' => 'ES',
                'I1' => 'SE',
                'J1' => 'SSE',
                'K1' => 'APLICACION',
                'L1' => 'DENOMINACION',
                'M1' => 'MONTO'
            );
            foreach ($headers as $cell => $text) {
                $sheet->setCellValueExplicit($cell, $text, PHPExcel_Cell_DataType::TYPE_STRING);
            }

            $sheet->getStyle('A1:M1')->applyFromArray(array(
                'font' => array('bold' => true, 'color' => array('argb' => 'FF000000')),
                'alignment' => array('horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER),
                'fill' => array(
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'color' => array('argb' => 'FFDDECFE')
                ),
                'borders' => array(
                    'allborders' => array('style' => PHPExcel_Style_Border::BORDER_THIN)
                )
            ));

            // Resaltar columnas editables SSE (Número Desagregado) y APLICACION
            $sheet->getStyle('J1:K1')->applyFromArray(array(
                'fill' => array(
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'color' => array('argb' => 'FFFFF3CD')
                )
            ));

            $rowNum = 2;
            foreach ($filas as $f) {
                $cp  = preg_replace('/\D/', '', (string) $f->co_partida);
                $pa  = substr($cp, 0, 3);
                $ge  = substr($cp, 3, 2);
                $es  = substr($cp, 5, 2);
                $se  = substr($cp, 7, 2);
                $sse = (strlen($cp) > 9) ? substr($cp, 9) : '';
                $denClean = trim(preg_replace('/[\r\n]+/', ' ', (string) $f->denominacion));

                $sheet->setCellValueExplicit('A' . $rowNum, $f->id_accion_centralizada, PHPExcel_Cell_DataType::TYPE_NUMERIC);
                $sheet->setCellValueExplicit('B' . $rowNum, $f->codigo_ac, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C' . $rowNum, $f->ejecutor, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('D' . $rowNum, $f->id_accion, PHPExcel_Cell_DataType::TYPE_NUMERIC);
                $sheet->setCellValueExplicit('E' . $rowNum, $f->accion_especifica, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('F' . $rowNum, $pa, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('G' . $rowNum, $ge, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('H' . $rowNum, $es, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('I' . $rowNum, $se, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('J' . $rowNum, $sse, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('K' . $rowNum, $f->nu_aplicacion, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('L' . $rowNum, $denClean, PHPExcel_Cell_DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('M' . $rowNum, (float) $f->monto, PHPExcel_Cell_DataType::TYPE_NUMERIC);
                $rowNum++;
            }

            if ($rowNum > 2) {
                $lastRow = $rowNum - 1;
                $sheet->getStyle('M2:M' . $lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('J2:K' . $lastRow)->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
                      ->getStartColor()->setARGB('FFFFFBEB');
            }

            $widths = array(
                'A' => 23, 'B' => 19, 'C' => 38, 'D' => 12, 'E' => 36,
                'F' => 7, 'G' => 6, 'H' => 6, 'I' => 6, 'J' => 10,
                'K' => 14, 'L' => 48, 'M' => 18
            );
            foreach ($widths as $col => $w) {
                $sheet->getColumnDimension($col)->setWidth($w);
            }
            $sheet->freezePane('A2');

            // Hoja 2: Catálogo de Aplicaciones de referencia
            $sheetApp = $objPHPExcel->createSheet(1);
            $sheetApp->setTitle('CATALOGO_APLICACIONES');
            $sheetApp->setCellValueExplicit('A1', 'CO_APLICACION', PHPExcel_Cell_DataType::TYPE_STRING);
            $sheetApp->setCellValueExplicit('B1', 'DESCRIPCION', PHPExcel_Cell_DataType::TYPE_STRING);
            $sheetApp->getStyle('A1:B1')->applyFromArray(array(
                'font' => array('bold' => true),
                'fill' => array(
                    'type' => PHPExcel_Style_Fill::FILL_SOLID,
                    'color' => array('argb' => 'FFDDECFE')
                ),
                'borders' => array(
                    'allborders' => array('style' => PHPExcel_Style_Border::BORDER_THIN)
                )
            ));

            $appRow = 2;
            foreach ($aplicaciones as $ap) {
                $sheetApp->setCellValueExplicit('A' . $appRow, trim($ap->co_aplicacion), PHPExcel_Cell_DataType::TYPE_STRING);
                $sheetApp->setCellValueExplicit('B' . $appRow, trim($ap->de_aplicacion), PHPExcel_Cell_DataType::TYPE_STRING);
                $appRow++;
            }
            $sheetApp->getColumnDimension('A')->setWidth(18);
            $sheetApp->getColumnDimension('B')->setWidth(60);

            $objPHPExcel->setActiveSheetIndex(0);

            $sufijo = ($ac > 0) ? '_AC' . $ac . ($ae > 0 ? '_AE' . $ae : '') : '_TODOS';
            $filename = 'Catalogo_Partidas_t54_' . $ejercicio . $sufijo . '.xlsx';

            $objWriter = new PHPExcel_Writer_Excel2007($objPHPExcel);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            $objWriter->save('php://output');
        } finally {
            restore_error_handler();
            error_reporting($prevReporting);
        }
        exit;
    }

}
