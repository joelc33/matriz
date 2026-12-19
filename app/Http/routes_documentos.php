<?php

/* Módulo de Documentos del Login (Manuales, Instructivos y Normativas) */
Route::group(['namespace' => 'Mantenimiento'], function () {
    Route::get('documentos/login/descargar/{id}', 'documentologinController@descargar');

    Route::group(['prefix' => 'mantenimiento/documento-login'], function () {
        Route::get('lista', 'documentologinController@lista');
        Route::get('storeLista', 'documentologinController@storeLista');
        Route::post('storeLista', 'documentologinController@storeLista');
        Route::get('nuevo', 'documentologinController@nuevo');
        Route::get('editar/{id}', 'documentologinController@editar');
        Route::post('guardar', 'documentologinController@guardar');
        Route::post('guardar/{id}', 'documentologinController@guardar');
        Route::post('eliminar', 'documentologinController@eliminar');
        Route::get('aviso', 'documentologinController@aviso');
        Route::post('aviso/guardar', 'documentologinController@guardarAviso');
        Route::post('aviso/eliminar', 'documentologinController@eliminarAviso');
    });
});
