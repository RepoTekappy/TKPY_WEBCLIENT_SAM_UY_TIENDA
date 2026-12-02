window.angular.module('prismPluginsEniac.service.ModalIRSSalesCtrl',[])
.service('modalIRSSalesService', ['$uibModal','$q','ModelService','$http','$log','$sce','prismSessionInfo','ItemReturnIRSCtrlPrismService','$window',
// NB: For Angular-bootstrap 0.14.0 or later, use $uibModal above instead of $modal
function ($uibModal,$q,ModelService,$http,$log,$sce,prismSessionInfo,ItemReturnIRSCtrlPrismService,$window,$uibModalInstance) {

    var modalDefaults = {
        backdrop: true,
        keyboard: true,
        modalFade: true,
        templateUrl: '/customizations/template/Modal/IRSSalesModal.htm'
    };
	var d = new Date();
	var currentMonth=d.getMonth()+1;
	if (currentMonth.length=1)
		currentMonth = '0'+currentMonth;
    var modalOptions = {
        closeButtonText: 'Cancelar',
        actionButtonText: 'Continuar',
        headerText: 'Solicitud de Información',
        bodyText1: 'Perform this action?',
		DocType: [],
		Date: d.getFullYear() + '-' + currentMonth + '-' + d.getDate(),
		errorValidacion:'',
		ItemsRpro9:'',
		DocSID:null

    };
	var Lst={};
	//$scope.LstPostFlag1 = [ {ID: '000001', Title: 'Chicago'}, {ID: '000002', Title: 'New York'}, {ID: '000003', Title: 'Washington'}, ]; 
	
	var fechaOrig=d.getFullYear() + '-' + d.getMonth() + '-' + d.getDay();
    this.showModal = function (customModalDefaults, customModalOptions) {
        if (!customModalDefaults) customModalDefaults = {};
        customModalDefaults.backdrop = 'static';
        return this.show(customModalDefaults, customModalOptions);
    };
    this.show = function (customModalDefaults, customModalOptions) {
        //Create temp objects to work with since we're in a singleton service
        var tempModalDefaults = {};
        var tempModalOptions = {};
		
		

        //Map angular-ui modal custom defaults to modal defaults defined in service
        angular.extend(tempModalDefaults, modalDefaults, customModalDefaults);

        //Map modal.html $scope custom properties to defaults defined in service
        angular.extend(tempModalOptions, modalOptions, customModalOptions);

        if (!tempModalDefaults.controller) {
            tempModalDefaults.controller = function ($scope, $uibModalInstance) {
                $scope.modalOptions = tempModalOptions;
				//AGREGA PRODUCTOS CON CANTIDAD A DEVOLVER MAYOR A 0
                $scope.modalOptions.ok = function () {
					console.log("entre a la funcion ok!!!!!");
					//const contenedor = document.getElementById("textboxIRS-container");
					var deferred = $q.defer();
					console.log("defini el deferred");
					$scope.modalOptions.errorValidacion="";
					console.log("estoy bjo el scope de errorval");
					var strErrorMessage="";
  					const arrCantidades = document.getElementsByClassName("cantidadItem");
					var strCantidadesADevolver="";
					//var MotivoDevolucion =  document.getElementById("RazonDevolucion").options[document.getElementById("RazonDevolucion").selectedIndex].text;
					var TipoDocDesc = document.getElementById("TipoDocOrig").options[document.getElementById("TipoDocOrig").selectedIndex].text;
					var FolioFactOrg=document.getElementById("FolioFactOrg").value;
					console.log(FolioFactOrg);
					var promiseArr=[];
					var TotalItemsaInsertar=0;
					var ContadorItemsInsertados=0;
					console.log("aquitoyTOYTOTY");

					for (let index = 0; index < arrCantidades.length; index++) {
						var strCantidad = document.getElementById("cantidadItem_"+index).value;
						if (strCantidad!="")
							var Cantidad=parseInt(strCantidad);
						else
							var Cantidad=0;
						if (Cantidad>0)
							TotalItemsaInsertar++;
					}
					
					console.log(TotalItemsaInsertar);
					
					if (TotalItemsaInsertar>0)
						waitingDialog.show('Insertando Items');
						
					for (let index = 0; index < arrCantidades.length; index++) {
						console.log("iterando sobre elemento "+index);
						var strCantidad = document.getElementById("cantidadItem_"+index).value;
						if (strCantidad!="")
							var Cantidad=parseInt(strCantidad);
						else
							var Cantidad=0;
						
						console.log(Cantidad);
						
						if (Cantidad>0)
						{
							//items.PRD_CODIGO_REAL + "|"+items.PTR_BRUTOPOS + "|"+JsonIRS.HED_LOCAL + "|"+JsonIRS.HED_USUARIO1+ "|"+TipoPagoVentaOriginal +"|"+strFechaFacturaComment1
							var InfoItem= document.getElementById("ItemDevolver_"+index);
							strCantidadesADevolver= InfoItem.value;

							console.log(strCantidadesADevolver);
							var strALU= strCantidadesADevolver.split('|')[0];
							var strPrecio= strCantidadesADevolver.split('|')[1];
							var strCantidad= Cantidad;
							var strTiendaOrig= strCantidadesADevolver.split('|')[2];
							var strInfoOMS= strCantidadesADevolver.split('|')[3];
							var strTipoPagoOrig=strCantidadesADevolver.split('|')[4];
							var strFechaFactura =strCantidadesADevolver.split('|')[5];
							
							console.log("voy a buscarcar el sid del producto "+strALU);
							//Buscar SID Producto
							ItemReturnIRSCtrlPrismService.BuscarYCompletarDatoItem(strALU,prismSessionInfo.get().subsidiarysid,strCantidad,strPrecio,strTiendaOrig,strInfoOMS,strTipoPagoOrig,strFechaFactura).then(function(resultado){
								console.log(resultado);
								if (resultado.indexOf("|")!=-1)
								{
									//resultado=ItemSID + '|' + ItemDesc1 + '|' + strALU + '|' + strCantidad + '|' + strPrecio + '|' + strTiendaOrig + '|' + strInfoOMS+ '|' + strTipoPagoOrig + '|' + strFechaFactura
									//Insertar Item
									ModelService.get("Document",{sid:$scope.modalOptions.DocSID}).then(function(receipt){
										var newItem = ModelService.create('Item'); // create new instance of the model object
										//DocItem.document_sid=$scope.modalOptions.DocSID;
										newItem.invn_sbs_item_sid = resultado.split('|')[0]; // required field
										 // run insert function on created model object
										newItem.Description1=resultado.split('|')[1];
										newItem.quantity = resultado.split('|')[3];
										newItem.item_type = 2;
										//newItem.price = parseInt(strPrecio);
										
										//newItem.qty_available_for_return=1;
										newItem.Manual_Disc_Type=0;
										newItem.Manual_Disc_Value=resultado.split('|')[4];
										newItem.Manual_Disc_Reason='manual_discount';
										//newItem.return_reason=MotivoDevolucion;
										receipt[0].addItem(newItem).then(function(){
											ContadorItemsInsertados++;
											console.log("totalA:");
											console.log(TotalItemsaInsertar);
											console.log("totalContador:");
											console.log(ContadorItemsInsertados);
											if(TotalItemsaInsertar==ContadorItemsInsertados)
											{
												//ACTUALIZAR DOCUMENTO CON INFO  DE LA VENTA ORIGINAL
												//pagos.PAG_TIPOPAGO
												//HED_USUARIO1  Y HED_LOCAL
												var udf1_string='';
												var notes_return='';
												var comment1=''; //REF;39 BOLETA ELECT;2878853;1;012;11/07/2023
												comment1='REF;' + TipoDocDesc + ';' + FolioFactOrg + ';' + '1;' + strTiendaOrig +';' + strFechaFactura + ';' + strTipoPagoOrig;
												
												ModelService.get('Document', { sid: $scope.modalOptions.DocSID })
												.then(function(invoiceDoc){
													var Doc = invoiceDoc[0];
													Doc.comment1 = comment1;
													Doc.udf_string1 = udf1_string;
													if (Doc.transaction_total_amt<0){
														Doc.pos_flag1="102 NC e-Ticket";}
													Doc.save().then(function(data){
														setTimeout(function () { waitingDialog.hide(); }, 0);
														$window.location.reload();
														$uibModalInstance.close('Si');
													});
												},function(error){$scope.modalOptions.errorValidacion='Hubo un error actualizando el documento:' + error.toString();
												});
											}
										});
									});
								}
								else
								{
									$scope.modalOptions.errorValidacion+=resultado;
								}
							});
							
						}
					}
					waitingDialog.hide(); 
					//return deferred.promise;
                };
				//BUSQUEDA DE DOCUMENTOS R Pro 9
				
				$scope.modalOptions.buscar = function (FolioFactOrg,TipoDocOrig,fechaOrig,Tienda) {
					// Validaciones previas
					$scope.modalOptions.ItemsRpro9="";
					$scope.formattedMessage = $sce.trustAsHtml($scope.modalOptions.ItemsRpro9);
					$scope.modalOptions = tempModalOptions;

					if ((FolioFactOrg!=undefined) && (TipoDocOrig!=undefined) && (fechaOrig!=undefined) && (Tienda!=undefined)) {
						// Preparación de la fecha
						var strFechaFactura = fechaOrig.getFullYear().toString() + "-" + (fechaOrig.getMonth()+1).toString().padStart(2, '0') +"-"+fechaOrig.getDate().toString().padStart(2, '0');
				
						// Obtención de la configuración
						ModelService.get('Customization', {
							filter: 'name,eq,EniacProxy_SAMCL',
							cols: 'configuration'
						}).then(function(config) {
							if (config.length > 0) {
								var InfoConfig = config[0].configuration;
								var custom = angular.fromJson(InfoConfig);
				
								// Configuración de la solicitud
								var reqBuscaDocRpro9 = {
									url: "/api-arpis/Api.php?url=getDocumentoRPro9",
									method: "POST",
									dataType: "json",
									contentType: 'application/json',
									params: { 
										"TipoDocOrig":TipoDocOrig, 
										"FolioFactOrg":FolioFactOrg, 
										"strFechaFactura":strFechaFactura,
										"Tienda":Tienda,
										"auth-session":sessionStorage.getItem("PRISMAUTH")
									},
									headers: { 
										"accept":"text/json; charset=ISO-8859-1;", 
										"auth-session":sessionStorage.getItem("PRISMAUTH")
									}
								};
								
				
								// Realización de la solicitud
								$http(reqBuscaDocRpro9).then(function(responseRpro9) {
									console.log(responseRpro9);
									if (responseRpro9.status == 200) {
										var dataResponseRpro9 = responseRpro9.data;
										console.log(dataResponseRpro9);
										//var msgObject = JSON.parse(dataResponseRpro9.msg);
										msgObject = dataResponseRpro9;
										console.log(msgObject);

										if (msgObject.estado != "error") {	
											var msgObject = JSON.parse(dataResponseRpro9.msg);
											console.log(msgObject);
											

											var objeto = msgObject.WSESBCONSULTABOLETAPERU;

											// Ahora puedes acceder a las propiedades de msgObject como lo harías con cualquier otro objeto en JavaScript
											var JsonIRS = objeto.DESCRIPT;
					
											// Construcción de la tabla
											var i=0;
											var PrecioUnitario=0;
											var strTableIRS="<center align='center'><table><tr><td style='background-color:black;color:white;width:25%;' align='center'>Item</td><td style='background-color:black;color:white;width:25%;' align='center'>Cantidad</td><td style='background-color:black;color:white;width:25%;' align='center'>Precio</td><td style='background-color:black;color:white;width:25%;' align='center'>Devolver</td></tr>"
											JsonIRS.Cabecera.Detalle.item.forEach(items => {
												PrecioUnitario = parseFloat(items.TOTAL) / parseFloat(items.CANTIDAD);
												console.log(PrecioUnitario);
												strTableIRS+="<tr>";
												strTableIRS+="<td align='center'>" + items.CODITEM + "<input type='hidden' id='ItemDevolver_"+i+"' value='"+items.CODITEM + "|"+PrecioUnitario + "|"+JsonIRS.Cabecera.TiendaOrig + "|"+JsonIRS.Cabecera.Nombre+"'</td>";
												strTableIRS+="<td align='center'>"+ items.CANTIDAD+"</td>";
												strTableIRS+="<td align='center'>"+PrecioUnitario.toFixed(2)+ "</td>";
												strTableIRS+="<td align='center'><button id='menos' onclick='quitar("+i+");'>-</button> <input align='center' type='text' class='cantidadItem' id='cantidadItem_"+i+"' style='width : 30px; heigth : 1px' value='0' disabled> <button id='mas' onclick='agregar("+i+","+items.CANTIDAD+");'>+</button></td>"
												strTableIRS+="</tr>";
												i++;
											});
											/*strTableIRS+="<tr><td colspan='4' style='background-color:black;color:white'>Razon de la Devolucion:&nbsp;";
											strTableIRS+="<select name='RazonDevolucion' id='RazonDevolucion' class='form-control'>";
											lstRazones.forEach(r =>{
												strTableIRS+="<option value='"+r.name+"'>"+r.name+"</option>";
												});			
											strTableIRS+="</select></td></tr>";
														
											strTableIRS+="</table></center>";*/
											
											strTableIRS+="</table></center>";
					
											// Asignación de la tabla al scope
											$scope.modalOptions.ItemsRpro9=strTableIRS;
											$scope.formattedMessage = $sce.trustAsHtml($scope.modalOptions.ItemsRpro9);
										}else{
											$scope.modalOptions.errorValidacion="No se encontraron resultados";
										}
											
									}else{
										$scope.modalOptions.errorValidacion="No se encontraron resultados";
									}	
								});
							}
						});
					} else {
						$scope.modalOptions.errorValidacion="Todos los datos son requeridos";
					}
				};
				
				
                $scope.modalOptions.close = function (result) {
                    //$uibModalInstance.dismiss('cancel');
					
						
                    $uibModalInstance.close(result);
					
                };
            };
        }
		
		

        return $uibModal.open(tempModalDefaults).result;
    };

   

	 this.loadPostFlag1=function(){
		var d = $q.defer();
		
		
			
			var listPosFlag = JSON.parse(sessionStorage.getItem('CHILE_POSFLAG_LIST'));
			console.log(listPosFlag.length);
			if((listPosFlag.length==0)){
				LayoutChilePpal.getPosFlagOptions().then(function(data){
					if(data.data.length>0){
						d.resolve(data.data);
					}else{
						d.reject();
					}
				}).catch(function(data){
					d.reject();
				});	
				

			}else{
				if(listPosFlag.length>0){
					d.resolve(listPosFlag);
				}else{
					d.reject();
				}
			}
		
		return d.promise;
		
	};

}]);
function agregar(pos,tope)
	{
		
		var cant = document.getElementById("cantidadItem_"+pos); 
		if (cant.value<tope)
			cant.value=parseInt(cant.value) + 1;
		
	}

	function quitar(pos)
	{
		var cant = document.getElementById("cantidadItem_"+pos); 
		if (cant.value>0)
			cant.value=parseInt(cant.value) - 1;
		
	}