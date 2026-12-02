articulos_venta = [];
articulos_devolucion = [];
articulos_venta_temp = [];
					
var controlRedondeo = ['ModelEvent', 'ModelService', 'Toast', '$state','$http',
    function (ModelEvent, ModelService, Toast, $state,$http) {
        var disponibles = [];

		var handlerBefore = function ($q, item) {
			console.log("handlerBefore Redondeo");
            var d = $q.defer();
            if (item.item_type == 1) {
				
				 ModelService.get('Document', {
                    sid: item.document_sid,
                    cols: '*,item.item_type,item.total_discount_reason,item.quantity,item.alu,item.price,item.discounts'
                })
                .then(function (invoiceDoc) {
                    var thisDocument = invoiceDoc[0];
					//console.log(thisDocument);
					console.log("Validando redondeo handlerBefore");
					for (let item_doc of thisDocument.items) {
						console.log(item_doc.alu);
						console.log(item.alu);
						if (item_doc.alu == item.alu) {
							console.log(item_doc);
							console.log(item_doc.price);
							console.log("Precio "+item_doc.price);
							var precio = item_doc.price;
							var resto = precio%10;
							var razon = item.discount_reason.replace("-ROUND","");
							if(resto > 0){
								console.log(item_doc.discounts);							
								if(item_doc.discounts != undefined){
								 if(item_doc.discounts.length >= 1){
									item.note7 = "";
									descuentos = item_doc.discounts;
									for (let idx = 0; idx < descuentos.length; idx++) {
										console.log(descuentos[idx].link);
										$http.get(descuentos[idx].link+ '?cols=*')
											.then(function (response) {
											  if (response && response.data && response.data.length) {
												var descuento = response.data[0];
												 item.note7 = item.note7 + descuento.disc_promo_name+"|"+descuento.disc_promo_group+"|";
												var precioredondeado = precio - resto;
												console.log("Precio "+precioredondeado);
												item.manual_disc_type = 0;
												item.manual_disc_reason = razon+'-ROUND';
												item.manual_disc_value = precioredondeado;
												item.save();
											  } 
											}, function (err) {
											  console.log(err);
											});
									}
								 }
								}else{

									var precioredondeado = precio - resto;
									console.log("Precio "+precioredondeado);
									item.manual_disc_type = 0;
									item.manual_disc_reason = razon+'-ROUND';
									item.manual_disc_value = precioredondeado;
									item.save();
								}
							}
						}
					}	
					console.log("sali");
					
					
					
					console.log("Aqui aplicar logica de reorganizacion");
				  
					articulos_venta = [];
					articulos_devolucion = [];
					articulos_venta_temp = [];
					for (let tempItem of thisDocument.items) {
						if (tempItem.item_type == 1) {
							articulos_venta.push(tempItem);
						}
						if (tempItem.item_type == 2) {
							articulos_devolucion.push(tempItem);
						}
					}

					console.log("Articulos Venta");
					console.log(articulos_venta);
					console.log("Articulos Devolucion");
					console.log(articulos_devolucion);
					
										
					console.log("largo articulos_venta "+articulos_venta.length);
					console.log("largo articulos_devolucion "+articulos_venta.length);
					if(articulos_venta.length > 0 && articulos_devolucion.length > 0){
						console.log("Existen productos de venta y devolucion, se debe reorganizar");
						
						for (let idx = 0; idx < articulos_venta.length; idx++) {
							ModelService.get("Inventory", {
								filter: '(alu,eq,'+articulos_venta[idx].alu+')',
								cols:'sid,Description1'
							}).then(function(dataItem) {
								if (dataItem.length>0)
								{
									var Item=dataItem[0];
									var ItemSID= Item.sid;
									var ItemDesc1=Item.description1;
									
									articulos_venta_temp.push(ItemSID+"|"+articulos_venta[idx].quantity);

								}
							});
															
						}
						
						
						
						sessionStorage.setItem('TKP_REORGANIZAR_PRECIOS', 'S');	
						
						
						/*for (let idx = 0; idx < articulos_devolucion.length; idx++) {
							 let result =  DelItem(articulos_devolucion[idx].link);
						}
						

						console.log("Agregando nuevamente articulos en devolucion que fueron removidos");
						ModelService.get('Document', {
							sid: item.document_sid
						})
						.then(function (invoiceDoc) {
							var thisDocument = invoiceDoc[0];
							
							
							for (let idx = 0; idx < articulos_devolucion.length; idx++) {
								ModelService.get("Inventory", {
									filter: '(alu,eq,'+articulos_devolucion[idx].alu+')',
									cols:'sid,Description1'
								}).then(function(dataItem) {
									if (dataItem.length>0)
									{
										var Item=dataItem[0];
										var ItemSID= Item.sid;
										var ItemDesc1=Item.description1;

										console.log(articulos_devolucion[idx]);	
										var newItem = ModelService.create('Item'); 
										newItem.invn_sbs_item_sid = ItemSID;
										newItem.Description1= ItemDesc1;
										newItem.quantity = articulos_devolucion[idx].quantity;
										newItem.item_type = articulos_devolucion[idx].item_type;
										newItem.Manual_Disc_Type=0;
										newItem.Manual_Disc_Value=parseInt(articulos_devolucion[idx].price);
										newItem.Manual_Disc_Reason=articulos_devolucion[idx].total_discount_reason;
										thisDocument.addItem(newItem).then(function(){
													console.log("item insertado");
										}
										);
										

									}
									else
									{
										//$scope.modalOptions.errorValidacion+="El Item:" + strALU + " no fue encontrado en el maestro de productos actual. ";
										return ("El Item:" + strALU + " no fue encontrado en el maestro de productos actual. ");
									}
								});
																
							}
							
						});
						
						*/
						
					}else{
						sessionStorage.setItem('TKP_REORGANIZAR_PRECIOS', 'N');		
					}		
					
					
					d.resolve();
				
				}, function () {
                    d.resolve();
                });

            } else {
                d.resolve();
            }

            return d.promise;
        };

        var handlerAfter = function ($q, item) {
			console.log("handlerAfter Redondeo");
            var d = $q.defer();
            if (item.item_type == 1) {
				 ModelService.get('Document', {
                    sid: item.document_sid,
                    cols: '*,item.item_type,item.total_discount_reason,item.quantity,item.alu,item.price,item.discounts'
                })
                .then(function (invoiceDoc) {
                    var thisDocument = invoiceDoc[0];
					console.log(thisDocument);
					console.log("Validando redondeo");
					for (let item_doc of thisDocument.items) {
						console.log(item_doc);
						console.log(item_doc.price);
						console.log("Precio "+item_doc.price);
						var precio = item_doc.price;
						var resto = precio%10;
						console.log("resto "+resto);
						if(resto > 0){
							console.log("Aquiiiiiiiiiiiii");
							console.log(item_doc.discounts);
							
							var precioredondeado = precio - resto;
							console.log("Precio "+precioredondeado);
							item.manual_disc_type = 0;
							item.manual_disc_reason = item.discount_reason + ' REDONDEO';
							item.manual_disc_value = precioredondeado;
						}
					}	
					console.log("sali");

					d.resolve();
				
				}, function () {
                    d.resolve();
                });

            } else {
                d.resolve();
            }

            return d.promise;
        };



        var handlerBeforeSave = function ($q, item) {
			console.log("handlerBeforeSave");
            var d = $q.defer();
			if (item.item_type == 1) {

				setTimeout(function() {
						console.log("recargando");
						 $state.go($state.current, {}, {
								reload: true
							});
						}, 1000);
			 
				d.resolve();
				
            } else {
                d.resolve();
            }
			return d.promise;
		}
		
		var DelItem = function (link) {
            $http({
                url: link,
                method: "delete",
                dataType: "json",
                data: {},
                headers: { "accept": "text/json; charset=utf-8;" }
            }).then((response) => {
                if (response.status == 200) {
                        console.log('DelOk');
                } else {
                       console.log('DelError');
                }
            }).catch((err) => { console.log('DelError'); });
            return true;
        };
		
		
		ModelEvent.addListener('item', 'onAfterInsert', handlerBefore);
       // ModelEvent.addListener('item', 'onAfterInsert', handlerAfter);
        ModelEvent.addListener('item', 'onBeforeSave', handlerBeforeSave);

    }
];

ConfigurationManager.addHandler(controlRedondeo);
