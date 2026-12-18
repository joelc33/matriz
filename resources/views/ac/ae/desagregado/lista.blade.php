<script type="text/javascript">
Ext.ns("acDesagregadoLista");

function acDesagregadoEstado(val){
	if(val === true || val === 't' || val === 1 || val === '1'){
		return '<span style="color:green;font-weight:bold;">Activo</span>';
	}else if(val === false || val === 'f' || val === 0 || val === '0'){
		return '<span style="color:red;font-weight:bold;">Inactivo</span>';
	}
	return val; 
}

acDesagregadoLista.main = {
init:function(){
	var self = this;
	this.mascara = new Ext.LoadMask(Ext.getBody(), {msg:"Cargando..."});
	this.ejercicioInicial = '{{ $ejercicio }}';
	this.puedeEditar = {{ $puedeEditar ? 'true' : 'false' }};

	// Stores
	this.store_lista = this.getLista();
	this.store_ef = this.getStoreEF();
	this.store_ac = this.getStoreAC();
	this.store_ae = this.getStoreAE();

	// Botón Nuevo
	this.nuevo = new Ext.Button({
		text: 'Nuevo',
		iconCls: 'icon-nuevo',
		handler: function(){
			acDesagregadoLista.main.mascara.show();
			var params = {
				ejercicio: acDesagregadoLista.main.cmbEjercicio.getValue() || acDesagregadoLista.main.ejercicioInicial,
				ac: acDesagregadoLista.main.cmbAc.getValue() || '',
				ae: acDesagregadoLista.main.cmbAe.getValue() || ''
			};
			Ext.get('formularioAcDesagregado').load({
				url: "{{ URL::to('ac/partida/desagregado/nuevo') }}",
				params: params,
				method: 'GET',
				scripts: true,
				text: "Cargando.."
			});
		}
	});

	// Botón Editar
	this.editar = new Ext.Button({
		text: 'Editar',
		iconCls: 'icon-editar',
		disabled: true,
		handler: function(){
			var rec = acDesagregadoLista.main.gridPanel_.getSelectionModel().getSelected();
			if(!rec){ return; }
			acDesagregadoLista.main.mascara.show();
			Ext.get('formularioAcDesagregado').load({
				url: "{{ URL::to('ac/partida/desagregado/editar') }}/" + rec.get('id'),
				scripts: true,
				text: "Cargando.."
			});
		}
	});

	// Botón Eliminar
	this.eliminar = new Ext.Button({
		text: 'Eliminar',
		iconCls: 'icon-eliminar',
		disabled: true,
		handler: function(){
			var rec = acDesagregadoLista.main.gridPanel_.getSelectionModel().getSelected();
			if(!rec){ return; }
			Ext.MessageBox.confirm(
				'Confirmación',
				'¿Realmente desea eliminar la partida desagregada <b>' + rec.get('co_partida') + '</b>?',
				function(boton){
					if(boton == "yes"){
						acDesagregadoLista.main.mascara.show();
						Ext.Ajax.request({
							method: 'POST',
							url: '{{ URL::to("ac/partida/desagregado/eliminar") }}',
							params: {
								_token: '{{ csrf_token() }}',
								id: rec.get('id')
							},
							success: function(result){
								var obj = Ext.util.JSON.decode(result.responseText);
								acDesagregadoLista.main.mascara.hide();
								if(obj.success == "true" || obj.success === true){
									acDesagregadoLista.main.store_lista.reload();
									Ext.Msg.alert("Notificación", obj.msg);
								}else{
									Ext.Msg.alert("Error", obj.msg);
								}
							},
							failure: function(){
								acDesagregadoLista.main.mascara.hide();
								Ext.Msg.alert("Error", "No se pudo comunicar con el servidor.");
							}
						});
					}
				}
			);
		}
	});

	// Botón Carga Masiva Excel
	this.cargaMasiva = new Ext.Button({
		text: 'Carga Masiva (Excel)',
		iconCls: 'icon-excel',
		handler: function(){
			acDesagregadoLista.main.mascara.show();
			Ext.get('formularioAcDesagregado').load({
				url: "{{ URL::to('ac/partida/desagregado/cargar') }}",
				method: 'GET',
				scripts: true,
				text: "Cargando.."
			});
		}
	});

	// Botón Descargar Catálogo Excel desde t54_ac_ae_partidas
	this.plantilla = new Ext.Button({
		text: 'Descargar Catálogo Excel',
		iconCls: 'icon-descargar',
		handler: function(){
			var ef = acDesagregadoLista.main.cmbEjercicio.getValue() || acDesagregadoLista.main.ejercicioInicial;
			var ac = acDesagregadoLista.main.cmbAc.getValue() || '';
			var ae = acDesagregadoLista.main.cmbAe.getValue() || '';
			var url = "{{ URL::to('ac/partida/desagregado/plantilla') }}?ejercicio=" + encodeURIComponent(ef);
			if(ac){ url += "&ac=" + encodeURIComponent(ac); }
			if(ae){ url += "&ae=" + encodeURIComponent(ae); }
			window.open(url, "_blank");
		}
	});

	// Buscador rápido
	this.buscador = new Ext.form.TwinTriggerField({
		initComponent : function(){
			Ext.ux.form.SearchField.superclass.initComponent.call(this);
			this.on('specialkey', function(f, e){
				if(e.getKey() == e.ENTER){
					this.onTrigger2Click();
				}
			}, this);
		},
		xtype: 'twintriggerfield',
		trigger1Class: 'x-form-clear-trigger',
		trigger2Class: 'x-form-search-trigger',
		enableKeyEvents : true,
		validationEvent: false,
		validateOnBlur: false,
		emptyText: 'Buscar partida, denominación, aplicación o ejecutor...',
		width: 300,
		paramName : 'variable',
		onTrigger1Click : function(){
			this.setRawValue('');
			this.applyEmptyText();
			this.value = '';
			acDesagregadoLista.main.recargarGrid();
		},
		onTrigger2Click : function(){
			acDesagregadoLista.main.recargarGrid();
		}
	});

	// Combo Ejercicio Fiscal
	this.cmbEjercicio = new Ext.form.ComboBox({
		store: this.store_ef,
		valueField: 'id',
		displayField: 'id',
		triggerAction: 'all',
		mode: 'local',
		editable: false,
		width: 85,
		emptyText: 'Ejercicio',
		listeners: {
			select: function(cmb, rec){
				acDesagregadoLista.main.cmbAc.clearValue();
				acDesagregadoLista.main.cmbAe.clearValue();
				acDesagregadoLista.main.store_ae.removeAll();
				acDesagregadoLista.main.store_ac.load({
					params: { ejercicio: rec.get('id') }
				});
				acDesagregadoLista.main.recargarGrid();
			}
		}
	});

	// Combo Acción Centralizada
	this.cmbAc = new Ext.form.ComboBox({
		store: this.store_ac,
		valueField: 'id',
		displayField: 'de_combo',
		typeAhead: false,
		forceSelection: false,
		triggerAction: 'all',
		mode: 'local',
		anyMatch: true,
		width: 320,
		listWidth: 520,
		emptyText: 'Todas las Acciones Centralizadas...',
		listeners: {
			select: function(cmb, rec){
				acDesagregadoLista.main.cmbAe.clearValue();
				acDesagregadoLista.main.store_ae.load({
					params: { ac: rec.get('id') }
				});
				acDesagregadoLista.main.recargarGrid();
			}
		}
	});

	// Combo Acción Específica
	this.cmbAe = new Ext.form.ComboBox({
		store: this.store_ae,
		valueField: 'id',
		displayField: 'de_combo',
		triggerAction: 'all',
		mode: 'local',
		editable: false,
		width: 250,
		listWidth: 420,
		emptyText: 'Todas las Acciones Específicas...',
		listeners: {
			select: function(){
				acDesagregadoLista.main.recargarGrid();
			}
		}
	});

	// Botón Limpiar Filtros
	this.btnLimpiarFiltros = new Ext.Button({
		text: 'Limpiar Filtros',
		iconCls: 'icon-cancelar',
		handler: function(){
			acDesagregadoLista.main.cmbEjercicio.setValue(acDesagregadoLista.main.ejercicioInicial);
			acDesagregadoLista.main.cmbAc.clearValue();
			acDesagregadoLista.main.cmbAe.clearValue();
			acDesagregadoLista.main.store_ae.removeAll();
			acDesagregadoLista.main.buscador.setRawValue('');
			acDesagregadoLista.main.store_ac.load({
				params: { ejercicio: acDesagregadoLista.main.ejercicioInicial }
			});
			acDesagregadoLista.main.recargarGrid();
		}
	});

	// Etiqueta de resumen de montos
	this.lblResumen = new Ext.Toolbar.TextItem({
		text: '<span style="font-weight:bold;color:#15428B;">Total Desagregado: Bs. 0,00</span>'
	});

	// Armar botones principales según permiso
	var tbarItems = [];
	if(this.puedeEditar){
		tbarItems.push(this.nuevo, '-', this.editar, '-', this.eliminar, '-', this.cargaMasiva, '-', this.plantilla, '-');
	}
	tbarItems.push(this.buscador, '->', this.lblResumen);

	// Segunda barra con filtros en cascada
	this.tbarFiltros = new Ext.Toolbar({
		items: [
			'<span style="font-weight:bold;">Ejercicio:</span>', ' ', this.cmbEjercicio,
			'-',
			'<span style="font-weight:bold;">Acción Centralizada:</span>', ' ', this.cmbAc,
			'-',
			'<span style="font-weight:bold;">Acción Específica:</span>', ' ', this.cmbAe,
			'-',
			this.btnLimpiarFiltros
		]
	});

	// Grid principal
	this.gridPanel_ = new Ext.grid.GridPanel({
		iconCls: 'icon-libro',
		store: this.store_lista,
		border: false,
		loadMask: true,
		autoWidth: true,
		height: 520,
		tbar: tbarItems,
		columns: [
			new Ext.grid.RowNumberer({width: 35}),
			{header: 'id', hidden: true, menuDisabled: true, dataIndex: 'id'},
			{header: 'Ejercicio', width: 65, align: 'center', menuDisabled: true, sortable: true, dataIndex: 'id_tab_ejercicio_fiscal'},
			{header: 'Código AC', width: 135, menuDisabled: true, sortable: true, dataIndex: 'codigo_ac'},
			{header: 'Ejecutor', width: 220, menuDisabled: true, sortable: true, renderer: textoLargo, dataIndex: 'ejecutor_completo'},
			{header: 'Acción Específica', width: 200, menuDisabled: true, sortable: true, renderer: textoLargo, dataIndex: 'ae_completa'},
			{header: 'Partida', width: 110, align: 'center', menuDisabled: true, sortable: true, dataIndex: 'co_partida'},
			{header: 'Aplicación', width: 80, align: 'center', menuDisabled: true, sortable: true, dataIndex: 'nu_aplicacion'},
			{header: 'Denominación', width: 280, menuDisabled: true, sortable: true, renderer: textoLargo, dataIndex: 'de_denominacion'},
			{header: 'Monto (Bs.)', width: 125, align: 'right', menuDisabled: true, sortable: true, renderer: formatoNumero, dataIndex: 'mo_partida'},
			{header: 'Estado', width: 70, align: 'center', menuDisabled: true, sortable: true, renderer: acDesagregadoEstado, dataIndex: 'in_activo'}
		],
		stripeRows: true,
		autoScroll: true,
		stateful: false,
		listeners: {
			render: function(grid){
				acDesagregadoLista.main.tbarFiltros.render(grid.tbar);
			},
			cellclick: function(){
				if(acDesagregadoLista.main.puedeEditar){
					acDesagregadoLista.main.editar.enable();
					acDesagregadoLista.main.eliminar.enable();
				}
			},
			rowdblclick: function(){
				if(acDesagregadoLista.main.puedeEditar){
					acDesagregadoLista.main.editar.handler();
				}
			}
		},
		bbar: new Ext.PagingToolbar({
			pageSize: 30,
			store: this.store_lista,
			displayInfo: true,
			displayMsg: '<span style="color:black">Registros: {0} - {1} de {2}</span>',
			emptyMsg: '<span style="color:black">No se encontraron partidas desagregadas</span>'
		})
	});

	this.gridPanel_.render("contenedorAcDesagregadoLista");

	// Cargar combos iniciales
	this.store_ef.load({
		callback: function(){
			acDesagregadoLista.main.cmbEjercicio.setValue(acDesagregadoLista.main.ejercicioInicial);
		}
	});
	this.store_ac.load({
		params: { ejercicio: this.ejercicioInicial }
	});

	// Actualizar botones y resumen al cargar store
	this.store_lista.on('load', function(store){
		acDesagregadoLista.main.editar.disable();
		acDesagregadoLista.main.eliminar.disable();
		var raw = store.reader && store.reader.jsonData ? store.reader.jsonData : null;
		if(raw && raw.resumen){
			var html = '<span style="font-weight:bold;color:#15428B;">Total Desagregado: Bs. ' + formatoNumero(raw.resumen.total_monto || 0) + '</span>';
			if(raw.resumen.monto_ae !== null && raw.resumen.monto_ae !== undefined){
				var dif = raw.resumen.diferencia || 0;
				var colorDif = (Math.abs(dif) < 0.01) ? 'green' : '#B91C1C';
				html += ' &nbsp;|&nbsp; <span style="font-weight:bold;color:#000;">Monto AE: Bs. ' + formatoNumero(raw.resumen.monto_ae) + '</span>';
				html += ' &nbsp;|&nbsp; <span style="font-weight:bold;color:' + colorDif + ';">Dif.: Bs. ' + formatoNumero(dif) + '</span>';
			}
			acDesagregadoLista.main.lblResumen.setText(html);
		}
	});

	this.store_lista.on('beforeload', function(){
		if(typeof panel_detalle !== 'undefined' && panel_detalle.collapse){
			panel_detalle.collapse();
		}
	});

	// Carga inicial del grid
	this.recargarGrid();
},

recargarGrid: function(){
	var ej = this.cmbEjercicio.getValue() || this.ejercicioInicial;
	var ac = this.cmbAc.getValue() || '';
	var ae = this.cmbAe.getValue() || '';
	var q  = this.buscador.getRawValue() || '';

	this.store_lista.baseParams = {
		_token: '{{ csrf_token() }}',
		paginar: 'si',
		ejercicio: ej,
		ac: ac,
		ae: ae,
		variable: q
	};
	this.store_lista.load({ params: { start: 0, limit: 30 } });
},

getLista: function(){
	return new Ext.data.JsonStore({
		url: '{{ URL::to("ac/partida/desagregado/storeLista") }}',
		root: 'data',
		totalProperty: 'total',
		fields: [
			{name: 'id'},
			{name: 'td_tab_ac'},
			{name: 'id_tab_ac_ae_predefinida'},
			{name: 'id_tab_ejercicio_fiscal'},
			{name: 'codigo_ac'},
			{name: 'id_ejecutor'},
			{name: 'tx_ejecutor'},
			{name: 'de_ac'},
			{name: 'nu_ae'},
			{name: 'de_ae'},
			{name: 'co_partida'},
			{name: 'nu_aplicacion'},
			{name: 'de_denominacion'},
			{name: 'mo_partida'},
			{name: 'in_activo'},
			{
				name: 'ejecutor_completo',
				convert: function(v, r){
					return (r.id_ejecutor ? r.id_ejecutor.trim() + ' - ' : '') + (r.tx_ejecutor || '');
				}
			},
			{
				name: 'ae_completa',
				convert: function(v, r){
					var num = r.nu_ae ? String(r.nu_ae) : '';
					if(num.length === 1){ num = '0' + num; }
					return (num ? num + ' - ' : '') + (r.de_ae || '');
				}
			}
		]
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
		fields: [
			{name: 'id'},
			{name: 'codigo'},
			{name: 'de_combo'},
			{name: 'monto'}
		]
	});
},

getStoreAE: function(){
	return new Ext.data.JsonStore({
		url: '{{ URL::to("ac/partida/desagregado/combo/ae") }}',
		root: 'data',
		fields: [
			{name: 'id'},
			{name: 'nu_numero'},
			{name: 'de_nombre'},
			{name: 'monto'},
			{name: 'de_combo'}
		]
	});
}
};
Ext.onReady(acDesagregadoLista.main.init, acDesagregadoLista.main);
</script>
<div id="contenedorAcDesagregadoLista"></div>
<div id="formularioAcDesagregado"></div>
