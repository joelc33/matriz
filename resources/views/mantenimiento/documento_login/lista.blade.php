<script type="text/javascript">
Ext.ns("documentoLoginLista");

function docLoginCategoriaRenderer(val){
	if(val === 'MANUAL'){
		return '<span style="display:inline-block;padding:2px 8px;border-radius:10px;background:#DBEAFE;color:#1D4ED8;font-weight:bold;font-size:11px;">Manual</span>';
	}else if(val === 'INSTRUCTIVO'){
		return '<span style="display:inline-block;padding:2px 8px;border-radius:10px;background:#E0F2FE;color:#0369A1;font-weight:bold;font-size:11px;">Instructivo</span>';
	}else if(val === 'NORMATIVA'){
		return '<span style="display:inline-block;padding:2px 8px;border-radius:10px;background:#EDE9FE;color:#6D28D9;font-weight:bold;font-size:11px;">Normativa</span>';
	}
	return val;
}

function docLoginTamanoRenderer(val){
	var bytes = parseInt(val, 10) || 0;
	if(bytes < 1024){ return bytes + ' B'; }
	if(bytes < 1048576){ return (bytes / 1024).toFixed(1) + ' KB'; }
	return (bytes / 1048576).toFixed(2) + ' MB';
}

function docLoginEstadoRenderer(val){
	if(val === true || val === 't' || val === 1 || val === '1'){
		return '<span style="color:green;font-weight:bold;">Activo</span>';
	}
	return '<span style="color:red;font-weight:bold;">Inactivo</span>';
}

documentoLoginLista.main = {
init:function(){
	this.mascara = new Ext.LoadMask(Ext.getBody(), {msg:"Cargando..."});
	this.puedeEditar = {{ $puedeEditar ? 'true' : 'false' }};
	this.avisoActivo = {{ !empty($avisoActivo) ? 'true' : 'false' }};

	this.store_lista = this.getLista();

	this.btnAviso = new Ext.Button({
		text: 'Aviso del Administrador',
		iconCls: 'icon-autorizacion',
		handler: function(){
			documentoLoginLista.main.mascara.show();
			Ext.get('formularioDocumentoLogin').load({
				url: "{{ URL::to('mantenimiento/documento-login/aviso') }}",
				method: 'GET',
				scripts: true,
				text: "Cargando.."
			});
		}
	});

	this.lblEstadoAviso = new Ext.Toolbar.TextItem({
		text: ''
	});

	this.nuevo = new Ext.Button({
		text: 'Nuevo Documento',
		iconCls: 'icon-nuevo',
		handler: function(){
			documentoLoginLista.main.mascara.show();
			var cat = documentoLoginLista.main.cmbCategoria.getValue() || '';
			Ext.get('formularioDocumentoLogin').load({
				url: "{{ URL::to('mantenimiento/documento-login/nuevo') }}",
				params: { categoria: cat === 'TODOS' ? '' : cat },
				method: 'GET',
				scripts: true,
				text: "Cargando.."
			});
		}
	});

	this.editar = new Ext.Button({
		text: 'Editar',
		iconCls: 'icon-editar',
		disabled: true,
		handler: function(){
			var rec = documentoLoginLista.main.gridPanel_.getSelectionModel().getSelected();
			if(!rec){ return; }
			documentoLoginLista.main.mascara.show();
			Ext.get('formularioDocumentoLogin').load({
				url: "{{ URL::to('mantenimiento/documento-login/editar') }}/" + rec.get('id'),
				method: 'GET',
				scripts: true,
				text: "Cargando.."
			});
		}
	});

	this.descargar = new Ext.Button({
		text: 'Descargar',
		iconCls: 'icon-descargar',
		disabled: true,
		handler: function(){
			var rec = documentoLoginLista.main.gridPanel_.getSelectionModel().getSelected();
			if(!rec){ return; }
			window.open(rec.get('url_descarga'), '_blank');
		}
	});

	this.eliminar = new Ext.Button({
		text: 'Eliminar',
		iconCls: 'icon-eliminar',
		disabled: true,
		handler: function(){
			var rec = documentoLoginLista.main.gridPanel_.getSelectionModel().getSelected();
			if(!rec){ return; }
			Ext.MessageBox.confirm(
				'Confirmación',
				'¿Realmente desea eliminar el documento <b>' + Ext.util.Format.htmlEncode(rec.get('de_titulo')) + '</b>?',
				function(boton){
					if(boton == "yes"){
						documentoLoginLista.main.mascara.show();
						Ext.Ajax.request({
							method: 'POST',
							url: '{{ URL::to("mantenimiento/documento-login/eliminar") }}',
							params: {
								_token: '{{ csrf_token() }}',
								id: rec.get('id')
							},
							success: function(result){
								var obj = Ext.util.JSON.decode(result.responseText);
								documentoLoginLista.main.mascara.hide();
								if(obj.success == "true" || obj.success === true){
									documentoLoginLista.main.store_lista.reload();
									Ext.Msg.alert("Notificación", obj.msg);
								}else{
									Ext.Msg.alert("Error", obj.msg);
								}
							},
							failure: function(){
								documentoLoginLista.main.mascara.hide();
								Ext.Msg.alert("Error", "No se pudo comunicar con el servidor.");
							}
						});
					}
				}
			);
		}
	});

	this.cmbCategoria = new Ext.form.ComboBox({
		store: new Ext.data.ArrayStore({
			fields: ['id', 'texto'],
			data: [
				['TODOS', 'Todas las Categorías'],
				['MANUAL', 'Manuales'],
				['INSTRUCTIVO', 'Instructivos'],
				['NORMATIVA', 'Normativas']
			]
		}),
		valueField: 'id',
		displayField: 'texto',
		mode: 'local',
		triggerAction: 'all',
		editable: false,
		value: 'TODOS',
		width: 160,
		listeners: {
			select: function(){
				documentoLoginLista.main.recargarGrid();
			}
		}
	});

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
		emptyText: 'Buscar por título, descripción o archivo...',
		width: 280,
		paramName : 'variable',
		onTrigger1Click : function(){
			this.setRawValue('');
			this.applyEmptyText();
			this.value = '';
			documentoLoginLista.main.recargarGrid();
		},
		onTrigger2Click : function(){
			documentoLoginLista.main.recargarGrid();
		}
	});

	var tbarItems = [];
	if(this.puedeEditar){
		tbarItems.push(this.nuevo, '-', this.editar, '-', this.eliminar, '-', this.btnAviso, '-');
	}
	tbarItems.push(
		this.descargar,
		'-',
		'<span style="font-weight:bold;">Categoría:</span>', ' ', this.cmbCategoria,
		'-',
		this.buscador,
		'->',
		this.lblEstadoAviso
	);

	this.gridPanel_ = new Ext.grid.GridPanel({
		iconCls: 'icon-libro',
		store: this.store_lista,
		border: false,
		loadMask: true,
		autoWidth: true,
		height: 510,
		tbar: tbarItems,
		columns: [
			new Ext.grid.RowNumberer({width: 35}),
			{header: 'id', hidden: true, menuDisabled: true, dataIndex: 'id'},
			{header: 'Categoría', width: 105, align: 'center', menuDisabled: true, sortable: true, renderer: docLoginCategoriaRenderer, dataIndex: 'de_categoria'},
			{header: 'Título', width: 250, menuDisabled: true, sortable: true, renderer: textoLargo, dataIndex: 'de_titulo'},
			{header: 'Descripción', width: 230, menuDisabled: true, sortable: false, renderer: textoLargo, dataIndex: 'de_descripcion'},
			{header: 'Archivo', width: 220, menuDisabled: true, sortable: true, renderer: textoLargo, dataIndex: 'nb_archivo_original'},
			{header: 'Tamaño', width: 85, align: 'right', menuDisabled: true, sortable: true, renderer: docLoginTamanoRenderer, dataIndex: 'nu_tamano'},
			{header: 'Orden', width: 60, align: 'center', menuDisabled: true, sortable: true, dataIndex: 'nu_orden'},
			{header: 'Estado', width: 75, align: 'center', menuDisabled: true, sortable: true, renderer: docLoginEstadoRenderer, dataIndex: 'in_activo'},
			{header: 'Cargado por', width: 105, align: 'center', menuDisabled: true, sortable: true, dataIndex: 'usuario'}
		],
		stripeRows: true,
		autoScroll: true,
		stateful: false,
		listeners: {
			cellclick: function(){
				documentoLoginLista.main.descargar.enable();
				if(documentoLoginLista.main.puedeEditar){
					documentoLoginLista.main.editar.enable();
					documentoLoginLista.main.eliminar.enable();
				}
			},
			rowdblclick: function(){
				if(documentoLoginLista.main.puedeEditar){
					documentoLoginLista.main.editar.handler();
				}else{
					documentoLoginLista.main.descargar.handler();
				}
			}
		},
		bbar: new Ext.PagingToolbar({
			pageSize: 30,
			store: this.store_lista,
			displayInfo: true,
			displayMsg: '<span style="color:black">Documentos: {0} - {1} de {2}</span>',
			emptyMsg: '<span style="color:black">No se encontraron documentos cargados para el Login</span>'
		})
	});

	this.gridPanel_.render("contenedorDocumentoLoginLista");

	this.store_lista.on('load', function(){
		documentoLoginLista.main.editar.disable();
		documentoLoginLista.main.eliminar.disable();
		documentoLoginLista.main.descargar.disable();
	});

	this.actualizarBadgeAviso(this.avisoActivo);
	this.recargarGrid();
},

actualizarBadgeAviso: function(activo){
	this.avisoActivo = !!activo;
	if(this.avisoActivo){
		this.lblEstadoAviso.setText('<span style="font-size:11px;color:#047857;font-weight:bold;">Aviso Login: Activo</span>');
	}else{
		this.lblEstadoAviso.setText('<span style="font-size:11px;color:#64748B;font-weight:bold;">Aviso Login: Oculto (Login centrado)</span>');
	}
},

recargarGrid: function(){
	var cat = this.cmbCategoria.getValue() || 'TODOS';
	var q   = this.buscador.getRawValue() || '';
	this.store_lista.baseParams = {
		_token: '{{ csrf_token() }}',
		categoria: cat,
		variable: q
	};
	this.store_lista.load({ params: { start: 0, limit: 30 } });
},

getLista: function(){
	return new Ext.data.JsonStore({
		url: '{{ URL::to("mantenimiento/documento-login/storeLista") }}',
		root: 'data',
		totalProperty: 'total',
		fields: [
			{name: 'id'},
			{name: 'de_categoria'},
			{name: 'de_titulo'},
			{name: 'de_descripcion'},
			{name: 'nb_archivo'},
			{name: 'nb_archivo_original'},
			{name: 'nu_tamano'},
			{name: 'nu_orden'},
			{name: 'in_activo'},
			{name: 'usuario'},
			{name: 'created_at'},
			{name: 'url_descarga'}
		]
	});
}
};
Ext.onReady(documentoLoginLista.main.init, documentoLoginLista.main);
</script>
<div id="contenedorDocumentoLoginLista"></div>
<div id="formularioDocumentoLogin"></div>
