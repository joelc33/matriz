<?php

namespace matriz\Http\Controllers\Reporte;

use matriz\Models\Mantenimiento\tab_ejercicio_fiscal;
use matriz\Models\Mantenimiento\tab_lapso;
use View;
use Input;
use Response;
use DB;
use Session;
use URL;
use matriz\Http\Controllers\Controller;

class acdashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Renderiza la vista completa del Dashboard de Monitoreo de Matriz de Seguimiento.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $ejerciciosRows = tab_ejercicio_fiscal::select('id')
            ->where('in_activo', '=', true)
            ->orderBy('id', 'DESC')
            ->get();

        $ejercicios = array();
        foreach ($ejerciciosRows as $ef) {
            $ejercicios[] = (int) $ef->id;
        }

        $lapsosRows = tab_lapso::select('id', 'id_tab_ejercicio_fiscal', 'de_lapso')
            ->where('in_activo', '=', true)
            ->orderBy('id_tab_ejercicio_fiscal', 'DESC')
            ->orderBy('id', 'ASC')
            ->get();

        $lapsosPorEjercicio = array();
        foreach ($lapsosRows as $l) {
            $anio = (int) $l->id_tab_ejercicio_fiscal;
            if (!isset($lapsosPorEjercicio[$anio])) {
                $lapsosPorEjercicio[$anio] = array();
            }
            $lapsosPorEjercicio[$anio][] = array(
                'id'       => (int) $l->id,
                'de_lapso' => trim($l->de_lapso)
            );
        }

        // Asegurar que aparezcan únicamente ejercicios que tengan lapsos o el ejercicio en sesión
        $ejercicioSesion = (int) Session::get('ejercicio');
        if ($ejercicioSesion <= 0 && !empty($ejercicios)) {
            $ejercicioSesion = $ejercicios[0];
        }
        $ejerciciosConDatos = array();
        foreach ($ejercicios as $anio) {
            if (isset($lapsosPorEjercicio[$anio]) && count($lapsosPorEjercicio[$anio]) > 0) {
                $ejerciciosConDatos[] = $anio;
            }
        }
        if (empty($ejerciciosConDatos)) {
            $ejerciciosConDatos = $ejercicios;
        }

        $ejercicioInicial = in_array($ejercicioSesion, $ejerciciosConDatos, true)
            ? $ejercicioSesion
            : (isset($ejerciciosConDatos[0]) ? $ejerciciosConDatos[0] : $ejercicioSesion);

        // Seleccionar por defecto el último lapso cargado del ejercicio inicial
        $lapsoInicial = '';
        if (isset($lapsosPorEjercicio[$ejercicioInicial]) && count($lapsosPorEjercicio[$ejercicioInicial]) > 0) {
            $listaLapsos = $lapsosPorEjercicio[$ejercicioInicial];
            $ultimo = $listaLapsos[count($listaLapsos) - 1];
            $lapsoInicial = (string) $ultimo['id'];
        }

        $rolPlanificador = array(3, 8);
        $esPlanificador  = in_array(Session::get('rol'), $rolPlanificador);

        return View::make('reporte.seguimiento.dashboard')
            ->with('ejerciciosJson', json_encode($ejerciciosConDatos))
            ->with('lapsosJson', json_encode($lapsosPorEjercicio))
            ->with('ejercicioInicial', $ejercicioInicial)
            ->with('lapsoInicial', $lapsoInicial)
            ->with('esPlanificador', $esPlanificador)
            ->with('urlDatos', URL::to('seguimiento/ac/dashboard/datos'))
            ->with('urlSelf', URL::to('seguimiento/ac/dashboard'));
    }

    /**
     * Devuelve en JSON las 23 columnas exactas de monitoreo de la Matriz de Seguimiento
     * consultadas en vivo desde PostgreSQL filtrando por Ejercicio Fiscal y Periodo (Lapso).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function datos()
    {
        try {
            $ejercicio = (int) Input::get('ejercicio', Session::get('ejercicio'));
            if ($ejercicio <= 0) {
                $ejercicio = (int) Session::get('ejercicio');
            }

            $rawLapso = trim((string) Input::get('id_tab_lapso', ''));
            $idLapso  = ($rawLapso !== '' && $rawLapso !== '0' && strtoupper($rawLapso) !== 'TODOS')
                ? (int) $rawLapso
                : null;

            $rolPlanificador = array(3, 8);
            $esPlanificador  = in_array(Session::get('rol'), $rolPlanificador);
            $idEjecutorFiltro = $esPlanificador ? (int) Session::get('id_tab_ejecutores') : null;

            $registros = $this->consultarMatriz($ejercicio, $idLapso, $idEjecutorFiltro);

            $cols = array(
                'Ejercicio',
                'Periodo',
                'Unidad Ejecutora',
                'Accion Centralizada',
                'Area Estrategica',
                'Ambito',
                'Tipo',
                'Sector',
                'Validación de Forma 1',
                'Validación de Forma 2',
                'Total Actividades Forma 2',
                'Actividades Cargadas de Forma 2',
                'Actividades x Cargar de Forma 2',
                'Porcentaje de Carga de Forma 2',
                'Validación de Forma 3',
                'Total Actividades Forma 3',
                'Actividades Cargadas de Forma 3',
                'Actividades x Cargar de Forma 3',
                'Porcentaje de Carga de Forma 3',
                'Validación de Forma 4',
                'Validación de Forma 5',
                'Estatus de Carga(Formas 2 y 3)',
                'Porcentaje de Carga Matriz(Formas 2 y 3)'
            );

            $rows = array();
            foreach ($registros as $v) {
                $f2Total = (int) $v->f2_total;
                $f2Carg  = (int) $v->f2_cargada;
                $f2Pend  = (int) $v->f2_pendiente;
                $f2Pct   = ($f2Total > 0) ? round(($f2Carg / $f2Total) * 100, 2) : 0;

                $f3Total = (int) $v->f3_total;
                $f3Carg  = (int) $v->f3_cargada;
                $f3Pend  = (int) $v->f3_pendiente;
                $f3Pct   = ($f3Total > 0) ? round(($f3Carg / $f3Total) * 100, 2) : 0;

                $desvio  = ((int) $v->pend_desvio === 0) ? 'CARGADO' : 'PENDIENTE';
                $estatus = ($f2Pend > 0 || $f3Pend > 0) ? 'PENDIENTE' : 'CARGADO';

                $totAmbos = $f2Total + $f3Total;
                $pctMatriz = ($totAmbos > 0) ? round((($f2Carg + $f3Carg) / $totAmbos) * 100, 2) : 0;

                $rows[] = array(
                    (int) $v->id_tab_ejercicio_fiscal,
                    trim((string) $v->de_lapso),
                    trim((string) $v->id_ejecutor) . '-' . $this->limpiarTexto($v->tx_ejecutor_ac),
                    trim((string) $v->nu_codigo),
                    $this->limpiarTexto($v->tx_area_estrategica),
                    $this->limpiarTexto($v->tx_ambito_estado),
                    $this->limpiarTexto($v->de_tipo_ejecutor),
                    trim((string) $v->de_sector),
                    trim((string) $v->in_001),
                    trim((string) $v->in_002),
                    $f2Total,
                    $f2Carg,
                    $f2Pend,
                    $f2Pct,
                    trim((string) $v->in_003),
                    $f3Total,
                    $f3Carg,
                    $f3Pend,
                    $f3Pct,
                    $desvio,
                    trim((string) $v->in_005),
                    $estatus,
                    $pctMatriz
                );
            }

            $periodoTexto = 'Todos los Periodos';
            if ($idLapso !== null) {
                $lapsoObj = tab_lapso::find($idLapso);
                if ($lapsoObj) {
                    $periodoTexto = trim($lapsoObj->de_lapso);
                }
            }

            return Response::json(array(
                'success'      => true,
                'ejercicio'    => $ejercicio,
                'id_tab_lapso' => $idLapso,
                'periodo'      => $periodoTexto,
                'total'        => count($rows),
                'cols'         => $cols,
                'rows'         => $rows
            ), 200);
        } catch (\Illuminate\Database\QueryException $e) {
            return Response::json(array(
                'success' => false,
                'message' => utf8_encode($e->getMessage())
            ), 500);
        }
    }

    /**
     * Consulta optimizada en PostgreSQL que replica exactamente los cálculos de exportarAC().
     *
     * @param int $ejercicio
     * @param int|null $idLapso
     * @param int|null $idTabEjecutores
     * @return array
     */
    protected function consultarMatriz($ejercicio, $idLapso = null, $idTabEjecutores = null)
    {
        $bindings = array('ejercicio' => (int) $ejercicio);
        $whereExtra = '';

        if ($idLapso !== null) {
            $whereExtra .= ' AND ac.id_tab_lapso = :id_lapso';
            $bindings['id_lapso'] = (int) $idLapso;
        }
        if ($idTabEjecutores !== null && $idTabEjecutores > 0) {
            $whereExtra .= ' AND ac.id_tab_ejecutores = :id_tab_ejecutores';
            $bindings['id_tab_ejecutores'] = (int) $idTabEjecutores;
        }

        $sql = "
            WITH ac_filtradas AS (
                SELECT
                    ac.id,
                    ac.id_ejecutor,
                    ac.id_tab_ejecutores,
                    ac.tx_ejecutor_ac,
                    ac.id_tab_ejercicio_fiscal,
                    ac.id_tab_lapso,
                    ac.nu_codigo,
                    ac.de_sector,
                    ac.in_001,
                    ac.in_002,
                    ac.in_003,
                    ac.in_005
                FROM ac_seguimiento.tab_ac ac
                WHERE ac.id_tab_ejercicio_fiscal = :ejercicio
                  AND ac.in_activo = true
                  {$whereExtra}
            ),
            agg_f2 AS (
                SELECT
                    ae.id_tab_ac,
                    COUNT(mf.id) AS f2_total,
                    COUNT(mf.id) FILTER (WHERE mf.id_tab_estatus = 2) AS f2_cargada,
                    COUNT(mf.id) FILTER (WHERE mf.id_tab_estatus = 1) AS f2_pendiente
                FROM ac_seguimiento.tab_ac_ae ae
                INNER JOIN ac_filtradas af ON af.id = ae.id_tab_ac
                INNER JOIN ac_seguimiento.tab_meta_fisica mf ON mf.id_tab_ac_ae = ae.id
                GROUP BY ae.id_tab_ac
            ),
            agg_f3 AS (
                SELECT
                    ae.id_tab_ac,
                    COUNT(mfin.id) AS f3_total,
                    COUNT(mfin.id) FILTER (WHERE mfin.in_cargado = true) AS f3_cargada,
                    COUNT(mfin.id) FILTER (WHERE mfin.in_cargado = false) AS f3_pendiente,
                    COUNT(mfin.id) FILTER (
                        WHERE (mf.nu_meta_modificada != 0 OR mfin.mo_modificado_anual != 0)
                          AND mf.de_desvio IS NULL
                    ) AS pend_desvio
                FROM ac_seguimiento.tab_ac_ae ae
                INNER JOIN ac_filtradas af ON af.id = ae.id_tab_ac
                INNER JOIN ac_seguimiento.tab_meta_fisica mf ON mf.id_tab_ac_ae = ae.id
                INNER JOIN ac_seguimiento.tab_meta_financiera mfin ON mfin.id_tab_meta_fisica = mf.id
                GROUP BY ae.id_tab_ac
            )
            SELECT
                af.id,
                af.id_tab_ejercicio_fiscal,
                l.de_lapso,
                af.id_ejecutor,
                COALESCE(af.tx_ejecutor_ac, t05.tx_ejecutor, '') AS tx_ejecutor_ac,
                af.nu_codigo,
                COALESCE(t45.tx_descripcion, '') AS tx_area_estrategica,
                COALESCE(t45a.tx_descripcion, '') AS tx_ambito_estado,
                COALESCE(t06.de_tipo_ejecutor, '') AS de_tipo_ejecutor,
                COALESCE(af.de_sector, '') AS de_sector,
                CASE WHEN af.in_001 THEN 'CARGADO' ELSE 'PENDIENTE' END AS in_001,
                CASE WHEN af.in_002 THEN 'CARGADO' ELSE 'PENDIENTE' END AS in_002,
                CASE WHEN af.in_003 THEN 'CARGADO' ELSE 'PENDIENTE' END AS in_003,
                CASE WHEN af.in_005 THEN 'CARGADO' ELSE 'PENDIENTE' END AS in_005,
                COALESCE(f2.f2_total, 0) AS f2_total,
                COALESCE(f2.f2_cargada, 0) AS f2_cargada,
                COALESCE(f2.f2_pendiente, 0) AS f2_pendiente,
                COALESCE(f3.f3_total, 0) AS f3_total,
                COALESCE(f3.f3_cargada, 0) AS f3_cargada,
                COALESCE(f3.f3_pendiente, 0) AS f3_pendiente,
                COALESCE(f3.pend_desvio, 0) AS pend_desvio
            FROM ac_filtradas af
            INNER JOIN mantenimiento.tab_lapso l ON l.id = af.id_tab_lapso
            INNER JOIN mantenimiento.tab_ejecutores t05 ON af.id_ejecutor = t05.id_ejecutor
            INNER JOIN mantenimiento.tab_tipo_ejecutor t06 ON t05.id_tab_tipo_ejecutor = t06.id
            LEFT JOIN ac_seguimiento.tab_ac_vinculo t49 ON t49.id_tab_ac = af.id
            LEFT JOIN mantenimiento.tab_planes_zulia t45
                   ON t49.co_area_estrategica = t45.co_area_estrategica
                  AND t45.nu_nivel = 0
            LEFT JOIN mantenimiento.tab_planes_zulia t45a
                   ON t49.co_area_estrategica = t45a.co_area_estrategica
                  AND t49.co_ambito_estado = t45a.co_ambito_zulia
                  AND t45a.nu_nivel = 1
            LEFT JOIN agg_f2 f2 ON f2.id_tab_ac = af.id
            LEFT JOIN agg_f3 f3 ON f3.id_tab_ac = af.id
            ORDER BY af.id_tab_lapso ASC, af.id_ejecutor ASC, af.nu_codigo ASC
        ";

        return DB::connection('local')->select(DB::raw($sql), $bindings);
    }

    /**
     * Limpia saltos de línea y espacios redundantes.
     *
     * @param mixed $texto
     * @return string
     */
    protected function limpiarTexto($texto)
    {
        $texto = str_replace(array("\r\n", "\r", "\n", "\t"), ' ', (string) $texto);
        $texto = preg_replace('/\s+/', ' ', $texto);
        return trim($texto);
    }
}
