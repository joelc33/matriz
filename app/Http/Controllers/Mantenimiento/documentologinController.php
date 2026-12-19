<?php

namespace matriz\Http\Controllers\Mantenimiento;

use matriz\Models\Mantenimiento\tab_documento_login;
use View;
use Input;
use Response;
use DB;
use Session;
use Auth;
use URL;
use matriz\Http\Controllers\Controller;

class documentologinController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth', array('except' => array('descargar')));
    }

    /**
     * Verifica si el rol actual tiene permiso de escritura (Administrador o Planificador Central).
     *
     * @return bool
     */
    private function puedeEditar()
    {
        return in_array((int) Session::get('rol'), array(1, 2));
    }

    /**
     * Respuesta JSON segura para envíos ExtJS 3 con fileUpload:true usando <textarea>.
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
     * Lee el aviso del administrador almacenado en storage/app/login_aviso.json.
     *
     * @return array
     */
    private function obtenerAviso()
    {
        $vacio = array(
            'titulo'      => '',
            'mensaje'     => '',
            'firma'       => '— Administrador de Control de Gestión',
            'activo'      => false,
            'actualizado' => ''
        );

        $ruta = storage_path('app/login_aviso.json');
        if (is_file($ruta)) {
            $raw = @file_get_contents($ruta);
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_merge($vacio, $decoded);
            }
        }

        return $vacio;
    }

    /**
     * Vista principal del módulo de administración de Manuales, Instructivos, Normativas y Aviso del Login.
     *
     * @return \Illuminate\View\View
     */
    public function lista()
    {
        $aviso = $this->obtenerAviso();
        $avisoActivo = !empty($aviso['activo']) && trim((string) $aviso['mensaje']) !== '';

        return View::make('mantenimiento.documento_login.lista')
            ->with('puedeEditar', $this->puedeEditar())
            ->with('avisoActivo', $avisoActivo);
    }

    /**
     * Formulario modal para gestionar el Aviso del Administrador en el Login.
     *
     * @return \Illuminate\View\View
     */
    public function aviso()
    {
        $aviso = $this->obtenerAviso();
        return View::make('mantenimiento.documento_login.aviso')
            ->with('data', json_encode($aviso));
    }

    /**
     * Guarda la configuración del Aviso del Administrador para la pantalla de Login.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function guardarAviso()
    {
        if (!$this->puedeEditar()) {
            return Response::json(array(
                'success' => false,
                'msg'     => array('permiso' => 'Su rol no tiene permisos para modificar el Aviso del Administrador.')
            ), 200);
        }

        $titulo  = trim((string) Input::get('titulo', ''));
        $mensaje = trim((string) Input::get('mensaje', ''));
        $firma   = trim((string) Input::get('firma', ''));
        $activo  = Input::has('in_activo');

        if ($activo && $mensaje === '') {
            return Response::json(array(
                'success' => false,
                'msg'     => array('mensaje' => 'Debe escribir el mensaje del comunicado para mostrarlo activo en el Login.')
            ), 200);
        }

        $mostrar = ($activo && $mensaje !== '');
        $aviso = array(
            'titulo'      => ($titulo !== '') ? $titulo : 'COMUNICADO OFICIAL',
            'mensaje'     => $mensaje,
            'firma'       => ($firma !== '') ? $firma : '— Administrador de Control de Gestión',
            'activo'      => $mostrar,
            'actualizado' => date('d/m/Y, h:i A')
        );

        $dir = storage_path('app');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $ok = @file_put_contents($dir . '/login_aviso.json', json_encode($aviso, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        if ($ok === false) {
            return Response::json(array(
                'success' => false,
                'msg'     => array('archivo' => 'No se pudo guardar el aviso en el servidor.')
            ), 200);
        }

        $msg = $mostrar
            ? 'Aviso del Administrador guardado y publicado en el Login.'
            : 'Aviso del Administrador ocultado. El formulario de Login se mostrará centrado.';

        return Response::json(array(
            'success'      => true,
            'msg'          => $msg,
            'aviso_activo' => $mostrar
        ), 200);
    }

    /**
     * Limpia y oculta el Aviso del Administrador del Login.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function eliminarAviso()
    {
        if (!$this->puedeEditar()) {
            return Response::json(array(
                'success' => false,
                'msg'     => 'Su rol no tiene permisos para eliminar el Aviso del Administrador.'
            ), 200);
        }

        $ruta = storage_path('app/login_aviso.json');
        if (is_file($ruta)) {
            @unlink($ruta);
        }

        return Response::json(array(
            'success'      => true,
            'msg'          => 'Aviso eliminado. El formulario de Login se mostrará centrado.',
            'aviso_activo' => false
        ), 200);
    }

    /**
     * Listado paginado para la grilla ExtJS 3.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeLista()
    {
        try {
            $start     = (int) Input::get('start', 0);
            $limit     = (int) Input::get('limit', 30);
            $categoria = strtoupper(trim((string) Input::get('categoria', '')));
            $variable  = trim((string) Input::get('variable', ''));

            $query = DB::table('mantenimiento.tab_documento_login as d')
                ->leftJoin('autenticacion.tab_usuarios as u', 'u.id', '=', 'd.id_tab_usuarios')
                ->select(
                    'd.id',
                    'd.de_categoria',
                    'd.de_titulo',
                    'd.de_descripcion',
                    'd.nb_archivo',
                    'd.nb_archivo_original',
                    'd.nu_tamano',
                    'd.nu_orden',
                    'd.in_activo',
                    'd.created_at',
                    'd.updated_at',
                    'u.da_login as usuario'
                );

            if ($categoria !== '' && $categoria !== 'TODOS' && isset(tab_documento_login::$carpetas[$categoria])) {
                $query->where('d.de_categoria', '=', $categoria);
            }

            if ($variable !== '') {
                $like = '%' . $variable . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('d.de_titulo', 'ILIKE', $like)
                      ->orWhere('d.de_descripcion', 'ILIKE', $like)
                      ->orWhere('d.nb_archivo_original', 'ILIKE', $like)
                      ->orWhere('d.de_categoria', 'ILIKE', $like);
                });
            }

            $queryCount = clone $query;
            $total = $queryCount->count();

            $rows = $query
                ->orderBy('d.de_categoria', 'ASC')
                ->orderBy('d.nu_orden', 'ASC')
                ->orderBy('d.id', 'DESC')
                ->skip($start)
                ->take($limit)
                ->get();

            $data = array();
            foreach ($rows as $row) {
                $item = (array) $row;
                $item['url_descarga'] = URL::to('documentos/login/descargar/' . $row->id);
                $data[] = $item;
            }

            return Response::json(array(
                'success' => true,
                'total'   => $total,
                'data'    => $data
            ), 200);
        } catch (\Exception $e) {
            return Response::json(array(
                'success' => false,
                'message' => $e->getMessage()
            ), 200);
        }
    }

    /**
     * Formulario modal para cargar un nuevo documento del login.
     *
     * @return \Illuminate\View\View
     */
    public function nuevo()
    {
        $catInicial = strtoupper(trim((string) Input::get('categoria', '')));
        if (!isset(tab_documento_login::$carpetas[$catInicial])) {
            $catInicial = 'MANUAL';
        }

        $data = json_encode(array(
            'id'                  => '',
            'de_categoria'        => $catInicial,
            'de_titulo'           => '',
            'de_descripcion'      => '',
            'nb_archivo_original' => '',
            'nu_orden'            => 1,
            'in_activo'           => true
        ));

        return View::make('mantenimiento.documento_login.editar')
            ->with('data', $data)
            ->with('registroId', '');
    }

    /**
     * Formulario modal para editar un documento existente (y opcionalmente reemplazar el archivo).
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function editar($id)
    {
        $registro = tab_documento_login::find((int) $id);
        $data = $registro ? json_encode($registro->toArray()) : json_encode(array('id' => ''));

        return View::make('mantenimiento.documento_login.editar')
            ->with('data', $data)
            ->with('registroId', $registro ? $registro->id : '');
    }

    /**
     * Guarda (crea o actualiza) un documento y almacena el archivo en public/documentos/{carpeta}.
     *
     * @param  int|null  $id
     * @return \Illuminate\Http\Response
     */
    public function guardar($id = null)
    {
        if (!$this->puedeEditar()) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('permiso' => 'Su rol no tiene permisos para administrar los documentos del login.')
            ));
        }

        $esEdicion   = ($id !== null && $id !== '' && (int) $id > 0);
        $categoria   = strtoupper(trim((string) Input::get('de_categoria', '')));
        $titulo      = trim((string) Input::get('de_titulo', ''));
        $descripcion = trim((string) Input::get('de_descripcion', ''));
        $orden       = (int) Input::get('nu_orden', 1);
        if ($orden <= 0) {
            $orden = 1;
        }

        if (!isset(tab_documento_login::$carpetas[$categoria])) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('de_categoria' => 'Debe seleccionar una categoría válida (Manual, Instructivo o Normativa).')
            ));
        }

        if ($titulo === '') {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('de_titulo' => 'Debe indicar el título del documento.')
            ));
        }

        // Detectar error de límite PHP (upload_max_filesize / post_max_size)
        if (isset($_FILES['archivo']) && isset($_FILES['archivo']['error'])
            && ($_FILES['archivo']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['archivo']['error'] === UPLOAD_ERR_FORM_SIZE)
        ) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('archivo' => 'El archivo supera el tamaño máximo permitido por el servidor (' . ini_get('upload_max_filesize') . ').')
            ));
        }

        $file = Input::file('archivo');
        if (!$esEdicion && !$file) {
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('archivo' => 'Debe seleccionar un archivo para cargar (PDF, Word, Excel o PowerPoint).')
            ));
        }

        $extPermitidas = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx');
        if ($file) {
            if (!$file->isValid()) {
                return $this->respuestaIframeJson(array(
                    'success' => false,
                    'msg'     => array('archivo' => 'Error al subir el archivo. Verifique el tamaño e intente nuevamente.')
                ));
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $extPermitidas)) {
                return $this->respuestaIframeJson(array(
                    'success' => false,
                    'msg'     => array('archivo' => 'Formato no permitido. Solo se aceptan archivos PDF, DOC, DOCX, XLS, XLSX, PPT o PPTX.')
                ));
            }
        }

        DB::beginTransaction();
        try {
            if ($esEdicion) {
                $tabla = tab_documento_login::find((int) $id);
                if (!$tabla) {
                    DB::rollback();
                    return $this->respuestaIframeJson(array(
                        'success' => false,
                        'msg'     => array('id' => 'No se encontró el documento especificado.')
                    ));
                }
                $categoriaAnterior = $tabla->de_categoria;
                $archivoAnterior   = $tabla->nb_archivo;
                $activoBool        = Input::has('in_activo') ? true : false;
                $mensaje           = 'Documento actualizado con éxito.';
            } else {
                $tabla             = new tab_documento_login();
                $categoriaAnterior = null;
                $archivoAnterior   = null;
                $activoBool        = true;
                $mensaje           = 'Documento cargado con éxito.';
            }

            $carpetaDestino = tab_documento_login::carpetaPorCategoria($categoria);
            $dirDestino = public_path('documentos/' . $carpetaDestino);
            if (!is_dir($dirDestino)) {
                @mkdir($dirDestino, 0775, true);
            }

            if ($file) {
                $origName  = $file->getClientOriginalName();
                $ext       = strtolower($file->getClientOriginalExtension());
                $tamano    = (int) $file->getSize();
                $baseClean = preg_replace('/[^a-zA-Z0-9_-]+/', '_', pathinfo($origName, PATHINFO_FILENAME));
                $baseClean = trim(substr($baseClean, 0, 80), '_');
                if ($baseClean === '') {
                    $baseClean = 'documento';
                }
                $nuevoNombre = date('YmdHis') . '_' . substr(md5(uniqid('', true)), 0, 6) . '_' . $baseClean . '.' . $ext;

                $file->move($dirDestino, $nuevoNombre);

                // Eliminar archivo anterior si se reemplazó
                if ($esEdicion && !empty($archivoAnterior)) {
                    $rutaVieja = public_path('documentos/' . tab_documento_login::carpetaPorCategoria($categoriaAnterior) . '/' . $archivoAnterior);
                    if (is_file($rutaVieja)) {
                        @unlink($rutaVieja);
                    }
                }

                $tabla->nb_archivo          = $nuevoNombre;
                $tabla->nb_archivo_original = $origName;
                $tabla->nu_tamano           = $tamano;
            } elseif ($esEdicion && $categoriaAnterior !== $categoria && !empty($archivoAnterior)) {
                // Mover el archivo físico a la nueva carpeta de categoría
                $rutaVieja = public_path('documentos/' . tab_documento_login::carpetaPorCategoria($categoriaAnterior) . '/' . $archivoAnterior);
                $rutaNueva = $dirDestino . '/' . $archivoAnterior;
                if (is_file($rutaVieja)) {
                    @rename($rutaVieja, $rutaNueva);
                }
            }

            $tabla->de_categoria    = $categoria;
            $tabla->de_titulo       = $titulo;
            $tabla->de_descripcion  = ($descripcion !== '') ? $descripcion : null;
            $tabla->nu_orden        = $orden;
            $tabla->in_activo       = $activoBool;
            $tabla->id_tab_usuarios = Auth::check() ? Auth::user()->id : Session::get('usuario');
            $tabla->save();

            DB::commit();

            return $this->respuestaIframeJson(array(
                'success' => true,
                'msg'     => $mensaje,
                'id'      => $tabla->id
            ));
        } catch (\Exception $e) {
            DB::rollback();
            return $this->respuestaIframeJson(array(
                'success' => false,
                'msg'     => array('ERROR:' => $e->getMessage())
            ));
        }
    }

    /**
     * Elimina un documento del registro y del disco.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function eliminar()
    {
        if (!$this->puedeEditar()) {
            return Response::json(array(
                'success' => 'false',
                'msg'     => 'Su rol no tiene permisos para eliminar documentos del login.'
            ), 200);
        }

        DB::beginTransaction();
        try {
            $id = (int) Input::get('id', 0);
            $tabla = tab_documento_login::find($id);
            if (!$tabla) {
                DB::rollback();
                return Response::json(array(
                    'success' => 'false',
                    'msg'     => 'Documento no encontrado.'
                ), 200);
            }

            $ruta = public_path('documentos/' . tab_documento_login::carpetaPorCategoria($tabla->de_categoria) . '/' . $tabla->nb_archivo);
            $tabla->delete();
            DB::commit();

            if (is_file($ruta)) {
                @unlink($ruta);
            }

            return Response::json(array(
                'success' => 'true',
                'msg'     => 'Documento eliminado con éxito.'
            ), 200);
        } catch (\Exception $e) {
            DB::rollback();
            return Response::json(array(
                'success' => 'false',
                'msg'     => 'ERROR: ' . $e->getMessage()
            ), 200);
        }
    }

    /**
     * Descarga pública de un documento activo (o cualquier documento si es administrador autenticado).
     *
     * @param  int  $id
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function descargar($id)
    {
        $doc = tab_documento_login::find((int) $id);
        if (!$doc) {
            abort(404, 'Documento no encontrado.');
        }

        if (!$doc->in_activo && !(Auth::check() && $this->puedeEditar())) {
            abort(404, 'Documento no disponible.');
        }

        $ruta = public_path('documentos/' . tab_documento_login::carpetaPorCategoria($doc->de_categoria) . '/' . $doc->nb_archivo);
        if (!is_file($ruta)) {
            abort(404, 'El archivo físico no se encuentra en el servidor.');
        }

        $nombreDescarga = !empty($doc->nb_archivo_original) ? $doc->nb_archivo_original : $doc->nb_archivo;
        return Response::download($ruta, $nombreDescarga);
    }
}
