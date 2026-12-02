/*
* ButtonHook corre antes de Print/Update del voucher
* Procesa las devoluciones de los voucher
* Envia DTE 52 (Guia de despacho electronica) a ARPIS
*/

ButtonHooksManager.addHandler(['before_recvUpdateOnly', 'before_recvPrintUpdate'],
	function($q, $uibModal, SharedData, ModelService, NotificationService, ExternalDataService, $http, Toast,VouControlMain) {
		var DocType = '';
		var deferred = $q.defer();
		var sharedData = SharedData;
		scope = ExternalDataService.scope;
		
		function updateVoucher(scope, $q, Folio, Comment2, status, TED)
		{
			var deferred = $q.defer();
			var promise = deferred.promise;
		   
			ModelService.get('Receiving', { sid: sharedData.receiving.voucher.info.sid })
			.then(function(voucherDoc)
			{
				scope.document = voucherDoc[0];
				if (Comment2 != "")
					scope.document.comment2 = Comment2;
				if (Folio != "")
				{
					scope.document.tracking_number = Folio;
					scope.document.fiscal_document_number = Folio;
				}
				if (status != "")
					scope.document.status = status;
				if (TED != "")
					scope.document.approvnotes = TED;
				scope.document.save().then(function(data)
					{
						deferred.resolve(true);
					});
			}, function(){
				deferred.reject('');
			});
		   
		return promise;
				      
		}
		
		// Voucher return
		if (sharedData.receiving.voucher.info.voutype == 1)
		{
			VouControlMain.CheckIfDocHaveMaxItem(sharedData.receiving.voucher.info.sid,'I').then(function(resultado){
			if (resultado==false)
			{
				DocType = '52';
				var VOGeneralConfig = '';
				ModelService.get('Customization', {
					filter: 'name,eq,EniacProxy_Rambrans',
					cols: 'configuration'
				}).then(function(config) {
					if (config.length > 0)
					{
						VOGeneralConfig = config[0].configuration;
						var custom = angular.fromJson(VOGeneralConfig);
						var strRUT = custom.RUTEMPRESA_FISCAL;
						var strURL = custom.URL_ARPIS_FE;
						var strACTECO = custom.ACTECO;
						var strRznSocial = custom.RZNSOCIAL;
						var strGiroEmisor = custom.GIROEMISOR;
						var reqValidateFoliosRest = {
							url: "/v1/rest/CALLCREATEGD",
							method: "POST",
							dataType: "json",
							data: { "TipoDoc":DocType, "RUT":strRUT, "SID":sharedData.receiving.voucher.info.sid, "URL_ARPIS":strURL, "auth-session":sessionStorage.getItem("PRISMAUTH"),
							"ACTECO":strACTECO, "RZNSOCIAL":strRznSocial, "GIROEMISOR":strGiroEmisor },
							headers: { "accept":"text/json; charset=ISO-8859-1;", "auth-session":sessionStorage.getItem("PRISMAUTH")}
						};
						
						//log
						waitingDialog.show('Iniciando Proceso de Notificaci\u00F3n de  Documento Electr\u00F3nico');

						
						$http(reqValidateFoliosRest).then(function(responseValVoucher)
						{
							//log 
							
							if (responseValVoucher.status == 200)
							{
								var dataResponseValVoucher = responseValVoucher.data;
								var respStatus = dataResponseValVoucher.split(String.fromCharCode(165))[0].split(':')[1];
								
								if (respStatus == 0)
								{
									var FolioNo = dataResponseValVoucher.split(String.fromCharCode(165))[1].split(':')[1];
									var Comment2 = dataResponseValVoucher.split(String.fromCharCode(165))[2].split(':')[1];
									var TED = "";
									try
									{
										TED = dataResponseValVoucher.substring(dataResponseValVoucher.indexOf("TED:")+4);
									}
									catch {}
									sharedData.receiving.voucher.info.trackingno = FolioNo;
									sharedData.receiving.voucher.info.comment2 = Comment2;
									if (TED.length>255)
									{
										sharedData.receiving.voucher.info.note = TED.substring(0, 255);
										var TEDPENDIND = TED.substring(255);
										if (TEDPENDIND.length>255)
										{
											sharedData.receiving.voucher.info.approvnotes = TEDPENDIND.substring(0, 255);
											TEDPENDIND=TEDPENDIND.substring(255);

											if (TEDPENDIND.length>200)
											{
												sharedData.receiving.voucher.info.vendacctno = TEDPENDIND.substring(0, 200);
												TEDPENDIND=TEDPENDIND.substring(200);

												if (TEDPENDIND.length>0)
													sharedData.receiving.voucher.info.reviewnote = TEDPENDIND;
												
											}
											else
												sharedData.receiving.voucher.info.vendacctno = TEDPENDIND;

										}
										else
											sharedData.receiving.voucher.info.approvnotes = TEDPENDIND;
									}
									else
										sharedData.receiving.voucher.info.note = TED;
										
									
									setTimeout(function () { waitingDialog.hide(); }, 0);
									
									deferred.resolve();
									Toast.Success('Guia de Despacho generada exitosamente. Tracking No: ' + FolioNo);
								}
								else
								{
									setTimeout(function () { waitingDialog.hide(); }, 0);
									var msgStatus = dataResponseValVoucher.split(String.fromCharCode(165))[1].split(':')[1];
									Toast.Error('No se pudo generar la Guia de Despacho', 'Status: ' + msgStatus);
									deferred.reject(); 
								}
								
								
							}
						})
					}
				});
				
			}
			else
				{
				console.log('Maximo numero de lineas'); 
				Toast.Error('Validacion','Se ha exedido el maximo numero de lineas en el documento Max:'+ sessionStorage.getItem("PFCONTROL_MAXLINEOT") + '. Elimine las que estan de más para poder procesar.');
				//deferred.resolve();
				deferred.reject(); 
			 }
			}).catch(function(err){
				console.log(err); 
				Toast.Error('Error','Error:' + err);
				deferred.reject();
			});
		}
		else
		{
			var infoRec = sharedData.receiving.voucher.recvitem;
			var showNotification = false;

			const configObject = {
				showYes : true,
				showNo : true,
				class : "modal-body-VO",
				msg : "Hay diferencias  entre la cantidad original y la cantidad recibida. Desea continuar?",
				header : "Confirmar"					
			};	

			for(var i=0; i<infoRec.length; i++){

				if (infoRec[i].qty != infoRec[i].origqty) {
					configObject.msg=configObject.msg + " \nALU: "  + infoRec[i].alu + ", QTY-ORIG: " + infoRec[i].origqty + ", QTY-REC: " + infoRec[i].qty ;
					showNotification = true;
				}
			}

			if(showNotification){

				NotificationService.addCustom(configObject).then(function (confirm) {

					if (confirm) {
						deferred.resolve();
					}
					else {
						deferred.reject();
						return;
					}

				});

			}
			else
			{
				deferred.resolve();
			}
		}
		return deferred.promise;
			
	});
	
	ButtonHooksManager.addHandler(['before_slipUpdateOnly', 'before_slipPrintUpdate'],
	function($q, $uibModal, TransferSlip, SharedData, ModelService, ModelService2, ExternalDataService, $http, Toast,SlipControlMain) {
		var DocType = '';
		var deferred = $q.defer();
		var sharedData = SharedData;
		scope = ExternalDataService.scope;
		
		function updateVoucher(scope, $q, Folio, Comment2, status, TED)
		{
			var deferred = $q.defer();
			var promise = deferred.promise;
		   
			ModelService.get('Receiving', { sid: sharedData.receiving.voucher.info.sid })
			.then(function(voucherDoc)
			{
				scope.document = voucherDoc[0];
				if (Comment2 != "")
					scope.document.comment2 = Comment2;
				if (Folio != "")
				{
					scope.document.tracking_number = Folio;
					scope.document.fiscal_document_number = Folio;
				}
				if (status != "")
					scope.document.status = status;
				if (TED != "")
					scope.document.approvnotes = TED;
				scope.document.save().then(function(data)
					{
						deferred.resolve(true);
					});
			}, function(){
				deferred.reject('');
			});
		   
		return promise;
				      
		}
		
		// Transfer Slip
		if (TransferSlip.slip.sid != "")
		{
			//Validar si el From Store es Distinto al To Store
			
			if (TransferSlip.slip.instoresid != TransferSlip.slip.outstoresid)
			{
				//VALIDAR SI TIENE LA CANTIDAD DE LINEAS PERMITIDAS
				SlipControlMain.CheckIfDocHaveMaxItem(TransferSlip.slip.sid,'F').then(function(resultado){
					if (resultado==false)
					{
						DocType = '52';
						var VOGeneralConfig = '';
						ModelService.get('Customization', {
							filter: 'name,eq,EniacProxy_Rambrans',
							cols: 'configuration'
						}).then(function(config) {
							if (config.length > 0)
							{
								VOGeneralConfig = config[0].configuration;
								var custom = angular.fromJson(VOGeneralConfig);
								var strRUT = custom.RUTEMPRESA_FISCAL;
								var strURL = custom.URL_ARPIS_FE;
								var strACTECO = custom.ACTECO;
								var strRznSocial = custom.RZNSOCIAL;
								var strGiroEmisor = custom.GIROEMISOR;
								var reqValidateFoliosRest = {
									url: "/v1/rest/CALLCREATEGD",
									method: "POST",
									dataType: "json",
									data: { "TipoDoc":DocType, "RUT":strRUT, "SlipSID":TransferSlip.slip.sid, "URL_ARPIS":strURL, "auth-session":sessionStorage.getItem("PRISMAUTH"),
									"ACTECO":strACTECO, "RZNSOCIAL":strRznSocial, "GIROEMISOR":strGiroEmisor },
									headers: { "accept":"text/json; charset=ISO-8859-1;", "auth-session":sessionStorage.getItem("PRISMAUTH")}
								};
								
								//log
								waitingDialog.show('Iniciando Proceso de Notificaci\u00F3n de  Documento Electr\u00F3nico');
								
								$http(reqValidateFoliosRest).then(function(responseValSlip)
								{
									//log 
									
									if (responseValSlip.status == 200)
									{
										var dataResponseValSlip = responseValSlip.data;
										var respStatus = dataResponseValSlip.split(String.fromCharCode(165))[0].split(':')[1];
										
										if (respStatus == 0)
										{
											var FolioNo = dataResponseValSlip.split(String.fromCharCode(165))[1].split(':')[1];
											var Comment2 = dataResponseValSlip.split(String.fromCharCode(165))[2].split(':')[1];
											var TED = "";
											try
											{
												TED = dataResponseValSlip.substring(dataResponseValSlip.indexOf("TED:")+4);
											}
											catch {}
											//TransferSlip.trackingno = FolioNo;
											//TransferSlip.slipcomment = Comment2;
											//HACER UPDATE EN PRISM
											ModelService2.get('Transferslip', { sid: TransferSlip.slip.sid, cols: '*' })
												.then(function (slipDoc) {
													var slip = slipDoc[0];
													slip.trackingno = FolioNo;
													slip.note = Comment2;
													slip.save();

													ModelService2.get('Transferslip', { sid: TransferSlip.slip.sid, cols: '*' })
														.then(function (slipDoc) {
															setTimeout(function () { waitingDialog.hide(); }, 0);
															deferred.resolve();
															Toast.Success('Guia de Despacho generada exitosamente. Tracking No: ' + FolioNo);
														});

													},
													function () {
														setTimeout(function () { waitingDialog.hide(); }, 0);
														deferred.reject('Error actualizando la informaciÃ³n del Slip.');
													});
											//sharedData.receiving.voucher.info.approvnotes = TED;
											
										}
										else
										{
											setTimeout(function () { waitingDialog.hide(); }, 0);
											var msgStatus = dataResponseValSlip.split(String.fromCharCode(165))[1].split(':')[1];
											Toast.Error('No se pudo generar el Slip Transfer', 'Status: ' + msgStatus);
										}
										
										
									}
								},  function(errorLogin)
												{
													setTimeout(function () { waitingDialog.hide(); }, 0);
													if (errorLogin.status=="555")//ERROR DEL PROXYAPP
													{    
														Toast.Error('Comunicación','Error 555 de comunicación con el EniacProxyApp.');
														deferred.reject();
													}
													else if (errorLogin.status=="501")//ERROR DEL PROXYAPP
													{
														Toast.Error('Comunicación',' No hay comunicación con la aplicación EniacProxyApp. Por favor cierre el PRISM Proxy y la aplicación EniacProxyApp y vuelva a iniciar.');
														deferred.reject();
													}
													else
													{		
														Toast.Error('Comunicación',"ERROR: " + errorLogin.statusTex);
														deferred.reject();
													}
												})
												.catch(function(err){
													Toast.Error('Comunicación',"ERROR: " + err.statusTex);
													deferred.reject();
												});
							}
						});
					}
					else
						{
					console.log('Maximo numero de lineas'); 
					Toast.Error('Validacion','Se ha exedido el maximo numero de lineas en el documento Max:'+ sessionStorage.getItem("PFCONTROL_MAXLINEOT") + '. Elimine las que estan de más para poder procesar.' );
					//d.resolve();
					deferred.reject(); 
				 }
				}).catch(function(err){
					console.log(err); 
					Toast.Error('Error','Error:' + err);
					deferred.reject();
				});
			}
			else
			{
				Toast.Error('Validacion','La tienda origen debe ser distinta a la tienda destino' );
				deferred.reject();
			}
			
			
			
			
		}	
		return deferred.promise;
			
	});
			
			
			
			
			
			