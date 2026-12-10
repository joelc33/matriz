<script type="text/javascript">
Ext.ns("acDesagregadoCargar");
acDesagregadoCargar.main = {
init:function(){
	this.OBJ = paqueteComunJS.funcion.doJSON({stringData:'{!! $data !!}'});

	this._token = new Ext.form.Hidden({
		name: '_token',
		value: '{{ csrf_token() }}'
	});

	this.ejercicio = new Ext.form.Hidden({
		name: 'id_tab_ejercicio_fiscal',
		value: this.OBJ.id_tab_ejercicio_fiscal || ''
	});

	this.archivo = new Ext.ux.form.FileUploadField({
		emptyText: 'Seleccione el archivo Excel (.xls o .xlsx)',
		fieldLabel: 'Archivo Excel',
		name: 'archivo',
		buttonText: '',
		buttonCfg: {
			iconCls: 'icon-excel'
		},
		width: 420,
		allowBlank: false
	});

	this.reemplazar = new Ext.form.Checkbox({
		fieldLabel: 'Modo de Carga',
		boxLabel: 'Reemplazar partidas desagregadas existentes de las AC/AE incluidas en el archivo',
		name: 'reemplazar',
		checked: true
	});

	this.soloDiligenciadas = new Ext.form.Checkbox({
		fieldLabel: 'Filtro de Filas',
		boxLabel: 'Solo importar filas con Aplicación o Número Desagregado (SSE) cargado',
		name: 'solo_diligenciadas',
		checked: false
	});

	this.panelInfo = new Ext.Panel({
		baseCls: 'x-plain',
		style: 'margin-top:8px;padding:8px;background:#EDF4FD;border:1px solid #99BBE8;font-size:11px;color:#000;line-height:1.45;',
		html: '<b>Ejercicio Fiscal activo:</b> ' + (this.OBJ.id_tab_ejercicio_fiscal || '') + '<br>'
			+ 'Seleccione el archivo Excel del catálogo de partidas (<code>t54_ac_ae_partidas</code>) con el <b>Número Desagregado (SSE)</b> y la <b>Aplicación</b> agregados y haga clic en <b>Importar</b>.'
	});

	this.btnImportar = new Ext.Button({
		text: 'Importar',
		iconCls: 'icon-guardar',
		handler: function(){
			if(!acDesagregadoCargar.main.formPanel_.getForm().isValid()){
				Ext.Msg.alert("Alerta", "Debe seleccionar un archivo Excel.");
				return false;
			}
			acDesagregadoCargar.main.formPanel_.getForm().submit({
				method: 'POST',
				url: '{{ URL::to("ac/partida/desagregado/procesar") }}',
				waitMsg: 'Importando archivo Excel, por favor espere...',
				waitTitle: 'Importando',
				failure: function(form, action){
					var errores = '';
					if(action.result && action.result.msg){
						if(typeof action.result.msg === 'string'){
							errores = action.result.msg;
						}else{
							for(var k in action.result.msg){
								errores += action.result.msg[k] + '<br>';
							}
						}
					}else if(action.response && action.response.responseText && action.response.responseText.indexOf('TokenMismatchException') !== -1){
						errores = 'La sesión del formulario expiró. Cierre esta ventana, vuelva a abrir Carga Masiva (Excel) e intente nuevamente.';
					}else{
						errores = 'Error al importar el archivo Excel.';
					}
					Ext.MessageBox.alert('Error en importación', errores);
				},
				success: function(form, action){
					Ext.MessageBox.show({
						title: 'Importación Exitosa',
						msg: action.result.msg,
						closable: false,
						icon: Ext.MessageBox.INFO,
						resizable: false,
						buttons: Ext.MessageBox.OK
					});
					acDesagregadoLista.main.store_lista.reload();
					acDesagregadoCargar.main.winformPanel_.close();
				}
			});
		}
	});

	this.btnSalir = new Ext.Button({
		text: 'Salir',
		iconCls: 'icon-cancelar',
		handler: function(){
			acDesagregadoCargar.main.winformPanel_.close();
		}
	});

	this.formPanel_ = new Ext.form.FormPanel({
		width: 580,
		labelWidth: 115,
		border: false,
		autoHeight: true,
		bodyStyle: 'padding:12px;',
		fileUpload: true,
		items: [
			this._token,
			this.ejercicio,
			this.archivo,
			this.reemplazar,
			this.soloDiligenciadas,
			this.panelInfo
		]
	});

	this.winformPanel_ = new Ext.Window({
		title: 'Importar Partidas Desagregadas (Ejercicio ' + (this.OBJ.id_tab_ejercicio_fiscal || '') + ')',
		modal: true,
		constrain: true,
		width: 595,
		frame: true,
		closable: true,
		autoHeight: true,
		items: [this.formPanel_],
		buttons: [this.btnImportar, this.btnSalir],
		buttonAlign: 'center'
	});

	this.winformPanel_.show();
	acDesagregadoLista.main.mascara.hide();
}
};
Ext.onReady(acDesagregadoCargar.main.init, acDesagregadoCargar.main);
</script>
