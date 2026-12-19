<script type="text/javascript">
Ext.ns("documentoLoginEditar");
documentoLoginEditar.main = {
init:function(){
	this.OBJ = paqueteComunJS.funcion.doJSON({stringData:'{!! $data !!}'});
	this.esEdicion = @if(empty($registroId)) false @else true @endif;

	this._token = new Ext.form.Hidden({
		name: '_token',
		value: '{{ csrf_token() }}'
	});

	this.cmbCategoria = new Ext.form.ComboBox({
		fieldLabel: 'Categoría',
		store: new Ext.data.ArrayStore({
			fields: ['id', 'texto'],
			data: [
				['MANUAL', 'Manual'],
				['INSTRUCTIVO', 'Instructivo'],
				['NORMATIVA', 'Normativa']
			]
		}),
		valueField: 'id',
		displayField: 'texto',
		hiddenName: 'de_categoria',
		mode: 'local',
		triggerAction: 'all',
		editable: false,
		width: 240,
		allowBlank: false,
		value: this.OBJ.de_categoria || 'MANUAL'
	});

	this.de_titulo = new Ext.form.TextField({
		fieldLabel: 'Título',
		name: 'de_titulo',
		value: this.OBJ.de_titulo || '',
		width: 390,
		maxLength: 200,
		allowBlank: false,
		emptyText: 'Ej: Manual POA 2026'
	});

	this.de_descripcion = new Ext.form.TextArea({
		fieldLabel: 'Descripción',
		name: 'de_descripcion',
		value: this.OBJ.de_descripcion || '',
		width: 390,
		height: 65,
		allowBlank: true,
		emptyText: 'Descripción breve del documento (opcional)'
	});

	this.archivo = new Ext.ux.form.FileUploadField({
		fieldLabel: this.esEdicion ? 'Reemplazar Archivo' : 'Archivo',
		name: 'archivo',
		emptyText: this.esEdicion
			? 'Opcional — actual: ' + (this.OBJ.nb_archivo_original || '')
			: 'Seleccione un archivo (PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX)',
		buttonText: '',
		buttonCfg: {
			iconCls: 'icon-descargar'
		},
		width: 390,
		allowBlank: this.esEdicion
	});

	this.nu_orden = new Ext.form.NumberField({
		fieldLabel: 'Orden',
		name: 'nu_orden',
		value: this.OBJ.nu_orden || 1,
		width: 90,
		allowBlank: false,
		allowDecimals: false,
		allowNegative: false,
		minValue: 1
	});

	this.in_activo = new Ext.form.Checkbox({
		fieldLabel: 'Estado',
		boxLabel: 'Activo (visible en el Login)',
		name: 'in_activo',
		checked: (this.OBJ.in_activo === false || this.OBJ.in_activo === 'f' || this.OBJ.in_activo === 0) ? false : true
	});

	this.panelInfo = new Ext.Panel({
		baseCls: 'x-plain',
		style: 'margin-top:6px;padding:8px;background:#EDF4FD;border:1px solid #99BBE8;font-size:11px;color:#000;line-height:1.45;',
		html: '<b>Nota:</b> Solo las categorías que tengan al menos un documento <b>Activo</b> se mostrarán en la pantalla de inicio de sesión (Manuales, Instructivos y Normativas).'
	});

	this.btnGuardar = new Ext.Button({
		text: 'Guardar',
		iconCls: 'icon-guardar',
		handler: function(){
			if(!documentoLoginEditar.main.formPanel_.getForm().isValid()){
				Ext.Msg.alert("Alerta", "Debe completar los campos obligatorios marcados en rojo.");
				return false;
			}
			documentoLoginEditar.main.formPanel_.getForm().submit({
				method: 'POST',
				@if(empty($registroId))
					url: '{{ URL::to("mantenimiento/documento-login/guardar") }}',
				@else
					url: '{{ URL::to("mantenimiento/documento-login/guardar") }}/{{ $registroId }}',
				@endif
				waitMsg: 'Guardando documento, por favor espere...',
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
						errores = 'Error al guardar el documento. Verifique que el archivo no supere el límite del servidor.';
					}
					Ext.MessageBox.alert('Error', errores);
				},
				success: function(form, action){
					Ext.MessageBox.show({
						title: 'Mensaje',
						msg: (action.result && action.result.msg) ? action.result.msg : 'Documento guardado con éxito.',
						closable: false,
						icon: Ext.MessageBox.INFO,
						resizable: false,
						buttons: Ext.MessageBox.OK
					});
					documentoLoginLista.main.store_lista.reload();
					documentoLoginEditar.main.winformPanel_.close();
				}
			});
		}
	});

	this.btnSalir = new Ext.Button({
		text: 'Salir',
		iconCls: 'icon-cancelar',
		handler: function(){
			documentoLoginEditar.main.winformPanel_.close();
		}
	});

	var formItems = [
		this._token,
		this.cmbCategoria,
		this.de_titulo,
		this.de_descripcion,
		this.archivo,
		this.nu_orden
	];
	@if(!empty($registroId))
		formItems.push(this.in_activo);
	@endif
	formItems.push(this.panelInfo);

	this.formPanel_ = new Ext.form.FormPanel({
		width: 550,
		labelWidth: 125,
		border: false,
		autoHeight: true,
		bodyStyle: 'padding:12px;',
		fileUpload: true,
		items: formItems
	});

	this.winformPanel_ = new Ext.Window({
		title: @if(empty($registroId)) 'Cargar Documento del Login' @else 'Editar Documento del Login' @endif,
		modal: true,
		constrain: true,
		width: 565,
		frame: true,
		closable: true,
		autoHeight: true,
		items: [this.formPanel_],
		buttons: [this.btnGuardar, this.btnSalir],
		buttonAlign: 'center'
	});

	this.winformPanel_.show();
	documentoLoginLista.main.mascara.hide();
}
};
Ext.onReady(documentoLoginEditar.main.init, documentoLoginEditar.main);
</script>
