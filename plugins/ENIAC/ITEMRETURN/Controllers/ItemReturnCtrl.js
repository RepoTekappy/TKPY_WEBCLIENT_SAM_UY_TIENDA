//***V.1.0***
prismApp.controller("ItemReturnCtrl", ["$http", "$q", "$log","$scope", "modalDepositService","Toast","DepositService","$window","ModelService","prismSessionInfo","NotificationService", function ($http, $q, $log,$scope, modalDepositService,Toast,DepositService,$window,ModelService,prismSessionInfo,NotificationService) {
    $scope.listStores = [];

    $scope.loadStores = function () {
		console.log("Estoy consiguiendo las tiendas!");
        var d = $q.defer();
        
        var t = prismSessionInfo.get().subsidiarysid;
        //var filtroStore = "(active,eq,true)AND(subsidiary_sid,eq," + t + ")";
		var filtroStore = "(subsidiary_sid,eq," + t + ")";

        ModelService.get("Store", {
            cols: "sid,store_name,store_number,store_code,active,subsidiary_sid",
            filter: filtroStore,
          })
          .then(
            function (e) {
              e && e.length > 1
                ? ($scope.listStores = e)
                : ($scope.listStores = []),
                d.resolve();
            },
            function () {
              ($scope.listStores = []), d.reject();
            }
          )
 
    };

	$scope.itemIndex = {};
	$scope.documentIndex = {};
	$scope.$watch('documentList', function(newVal, oldVal) {
		if (newVal !== oldVal) {
		  console.log('documentList ha cambiado:', newVal);
		  $scope.itemIndex = {};
		  var ind = 0;
		  for (var i = 0; i < newVal.length; i++) {
			if(newVal[i].subsidiary_number == 7){
				$scope.itemIndex[ind] = i;
				$scope.documentIndex[i] = ind;
				ind++;
			}
		  }
		  console.log($scope.itemIndex);
		}
	  }, true);
	  
	$scope.subReasonsList = [];

	$scope.onReasonChange = function(reason) {
		console.log("reason seleccionada:", reason);

		ModelService.get("Reason", {
			cols: "name,description,default",
			filter:
			'(Name,eq, ' + reason + ')'
		}).then(function (t) {
			console.log(t)
			t.forEach(function(element) {
            	console.log("Descripción:", element.description); 

				var reqSettings = {
					url: "/api-arpis/Api.php?url=getSubRazones",
					method: "POST",
					dataType: "json",
					contentType: 'application/json',
					params: {
						"nombre": element.description,
					},
					headers: {
						"accept": "application/json; charset=utf-8;",
						"Access-Control-Allow-Origin": "*"
					}
				};
				$http(reqSettings).then(function(response){
					var responseData = response.data;
					var jsonResponse = angular.fromJson(responseData);
					
					console.log(jsonResponse);

					if (jsonResponse && jsonResponse.length > 0) {
						$scope.subReasonsList = jsonResponse;
					} else {
						$scope.subReasonsList = []; // limpiar si no hay
						$scope.retForm.sub_reason = null;
					}
					
				})
				});
		});

		// lo que quieras hacer con la descripción
	};

	$scope.ValidarDevolucion= function(){
    var d = $q.defer();
    var TiendaDevolucion = prismSessionInfo.get().storesid;
	if ($scope.$parent.$parent.selectedDocument!=undefined)
	{
		if ($scope.$parent.$parent.totalReturnQuantity>0){
			var ItemReturnSID= $scope.$parent.$parent.selectedDocument.sid;

			var filtroStore = "(sid,eq," + TiendaDevolucion + ")";
			
			var headers;
			var incluirColCentral;
			//if ($scope.prefs.centrals_returns_enabled) {
				headers = {'Centrals-Mode': 'Primary'};
				incluirColCentral=',from_centrals';
			//}

			ModelService.get("Store", {
			  cols: "*",
			  filter: filtroStore,
			})
			.then(
			  function (s) {
				 // var TipoTiendaDev= s[0].address6; //MONOMARCA / MULTIMARCA
				  //var MarcaTiendaDev=s[0].store_name.split(' ')[0];
				  //var MarcaTiendaDev=s[0].address1;
				  ModelService.get("Document", {
					  cols: "sid,original_store_uid,storesid"+ incluirColCentral,
					  filter: "(sid,eq,"+ ItemReturnSID + ")",
					}, headers)
					.then(
					  function (doc) {
						  var TiendaVenta=doc[0].original_store_uid;
						  ModelService.get("Store", {
							  cols: "*",
							  filter: "(sid,eq," + TiendaVenta + ")",
							})
							.then(
							  function (sv) {
								  //var MarcaTiendaVenta=sv[0].store_name.split(' ')[0];
								  try{
									console.log("Salto de address6");
									//var MarcaTiendaVenta=sv[0].address1;
									$scope.returnToDocument();
									d.resolve();
									/*
									//if (TipoTiendaDev.toUpperCase()=="MONOMARCA")
									//{
										if (MarcaTiendaDev.toUpperCase()==MarcaTiendaVenta.toUpperCase())
										{
											$scope.returnToDocument();
											d.resolve();
										}
										else
										{
											NotificationService.addAlert('No puede generarse una devolución de una tienda que no pertezca a la misma marca de esta tienda: ' + MarcaTiendaDev, 'Validación').then(function () {
											  // exit the plugin and cancel tender process
											  d.reject();
										  });
										}
									}
									else
									{
										$scope.returnToDocument();
										d.resolve();
									}*/
								}catch(err){
								  console.log(err);
								}
								  
							  });
						  
					  });
						  
				  
				 

				  d.resolve();
			  },
			  function () {
				$scope.returnToDocument();
				 d.resolve();
			  }
			)
		}
		else
		{
			$scope.returnToDocument();
			d.resolve();
		}

	}
	else
	{
		$scope.returnToDocument();
		d.resolve();
	}
	
	
  };
}]);