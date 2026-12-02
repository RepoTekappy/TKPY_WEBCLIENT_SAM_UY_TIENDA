//***V.1.0***

let ref_auth;
var API = {

    myvoidTransaction: function (typeProcess, $http, DocumentPersistedData, $translate, NotificationService, ResourceNotificationService, deferred, tender, scope, $state, ModelService, Transaction, numeroOperacion) {
        scope.reenvio = false;
		var payload = {
            "eftdata0": tender.eftdata0,
            "strTransactionSID": DocumentPersistedData.DocumentInformation.Sid,
            "tender_type": tender.tender_type,
            "operationNumber": numeroOperacion
        };
        NotificationService.ajaxLoader($translate.instant('TDC'), $translate.instant('P-TR'));
        $http.post('/v1/rest/calltransbankrefund', payload).then(function (data) {
            try {
                var payment = angular.fromJson(data.data);
                $(".modal").remove();
                $(".modal-backdrop").remove();

                if (!payment.code && !payment.ErrorCode && payment.OverallResult !== 'Failure' && data.status !== 501) {
                    if (payment.invc_sid == DocumentPersistedData.DocumentInformation.Sid) {
                        if (payment.authorization_code != "") {
                            if (typeProcess == 'give') {
                                console.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - servicio que reversa el pago ejecutado exitosamente");

                                deferred.resolve();

                            } else {
                                if (typeProcess == 'refund') {
                                    console.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - servicio que reversa el pago ejecutado exitosamente");
                                    deferred.resolve();
                                } else {

                                    ResourceNotificationService.showError($translate.instant('Validación'), "Operacion invalida");
                                    deferred.reject();
                                }
                            }
                        } else {
                            ResourceNotificationService.showError($translate.instant('Validación'), "No se pudo confirmar el reverso" + payment.strMessage);
                            deferred.reject();
                        }
                    }
                } else {
                    console.log(payment.errormsg);
                    if (payment.code || data.strMessage) { // if there is actual error text, show that otherwise show generic error
                        ResourceNotificationService.showError($translate.instant('Validación'), payment.strMessage);
                    } else {
                        ResourceNotificationService.showError($translate.instant('Validación'), $translate.instant('5283'));
                    }
                    deferred.reject();
                }
            } catch (err) {
                $(".modal").remove();
                $(".modal-backdrop").remove();
                ResourceNotificationService.showError($translate.instant('Validación'), 'Un error ha ocurrido en el proceso de reverso del pago:' + err.message);
                deferred.reject();
            }
        }, function (error) {
            $(".modal").remove();
            $(".modal-backdrop").remove();
            deferred.reject();
        });
        return deferred.promise;
    }

}

prismApp.controller("TBrefundTenderCtrl", ["$scope", "$window", "$q", "ExternalDataService", "ppTransbankPaymentService", "Toast", function ($scope, $window, $q, ExternalDataService, ppTransbankPaymentService, Toast) {
    var deferred = $q.defer();

    $scope.onInitTBRefund = function () {

        var deferred = $q.defer();
        if (ExternalDataService.scope.tender.mode == 'Give' && ExternalDataService.scope.tender.tenderType == 'CreditCard') {
            ppTransbankPaymentService.GetRefundTenders(ExternalDataService.scope.document.sid).then(function (data) {
                if (data.length > 0) {
                    //filtro la data de las que ya fueron anuladas
                    myArray = data.filter(ar => !$scope.givenTenders.find(rm => (rm.card_type_name == ar.card_type_name && (rm.amount * -1) == ar.amount)));
                    $scope.tbrfTenders = myArray;

                } else {
                    Toast.Warning('2920', 'No hay pagos registrados con este medio.');
                }
            });
        }
        return deferred.promise;
    };

}]);


ButtonHooksManager.addHandler(['before_posTenderTake', 'before_posTenderGive'],
    function ($q, $uibModal, $resource, DocumentPersistedData, PrismUtilities, NotificationService, Templates, ModelService, prismSessionInfo, CreditCardTypes, $timeout, $http, TenderTypes, PrintersService, ShopperDisplay, $state, $translate, ExternalDataService, Transaction, HookEvent, $rootScope, ResourceNotificationService, Toast, ppTransbankPaymentService,ModalSolicitudCoordenadasService,alertService,MetodoPagoService) {
        var deferred = $q.defer();
		console.log("Reenvio = false");
		$rootScope.reenvio = false;
		//Obtiene info de la sesion actual
        $rootScope.sessionInfo;

		console.log(ModelService);

        $http({ method: 'GET', url: '/v1/rest/session' }).then(function(response){
            const responseSession = response.data;
        
            $rootScope.sessionInfo = responseSession[0];
            
			console.log("rootScope: ", $rootScope.sessionInfo)
                    
        })
		
		console.log("posTenderGive 1");
        var TenderInfo = ExternalDataService.scope.tender;
        $rootScope.hookEvent = HookEvent;
        //to access the button access the target property of HookEvent
        var activatingButton = $rootScope.hookEvent.target;

        var document = [], // To store document information
            tender = [{ // To store Tender information
                amount: DocumentPersistedData.DocumentInformation.Tenders.CurrentAmt, // Tender amount from tender screen
                mode: DocumentPersistedData.DocumentInformation.Tenders.CurrentMode, // Tender Mode (take/give)
                type: DocumentPersistedData.DocumentInformation.Tenders.CurrentType, // Tender type (as integer)
                authcode: DocumentPersistedData.DocumentInformation.Tenders.AuthCode, //Tender Auth code
			}],
            sessionInfo = prismSessionInfo.get(), // Configuring settings and calls to server module
            documentParams = {
                sid: DocumentPersistedData.DocumentInformation.Sid,
                cols: '*'
            },
            scope = ExternalDataService.scope;

        var tender_name = scope.tender.tenderType;
        var document_SID = DocumentPersistedData.DocumentInformation.Sid;

        var blnContinue = true;
        if (scope.activeTenderType != tender[0].type) {
            try {
                tender[0].type = scope.activeTenderType;
                var tmpobj = scope.availableTenders.find(selectedTenderobj =>
                    scope.activeTenderType == selectedTenderobj.index);
                if (PrismUtilities.isNullOrEmpty(tmpobj)) {
                    blnContinue = false;
                } else {
                    tender_name = tmpobj.name;
                }
            } catch (err) {
                blnContinue = false;
            }
        }
		console.log("posTenderGive 2");
		//*********************ARPIS COORDENADAS*******************************
		var arrLetras = ['A','B','C','D','E','F','G','H','I','J'];
		var arrNum = ['1','2','3','4','5'];
		letra1 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
		numero1 = arrNum[Math.floor(Math.random() * arrNum.length)];
		letra2 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
		numero2 = arrNum[Math.floor(Math.random() * arrNum.length)];
		letra3 = arrLetras[Math.floor(Math.random() * arrLetras.length)];
		numero3 = arrNum[Math.floor(Math.random() * arrNum.length)];
		
		var modalOptions =  {
							closeButtonText: 'Cancelar',
							headerText: 'Coordenadas',
							actionButtonText: 'Continuar',
							bodyText1: 'Favor ingresar coordenadas de autorización',
							C1: letra1+numero1,
							C2: letra2+numero2,
							C3: letra3+numero3
							};
		setTimeout(	function () { waitingDialog.hide(); }, 0);
		
		//*********************************************************************
		console.log("posTenderGive 3");

        function otrosMediosPagoNOTransbank(MetodoPago, TenderInfo) {
			console.log("otrosMediosPagoNOTransbank");
            var payload = {
                "amount": parseFloat(tender[0].amount)
            };
            var take = (tender[0].mode.toUpperCase() == 'TAKE');
            var path = take ? "payment" : "refund";
            var newTender = ModelService.create('Tender'); // create new tender object
            if (take) {
                newTender.taken = parseFloat(TenderInfo.amount);
            } else {
                newTender.given = parseFloat(TenderInfo.amount);
            }

            newTender.document_sid = document.sid; // set tender document sid                   
            newTender.creditAuth = TenderInfo.creditAuth; // set authorization code based on return authcode 
            newTender.authorization_code = TenderInfo.creditAuth;

            if (MetodoPago == "REDELCOM")
                newTender.eftdata3 = TenderInfo.card_number;
            if ((MetodoPago == "Devolucion Casa Matriz") || (MetodoPago == "Devolución Casa Matriz"))
            {
                newTender.eftdata4 = angular.element('#banco')[0].selectedOptions[0].innerText;
                newTender.eftdata5 = angular.element('#tipocta')[0].selectedOptions[0].innerText;
            }
                

            newTender.tender_type = tender[0].type;
            newTender.tender_name = MetodoPago;

            //newTender.creditType = payment.datatarjeta.split('~')[13];
            newTender.card_type_name = MetodoPago;

            ModelService.get('Document', documentParams).then(function (data) {
                document = data[0];

                document.addTender(newTender).then(function () {
                    ModelService.get('Document', documentParams)
                        .then(function (data) {
                            document = data[0];
                            // Reload page to show added tenders
                            if ((document.due_amt == 0) && (sessionInfo.preferences.automatically_print_update_balanced_document) == 'true') {
                                scope.updateDocument(true);
                            } else {
                                $state.go($state.current, {}, {
                                    reload: true
                                })
                            }
                        }, function (error) {
                            NotificationService.addAlert("Cod. 005. " + error, 'Validación');
                        });
                }, function (error) {
                    NotificationService.addAlert("Cod. 004. " + error, 'Validación');
                });

            }, function (error) {
                NotificationService.addAlert("Cod. 003. " + error, 'Validación');
            });
        }

		function padLeft(str, length) {
			while (str.length < length) {
			  str = '0' + str;
			}
			return str;
		}


        function creditTransaction(MetodoPago) {
            console.log("CREDIT TRANSACTION");
            var take = (tender[0].mode.toUpperCase() == 'TAKE');
            var newTender = ModelService.create('Tender'); // create new tender object
            var myTenderType = tender[0].type;
            var myTenderName = tender_name;
            //Manejo manual del tipo y nombre de tender de cara al ProxyEniac
            switch (MetodoPago) {
                case "Tarjeta de Crédito":
				case "Tarjetas":
                case "Tarjeta de Credito":
                    myTenderType = 2;
                    myTenderName = "Credit";
                    break;
                case "Tarjeta de Débito":
                case "Tarjeta de  Debito":
                    myTenderType = 2;
                    myTenderName = "Debit";
                    break;
				


            }
			
			let clavePago = ""
			ModelService.get('Document', documentParams).then(function (data) {
				let rndId = '';
				const characters = '0123456789';
				const charactersLength = characters.length;
				for (let i = 0; i < 6; i++) {
					rndId += characters.charAt(Math.floor(Math.random() * charactersLength));
				}
	
				let id_sbs = padLeft(data[0].subsidiary_number.toString(), 2);
				let id_store = padLeft(data[0].store_number.toString(), 3); 
				let id_eft = padLeft(data[0].eft_invoice_number.toString(),8); 
				clavePago = id_sbs + id_store + id_eft + rndId
				console.log("ID unico : " + clavePago)
				var reqReferencia = {
					url: "/api-arpis/Api.php?url=guardarCustom8",
					method: "POST",
					dataType: "json",
					contentType: 'application/json',
					params: {
						"refSmart": clavePago,
						"sid": DocumentPersistedData.DocumentInformation.Sid,
						
					},
					headers: {
						"accept": "application/json; charset=utf-8;",
					}
				};
				$http(reqReferencia).then(function (response){
					console.log(response);
				});
				if (take) {
				
					NotificationService.ajaxLoader($translate.instant('TDC'), $translate.instant('P-T'));
					var reqSettings = {
						url: "/api-arpis/Api.php?url=sendVentaAProxy",
						method: "POST",
						dataType: "json",
						contentType: 'application/json',
						params: {
							"amount": TenderInfo.amount,
							"sid": clavePago,
							
						},
						headers: {
							"accept": "application/json; charset=utf-8;",
							"Access-Control-Allow-Origin": "*"
						}
					};
					$http(reqSettings).then(function (response) {
						try {
							console.log(response);
							var payment = angular.fromJson(response.data);
							if(payment.estado == "ok"){
								var jsonRespuesta = angular.fromJson(payment.msg);
								if(jsonRespuesta.error){
									NotificationService.addAlert(jsonRespuesta.echoed_value, "Error de Smart Payment");
									$(".modal").remove();
									$(".modal-backdrop").remove();
	
								}else{
									//if (true /*payment.code && payment.OverallResult !== 'Failure' && response.status !== 501*/) {
										if (jsonRespuesta.datatarjeta.split('~')[1] == 0 || jsonRespuesta.datatarjeta.split('~')[1] != 0/*Cambiar despues payment.invc_sid == DocumentPersistedData.DocumentInformation.Sid*/) {
											if(jsonRespuesta.card_type_name.length > 30){
												jsonRespuesta.card_type_name = jsonRespuesta.card_type_name.substring(0, 30);
											}
											
											ref_auth = jsonRespuesta.authorization_code;
											newTender.taken = TenderInfo.amount;
											newTender.document_sid = document.sid; // set tender document sid
											newTender.eftdata19 = jsonRespuesta.credit_auth;                   
											newTender.creditAuth = jsonRespuesta.credit_auth; // Apro set authorization code based on return authcode 
											newTender.authorization_code = jsonRespuesta.authorization_code; //Ref
											newTender.eftdata0 = jsonRespuesta.datatarjeta; //
											//newTender.tender_type = ((payment.datatarjeta.split('~')[1] == 0) ? 2 : 2);
											newTender.tender_type = tender[0].type;
											//newTender.tender_name = MetodoPago
											var actualTenderName = jsonRespuesta.card_type.toString();
											if (myTenderType == 2) {
												//newTender.tender_name = payment.datatarjeta.split('~')[13];
												/*switch (payment.datatarjeta.split('~')[13]) {
													case 'VI':
														newTender.tender_name = 'Visa';
														break;
													case 'AX':
														newTender.tender_name = 'AmEx';
														break;
													case 'DC':
														newTender.tender_name = 'Diners';
														break;
													default:
														newTender.tender_name = payment.datatarjeta.split('~')[13];
														break;
												}*/
												newTender.eftdatabscust = jsonRespuesta.string_cliente;
												newTender.eftdatabsmer =  jsonRespuesta.string_tienda;
	
												newTender.eftdata1 = jsonRespuesta.datatarjeta.split('~')[4];
												newTender.eftdata2 = jsonRespuesta.datatarjeta.split('~')[3];
												newTender.creditType = jsonRespuesta.datatarjeta.split('~')[13];
												//newTender.card_type_name = payment.datatarjeta.split('~')[3];
												//newTender.card_type_name = MetodoPago;
												newTender.eftdata3 = jsonRespuesta.datatarjeta.split('~')[2]; //ultimos 4 digitos de la tarjeta
											} else {
												//newTender.tender_name = "Debit";
												//newTender.card_type_name = MetodoPago;
												newTender.eftdata2 = "Debito";
												newTender.eftdata3 = jsonRespuesta.datatarjeta.split('~')[12]; //ultimos 3 digitos de la cuenta
											}
											newTender.card_type_name = jsonRespuesta.card_type_name;
											newTender.tender_name = actualTenderName;
											ModelService.get('Document', documentParams).then(function (data) {
												document = data[0];
												$(".modal").remove();
												$(".modal-backdrop").remove();
												document.addTender(newTender).then(function () { //add the tender to the document
													ModelService.get('Document', documentParams)
														.then(function (data) {
															document = data[0];
															// Reload page to show added tenders
															if ((document.due_amt == 0) && (sessionInfo.preferences.automatically_print_update_balanced_document) == 'true') {
																scope.updateDocument(true);
															} else {
																$state.go($state.current, {}, {
																	reload: true
																})
															}
														}, function (error) {
															NotificationService.addAlert("Cod. 005. " + error, 'Validación');
														});
												}, function (error) {
													NotificationService.addAlert("Cod. 004. " + error, 'Validación');
												});
											}, function (error) {
												NotificationService.addAlert("Cod. 003. " + error, 'Validación');
											});
										}
										$(".modal").remove();
										$(".modal-backdrop").remove();
									/*} else {
										if (payment.OverallResult == 'Failure' && payment.CardPAN) {
											printDeclinedReceipt(payment);
										} else {
											if (!payment.code) {
												NotificationService.addAlert("No se obtuvo respuesta. Cod. 002", 'Validación');
											} else {
												console.log(payment.errormsg);
												if (payment.errorcode || response.statusText) { // if there is actual error text, show that otherwise show generic error
													NotificationService.addAlert(payment.exterrormsg, 'Validación');
												} else {
													NotificationService.addAlert('5283', 'Validación');
												}
											}
										}
										ShopperDisplay.Redraw();
										$(".modal").remove();
										$(".modal-backdrop").remove();
									}*/
								}
							}
							
							
						} catch (err) {
							$(".modal").remove();
							$(".modal-backdrop").remove();
							NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, 'Validación');
					
						}
	
					}, function (response) {
						console.log(response);
						$(".modal").remove();
						$(".modal-backdrop").remove();
						if (response.ErrorCode || response.ErrorText) { // if there is actual error text, show that otherwise show generic error
							NotificationService.addAlert(response.ErrorText, 'Validación');
						} else {
							NotificationService.addAlert('5283', 'Validación');
	
							console.log("ACTIVA REEMVIO");
	
							console.log(angular.element("#reTakeButon")[0]);
						}
						ShopperDisplay.Redraw(); // redraw shopper display
					});
	
				} else {
					ppTransbankPaymentService.Initialize(DocumentPersistedData.DocumentInformation.Sid, angular.element('#RefundTenderList')[0].value.split(':')[1]).then(
						function () {
							//deferred.resolve();
							console.log(new Date().getHours() + ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - servicio que reversa el pago ejecutado exitosamente");
	
						},
						function (error) {
							//deferred.reject();
							Toast.Error('Validación', 'Un error ha ocurrido en el proceso de reverso del pago: ' + err.message, null, true);
	
						}
					);
				}
				
			});
			/*
			let rndId = '';
			const characters = '0123456789';
			const charactersLength = characters.length;
			for (let i = 0; i < 6; i++) {
				rndId += characters.charAt(Math.floor(Math.random() * charactersLength));
			}*/
			
			
			
            
        }
		
		
		
		console.log("posTenderGive 4");

		var tipoDocumento = scope.document.pos_flag1.substring(0,2);

        //if (blnContinue && (tender[0].type == 0 || tender[0].type == 9 || tender[0].type == 10 || tender[0].type == 15)){
        if (blnContinue && (tender[0].type == 9 || tender[0].type == 10 || tender[0].type == 15)){
            if(tipoDocumento == "61"){
                NotificationService.addAlert('Solo puede usar la opción Devolución Casa Matriz o Efectivo', 'Validación');
                deferred.reject();
            }
        }
        console.log("posTenderGive 5");
        if (blnContinue && (tender[0].type == 11 || tender[0].type == 2)) {
			var MetodoPago ="";
            MetodoPago = angular.element('#creditType')[0].selectedOptions[0].innerText;
			
			var blnTCValida = false;
			scope.creditCardTypes.forEach(cc => {
			  if (cc.name == MetodoPago) {
				blnTCValida=true;
			  }
			});
			
			if (blnTCValida)
			{
		
				console.log("posTenderGive 5.1");
				console.log("Este es la cantidad")
				
				console.log("A" + angular.element('#CreditCard')[0].value);
				
				
				//console.log($scope.devRef);
				/*validar que no se este pagando mas que el saldo pendiente*/
				var saldoPendiente = 0;
				scope.document.tenders.forEach(t => {
					saldoPendiente += t.amount;
				});
				var MontoPagoTC=angular.element('#CreditCard')[0].value;
				MontoPagoTC = MontoPagoTC.replace('$', '');
				console.log("Quita peso : " + MontoPagoTC);
				MontoPagoTC = MontoPagoTC.replace(',', '');
				console.log("Quita coma : " + MontoPagoTC);
				//MontoPagoTC = MontoPagoTC.replace('.', ',');
				//console.log("Reemplaza . por coma : " + MontoPagoTC);

				var intMontoPagoTC= MontoPagoTC;
				console.log("Monto : " +  intMontoPagoTC);
				console.log("B" + angular.element('#CreditCard')[0].value);
				console.log("C" + parseFloat(tender[0].amount));
				console.log("D" + parseFloat(intMontoPagoTC) > (scope.document.transaction_total_amt-saldoPendiente));
				if(parseFloat(tender[0].amount) != parseFloat(intMontoPagoTC)){
					tender[0].amount = intMontoPagoTC;
				}	
				console.log("E" + parseFloat(tender[0].amount));
				
				if (parseFloat(intMontoPagoTC) > Math.abs((scope.document.transaction_total_amt-saldoPendiente)))
				{
					console.log("mostrar mensaje de error");
					NotificationService.addAlert('No puede generar un pago por un monto mayor al total de la compra', 'Validación').then(function () {
						// exit the plugin and cancel tender process
						deferred.reject();
						return;
					});
				}else{
				
					if (tender[0].type == 2 && (MetodoPago != "Tarjeta de Debito" && MetodoPago != "Tarjetas" && MetodoPago != "Tarjeta de Débito")){
					
						console.log("posTenderGive 6");
						if (MetodoPago =="Transferencias Bancarias" && angular.element('#creditAuth')[0].value=="")
							NotificationService.addAlert('Debe ingresar el Nro de Confirmación de la Transferencia', 'Validación');
						else
						{
							console.log("posTenderGive 7");
							if (MetodoPago=="Seleccionar...")
							{
								NotificationService.addAlert('Por favor seleccione el Medio de Pago a usar', 'Validación');
							}
							else
							{
								console.log("posTenderGive 8");
								if (tender[0].mode.toUpperCase() == 'TAKE') {
			
									if ((MetodoPago == "Devolucion Casa Matriz") || (MetodoPago == "Devolución Casa Matriz"))
									{
										NotificationService.addAlert('La forma de pago "Devolución Casa Matriz" solo puede usarse para devoluciones de dinero', 'Validación');
									}
									else{
										var saldoPendiente = 0;
										scope.document.tenders.forEach(t => {
											saldoPendiente += t.amount;
										});
										var MontoPagoTC=angular.element('#CreditCard')[0].value;
										var intMontoPagoTC= MontoPagoTC.replace('$', '').replace(',', '');

										if (parseFloat(intMontoPagoTC) > (scope.document.transaction_total_amt-saldoPendiente))
										{
											NotificationService.addAlert('No puede generar un Pago con este medio de pago por un monto mayor al total de la compra', 'Validación').then(function () {
												// exit the plugin and cancel tender process
												deferred.reject();
												return;
											});
										}
										else
										{
											ModelService.get('Document', documentParams).then(function (data) {
												// process credit card transaction without CED
												try {
													otrosMediosPagoNOTransbank(MetodoPago, TenderInfo);
												} catch (err) {
						
													NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, 'Validación');
						
												}
											});
										}
										
									}
									
									

									
									
								} else { //es give
									console.log("give");
									//var blnPuedeDevolverEnMercadoPagoOnline=false;
									var promiseA = null;
									//Verificar si es una NC que viene de una factuta o boleta de SHOPIFY o MULTIVENDE para permitir devolucio en MERCADO PALGO ONLINE

									var blnPuedeDevolverEnMercadoPagoOnline= MetodoPagoService.OrigenDevolucion(scope.document.pos_flag1.substring(0, 2), scope.document.ref_sale_sid,scope.document.comment1);
									
									blnPuedeDevolverEnMercadoPagoOnline.then(function(resultPuedeDevolverEnMercadoPagoOnline) { 
										if ((resultPuedeDevolverEnMercadoPagoOnline) && (MetodoPago != "Mercado Pago Online"))
										{
											NotificationService.addAlert('Solo pude usar la opción Mercado Pago Online como método de pago de la devolucion ya que el documento original viene de SHOPIFY o MULTIVENDE', 'Validación').then(function () {
												// exit the plugin and cancel tender process
												deferred.reject();
												return;
											});

										}
										else if (resultPuedeDevolverEnMercadoPagoOnline==false)
										{
											console.log("employee info: ", $rootScope.sessionInfo);
											console.log("MetodoPago info: ", MetodoPago);
											
											//si usuario es SYSADMIN, y medios de pago RDCDEB ó RDCCRE
											if(($rootScope.sessionInfo?.employeename === 'SYSADMIN' && ['RDCDEB', 'RDCCRE'].includes(MetodoPago)) ||  (MetodoPago == "Mercado Pago Online" )){
												if(MetodoPago == "Mercado Pago Online" ){
													if (angular.element('#creditAuth').value ==""){
														NotificationService.addAlert('El nro de autorizacion es requerido', 'Validación');
														deferred.reject();
													}else{
														if (angular.element('#card_number').value==""){
															NotificationService.addAlert('El codigo de transaccion es requerido', 'Validación');
															deferred.reject();
														}else{
															deferred.resolve();
														}	
													}			
												}else{	
													deferred.resolve();
												}
											} else if ((MetodoPago == "Devolucion Casa Matriz") || (MetodoPago == "Devolución Casa Matriz")) {
												if (angular.element('#creditAuth')[0].value!=""){
													//*****************ARPIS COORDENADAS*********************************************
													ModalSolicitudCoordenadasService.showModal({}, modalOptions).then
													(function (result) 
														{ 
															console.log(result);
															if(result == 'Error'){
																var modalOptions = {
																	closeButtonText: 'Cerrar',
																	headerText: 'Error',
																	bodyText1: 'Las coordenadas ingresadas no son validas.',
																	bodyText2: ''
																};
																$(".modal").remove();
																$(".modal-backdrop").remove();
																setTimeout(function () { waitingDialog.hide(); }, 0);
																alertService.showModal({}, modalOptions)
																	.then(function (result) {
																		deferred.reject();
																	});
																
															}else{	
																if(result == 'No'){
																	deferred.reject();
																}else{
																	var reqUploadSettings = {
																				url: "/api-arpis/Api.php?url=getCoordenadas",
																				method: "POST",
																				dataType: "json",
																				contentType: 'application/json',
																				params: {
																					"json": result,
																					"tienda": scope.document.store_number,
																					"opcion": "PAGO",
																				},
																			headers: {
																					"accept": "application/json; charset=utf-8;"
																				}
																	}; 
																	$http(reqUploadSettings).then(function (responseUpload) {
																		var respuesta = responseUpload.data;
																		if (respuesta.estado == "error") {
																			var modalOptions555 = {
																			closeButtonText: 'Cerrar',
																			headerText: 'Error',
																			bodyText1: 'Error: '+respuesta.msg,
																			bodyText2: ''
																			};
																			setTimeout(function () { waitingDialog.hide(); }, 0);
																			alertService.showModal({}, modalOptions555)
																			.then(function (result) {
																				deferred.reject();
																			});
																		}else{
																			if(respuesta[0].ESTADO == "0"){
																				var modalOptions555 = {
																				closeButtonText: 'Cerrar',
																				headerText: 'Error',
																				bodyText1: 'Las coordenadas ingresadas no son validas',
																				bodyText2: ''
																				};
																				setTimeout(function () { waitingDialog.hide(); }, 0);
																				alertService.showModal({}, modalOptions555)
																				.then(function (result) {
																					deferred.reject();
																				});
																			}else{
																				//deferred.resolve();
																				//*******************CODIGO ENIAC**************************
																				ModelService.get('Document', documentParams).then(function (data) {
																					// process credit card transaction without CED
																					try {
																						otrosMediosPagoNOTransbank(MetodoPago, TenderInfo);
																					} catch (err) {
														
																						NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, 'Validación');
														
																					}
																				});
																				//*********************************************************
																			}			
																		}											
																	}, function (error) {		
																		var modalOptions555 = {
																		closeButtonText: 'Cerrar',
																		headerText: 'Error',
																		bodyText1: 'Error: No fue posible conectarse con servidor de validaciones',
																		bodyText2: ''
																		};
																		setTimeout(function () { waitingDialog.hide(); }, 0);
																		alertService.showModal({}, modalOptions555)
																		.then(function (result) {
																			deferred.reject();
																		});
																	
																	});
																	
																}	
															}
														}
													);
													

													
													//*******************************************************************************
													
													
												}
												else{
													NotificationService.addAlert('El nro de la cuenta es requerida', 'Validación');
												}
												
											} else {

												NotificationService.addAlert('Solo pude usar la opción Devolución Casa Matriz o Efectivo como método de pago', 'Validación').then(function () {
													// exit the plugin and cancel tender process
													deferred.reject();
													return;
												});
											}
										}
										else
										{
											if (angular.element('#creditAuth')[0].value!=""){
												ModelService.get('Document', documentParams).then(function (data) {
													// process credit card transaction without CED
													try {
														otrosMediosPagoNOTransbank(MetodoPago, TenderInfo);
													} catch (err) {
						
														NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, 'Validación');
						
													}
												});
											}
											else
											{
												NotificationService.addAlert('EL Nro de Autorizacion es requerido', 'Validación');
											}

											
										}

									});
										
									
									
									
									
									   
								   
									
									
								   
		 
								}
							}
						}

					
					} else {
						console.log("posTenderGive 9");
						if ((tender[0].mode.toUpperCase() == 'TAKE')) {

							var saldoPendiente = 0;
							scope.document.tenders.forEach(t => {
								saldoPendiente += t.amount;
							});
							var MontoPagoTC=angular.element('#CreditCard')[0].value;
							var intMontoPagoTC= MontoPagoTC.replace('$', '').replace(',', '');

							if (parseFloat(intMontoPagoTC) > (scope.document.transaction_total_amt-saldoPendiente))
							{
								NotificationService.addAlert('No puede generar un Pago con Tarjeta por un monto mayor al total de la compra', 'Validación').then(function () {
									// exit the plugin and cancel tender process
									deferred.reject();
									return;
								});
							}
							else//else de validacion de monto
							{
								var TipoProcesamiento = (tender[0].type == 11) ? angular.element('#tipoProcesamientoDb')[0].value : angular.element('#tipoProcesamientoCr')[0].value;
								if (TipoProcesamiento == "IntegradoDb" || TipoProcesamiento == "IntegradoCr") {
			
									//Verify that the tender amount is not zero
									if (parseFloat(tender[0].amount) == 0) {
										// Throw error if amount is zero
										//'Amount must be greater than 0', 'Missing Amount'// Untranslated values for the message
										NotificationService.addAlert('2400', '2401').then(function () {
											// exit the plugin and cancel tender process
											deferred.reject();
											return;
										});
									} else {
										ModelService.get('Document', documentParams).then(function (data) {
											// process credit card transaction without CED
											try {
												creditTransaction(MetodoPago);
											} catch (err) {
												$(".modal").remove();
												$(".modal-backdrop").remove();
												NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, 'Validación');
			
											}
										});
									}
								} else {
									//valido si el tipo de procesamiento es manual para TDC
									if(TipoProcesamiento == "ManualCr"){
										var NroAutorizacion= angular.element('#creditAuth')[0].value;
										var NroTransaccion = angular.element('#card_number')[0].value;
										if (NroAutorizacion != "" &&  NroTransaccion !="")
										{
											var take = (tender[0].mode.toUpperCase() == 'TAKE');
											var path = take ? "payment" : "refund";
											var newTender = ModelService.create('Tender'); // create new tender object
											var currentDate = new Date();
											if (take) {
												newTender.taken = tender[0].amount;
											} else {
												newTender.given = tender[0].amount;
											}
											var strcreditType = angular.element('#creditType')[0].value.split(':')[1];
											newTender.document_sid = DocumentPersistedData.DocumentInformation.Sid; // set tender document sid                   
											newTender.creditAuth = angular.element('#creditAuth')[0].value; // set authorization code based on return authcode 
											newTender.authorization_code = angular.element('#creditAuth')[0].value;
											//newTender.eftdata0 = "1" + "~" + 0 + "~" + angular.element('#customCardNumber')[0].value + "~" + strcreditType + "~" + angular.element('#customCardNumberQuote')[0].value + "~~" + angular.element('#creditAuth')[0].value + "~" + tender[0].amount + "~~~" + currentDate.getDate() + "~" + currentDate.getHours() + currentDate.getMinutes() + currentDate.getSeconds() + "~~" + strcreditType + "~";;
											newTender.eftdata0 = "1" + "~" + 0 + "~0000~" + strcreditType + "~1~~" + angular.element('#creditAuth')[0].value + "~" + tender[0].amount + "~~~" + currentDate.getDate() + "~" + currentDate.getHours() + currentDate.getMinutes() + currentDate.getSeconds() + "~~" + strcreditType + "~";
											var tipoSeleccionado = angular.element("#manualTipoTarjeta").val();
											var tipoNombreSeleccionado = angular.element("#manualNombreTipoTarjeta").val();
											newTender.tender_type = 2;
											if(tipoSeleccionado == "ManualTipoCr"){
											
												newTender.card_type_name = tipoNombreSeleccionado;
												newTender.tender_name = "Tarjeta de Crédito";
											}else{
				
												newTender.card_type_name = tipoNombreSeleccionado;
												newTender.tender_name = "Tarjeta de Débito";
											}
											
											//newTender.tender_name = strcreditType;
											//newTender.tender_name = MetodoPago;
											newTender.creditType = strcreditType;
											//newTender.card_number = angular.element('#customCardNumber')[0].value;
											newTender.card_number = NroTransaccion;
											//newTender.card_type_name = CreditCardTypes.getPrismPrintName(strcreditType);
											//newTender.card_type_name = MetodoPago;
				
											ModelService.get('Document', documentParams).then(function (data) {
												document = data[0];
												document.addTender(newTender).then(function () { //add the tender to the document
													ModelService.get('Document', documentParams)
														.then(function (data) {
															document = data[0];
															// Reload page to show added tenders
															if ((document.due_amt == 0) && (sessionInfo.preferences.automatically_print_update_balanced_document) == 'true') {
																scope.updateDocument(true);
															} else {
																$state.go($state.current, {}, {
																	reload: true
																})
															}
														}, function (error) {
															NotificationService.addAlert("Cod. 006. " + error, 'Validación');
														});
												}, function (error) {
													NotificationService.addAlert("Cod. 007. " + error, 'Validación');
												});
											}, function (error) {
												NotificationService.addAlert("Cod. 008. " + error, 'Validación');
											});
				
											//lblResultadoTarjeta = "1" + "~" + strTipoVenta + "~" + txtNumeroTarjeta + "~" + cbTipoTarjeta + "~" + txtCantidadCuotas + "~" + txtMontoCuota + "~" + txtNumeroAutorizacion + "~" + txtMonto + "~~~" + strFecha + "~" + strHora + "~~" + cbTipoTarjeta + "~";
									}
									else
									{
										NotificationService.addAlert("Falta completar el Nro de Autorización y/o Nro Transacción", 'Validación');
									}
								}
									else if (TipoProcesamiento == "ReenvioCr") {
										ModelService.get('Document', documentParams).then(function (data) {
											var newTender = ModelService.create('Tender');
											var myTenderType = tender[0].type;
											console.log("consulta ref : " + data[0].custom8);
											NotificationService.ajaxLoader($translate.instant('Consultando'), $translate.instant('P-T'));
											var reqSettings = {
												url: "/api-arpis/Api.php?url=sendConsultaAProxy",
												method: "POST",
												dataType: "json",
												contentType: 'application/json',
												params: {
													"referencia": data[0].custom8 ,
												},
												headers: {
													"accept": "application/json; charset=utf-8;",
													"Access-Control-Allow-Origin": "*"
												}
											};
											$http(reqSettings).then(function (response) {
												try {
													console.log(response);
													var payment = angular.fromJson(response.data);
													if(payment.estado == "ok"){
														var jsonRespuesta = angular.fromJson(payment.msg);
	
														let flag_auth = 0;
														DocumentPersistedData.DocumentInformation.Tenders.Taken.forEach(element => {
															if(!jsonRespuesta.error){
																if(jsonRespuesta.authorization_code == element.authorization_code){
																	flag_auth = 1;
																}
															}
														});
														
	
														if(jsonRespuesta.error || flag_auth == 1){
															if(flag_auth == 1){
																NotificationService.addAlert("Venta ya registrada", "Error");
															}else{
																NotificationService.addAlert(jsonRespuesta.echoed_value, "Error de Smart Payment");
															}
															
															$(".modal").remove();
															$(".modal-backdrop").remove();
														}else{
															//if (true /*payment.code && payment.OverallResult !== 'Failure' && response.status !== 501*/) {
																if (jsonRespuesta.datatarjeta.split('~')[1] == 0 || jsonRespuesta.datatarjeta.split('~')[1] != 0/*Cambiar despues payment.invc_sid == DocumentPersistedData.DocumentInformation.Sid*/) {
																	if(jsonRespuesta.card_type_name.length > 30){
																		jsonRespuesta.card_type_name = jsonRespuesta.card_type_name.substring(0, 30);
																	}
																	
																	ref_auth = jsonRespuesta.authorization_code;
																	newTender.taken = jsonRespuesta.monto;
																	newTender.document_sid = document.sid; // set tender document sid                   
																	newTender.creditAuth = jsonRespuesta.c_auth; // Apro set authorization code based on return authcode 
																	newTender.authorization_code = jsonRespuesta.authorization_code; //Ref
																	newTender.eftdata0 = jsonRespuesta.datatarjeta; //
																	//newTender.tender_type = ((payment.datatarjeta.split('~')[1] == 0) ? 2 : 2);
																	newTender.tender_type = tender[0].type;
																	//newTender.tender_name = MetodoPago
																	var actualTenderName = jsonRespuesta.card_type.toString();
																	if (myTenderType == 2) {
																		//newTender.tender_name = payment.datatarjeta.split('~')[13];
																		/*switch (payment.datatarjeta.split('~')[13]) {
																			case 'VI':
																				newTender.tender_name = 'Visa';
																				break;
																			case 'AX':
																				newTender.tender_name = 'AmEx';
																				break;
																			case 'DC':
																				newTender.tender_name = 'Diners';
																				break;
																			default:
																				newTender.tender_name = payment.datatarjeta.split('~')[13];
																				break;
																		}*/
																		newTender.eftdatabscust = jsonRespuesta.string_cliente;
																		newTender.eftdatabsmer =  jsonRespuesta.string_tienda;
							
																		newTender.eftdata1 = jsonRespuesta.datatarjeta.split('~')[4];
																		newTender.eftdata2 = jsonRespuesta.datatarjeta.split('~')[3];
																		newTender.creditType = jsonRespuesta.datatarjeta.split('~')[13];
																		//newTender.card_type_name = payment.datatarjeta.split('~')[3];
																		//newTender.card_type_name = MetodoPago;
																		newTender.eftdata3 = jsonRespuesta.datatarjeta.split('~')[2]; //ultimos 4 digitos de la tarjeta
																	} else {
																		//newTender.tender_name = "Debit";
																		//newTender.card_type_name = MetodoPago;
																		newTender.eftdata2 = "Debito";
																		newTender.eftdata3 = jsonRespuesta.datatarjeta.split('~')[12]; //ultimos 3 digitos de la cuenta
																	}
																	newTender.card_type_name = jsonRespuesta.card_type_name;
																	newTender.tender_name = actualTenderName;
																	ModelService.get('Document', documentParams).then(function (data) {
																		document = data[0];
																		$(".modal").remove();
																		$(".modal-backdrop").remove();
																		document.addTender(newTender).then(function () { //add the tender to the document
																			ModelService.get('Document', documentParams)
																				.then(function (data) {
																					document = data[0];
																					// Reload page to show added tenders
																					if ((document.due_amt == 0) && (sessionInfo.preferences.automatically_print_update_balanced_document) == 'true') {
																						scope.updateDocument(true);
																					} else {
																						$state.go($state.current, {}, {
																							reload: true
																						})
																					}
																				}, function (error) {
																					NotificationService.addAlert("Cod. 005. " + error, 'Validación');
																				});
																		}, function (error) {
																			NotificationService.addAlert("Cod. 004. " + error, 'Validación');
																		});
																	}, function (error) {
																		NotificationService.addAlert("Cod. 003. " + error, 'Validación');
																	});
																}
																$(".modal").remove();
																$(".modal-backdrop").remove();
															/*} else {
																if (payment.OverallResult == 'Failure' && payment.CardPAN) {
																	printDeclinedReceipt(payment);
																} else {
																	if (!payment.code) {
																		NotificationService.addAlert("No se obtuvo respuesta. Cod. 002", 'Validación');
																	} else {
																		console.log(payment.errormsg);
																		if (payment.errorcode || response.statusText) { // if there is actual error text, show that otherwise show generic error
																			NotificationService.addAlert(payment.exterrormsg, 'Validación');
																		} else {
																			NotificationService.addAlert('5283', 'Validación');
																		}
																	}
																}
																ShopperDisplay.Redraw();
																$(".modal").remove();
																$(".modal-backdrop").remove();
															}*/
														}
													}
													
													
												} catch (err) {
													$(".modal").remove();
													$(".modal-backdrop").remove();
													NotificationService.addAlert('Un error ha ocurrido en el proceso de registro del pago:' + err.message, 'Validación');
											
												}
										});
										
									
									}, function (response) {
										console.log(response);
										$(".modal").remove();
										$(".modal-backdrop").remove();
										if (response.ErrorCode || response.ErrorText) { // if there is actual error text, show that otherwise show generic error
											NotificationService.addAlert(response.ErrorText, 'Validación');
										} else {
											NotificationService.addAlert('5283', 'Validación');
											
										}
										ShopperDisplay.Redraw(); // redraw shopper display
									});
								}}}
									
						} else {//si s give

							var seleccion = angular.element("#tipoProcesamientoCr")[0].value
							//console.log("Este es el scope");
							//var scopeManual = angular.element('[ng-show="thisTransactionTender.card_type_name"]');
							//console.log(scopeManual);
							//angular.element('#creditType')[0].value = "AMEX"
							//console.log();
							
							if(seleccion == "ManualCr"){
								//NotificationService.addAlert("No se puede hacer una devolución manual con tarjeta", "Error");
								
								deferred.resolve();
							}else{
								var documentSid = DocumentPersistedData.DocumentInformation.Sid;
								var thisDocument;
								ModelService.get('Document',{sid:documentSid,cols:'*,item.*,coupon.*,discount.*'}).then(function(data){
									thisDocument = data[0];
									//console.log("Primero");
									//console.log(thisDocument);
									var documentSidRef =  thisDocument.ref_sale_sid
									ModelService.get('Document',{sid:documentSidRef,cols:'*,tender.*'}).then(function(data){
										try{
											thisDocument= data[0];
											//console.log("Codigo de auth");
											//console.log(thisDocument);
										}catch(err){
											console.log(err)
										}

										//console.log("Scope");
										//console.log($scope);
										console.log("Codigo devolucion");
										console.log(angular.element("#devRefbtn")[0].value);
										//NotificationService.ajaxLoader($translate.instant('TDC'), $translate.instant('P-T'));
										var reqSettings = {
											url: "/api-arpis/Api.php?url=sendDevolucionAProxy",
											method: "POST",
											dataType: "json",
											contentType: 'application/json',
											params: {
												"amount": tender[0].amount,
												"aprove": angular.element("#devRefbtn")[0].value,
											},
											headers: {
												"accept": "application/json; charset=utf-8;",
												"Access-Control-Allow-Origin": "*"
											}
										};
										$http(reqSettings).then(function (response) {
											console.log(response);
											var payment = angular.fromJson(response.data);
											
											if(payment.estado == "ok"){
												var jsonRespuesta = angular.fromJson(payment.msg);
												if(jsonRespuesta.error){
													NotificationService.addAlert(jsonRespuesta.echoed_value, "Error de Smart Payment");
													$(".modal").remove();
													$(".modal-backdrop").remove();
													deferred.reject();
												}else{
													if($rootScope.sessionInfo?.employeename === 'SYSADMIN' && ['RDCDEB', 'RDCCRE'].includes(MetodoPago) ){
														deferred.resolve();
													} else if ((MetodoPago == "Devolucion Casa Matriz") || (MetodoPago == "Devolución Casa Matriz")) {
														NotificationService.addAlert('Solo pude usar la opción Devolucion Casa Matriz o Efectivo como método de pago', 'Validación').then(function () {
															// exit the plugin and cancel tender process
															deferred.reject();
															return;
														});
													}else{
														deferred.resolve();
													}
												}	
											}
										});
										$(".modal").remove();
										$(".modal-backdrop").remove();
	
									})
								});
							}
							

							


							
							/* Antes
							//si usuario es SYSADMIN, y medios de pago RDCDEB ó RDCCRE
							if($rootScope.sessionInfo?.employeename === 'SYSADMIN' && ['RDCDEB', 'RDCCRE'].includes(MetodoPago) ){
								deferred.resolve();
							} else if ((MetodoPago == "Devolucion Casa Matriz") || (MetodoPago == "Devolución Casa Matriz")) {
								NotificationService.addAlert('Solo pude usar la opción Devolucion Casa Matriz o Efectivo como método de pago', 'Validación').then(function () {
									// exit the plugin and cancel tender process
									deferred.reject();
									return;
								});
							}else{
								deferred.resolve();
							}
							*/	

						}
					}
				}

			}
			else
			{
				NotificationService.addAlert('El metodo de pago seleccionado ' + MetodoPago + " no esta en la lista permitida.", 'Validación');
				deferred.reject();
			}
			
        } else {


            if (!blnContinue || tender[0].type < 0) {
                NotificationService.addAlert('Por favor, revise la configuracion de los campos requeridos para el medio de pago o contacte a soporte', 'Validación');

            } else {
                // exit the plugin and process the tender normally in Prism
                deferred.resolve();
            }
        }
        
        

        return deferred.promise;
    }
);

ButtonHooksManager.addHandler(['before_posTenderVoidPayment', 'before_posTenderVoidChange'],
    function ($http, $rootScope, HookEvent, $q, DocumentPersistedData, ModelService,
        $translate, ResourceNotificationService, NotificationService, Toast, Transaction, $stateParams, modalppTBConfirmService, ExternalDataService, $state) {

		//Obtiene info de la sesion actual
        $rootScope.sessionInfo;

        $http({ method: 'GET', url: '/v1/rest/session' }).then(function(response){
            const responseSession = response.data;
        
            $rootScope.sessionInfo = responseSession[0];
            
			console.log("rootScope: ", $rootScope.sessionInfo)
                    
        })
		
        console.log("HANDLER - Refund");
        var deferred = $q.defer();
        $rootScope.hookEvent = HookEvent;
        //to access the button access the target property of HookEvent
        var activatingButton = $rootScope.hookEvent.target;
        scope = ExternalDataService.scope;
        var documentParams = {
            sid: DocumentPersistedData.DocumentInformation.Sid,
            cols: '*'
        };
		
		
        function SolicitarTBConfirm(scope, $q, esManual) {
            var deferredPP = $q.defer();
            var promisePP = deferredPP.promise;

            if (esManual) {
                var modalOptions = {
                    closeButtonText: 'Cancelar',
                    actionButtonText: 'Continuar',
                    headerText: 'Solicitud de Tipo de Procesamiento de la anulación'
                };
				
				let idTender = HookEvent.target.id.replace(/voidTakeTender/, "");
				let authCode = DocumentPersistedData.DocumentInformation.Tenders.Taken[idTender].authorization_code;

                modalppTBConfirmService.showModal({}, modalOptions, $http , authCode, ResourceNotificationService, NotificationService)
                    .then(function (resultContinuar) {
                        arrResultContinuar = resultContinuar.split(';');
                        if (arrResultContinuar[0] == "Si") {
                            var tipoProcesamientoAn = arrResultContinuar[1];
                            if (tipoProcesamientoAn == "IntegradoAn") {
								console.log("Le di a guardar");
                                tipoProcesamientoAn = tipoProcesamientoAn + "~" + arrResultContinuar[2];
                            }
                            deferredPP.resolve(tipoProcesamientoAn);
                        } else {
                            deferredPP.reject("No");
                        }
                    })
                    .catch(function (error) {
                        deferredPP.reject(error);
                    });
            } else {
                deferredPP.resolve("IntegradoAn");
            }
            return promisePP;
        }


        ModelService.get('Tender', {
            document_sid: Transaction.Document.active.sid ? Transaction.Document.active.sid : $stateParams.document_sid,
            cols: '*',
            filter: (activatingButton.id.indexOf('voidTakeTender') > -1) ? '(taken,ne,0)' : '(given,ne,0)'
        }).then(function (data) {

            var id = activatingButton.id.substring(14);
            var tender = data[id];
            

            if($rootScope.sessionInfo?.employeename === 'SYSADMIN' && ['UDF6', 'UDF7'].includes(tender.tender_name) ){
                deferred.resolve();
            }else if (
                activatingButton.id.indexOf('voidGiveTender') > -1 &&
                tender.given > 0 &&
                (tender.tender_type === 2 ||
                    tender.tender_type === 11) && (tender.tender_name != "Devolucion Casa Matriz")
            ) {
                /*Toast.Warning('2920', 'La Anulación de Transbank no puede ser eliminada');
                deferred.reject();
				*/
				deferred.resolve();
            } else if (
                tender.tender_type === 2 ||
                tender.tender_type === 11
            ) {
				// checks to see if transaction was generated by an EFT provider and has a valid ID from the provider
				var esManualTD = tender.eftdata0.split('~')[0] == "1";
                if(tender.tender_name == "Tarjeta de Débito" &&  !esManualTD){
					ResourceNotificationService.showError($translate.instant('Validación'), 'Transbank no permite la anulación de tarjetas de débito.');
					deferred.reject();
				}else{	

					if (tender.eftdata0.length > 0) {
						var esManual = true; //tender.eftdata0.split('~')[0] == "1"; //todas los medios de pago  el modal
						var tipoProcesamientoAn = '';
						var numeroOperacion = '';
						//Obtiene el id de la venta a cancelar segun la lista en PRISM
						let idTender = HookEvent.target.id.replace(/voidTakeTender/, "");
						var actualTender =  DocumentPersistedData.DocumentInformation.Tenders.Taken[idTender]
						numRef = actualTender.authorization_code;
						numTarjeta = actualTender.card_number;
						
						//LLamado a SMART para la cancelación
						if(numTarjeta != ""){
							deferred.resolve();
						}else{
							var reqSettings = {
								url: "/api-arpis/Api.php?url=sendCancelacionAProxy",
								method: "POST",
								dataType: "json",
								contentType: 'application/json',
								params: {
									"refValue": "" + numRef + "",
								},
								headers: {
									"accept": "application/json; charset=utf-8;",
									"Access-Control-Allow-Origin": "*"
								}
							};
							try{
								NotificationService.ajaxLoader($translate.instant('TDC'), $translate.instant('P-TR'));
								$http(reqSettings).then(function (response) {
									console.log("Respuesta Cancelacion");
									try{
										console.log(response);
											var payment = angular.fromJson(response.data);
											if(payment.estado == "ok"){
												var jsonRespuesta = angular.fromJson(payment.msg);
												if(jsonRespuesta.error){
													NotificationService.addAlert(jsonRespuesta.echoed_value, "Error de Smart Payment");
													$(".modal").remove();
													$(".modal-backdrop").remove();
												}else{
													ModelService.get('Document', documentParams).then(function (data){
														data[0].custom8 = "";
													});
													$(".modal").remove();
													$(".modal-backdrop").remove();
													deferred.resolve();
												}
											}
	
									}catch(err) {
										ResourceNotificationService.showError($translate.instant('Validación'), err);
									}
								});
								$(".modal").remove();
								$(".modal-backdrop").remove();
							}catch (err) {
								ResourceNotificationService.showError($translate.instant('Validación'), err);
							}
						}
						
						
						/*
							SolicitarTBConfirm(scope, $q, esManual)
								.then(function (dataReturn) {
									console.log("estoy aca");
									var tempSplit = dataReturn.split('~');
									tipoProcesamientoAn = tempSplit[0];
									numeroOperacion = tempSplit[1];
									if (tipoProcesamientoAn == "IntegradoAn") {
										deferred.resolve();
										//API.myvoidTransaction('refund', $http, DocumentPersistedData, $translate, NotificationService, ResourceNotificationService, deferred, tender, scope, $state, ModelService, Transaction, numeroOperacion);
									} else {
										// if it isn't an EFT transaction continue with Prisms normal removal process
										deferred.resolve();
									}
								})
								.catch(function (err) {
									if (err != "No") {
										ResourceNotificationService.showError($translate.instant('Validación'), err);
									}
								});
						} catch (err) {
							ResourceNotificationService.showError($translate.instant('Validación'), err);
						}*/

					} else {
						// if it isn't an EFT transaction continue with Prisms normal removal process
						deferred.resolve();
					}
				}
				
				
            }else{
				deferred.resolve();
			} 
        });

        //return the deferred promise
        return deferred.promise;
    });