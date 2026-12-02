/**
 * V.1.0
 * ButtonHook corre antes de Print/Update de Document
 * Procesa de forma especial los documentReturn
 * Para enviar DTE a ARPIS
 *
 * V.1.1 (logging)
 * - Buffer de logs + flush en lote (ver flushLogs) para mantener el orden
 *   real de los eventos aunque las llamadas $http sean asincronas.
 *
 * V.1.2 (logging exhaustivo)
 * - Se agrego logFact prácticamente en cada asignacion de variable
 *   relevante del flujo (no solo en los puntos de decision/respuesta),
 *   para tener trazabilidad completa de "que valor tomo cada variable
 *   y en que momento".
 */
ButtonHooksManager.addHandler(['before_navPosTenderUpdateOnly','before_navPosTenderPrintUpdate'],
  async function($q,$log,$uibModal, ExternalDataService,ModelService,$http, Toast,modalNCReqInfService,PrintersService,ModelService2,alertService) {
	console.log("estoy dentro de antes del print")
	var deferred = $q.defer();
	var NroCopia=1;

	// ======================================================================
	// Buffer de logs + envoltura de resolve/reject para garantizar que todos
	// los logFact/logVenta acumulados se envien EN ORDEN al final del
	// proceso, en una sola llamada http (asincrona, no bloqueante).
	// ======================================================================
	var logBuffer = [];
	var logSeq = 0;

	function enqueueLog(condicion, mensaje){
		logSeq++;
		logBuffer.push({
			seq: logSeq,
			ts: getCurrentFormattedDate(),
			condicion: condicion,
			msg: mensaje
		});
	}

	function flushLogs(){
		if (logBuffer.length === 0) return;
		var logsToSend = logBuffer;
		logBuffer = [];

		var reqSettings = {
			url: "/api-arpis/Api.php?url=logVentas",
			method: "POST",
			dataType: "json",
			contentType: 'application/json',
			data: { logs: logsToSend },
			headers: {
				"accept": "application/json; charset=utf-8;",
				"Access-Control-Allow-Origin": "*"
			}
		};

		// Llamada asincrona "fire and forget": no se espera la respuesta.
		$http(reqSettings);
	}

	logFact('################################### Inicio Facturacion ###################################');

	var _deferredResolve = deferred.resolve;
	var _deferredReject = deferred.reject;
	deferred.resolve = function(){
		flushLogs();
		return _deferredResolve.apply(deferred, arguments);
	};
	deferred.reject = function(){
		flushLogs();
		return _deferredReject.apply(deferred, arguments);
	};

	// AGREGADO: log de cada variable inicial relevante
	logFact('NroCopia inicializado en: ' + NroCopia);

	scope = ExternalDataService.scope;
	// AGREGADO: log de la asignacion de scope
	logFact('scope asignado desde ExternalDataService.scope. sid: ' + scope.document.sid);

	var DocType;
	console.log(scope.document.pos_flag1);

	// AGREGADO: log del valor crudo de pos_flag1 recibido, antes de cualquier default
	logFact('pos_flag1 recibido (crudo): ' + scope.document.pos_flag1);

	logFact('Sid del documento : ' + scope.document.sid);

	var proceso = ""
	// AGREGADO: log de la inicializacion de proceso
	logFact('proceso inicializado en: "" (vacio).');

	if(!scope.document.pos_flag1){
		// AGREGADO: log cuando pos_flag1 viene vacio y se aplica el default "101"
		logFact('pos_flag1 vacio/nulo. Se aplica valor por defecto "101".');
		scope.document.pos_flag1 = "101";
		// AGREGADO: log del nuevo valor asignado
		logFact('pos_flag1 asignado (default): ' + scope.document.pos_flag1);
	}

	switch(scope.document.pos_flag1.substring(0,3))
	{
		case "101":
			DocType='101';
			blnNotificar=true;
			proceso = "FACTURACION_DTE"
			// AGREGADO: log de las variables asignadas en el case "101"
			logFact('Case 101 -> DocType=' + DocType + ', proceso=' + proceso + ', blnNotificar=' + blnNotificar);
			break;
		case "102":
			DocType='102';
			blnNotificar=true;
			proceso = "FACTURACION_NC";
			// AGREGADO: log de las variables asignadas en el case "102"
			logFact('Case 102 -> DocType=' + DocType + ', proceso=' + proceso + ', blnNotificar=' + blnNotificar);
			break;
		case "111":
			DocType = '111'
			blnNotificar=true;
			proceso = "FACTURACION_FACTURA";
			// AGREGADO: log de las variables asignadas en el case "111"
			logFact('Case 111 -> DocType=' + DocType + ', proceso=' + proceso + ', blnNotificar=' + blnNotificar);
			break;
		case "112":
			DocType='112';
			blnNotificar=true;
			proceso = "FACTURACION_FACTURA_NC";
			// AGREGADO: log de las variables asignadas en el case "112"
			logFact('Case 112 -> DocType=' + DocType + ', proceso=' + proceso + ', blnNotificar=' + blnNotificar);
			break;
		default:
			// AGREGADO: log para pos_flag1 no reconocido (no cambia el comportamiento existente)
			logFact('ADVERTENCIA: pos_flag1 no reconocido dentro del switch: ' + scope.document.pos_flag1 + '. DocType y proceso quedan sin asignar.');
			break;

	}

	function logFact(mensaje){
		enqueueLog('facturacion', mensaje);
	}

	function logVenta(mensaje){
		enqueueLog('venta', mensaje);
	}

	function getCurrentFormattedDate() {
		const now = new Date();
		const year = now.getFullYear();
		const month = String(now.getMonth() + 1).padStart(2, '0'); // Meses van de 0 a 11
		const day = String(now.getDate()).padStart(2, '0');
		const hours = String(now.getHours()).padStart(2, '0');
		const minutes = String(now.getMinutes()).padStart(2, '0');
		const seconds = String(now.getSeconds()).padStart(2, '0');

		return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
	}

	function updateInvoice(scope, $q, tracking_number, country_document_id, globaldocument, qr, fiscal_document_number ){
		var deferred = $q.defer();
		var promise = deferred.promise;

		// AGREGADO: log de entrada a updateInvoice con los parametros recibidos
		logFact('updateInvoice - Inicio. tracking_number: ' + tracking_number + ', country_document_id: ' + country_document_id + ', qr: ' + qr + ', fiscal_document_number: ' + fiscal_document_number + ', sid: ' + scope.document.sid);

		var parteLongitud = globaldocument.length / 3;
		// AGREGADO: log de parteLongitud
		logFact('updateInvoice - parteLongitud calculado: ' + parteLongitud + ' (globaldocument.length=' + globaldocument.length + ')');

		var parte1 = globaldocument.slice(0, parteLongitud);
		var parte2 = globaldocument.slice(parteLongitud, parteLongitud * 2);
		var parte3 = globaldocument.slice(parteLongitud * 2);
		// AGREGADO: log de parte1/parte2/parte3
		logFact('updateInvoice - parte1: ' + parte1 + ', parte2: ' + parte2 + ', parte3: ' + parte3);

		var fecha = fecha = getCurrentFormattedDate();
		// AGREGADO: log de fecha generada
		logFact('updateInvoice - fecha generada: ' + fecha);

		var version_wc = 3.1;
		// AGREGADO: log de version_wc
		logFact('updateInvoice - version_wc: ' + version_wc);

		try{
			var reqValidateFact = {
				url: "/api-arpis/Api.php?url=updateFact",
				method: "POST",
				dataType: "json",
				params: {
					"customer_field": tracking_number,
					"udf_clob1": qr,
					"custom0": parte1,
					"custom1": parte2,
					"custom2": parte3,
					"custom3": country_document_id,
					"custom7": fecha,
					"tracking_no": tracking_number,
					"fiscal_doc_no": fiscal_document_number,
					"sid" : scope.document.sid,
					"version_wc": version_wc
					},
				headers: { "accept":"text/json; charset=ISO-8859-1;", "auth-session":sessionStorage.getItem("PRISMAUTH")}

			};
			// AGREGADO: log del request que se envia a updateFact
			logFact('updateInvoice - reqValidateFact armado: ' + JSON.stringify(reqValidateFact));
			$http(reqValidateFact).then(function(response){
				// AGREGADO: log de respuesta exitosa de updateFact
				logFact('updateInvoice - Respuesta updateFact recibida: ' + JSON.stringify(response.data) + ' (status: ' + response.status + ') para sid: ' + scope.document.sid);
				deferred.resolve(true)
				// AGREGADO: log de la resolucion de la promesa interna
				logFact('updateInvoice - deferred.resolve(true) ejecutado.');
			})
		}catch(err){
			console.log(err);
			// AGREGADO: log del error capturado en updateInvoice
			logFact('updateInvoice - ERROR capturado: ' + err);
			deferred.reject();
			// AGREGADO: log del reject
			logFact('updateInvoice - deferred.reject() ejecutado.');
		}



		/*
		ModelService.get('Document', { sid: scope.document.sid })
		.then(function(invoiceDoc)
		{
			scope.document = invoiceDoc[0];

			scope.document.customer_field = tracking_number;
			scope.document.udf_clob1 = qr;

			var parteLongitud = globaldocument.length / 3;
			var parte1 = globaldocument.slice(0, parteLongitud);
			var parte2 = globaldocument.slice(parteLongitud, parteLongitud * 2);
			var parte3 = globaldocument.slice(parteLongitud * 2);

			scope.document.custom0 = parte1;
			scope.document.custom1 = parte2;
			scope.document.custom2 = parte3;
			scope.document.custom3 = country_document_id

			scope.document.comment2 = 'RP';
			//scope.document.comment2 = Comment2;
			if (tracking_number != "")
			{
				scope.document.tracking_number = tracking_number;
				scope.document.fiscal_document_number = fiscal_document_number;
			}


			scope.document.save().then(function(data)
			{
				deferred.resolve(true);
				console.log(scope.document);
			});
		}, function(){deferred.reject('');
		});
		*/
		return promise;

	}

	function SearchInfoOriginalDocument(scope,$q,invc_sid){
		var deferredOD = $q.defer();
		var promiseOD= deferredOD.promise;
		var headers;
		var incluirColCentral;
		if (scope.prefs.centrals_returns_enabled) {
			headers = {'Centrals-Mode': 'Primary'};
			incluirColCentral=',from_centrals';
			// AGREGADO: log de headers/incluirColCentral cuando centrals_returns_enabled esta activo
			logFact('SearchInfoOriginalDocument - centrals_returns_enabled=true. headers: ' + JSON.stringify(headers) + ', incluirColCentral: ' + incluirColCentral);
		} else {
			// AGREGADO: log cuando centrals_returns_enabled esta desactivado (headers/incluirColCentral quedan undefined)
			logFact('SearchInfoOriginalDocument - centrals_returns_enabled=false/undefined. headers e incluirColCentral quedan sin asignar.');
		}
		$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Buscando Info Doc Original en PRISM");
		// AGREGADO: log de inicio de busqueda del documento original
		logFact('SearchInfoOriginalDocument - Buscando Info Doc Original en PRISM. invc_sid: ' + invc_sid);

		ModelService.get('Document', {
			cols:'tracking_number,POS_flag1,CREATED_DATETIME,store_code,workstation_number'+ incluirColCentral ,
			filter: 'sid,eq,'+invc_sid
		}, headers).then(function(invoiceDocOD){
			// AGREGADO: log de la respuesta cruda de ModelService.get
			logFact('SearchInfoOriginalDocument - invoiceDocOD recibido (length: ' + invoiceDocOD.length + '): ' + JSON.stringify(invoiceDocOD));
			if (invoiceDocOD.length==0)
			{
				$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - No encontro Info Doc Original SID:" + invc_sid);
				// AGREGADO: log cuando no se encuentra el documento original
				logFact('SearchInfoOriginalDocument - No se encontro Info Doc Original SID: ' + invc_sid);

				deferredOD.reject('Error buscando el documento original de la Nota de Crédito. No se encontro');

			}
			else
			{
				var invcOriginal = invoiceDocOD[0];
				// AGREGADO: log de invcOriginal asignado
				logFact('SearchInfoOriginalDocument - invcOriginal asignado: ' + JSON.stringify(invcOriginal));

				var TipoDocOrig=invcOriginal.pos_flag1.substring(0,2);
				// AGREGADO: log de TipoDocOrig
				logFact('SearchInfoOriginalDocument - TipoDocOrig asignado: ' + TipoDocOrig);

				$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Encontro Info Doc Original SID:" + invc_sid + ", Tipo Doc Orig:" + TipoDocOrig +  ", Tienda:" + invcOriginal.store_code + ", Folio:" + invcOriginal.tracking_number +  ", Fecha:" + invcOriginal.created_datetime);
				// AGREGADO: log cuando se encuentra el documento original
				logFact('SearchInfoOriginalDocument - Encontro Info Doc Original SID: ' + invc_sid + ', Tipo Doc Orig: ' + TipoDocOrig + ', Tienda: ' + invcOriginal.store_code + ', Folio: ' + invcOriginal.tracking_number + ', Fecha: ' + invcOriginal.created_datetime);

				var dateSinHora= invcOriginal.created_datetime.replace('T',' ').split(' ')[0];
				// AGREGADO: log de dateSinHora
				logFact('SearchInfoOriginalDocument - dateSinHora asignado: ' + dateSinHora);

				$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - fecha sin hora:" + dateSinHora);
				//var dateDoc = new Date(dateSinHora);

				//dateDoc = new Date(dateSinHora.split('/')[2]+'-'+dateSinHora.split('/')[1]+'-'+dateSinHora.split('/')[0]);

				//var dateDocFormated= dateDoc.getFullYear() +'-' + (dateDoc.getMonth()+1).toString().padStart(2, "0") +'-' + dateDoc.getDate().toString().padStart(2, "0");
				var dateDocFormated="";
				var dateDocFormatedV9="";
				var caractersplit="";
				if (dateSinHora.indexOf("-")>0)//Hora com -
					caractersplit="-";
				else
					caractersplit="/";

				// AGREGADO: log de caractersplit
				logFact('SearchInfoOriginalDocument - caractersplit asignado: "' + caractersplit + '"');

				if (dateSinHora.split(caractersplit)[2].length==4)//la fecha viene con el año al final
				{
					if(dateSinHora.split(caractersplit)[1].padStart(2, "0") <= 12 ){
						dateDocFormated= dateSinHora.split(caractersplit)[2] +'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'-' + dateSinHora.split(caractersplit)[0].padStart(2, "0");
						dateDocFormatedV9= dateSinHora.split(caractersplit)[0].padStart(2, "0")  +'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'/' + dateSinHora.split(caractersplit)[2];
						// AGREGADO: log de la rama "año al final, mes<=12"
						logFact('SearchInfoOriginalDocument - Rama (anio al final, mes<=12). dateDocFormated: ' + dateDocFormated + ', dateDocFormatedV9: ' + dateDocFormatedV9);
					}else{
						dateDocFormated= dateSinHora.split(caractersplit)[2]  +'-' + dateSinHora.split(caractersplit)[0].padStart(2, "0")+'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
						dateDocFormatedV9= dateSinHora.split(caractersplit)[0].padStart(2, "0")   +'/' + dateSinHora.split(caractersplit)[2]+'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
						// AGREGADO: log de la rama "año al final, mes>12"
						logFact('SearchInfoOriginalDocument - Rama (anio al final, mes>12). dateDocFormated: ' + dateDocFormated + ', dateDocFormatedV9: ' + dateDocFormatedV9);

					}
				}
				else
				{
					if(dateSinHora.split(caractersplit)[1].padStart(2, "0") <= 12){

						dateDocFormated= dateSinHora.split(caractersplit)[0] +'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'-' + dateSinHora.split('-')[2].padStart(2, "0");
						dateDocFormatedV9= dateSinHora.split(caractersplit)[2].padStart(2, "0")  +'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'/' + dateSinHora.split('-')[0];
						// AGREGADO: log de la rama "año al inicio, mes<=12"
						logFact('SearchInfoOriginalDocument - Rama (anio al inicio, mes<=12). dateDocFormated: ' + dateDocFormated + ', dateDocFormatedV9: ' + dateDocFormatedV9);
					}else{
						dateDocFormated= dateSinHora.split(caractersplit)[0]  +'-' + dateSinHora.split('-')[2].padStart(2, "0")+'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
						dateDocFormatedV9= dateSinHora.split(caractersplit)[2].padStart(2, "0")   +'/' + dateSinHora.split('-')[0]+'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
						// AGREGADO: log de la rama "año al inicio, mes>12"
						logFact('SearchInfoOriginalDocument - Rama (anio al inicio, mes>12). dateDocFormated: ' + dateDocFormated + ', dateDocFormatedV9: ' + dateDocFormatedV9);
					}
				}






				$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Despues de Formatear fecha:" + dateDocFormated);
				//var dateDocFormatedV9= (dateDoc.getMonth()+1).toString().padStart(2, "0")  +'/' + dateDoc.getDate().toString().padStart(2, "0") + '/' + dateDoc.getFullYear();



				//var result = TipoDocOrig+String.fromCharCode(165)+invcOriginal.tracking_number+String.fromCharCode(165)+dateDocFormated+String.fromCharCode(165)+invcOriginal.pos_flag1+String.fromCharCode(165)+invcOriginal.store_code+String.fromCharCode(165)+invcOriginal.workstation_number+String.fromCharCode(165)+dateDocFormatedV9;
				var result = TipoDocOrig+";"+invcOriginal.tracking_number+";"+dateDocFormated+";"+invcOriginal.pos_flag1+";"+invcOriginal.store_code+";"+invcOriginal.workstation_number+";"+dateDocFormatedV9;
				// AGREGADO: log del resultado armado antes de resolver la promesa
				logFact('SearchInfoOriginalDocument - Resultado (result) armado: ' + result);
				deferredOD.resolve(result);
			}
		},function(){
			// AGREGADO: log del error al buscar el documento original
			logFact('SearchInfoOriginalDocument - ERROR buscando el documento original de la Nota de Credito. invc_sid: ' + invc_sid);
			deferredOD.reject('Error buscando el documento original de la Nota de Crédito');
		});

		return promiseOD;
	}

	function ValidateIfReqInfoDocOriginal(scope,$q,DocType)
	{
		var deferredIDO= $q.defer();
		var promiseIDO= deferredIDO.promise;

		// AGREGADO: log de entrada a ValidateIfReqInfoDocOriginal
		logFact('ValidateIfReqInfoDocOriginal - Inicio. DocType: ' + DocType);

		if (DocType=='01') //VERIFICAR SI TIENE INFO DEL DOC ORIGINAL
		{

			if (scope.document.ref_sale_sid == "")
			{
				if (scope.document.comment1!='')//ES UNA DEVOLUCION DE IRS
				{
					//REF;39 BOLETA ELECT;2884667;1;121;18/07/2023;MPOnline
					Comment1=scope.document.comment1;
					// AGREGADO: log de Comment1 asignado (rama devolucion IRS)
					logFact('ValidateIfReqInfoDocOriginal - Comment1 asignado (desde scope.document.comment1): ' + Comment1);

					//39;546;2023-07-18;39 BOLETA ELECT;;;07/18/2023
					var fechaFormatoAnoMesDia= Comment1.split(';')[5].split('/')[2] + '-' + Comment1.split(';')[5].split('/')[1]  + '-' + Comment1.split(';')[5].split('/')[0]
					// AGREGADO: log de fechaFormatoAnoMesDia
					logFact('ValidateIfReqInfoDocOriginal - fechaFormatoAnoMesDia asignado: ' + fechaFormatoAnoMesDia);
					// AGREGADO: log rama devolucion de IRS
					logFact('ValidateIfReqInfoDocOriginal - Devolucion de IRS detectada. comment1: ' + Comment1);
					deferredIDO.resolve(Comment1.split(';')[1].substring(0,2)+ ";"+ Comment1.split(';')[2]+ ";"+fechaFormatoAnoMesDia+ ";"+ Comment1.split(';')[1]+ ";"+Comment1.split(';')[4]+ ";"+Comment1.split(';')[3]+ ";"+Comment1.split(';')[5]);
				}
				else//NO ES UNA DEVOLUCION DE IRS
				{
						var modalOptions = {
						closeButtonText: 'Cancelar',
						actionButtonText: 'Continuar',
						headerText: 'Solicitud de información adicional Nota de Crédito',
						bodyText1: 'Esta Nota de Crédito no posee los datos de la Factura Original. Por favor complete los siguientes datos. '
					};
					// AGREGADO: log de modalOptions armado
					logFact('ValidateIfReqInfoDocOriginal - modalOptions armado: ' + JSON.stringify(modalOptions));

					// AGREGADO: log antes de mostrar el modal de solicitud de informacion adicional
					logFact('ValidateIfReqInfoDocOriginal - No hay ref_sale_sid ni comment1. Mostrando modal de solicitud de informacion adicional.');
					modalNCReqInfService.showModal({}, modalOptions)
					.then(function (resultContinuar) {
						// AGREGADO: log de resultContinuar recibido desde el modal
						logFact('ValidateIfReqInfoDocOriginal - resultContinuar recibido del modal: ' + resultContinuar);
						if (resultContinuar.split(';')[0]=="Si")
						{
							var dateDocOrig = new Date(resultContinuar.split(';')[3]);
							// AGREGADO: log de dateDocOrig
							logFact('ValidateIfReqInfoDocOriginal - dateDocOrig asignado: ' + dateDocOrig);

							var dateDocFormated= dateDocOrig.getFullYear() +'-' + (dateDocOrig.getMonth()+1).toString().padStart(2, "0") +'-' + dateDocOrig.getDate().toString().padStart(2, "0");
							var dateDocFormatedV9= (dateDocOrig.getMonth()+1).toString().padStart(2, "0")  +'/' + dateDocOrig.getDate().toString().padStart(2, "0") + '/' + dateDocOrig.getFullYear();
							// AGREGADO: log de dateDocFormated/dateDocFormatedV9
							logFact('ValidateIfReqInfoDocOriginal - dateDocFormated: ' + dateDocFormated + ', dateDocFormatedV9: ' + dateDocFormatedV9);

							//39;546;2023-07-18;39 BOLETA ELECT;;;07/18/2023
							infoFCOriginalNC =  resultContinuar.split(';')[2].substring(0,2)+";"+resultContinuar.split(';')[1]+";"+dateDocFormated+";"+resultContinuar.split(';')[2]+";"+";"+";"+dateDocFormatedV9;
							// AGREGADO: log de infoFCOriginalNC
							logFact('ValidateIfReqInfoDocOriginal - infoFCOriginalNC asignado: ' + infoFCOriginalNC);

							Comment1 = "REF:" + resultContinuar.split(';')[2] + ";"+resultContinuar.split(';')[1] + ";;;" + dateDocFormatedV9;
							// AGREGADO: log de Comment1 (rama modal manual)
							logFact('ValidateIfReqInfoDocOriginal - Comment1 asignado (rama modal manual): ' + Comment1);

							// AGREGADO: log cuando el usuario confirma el modal con datos manuales
							logFact('ValidateIfReqInfoDocOriginal - Usuario completo modal manualmente: ' + infoFCOriginalNC);
							deferredIDO.resolve(infoFCOriginalNC);
						}
						else
						{
							// AGREGADO: log cuando el usuario cancela el modal
							logFact('ValidateIfReqInfoDocOriginal - Usuario cancelo el modal de informacion adicional.');
							deferredIDO.reject("No");
						}
					});
				}


			}
			else
			{
					SearchInfoOriginalDocument(scope,$q, scope.document.ref_sale_sid)
				.then(function(dataReturn){
					// AGREGADO: log de dataReturn recibido
					logFact('ValidateIfReqInfoDocOriginal - dataReturn recibido de SearchInfoOriginalDocument: ' + dataReturn);
					//Comment1 ="REF:" + dataReturn.split(String.fromCharCode(165))[3] + ";"+dataReturn.split(String.fromCharCode(165))[1] + ";" + dataReturn.split(String.fromCharCode(165))[5] + ";" + dataReturn.split(String.fromCharCode(165))[4] + ";" + dataReturn.split(String.fromCharCode(165))[6];
					//Comment1 ="REF:39 BOLETA ELECT;1028;1;001;16/02/2023
					Comment1 ="REF:" + dataReturn.split(';')[3] + ";"+dataReturn.split(';')[1] + ";" + dataReturn.split(';')[5] + ";" + dataReturn.split(';')[4] + ";" + dataReturn.split(';')[6];
					// AGREGADO: log de Comment1 (rama ref_sale_sid)
					logFact('ValidateIfReqInfoDocOriginal - Comment1 asignado (rama ref_sale_sid): ' + Comment1);
					// AGREGADO: log del resultado obtenido desde SearchInfoOriginalDocument
					logFact('ValidateIfReqInfoDocOriginal - Info doc original obtenida via ref_sale_sid: ' + dataReturn);
					deferredIDO.resolve(dataReturn); //"39;1028;16-02-2023;39 BOLETA ELECT;001;1;16/02/2023"


				})
				.catch(function(err){
					// AGREGADO: log del error al buscar el documento original via ref_sale_sid
					logFact('ValidateIfReqInfoDocOriginal - ERROR buscando doc original via ref_sale_sid: ' + err);
					deferredIDO.reject(err);


				});
			}


		}
		else
			deferredIDO.resolve("");

		return promiseIDO;
	}


	//alert('Tipo Documento: ' + scope.document.pos_flag1);
	//Toast.Success('Facturación Electrónica', scope.document.pos_flag1 + ' generada exitosamente: ');
	//Toast.Error('Facturación Electrónica','No se pudo actualizar el documento en PRISM con la información Fiscal.');

	console.log("SID : ");
	console.log(scope.document.sid);
	console.log(scope.document);

	console.log("DocType");
	console.log(DocType);

	console.log(proceso);

	// AGREGADO: log del tipo de documento y proceso determinados en el switch
	logFact('DocType detectado: ' + DocType + ', proceso: ' + proceso + ', pos_flag1: ' + scope.document.pos_flag1);


	var reqValidateFoliosRest = {
		url: "/api-arpis/Api.php?url=sendFacturacion",
		method: "POST",
		dataType: "json",
		params: {"sid": scope.document.sid,
				"proceso": proceso
		},
		headers: { "accept":"text/json; charset=ISO-8859-1;", "auth-session":sessionStorage.getItem("PRISMAUTH")}
	};

	// AGREGADO: log de reqValidateFoliosRest armado
	logFact('reqValidateFoliosRest armado: ' + JSON.stringify(reqValidateFoliosRest));
	logFact('Request al facturador ' + JSON.stringify(reqValidateFoliosRest)+ '');

	var blnContinuarFE = true;
	// AGREGADO: log de blnContinuarFE
	logFact('blnContinuarFE inicializado en: ' + blnContinuarFE);

	// AGREGADO: log justo antes de mostrar el dialogo de espera
	logFact('Mostrando dialogo de espera e iniciando llamada al facturador.');
	waitingDialog.show('Iniciando Proceso de Notificación de  Documento Electrónico');


	$http(reqValidateFoliosRest).then(function(responseValFacElec){
		console.log(responseValFacElec);

		//$log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Proceso de validacion respondio");
		// AGREGADO: log del status HTTP recibido desde el facturador
		logFact('Respuesta HTTP del facturador. status: ' + responseValFacElec.status);

		if (responseValFacElec.status == 202)
		{
			var dataResponseValFacElec = responseValFacElec.data;
			// AGREGADO: log de dataResponseValFacElec
			logFact('dataResponseValFacElec asignado: ' + JSON.stringify(dataResponseValFacElec));


			var factResp = responseValFacElec.data;
			// AGREGADO: log de factResp
			logFact('factResp asignado: ' + JSON.stringify(factResp));

			var respStatus = factResp.estado;
			// AGREGADO: log de respStatus
			logFact('respStatus asignado: ' + respStatus);

			logFact("Respuesta facturador: " + JSON.stringify(factResp) + "");

			if (respStatus != "ERROR")
			{
				var jsonRespuesta = factResp.datos_proceso;
				// AGREGADO: log de jsonRespuesta
				logFact('jsonRespuesta asignado: ' + JSON.stringify(jsonRespuesta));

				// AGREGADO: log antes de actualizar el documento en PRISM con los datos fiscales
				logFact('Actualizando documento en PRISM con datos fiscales. fiscal_document_number: ' + jsonRespuesta.fiscal_document_number + ', tracking_number: ' + jsonRespuesta.tracking_number);
				// Update fields PRISM
				updateInvoice(scope, $q, jsonRespuesta.tracking_number, jsonRespuesta.country_document_id, jsonRespuesta.global_document_id, jsonRespuesta.qr, jsonRespuesta.fiscal_document_number)
				.then(function(resultUpdate)
				{
					// AGREGADO: log de resultUpdate recibido
					logFact('resultUpdate recibido: ' + resultUpdate);
					if (resultUpdate === true)
					{
						//$(".modal").remove();
						//$(".modal-backdrop").remove();
						setTimeout(function () { waitingDialog.hide(); }, 0);


						if (DocType=='102'){
							Toast.Success('Nota de Credito e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							logFact('Respuesta Prism: Nota de Credito e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
						}

						if (DocType=='111'){
							Toast.Success('e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							logFact('Respuesta Prism: e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
						}
						if (DocType=='101'){
							Toast.Success('e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							logFact('Respuesta Prism: e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
						}
						if (DocType=='112'){
							Toast.Success('Nota de Credito e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							logFact('Respuesta Prism: Nota de Credito e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
						}
						document.getElementById('printButton').disabled = true;
						// AGREGADO: log de la deshabilitacion del boton de impresion
						logFact('printButton.disabled asignado a true.');
						logVenta('Transaccion finalizada con exito')

						deferred.resolve();
							//PrintersService.Print(Impresora, FolioNo,NroCopia, true, 'document', scope.document.sid,DisenoImp).then(function(data){
							//$log.log('Impresion realizada');
							//deferred.resolve();

							//}).catch(function(err){
							//	$log.log(err);
							//	Toast.Error('Error al imprimir');
								//deferred.resolve();

							//});


						//deferred.resolve();
					}
					else
					{
						var Error1 = '';
						var Error2 = '';
						// AGREGADO: log de Error1/Error2 inicializados vacios
						logFact('Error1/Error2 inicializados vacios (rama resultUpdate != true).');
						setTimeout(function () { waitingDialog.hide(); }, 0);

						try {
							Error1 = 'Falla en actualizacion del Folio';
							Error2 = '';
							// AGREGADO: log de Error1/Error2 tras asignacion
							logFact('Error1 asignado: ' + Error1 + ', Error2 asignado: ' + Error2);
							logFact("Respuesta Prism : " + Error1);
							logVenta('Transaccion con errores en facturación: ' + Error1 )
						} catch (error) {}

						var modalOptions = {
							closeButtonText: 'Cerrar',
							headerText: 'Error',
							bodyText1: Error1,
							bodyText2: Error2
						};
						// AGREGADO: log de modalOptions armado
						logFact('modalOptions armado (error updateInvoice): ' + JSON.stringify(modalOptions));
						alertService.showModal({}, modalOptions)
						.then(function(result) {
							$(".modal").remove();
							$(".modal-backdrop").remove();
							deferred.reject();
						});
					}
				})
				.catch(function(err) {
					setTimeout(function () { waitingDialog.hide(); }, 0);
					var modalOptions555 = {
						closeButtonText: 'Cerrar',
						headerText: 'Error',
						bodyText1: 'Error: ' + err,
						bodyText2: ''
					};
					// AGREGADO: log de modalOptions555 armado
					logFact('modalOptions555 armado (catch updateInvoice): ' + JSON.stringify(modalOptions555));
					logFact("Respuesta Prism : " + err);
					logVenta('Transaccion con errores en facturación: ' + err )
					alertService.showModal({}, modalOptions555)
					.then(function(result) {
						$(".modal").remove();
						$(".modal-backdrop").remove();
						deferred.reject();
					});
				});

			}else{
				if(factResp.folio_generado){
					var jsonRespuesta = factResp.datos_proceso;
					// AGREGADO: log de jsonRespuesta (rama folio_generado)
					logFact('jsonRespuesta asignado (rama folio_generado=true): ' + JSON.stringify(jsonRespuesta));
					// AGREGADO: log rama folio_generado con error (ya se genero folio pese al estado ERROR)
					logFact('Estado ERROR pero folio_generado=true. Actualizando documento con fiscal_document_number: ' + jsonRespuesta.fiscal_document_number);
					updateInvoice(scope, $q, jsonRespuesta.tracking_number, "", "", "", jsonRespuesta.fiscal_document_number)
					.then(function(resultUpdate)
					{
						// AGREGADO: log de resultUpdate (rama folio_generado)
						logFact('resultUpdate recibido (rama folio_generado): ' + resultUpdate);
						if (resultUpdate === true)
						{
							//$(".modal").remove();
							//$(".modal-backdrop").remove();
							setTimeout(function () { waitingDialog.hide(); }, 0);

							if (DocType=='102'){
								Toast.Success('Nota de Credito e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
								logFact('Respuesta Prism: Nota de Credito e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							}

							if (DocType=='111'){
								Toast.Success('e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
								logFact('Respuesta Prism: e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							}
							if (DocType=='101'){
								Toast.Success('e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
								logFact('Respuesta Prism: e-Ticket Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							}
							if (DocType=='112'){
								Toast.Success('Nota de Credito e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
								logFact('Respuesta Prism: Nota de Credito e-Factura Generada y Firmada Exitosamente. Numero de Folio: ' + jsonRespuesta.tracking_number);
							}

							logVenta('Transaccion finalizada con exito')
							deferred.resolve();
								//PrintersService.Print(Impresora, FolioNo,NroCopia, true, 'document', scope.document.sid,DisenoImp).then(function(data){
								//$log.log('Impresion realizada');
								//deferred.resolve();

								//}).catch(function(err){
								//	$log.log(err);
								//	Toast.Error('Error al imprimir');
									//deferred.resolve();

								//});


							//deferred.resolve();
						}
						else
						{
							var Error1 = '';
							var Error2 = '';
							// AGREGADO: log de Error1/Error2 inicializados vacios (rama folio_generado)
							logFact('Error1/Error2 inicializados vacios (rama folio_generado, resultUpdate != true).');
							setTimeout(function () { waitingDialog.hide(); }, 0);

							try {
								Error1 = 'Falla en actualizacion del Folio';
								Error2 = '';
								// AGREGADO: log de Error1/Error2 tras asignacion (rama folio_generado)
								logFact('Error1 asignado (rama folio_generado): ' + Error1 + ', Error2 asignado: ' + Error2);
								logFact("Respuesta Prism : " + Error1);
								logVenta('Transaccion con errores en facturación: ' + Error1 )
							} catch (error) {}

							var modalOptions = {
								closeButtonText: 'Cerrar',
								headerText: 'Error',
								bodyText1: Error1,
								bodyText2: Error2
							};
							// AGREGADO: log de modalOptions armado (rama folio_generado)
							logFact('modalOptions armado (rama folio_generado, error updateInvoice): ' + JSON.stringify(modalOptions));
							alertService.showModal({}, modalOptions)
							.then(function(result) {
								$(".modal").remove();
								$(".modal-backdrop").remove();
								deferred.reject();
							});
						}
					})
					.catch(function(err) {
						setTimeout(function () { waitingDialog.hide(); }, 0);
						var modalOptions555 = {
							closeButtonText: 'Cerrar',
							headerText: 'Error',
							bodyText1: 'Error: ' + err,
							bodyText2: ''
						};
						// AGREGADO: log de modalOptions555 armado (rama folio_generado)
						logFact('modalOptions555 armado (rama folio_generado, catch updateInvoice): ' + JSON.stringify(modalOptions555));

						logFact("Respuesta Prism : " + err);
						logVenta('Transaccion con errores en facturación: ' + err )
						alertService.showModal({}, modalOptions555)
						.then(function(result) {
							$(".modal").remove();
							$(".modal-backdrop").remove();
							deferred.reject();
						});
					});
				}else{
					setTimeout(function () { waitingDialog.hide(); }, 0);
					var msgStatus = factResp.pos_mensaje;
					// AGREGADO: log de msgStatus
					logFact('msgStatus asignado: ' + msgStatus);
					Toast.Error('No se pudo Finalizar ', 'Status: ' + msgStatus);
					logFact("Respuesta Prism : No se pudo Finalizar: " + msgStatus);
					logVenta('Transaccion con errores en facturación: No se pudo Finalizar: ' + msgStatus)
					deferred.reject();
				}

			}
		}
		else
		{
			setTimeout(function () { waitingDialog.hide(); }, 0);
			console.log("Error de comunicación");
			// AGREGADO: log del pos_mensaje recibido en la rama de error de comunicacion (status != 202)
			logFact('responseValFacElec.data.pos_mensaje (status != 202): ' + responseValFacElec.data.pos_mensaje);
			Toast.Error('Respuesta de ITD', responseValFacElec.data.pos_mensaje)
			logFact('Respuesta Prism : Respuesta de ITD ' +  responseValFacElec.data.pos_mensaje);
			logVenta('Transaccion con errores en facturación: error de comunicacion');
			deferred.reject();
		}
	},  function(errorLogin){
		// AGREGADO: log de errorLogin recibido (rama de error del $http principal)
		logFact('errorLogin recibido. status: ' + errorLogin.status + ', data: ' + JSON.stringify(errorLogin.data));
		setTimeout(function () { waitingDialog.hide(); }, 0);
		if (errorLogin.status=="555")//ERROR DEL PROXYAPP
		{
			Toast.Error('Comunicación','Error 555 de comunicación con el EniacProxyApp.');
			logFact('Respuesta Prism : Comunicación Error 555 de comunicación con el EniacProxyApp.');
			logVenta('Transaccion con errores en facturación: error 555');
			deferred.reject();
		}
		else if (errorLogin.status=="501")//ERROR DEL PROXYAPP
		{
			Toast.Error('Comunicación',' No hay comunicación con la aplicación EniacProxyApp. Por favor cierre el PRISM Proxy y la aplicación EniacProxyApp y vuelva a iniciar.');
			logFact('Respuesta Prism : Comunicación No hay comunicación con la aplicación EniacProxyApp. Por favor cierre el PRISM Proxy y la aplicación EniacProxyApp y vuelva a iniciar.');
			logVenta('Transaccion con errores en facturación: No hay comunicación con la aplicación');
			deferred.reject();
		}
		else
		{
			console.log("Error de comunicacion 2");
			Toast.Error('Comunicación',"ERROR : " +  " Problemas en la comunicación con el facturador, intentelo denuevo");
			logFact('Respuesta Prism : Comunicación ERROR : Problemas en la comunicación con el facturador, intentelo denuevo');
			logVenta('Transaccion con errores en facturación:  Problemas en la comunicación con el facturador, intentelo denuevo');
			deferred.reject();
		}
	})

	/*
	ValidateIfReqInfoDocOriginal(scope,$q,DocType)
	.then(function(dataReturn) {

		var dataDevolucion = dataReturn;
		ModelService.get('Customization', {
			filter:'name,eq,EniacProxy_SAMCL',
			cols:'configuration'
		}).then(function(config){
			if (config.length>0){

				FEGeneralConfig = config[0].configuration;
				var custom = angular.fromJson(FEGeneralConfig);
				var strRUT = custom.RUTEMPRESA_FISCAL;
				var strURL = custom.URL_ARPIS_FE;
				var strACTECO = custom.ACTECO;
				var strRznSocial = custom.RZNSOCIAL;
				var strGiroEmisor = custom.GIROEMISOR;
				var strURLARPIS_LINKPDF = custom.URL_ARPIS_LINKPDF;
				var strUSER_LINKPDF = custom.USUARIO_LINKPDF;
				var strPWD_LINKPDF = custom.PWD_LINKPDF;


			}else{
				Toast.Error('Configuracion','Error: no se ha encontrado el RUT fiscal dentro de la customizacion de PRISM.');
				deferred.reject();
			}
		});

	});*/

	return deferred.promise;

  }

);