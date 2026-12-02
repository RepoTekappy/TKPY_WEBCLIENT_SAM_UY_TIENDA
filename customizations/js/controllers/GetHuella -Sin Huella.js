//HUELLERO SIN HUELLA


prismApp.controller("GetHuella", ["$http", "$scope","NotificationService", "$timeout", function ($http, $scope, NotificationService, DocumentPersistedData,$timeout) {
	  
    /*$scope.logHuellero =function (user, accion,detalles){
  
      var reqSettings = {
          url: "/api-arpis/Api.php?url=logHuella",
          method: "POST",
          dataType: "json",
          contentType: 'application/json',
          params: {		
              "user": user,
              "accion": accion,
              "detalles": detalles
          },
          headers: {
             "accept": "application/json",
              "auth-session": sessionStorage.getItem("PRISMAUTH")
          }
      };
      $http(reqSettings)
        
    };
    */

    $scope.checkIn = function (sid) {
      
      
      var reqSettings = {
          url: "/api-arpis/Api.php?url=getCredentials",
          method: "POST",
          dataType: "json",
          contentType: 'application/json',
          params: {
              "amount": sid,
          },
          headers: {
              "accept": "application/json; charset=utf-8;",
              "Access-Control-Allow-Origin": "*"
          }
      };
      $http(reqSettings).then(function(response){
          var responseData = response.data;
          var jsonCredentials = angular.fromJson(responseData);

          var angularElement = angular.element(document.getElementById('empleadosRp'));
          var scope = angularElement.scope();
          
      
          scope.objEmps.defaultObj = {"sid": sid, "fullname": jsonCredentials[0].USER_NAME};
          scope.tcRefService.active.employee_sid = sid;
		  console.log("necesario buscar tcRefService.page==='done'",scope.tcRefService.page);
		  console.log("llegaste a checkin y checkout");
		  console.log(scope);
          document.getElementById("divLogin").setAttribute("hidden", "");
          document.getElementById("divCheckInOut").removeAttribute("hidden");
      });
      
      //aqui  va uno
  }
  
  $scope.mostrarAss = false;
  $scope.cajeroSid = "";
  

  $scope.checkFp = function (opc) {
             
    // if(!opc){
        // NotificationService.ajaxLoader('Obteniendo Huella', 'Cargando')
    // }    

    var reqValidaHuella = {
            url: "/v1/rest/CALLVALIDAHUELLA",
                method: "POST",
            dataType: "json",
            data: {},
            headers: { "accept":"text/json; charset=ISO-8859-1;", "auth-session":sessionStorage.getItem("PRISMAUTH")}
    };
    

  // $http(reqValidaHuella).then(function(responseGetHuella)	{

        /* var responseData = responseGetHuella;
        var jsonHuellero = angular.fromJson(responseData);*/

         //var jsonHuelleroString =  responseGetHuella.data;
         //var jsonHuellero = JSON.parse(jsonHuelleroString)

         //json de prueba cuando no hay huellero
			var jsonHuellero = {
             code : "",
             empl_sid : "710673170000184566"
         }
		 //708310468000275654 cajero
		//710673170000184566 Aldo
		// 701758657000143260 sysadmin
		// 14200000000010716
		// 711016681000285986 angel

        if(jsonHuellero.code != "Error"){
            //Pedir huella para checkin/out
            if(opc == 1){
                console.log("Entrando en Checkin");
                $scope.checkIn(jsonHuellero.empl_sid);
                //$scope.logHuellero(responseData[0].EMPL_SID,'Ingreso de hora','Se marca hora de entrada');
            //Pedir huella en nueva recepcion
            }else if (opc == 2) {
                console.log("Entrando en Nueva recepción");

                var angularElement = angular.element(document.getElementById('nvoucher'));
                var scope = angularElement.scope();

                $scope.sid_empleado =jsonHuellero.empl_sid;
                $(".modal").remove();
                $(".modal-backdrop").remove();
                scope.$ctrl.button.action();
            //Pedir huella para nuevo slip de transferencia
            }if (opc == 2.1){
			console.log("llegue");
			console.log($scope.sharedData.receiving.voucher.info.clerksid)
			$scope.sharedData.receiving.voucher.info.clerksid =jsonHuellero.empl_sid;
			
			
			}	else if(opc == 3){
                console.log("Entrando en Nuevo Slip de transferencia");

                var angularElement = angular.element(document.getElementById('newSlipBtn'));
                var scope = angularElement.scope();

                scope.$ctrl.button.action();
                $(".modal").remove();
                $(".modal-backdrop").remove();
            //Pedir huella en guardar recepción
            }else if(opc == 4){
                console.log("Entrando en Recepción");

                var angularElement = angular.element(document.getElementById("recepcionBtn"));
                var scope = angularElement.scope();
                scope.button.action()
             
            //Pedir Huella nueva transferencia slip    
            }else if(opc == 5){
                console.log("Entrando en nueva transferencia slip");

                var angularElement = angular.element(document.getElementById("newSlipBtn"));
                var scope = angularElement.scope();
                scope.newSlip();

            //Pedir Huella editar transferencia slip    
            }else if(opc == 6){
                console.log("Entrando en editar transferencia slip");

                var angularElement = angular.element(document.getElementById("editSlipBtn"));
                var scope = angularElement.scope();
                scope.editSlip();
            
            //Pedir Huella nueva recepcion    
            }else if(opc == 7){
                console.log("Entrando en nueva recepcion");
                var angularElement = angular.element(document.getElementById("newRecBtn"));
                var scope = angularElement.scope();
                scope.newVoucher();

            //Pedir Huella editar recepcion    
            }else if(opc == 8){
                console.log("Entrando en editar recepcion");

                var angularElement = angular.element(document.getElementById("editRecBtn"));
                var scope = angularElement.scope();
                scope.enableVoucherEdit()
            }else if(opc == 9){
                console.log("Entrando en retirar slip");

                var angularElement = angular.element(document.getElementById("holdSlipBtn"));
                var scope = angularElement.scope();
                scope.toggleHold()
            }else if(opc==10){
                console.log("Entrando en soltar");

                var angularElement = angular.element(document.getElementById("soltarBtn"));
                var scope = angularElement.scope();
                scope.changeHoldStatus(0)
            }
                
            else{
             $scope.cajeroSid = jsonHuellero.empl_sid;
                $scope.mostrarAss = true;
                var angularElement = angular.element(document.getElementById('associate'));
				
                //$scope.logHuellero(responseData[0].EMPL_SID,'Nueva transacción','Se intenta ingresar una venta');
    
                // Usa el servicio $scope para acceder al scope del elemento
                var scope = angularElement.scope();
				console.log(scope);

               
                // setTimeout(function() {
                    // // setea el id y lo selecciona
                    // scope.$apply(function() {
                        // scope.associate.sid = jsonHuellero.empl_sid;
                        // scope.chooseAssociate();
                        // $(".modal").remove();
                        // $(".modal-backdrop").remove();
                        
                    // });
                    
                // })
                
            } 
            
        }else{
            $(".modal").remove();
            $(".modal-backdrop").remove();
            NotificationService.addAlert("Usuario no registrado", "Error huellero");
        
        }
                    
      //})
      /*.catch(function (error) {
          $(".modal").remove();
          $(".modal-backdrop").remove();
         NotificationService.addAlert("Usuario no registrado", "Error huellero");
         // // Manejar cualquier error que ocurra durante la solicitud
          console.error('Error al realizar la solicitud:', error);
      });
      */
  };
 
 }]);
 
 
 
 