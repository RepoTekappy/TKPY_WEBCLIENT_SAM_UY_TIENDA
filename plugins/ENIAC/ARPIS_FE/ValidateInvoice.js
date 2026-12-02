ButtonHooksManager.addHandler(['before_posTransactionTenderTransaction','before_posTransactionCash', 'before_posTransactionCreditCard','before_posTransactionCentralGiftCard','before_posTransactionGiftCertificate'],
  function($q,$log, ModelService,$http, Toast,PosFlagControlMain,DocumentPersistedData,NotificationService) {
		var deferred = $q.defer();
		var custID = DocumentPersistedData.BillToCustomerData.ID;
		var documentSid = DocumentPersistedData.DocumentInformation.Sid;
        ModelService.get('Document',{sid:documentSid,cols:'*,item.*,coupon.*,discount.*,item.discount.*'}).then(async function(data){
            var thisDocument= data[0]
            console.log("Items: ");
			
			var tipo=99;
			var distinto= false;
            for(let item of thisDocument.items){
                console.log(item.item_type);
				if (tipo==99){
					tipo=item.item_type;
				}else if(tipo!=item.item_type){
					distinto=true;
				}
            }
			
			if(distinto){
				 Toast.Error('Validacion','Solo puede realizar un tipo de transacción Venta/Devolución');
                 deferred.reject(); 
			} else {
				// Continuar con las validaciones adicionales
				
				console.log('Revisando la cantidad de Lineas del Documento SID:' + DocumentPersistedData.DocumentInformation.Sid); 
				PosFlagControlMain.CheckIfDocHaveMaxItem(DocumentPersistedData.DocumentInformation.Sid,'').then(function(resultado){
					if (resultado==false)
					{
						PosFlagControlMain.ReturnDocInfo(DocumentPersistedData.DocumentInformation.Sid).then(function(dataDoc){
							console.log("linea 19",dataDoc);
							if(dataDoc.pos_flag1 == ""){
								dataDoc.pos_flag1 = "101 e-Ticket";
							}
							if ((dataDoc.pos_flag1.substring(0, 3)!='101') && (custID ==""))
							{
								console.log('Documento sin Cliente'); 
								Toast.Error('Validacion','Debe seleccionar un Cliente para este tipo de Documento.');
								deferred.reject(); 
							}
							else
							{
								if ((dataDoc.transaction_total_amt>=0) &&(dataDoc.receipt_type==0) && (dataDoc.pos_flag1.substring(0, 3)!='102' || dataDoc.pos_flag1.substring(0, 3)=='112'))
									deferred.resolve();
								else if ((dataDoc.transaction_total_amt<0) &&(dataDoc.receipt_type==1) && (dataDoc.pos_flag1.substring(0, 3)=='102' || dataDoc.pos_flag1.substring(0, 3)=='112' ))
									deferred.resolve();
								else 
								{
									console.log('Total del Documento y Tipo de Documento no es compatible. Total:' + dataDoc.transaction_total_amt + ', Tipo Venta:' + dataDoc.receipt_type); 
									Toast.Error('Validacion','El total del documento y el Tipo de Documento no coincide');
									deferred.reject(); 
								}	
							}	
						
						}).catch(function(err){
							console.log(err); 
							Toast.Error('Error','Error:' + err);
							deferred.reject();
						});
					}
					else
					{
						console.log('Maximo numero de lineas'); 
						Toast.Error('Validacion','Se ha exedido el máximo numero de líneas en el documento Max Bol:'+ sessionStorage.getItem("PFCONTROL_MAXLINEBOL") + ', Max Fac/NC:' +sessionStorage.getItem("PFCONTROL_MAXLINEOT")+ '. Elimine las que estan de más para poder procesar.');
						deferred.reject(); 
					}
				}).catch(function(err){
					console.log(err); 
					Toast.Error('Error','Error:' + err);
					deferred.reject();
				});
			}
        });	
		return deferred.promise;	
  }
);
