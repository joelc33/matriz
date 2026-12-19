<script type="text/javascript">
Ext.ns("documentoLoginAviso");
documentoLoginAviso.main = {
init:function(){
	this.OBJ = paqueteComunJS.funcion.doJSON({stringData:'{!! $data !!}'});

	this._token = new Ext.form.Hidden({
		name: '_token',
		value: '{{ csrf_token() }}'
	});

	this.titulo = new Ext.form.TextField({
		fieldLabel: 'Título del Comunicado',
		name: 'titulo',
		value: this.OBJ.titulo || '',
		width: 420,
		maxLength: 200,
		allowBlank: true,
		emptyText: 'Ej: COMUNICADO OFICIAL - APERTURA DE CARGA POA:'
	});

	this.mensaje = new Ext.form.TextArea({
		fieldLabel: 'Mensaje',
		name: 'mensaje',
		value: this.OBJ.mensaje || '',
		width: 420,
		height: 125,
		allowBlank: true,
		emptyText: 'Escriba el comunicado que se mostrará en el Login. Si lo deja vacío, el aviso se ocultará y el Login se centrará.'
	});

	this.firma = new Ext.form.TextField({
		fieldLabel: 'Firma / Remitente',
		name: 'firma',
		value: this.OBJ.firma || '— Administrador de Control de Gestión',
		width: 420,
		maxLength: 160,
		allowBlank: true
	});

	this.in_activo = new Ext.form.Checkbox({
		fieldLabel: 'Visibilidad',
		boxLabel: 'Mostrar Aviso del Administrador activo en la pantalla de Login',
		name: 'in_activo',
		checked: (this.OBJ.activo === true || this.OBJ.activo === 1 || this.OBJ.activo === '1' || this.OBJ.activo === 'true')
	});

	this.panelInfo = new Ext.Panel({
		baseCls: 'x-plain',
		style: 'margin-top:8px;padding:8px;background:#EDF4FD;border:1px solid #99BBE8;font-size:11px;color:#000;line-height:1.45;',
		html: '<b>Nota:</b> Si no hay mensaje cargado o la casilla de visibilidad está desmarcada, la ventana de <b>AVISO DEL ADMINISTRADOR</b> se ocultará automáticamente y el formulario de inicio de sesión se mostrará centrado.'
	});

	this.btnGuardar = new Ext.Button({
		text: 'Guardar Aviso',
		iconCls: 'icon-guardar',
		handler: function(){
			documentoLoginAviso.main.formPanel_.getForm().submit({
				method: 'POST',
				url: '{{ URL::to("mantenimiento/documento-login/aviso/guardar") }}',
				waitMsg: 'Guardando aviso, por favor espere...',
				waitTitle: 'Enviando',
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
					}else{
						errores = 'Error al guardar el aviso del administrador.';
					}
					Ext.MessageBox.alert('Error', errores);
				},
				success: function(form, action){
					var activo = !!(action.result && action.result.aviso_activo);
					if(typeof documentoLoginLista !== 'undefined' && documentoLoginLista.main.actualizarBadgeAviso){
						documentoLoginLista.main.actualizarBadgeAviso(activo);
					}
					Ext.MessageBox.show({
						title: 'Mensaje',
						msg: (action.result && action.result.msg) ? action.result.msg : 'Aviso guardado con éxito.',
						closable: false,
						icon: Ext.MessageBox.INFO,
						resizable: false,
						buttons: Ext.MessageBox.OK
					});
					documentoLoginAviso.main.winformPanel_.close();
				}
			});
		}
	});

	this.btnLimpiar = new Ext.Button({
		text: 'Quitar Aviso',
		iconCls: 'icon-eliminar',
		handler: function(){
			Ext.MessageBox.confirm(
				'Confirmación',
				'¿Desea eliminar el Aviso del Administrador y mostrar el Login centrado?',
				function(btn){
					if(btn == 'yes'){
						Ext.Ajax.request({
							method: 'POST',
							url: '{{ URL::to("mantenimiento/documento-login/aviso/eliminar") }}',
							params: { _token: '{{ csrf_token() }}' },
							success: function(resp){
								var obj = Ext.util.JSON.decode(resp.responseText);
								if(obj.success){
									if(typeof documentoLoginLista !== 'undefined' && documentoLoginLista.main.actualizarBadgeAviso){
										documentoLoginLista.main.actualizarBadgeAviso(false);
									}
									Ext.Msg.alert('Notificación', obj.msg);
									documentoLoginAviso.main.winformPanel_.close();
								}else{
									Ext.Msg.alert('Error', obj.msg || 'No se pudo eliminar el aviso.');
								}
							},
							failure: function(){
								Ext.Msg.alert('Error', 'No se pudo comunicar con el servidor.');
							}
						});
					}
				}
			);
		}
	});

	this.btnSalir = new Ext.Button({
		text: 'Salir',
		iconCls: 'icon-cancelar',
		handler: function(){
			documentoLoginAviso.main.winformPanel_.close();
		}
	});

	this.formPanel_ = new Ext.form.FormPanel({
		width: 585,
		labelWidth: 135,
		border: false,
		autoHeight: true,
		bodyStyle: 'padding:12px;',
		items: [
			this._token,
			this.titulo,
			this.mensaje,
			this.firma,
			this.in_activo,
			this.panelInfo
		]
	});

	this.winformPanel_ = new Ext.Window({
		title: 'Aviso del Administrador (Login)',
		modal: true,
		constrain: true,
		width: 600,
		frame: true,
		closable: true,
		autoHeight: true,
		items: [this.formPanel_],
		buttons: [this.btnGuardar, this.btnLimpiar, this.btnSalir],
		buttonAlign: 'center'
	});

	this.winformPanel_.show();
	documentoLoginLista.main.mascara.hide();
}
};
Ext.onReady(documentoLoginAviso.main.init, documentoLoginAviso.main);
</script>
