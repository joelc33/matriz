<script type="text/javascript">
Ext.ns("acDesagregadoEditar");
acDesagregadoEditar.main = {
init:function(){
	this.OBJ = paqueteComunJS.funcion.doJSON({stringData:'{!! $data !!}'});

	this.store_ef = this.getStoreEF();
	this.store_ac = this.getStoreAC();
	this.store_ae = this.getStoreAE();
	this.store_aplicacion = this.getStoreAplicacion();

	this._token = new Ext.form.Hidden({
		name: '_token',
		value: '{{ csrf_token() }}'
	});

	this.cmbEjercicio = new Ext.form.ComboBox({
		fieldLabel: 'Ejercicio Fiscal',
		store: this.store_ef,
		valueField: 'id',
		displayField: 'id',
		hiddenName: 'id_tab_ejercicio_fiscal',
		triggerAction: 'all',
		mode: 'local',
		editable: false,
		width: 120,
		emptyText: 'Seleccione...',
		allowBlank: false,
		listeners: {
			select: function(cmb, rec){
				acDesagregadoEditar.main.cmbAc.clearValue();
				acDesagregadoEditar.main.cmbAe.clearValue();
				acDesagregadoEditar.main.store_ae.removeAll();
				acDesagregadoEditar.main.store_ac.load({
					params: { ejercicio: rec.get('id') }
				});
			}
		}
	});

	this.cmbAc = new Ext.form.ComboBox({
		fieldLabel: 'Acción Centralizada',
		store: this.store_ac,
		valueField: 'id',
		displayField: 'de_combo',
		hiddenName: 'td_tab_ac',
		typeAhead: false,
		forceSelection: true,
		triggerAction: 'all',
		mode: 'local',
		width: 440,
		listWidth: 540,
		emptyText: 'Seleccione Acción Centralizada...',
		allowBlank: false,
		listeners: {
			select: function(cmb, rec){
				acDesagregadoEditar.main.cmbAe.clearValue();
				acDesagregadoEditar.main.store_ae.load({
					params: { ac: rec.get('id') }
				});
			}
		}
	});

	this.cmbAe = new Ext.form.ComboBox({
		fieldLabel: 'Acción Específica',
		store: this.store_ae,
		valueField: 'id',
		displayField: 'de_combo',
		hiddenName: 'id_tab_ac_ae_predefinida',
		triggerAction: 'all',
		mode: 'local',
		editable: false,
		width: 440,
		listWidth: 480,
		emptyText: 'Seleccione Acción Específica...',
		allowBlank: false
	});

	this.co_partida = new Ext.form.TextField({
		fieldLabel: 'Código Partida',
		name: 'co_partida',
		value: this.OBJ.co_partida || '',
		width: 180,
		allowBlank: false,
		minLength: 9,
		maxLength: 15,
		maskRe: /[0-9]/,
		emptyText: 'Ej: 401010100000',
		autoCreate: {tag: 'input', type: 'text', autocomplete: 'off', maxlength: 15}
	});

	this.btnBuscarPartida = new Ext.Button({
		text: 'Buscar Denominación',
		iconCls: 'icon-buscar',
		handler: function(){
			var codigo = acDesagregadoEditar.main.co_partida.getValue();
			var ef = acDesagregadoEditar.main.cmbEjercicio.getValue();
			if(!codigo || codigo.length < 3){
				Ext.Msg.alert("Aviso", "Ingrese el código de la partida antes de buscar.");
				return;
			}
			Ext.Ajax.request({
				method: 'POST',
				url: '{{ URL::to("ac/partida/desagregado/buscar/partida") }}',
				params: {
					_token: '{{ csrf_token() }}',
					co_partida: codigo,
					id_tab_ejercicio_fiscal: ef
				},
				success: function(resp){
					var obj = Ext.util.JSON.decode(resp.responseText);
					if(obj.success && obj.data && obj.data.tx_nombre){
						acDesagregadoEditar.main.de_denominacion.setValue(obj.data.tx_nombre);
					}else{
						Ext.Msg.alert("Notificación", obj.msg || "No se encontró la partida en el catálogo.");
					}
				},
				failure: function(){
					Ext.Msg.alert("Error", "No se pudo consultar el catálogo de partidas.");
				}
			});
		}
	});

	this.partidaComposite = new Ext.form.CompositeField({
		fieldLabel: 'Código Partida',
		items: [
			this.co_partida,
			this.btnBuscarPartida
		]
	});

	this.de_denominacion = new Ext.form.TextArea({
		fieldLabel: 'Denominación',
		name: 'de_denominacion',
		value: this.OBJ.de_denominacion || '',
		width: 440,
		height: 75,
		maxLength: 600,
		allowBlank: false
	});

	this.cmbAplicacion = new Ext.form.ComboBox({
		fieldLabel: 'Aplicación',
		store: this.store_aplicacion,
		valueField: 'co_aplicacion',
		displayField: 'de_combo',
		hiddenName: 'nu_aplicacion',
		typeAhead: false,
		forceSelection: false,
		triggerAction: 'all',
		mode: 'local',
		width: 440,
		listWidth: 480,
		emptyText: 'Seleccione o escriba el código de aplicación (opcional)...',
		allowBlank: true
	});

	this.mo_partida = new Ext.form.NumberField({
		fieldLabel: 'Monto (Bs.)',
		name: 'mo_partida',
		value: (this.OBJ.mo_partida !== '' && this.OBJ.mo_partida !== null && this.OBJ.mo_partida !== undefined) ? this.OBJ.mo_partida : '',
		width: 180,
		allowBlank: false,
		allowNegative: false,
		allowDecimals: true,
		decimalPrecision: 2,
		minValue: 0
	});

	this.in_activo = new Ext.form.Checkbox({
		fieldLabel: 'Activo',
		name: 'in_activo',
		checked: (this.OBJ.in_activo === false || this.OBJ.in_activo === 'f' || this.OBJ.in_activo === 0) ? false : true
	});

	this.guardar = new Ext.Button({
		text: 'Guardar',
		iconCls: 'icon-guardar',
		handler: function(){
			if(!acDesagregadoEditar.main.formPanel_.getForm().isValid()){
				Ext.Msg.alert("Alerta", "Debe completar los campos obligatorios marcados en rojo.");
				return false;
			}
			// Asegurar que si el usuario escribió un código de aplicación libre, se envíe en nu_aplicacion
			var cmbApp = acDesagregadoEditar.main.cmbAplicacion;
			var rawApp = Ext.util.Format.trim(cmbApp.getRawValue() || '');
			if(rawApp && rawApp !== cmbApp.emptyText && !cmbApp.getValue()){
				cmbApp.setValue(rawApp);
			}
			acDesagregadoEditar.main.formPanel_.getForm().submit({
				method: 'POST',
				@if(empty($registroId))
					url: '{{ URL::to("ac/partida/desagregado/guardar") }}',
				@else
					url: '{{ URL::to("ac/partida/desagregado/guardar") }}/{{ $registroId }}',
				@endif
				waitMsg: 'Guardando datos, por favor espere...',
				waitTitle: 'Enviando',
				failure: function(form, action){
					var errores = '';
					if(action.result && action.result.msg){
						for(var k in action.result.msg){
							errores += action.result.msg[k] + '<br>';
						}
					}else{
						errores = 'Error al guardar el registro.';
					}
					Ext.MessageBox.alert('Error en transacción', errores);
				},
				success: function(form, action){
					if(action.result && action.result.success){
						Ext.MessageBox.show({
							title: 'Mensaje',
							msg: action.result.msg,
							closable: false,
							icon: Ext.MessageBox.INFO,
							resizable: false,
							buttons: Ext.MessageBox.OK
						});
					}
					acDesagregadoLista.main.store_lista.reload();
					acDesagregadoEditar.main.winformPanel_.close();
				}
			});
		}
	});

	this.salir = new Ext.Button({
		text: 'Salir',
		iconCls: 'icon-cancelar',
		handler: function(){
			acDesagregadoEditar.main.winformPanel_.close();
		}
	});

	var formItems = [
		this._token,
		this.cmbEjercicio,
		this.cmbAc,
		this.cmbAe,
		this.partidaComposite,
		this.de_denominacion,
		this.cmbAplicacion,
		this.mo_partida
	];
	@if(!empty($registroId))
		formItems.push(this.in_activo);
	@endif

	this.formPanel_ = new Ext.form.FormPanel({
		width: 610,
		labelWidth: 135,
		border: false,
		autoHeight: true,
		autoScroll: true,
		bodyStyle: 'padding:12px;',
		items: formItems
	});

	this.winformPanel_ = new Ext.Window({
		title: @if(empty($registroId)) 'Nueva Partida Desagregada (AC)' @else 'Editar Partida Desagregada (AC)' @endif,
		modal: true,
		constrain: true,
		width: 625,
		frame: true,
		closable: true,
		autoHeight: true,
		items: [this.formPanel_],
		buttons: [this.guardar, this.salir],
		buttonAlign: 'center'
	});

	this.winformPanel_.show();
	acDesagregadoLista.main.mascara.hide();

	// Cargar combos en cascada y preseleccionar valores
	var efVal = this.OBJ.id_tab_ejercicio_fiscal || '';
	var acVal = this.OBJ.td_tab_ac || '';
	var aeVal = this.OBJ.id_tab_ac_ae_predefinida || '';
	var apVal = this.OBJ.nu_aplicacion || '';

	this.store_ef.load({
		callback: function(){
			if(efVal){
				acDesagregadoEditar.main.cmbEjercicio.setValue(efVal);
			}
		}
	});

	if(efVal){
		this.store_ac.load({
			params: { ejercicio: efVal },
			callback: function(){
				if(acVal){
					acDesagregadoEditar.main.cmbAc.setValue(acVal);
					acDesagregadoEditar.main.store_ae.load({
						params: { ac: acVal },
						callback: function(){
							if(aeVal){
								acDesagregadoEditar.main.cmbAe.setValue(aeVal);
							}
						}
					});
				}
			}
		});
	}

	this.store_aplicacion.load({
		callback: function(){
			if(apVal){
				acDesagregadoEditar.main.cmbAplicacion.setValue(apVal);
			}
		}
	});
},

getStoreEF: function(){
	return new Ext.data.JsonStore({
		url: '{{ URL::to("auxiliar/ef") }}',
		root: 'data',
		fields: [{name: 'id'}]
	});
},

getStoreAC: function(){
	return new Ext.data.JsonStore({
		url: '{{ URL::to("ac/partida/desagregado/combo/ac") }}',
		root: 'data',
		fields: [{name: 'id'}, {name: 'codigo'}, {name: 'de_combo'}, {name: 'monto'}]
	});
},

getStoreAE: function(){
	return new Ext.data.JsonStore({
		url: '{{ URL::to("ac/partida/desagregado/combo/ae") }}',
		root: 'data',
		fields: [{name: 'id'}, {name: 'nu_numero'}, {name: 'de_nombre'}, {name: 'monto'}, {name: 'de_combo'}]
	});
},

getStoreAplicacion: function(){
	return new Ext.data.JsonStore({
		url: '{{ URL::to("ac/partida/desagregado/combo/aplicacion") }}',
		root: 'data',
		fields: [{name: 'co_aplicacion'}, {name: 'de_aplicacion'}, {name: 'de_combo'}]
	});
}
};
Ext.onReady(acDesagregadoEditar.main.init, acDesagregadoEditar.main);
</script>
