//***V.1.0***
var PosFlagControlListener = ['ModelEvent','$http','prismSessionInfo','PosFlagControlMain','Toast','$state', function(ModelEvent,$http,prismSessionInfo,PosFlagControlMain,Toast,$state) {

	
	//*****************************
	//ANTES DE GUARDAR EL DOCUMENTO
	//*****************************
	var handlerBeforeSaveDocument= function($q, documento){
        var d = $q.defer();	
		console.log('guardando');
		console.log("documento a guardar: ", documento);
		if(documento.pos_flag1!=undefined){
			sessionStorage.setItem('PFCONTROL_POSFGLAG1', documento.pos_flag1);	
		};

		d.resolve();
		return d.promise;
	};

	//*****************************
	//DESPUES DE GUARDAR EL DOCUMENTO
	//*****************************
	var handlerAfterSaveDocument= function($q, documento){
        var d = $q.defer();	
		console.log('After guardando');
		console.log("documento a After guardar: ", documento);

		//PosFlagControlMain.checkPosFlag(documento.sid);
		//PosFlagControlMain.checkReceipt_Type(documento.sid)
		/*
		if(sessionStorage.getItem("TKP_REORGANIZAR_PRECIOS") =="S"){
			console.log("Reorganizando");
			var data = {
						session : sessionStorage.getItem("PRISMAUTH"),
						sid: documento.sid,	
						items:articulos_venta_temp
					}
										
										
			var reqUploadSettings = {
						url: '/api-arpis/Api.php?url=getVerificaPrecios',
						method: "POST",
						dataType: "json",
						contentType: 'application/json',
						params: {
							"json": data
						},
						headers: {
							"accept": "application/json; charset=utf-8;"
						}
			};
			
			var respcupon = $http(reqUploadSettings).then(async(response) => {
								console.log("respuesta API");
								console.log(response);
								$state.go($state.current, {}, { reload: true });
			});	
			
		}*/	
		

		d.resolve();
		return d.promise;
	};

	var handlerAfterSaveItem= function($q, item){
        var d = $q.defer();	
		console.log('After guardando item');
		//PosFlagControlMain.checkPosFlag(documento.sid);
		//PosFlagControlMain.checkReceipt_Type(documento.sid)
		PosFlagControlMain.checkReceipt_Type(item.document_sid);
		d.resolve();
		return d.promise;
	};


	//*****************************
	//DESPUES DE INSERTAR EL ITEM
	//*****************************
	var handlerAfterInsertItem= function($q, item){
        var d = $q.defer();	
		console.log('After insert Item');
		//PosFlagControlMain.checkPosFlag(documento.sid);
		PosFlagControlMain.checkReceipt_Type(item.document_sid);
			
		d.resolve();
		return d.promise;
	};
	
	//*****************************
	//ANTES DE INSERTAR EL ITEM
	//*****************************
	var handlerBeforeInsertItem= function($q, item){
        var d = $q.defer();	
		console.log('Before insert Item');

		 PosFlagControlMain.CheckIfDocHaveMaxItem(item.document_sid,'I').then(function(resultado){
			if (resultado==false)
				d.resolve();
			else{
				console.log('Maximo numero de lineas'); 
				Toast.Error('Validacion','Maximo numero de Items en el documento');
				//d.resolve();
				d.reject(); 
		 	}
		}).catch(function(err){
			console.log(err); 
			Toast.Error('Validacion','Maximo numero de Items en el documento');
			d.reject();
		});
		return d.promise;
	};

	//*****************************
	//DESPUES DE INSERTAR EL ITEM
	//*****************************
	var handlerAfterRemoveItem= function($q, item){
        var d = $q.defer();	
		console.log('After insert Item');
		//PosFlagControlMain.checkPosFlag(documento.sid);
		PosFlagControlMain.checkReceipt_Type(item.document_sid);

		d.resolve();
		return d.promise;
	};
	

	
	//******************
	//ANTES DE INSERTAR
	//******************
	var handlerBeforeInsert= function($q, documento){
		var d = $q.defer();	
		PosFlagControlMain.beforerInsertDocument().then(function(){
			
			d.resolve();
		}).catch(function(err){
			console.log(err);
			d.reject();
		});
		return d.promise;
	};


	ModelEvent.addListener('document', 'onBeforeSave', handlerBeforeSaveDocument);
	ModelEvent.addListener('document', 'onAfterSave', handlerAfterSaveDocument);
	ModelEvent.addListener('document', 'onBeforeInsert', handlerBeforeInsert);
	ModelEvent.addListener('item', 'onAfterInsert', handlerAfterInsertItem);
	ModelEvent.addListener('item', 'onBeforeInsert', handlerBeforeInsertItem);
	ModelEvent.addListener('item', 'onAfterSave', handlerAfterSaveItem);
	ModelEvent.addListener('item', 'onAfterRemove', handlerAfterRemoveItem);

	

 }];
 
 ConfigurationManager.addHandler(PosFlagControlListener);