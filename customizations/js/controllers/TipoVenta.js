//PRUEBA

	prismApp.controller("TipoVenta", ["$http", "$scope", "$window", "$q", "DocumentPersistedData", "ExternalDataService", "ModelService", "$state", "$stateParams", "$timeout", "$log", "NotificationService", "PrismUtilities", "prismSessionInfo", "$rootScope","Toast", function ($http, $scope, $window, $q, DocumentPersistedData, ExternalDataService, ModelService, $state, $stateParams, $timeout, $log, NotificationService, PrismUtilities, o, e, Toast) {
$scope.default.item_type=0;
console.log("este es el tipo de documento: ");
console.log(angular.element("#itemPosFlag1"));

console.log("este es el tipo de venta: ");
  
  $scope.hola=function(thisTransactionItem,index){
	  
	  console.log("aqui en la lista");
	  console.log(thisTransactionItem.item_type);
	  console.log(index)
	  if(index ==0){
		  $scope.default.item_type=thisTransactionItem.item_type;
		  if(thisTransactionItem.item_type == 1){
			   angular.element("#returnItemTypeButton").prop("disabled",true);
			   //angular.element("#tenderbutton").prop("disabled",true);
		 }else{
			 index=null;
			 $scope.default.item_type=2;
				angular.element("#returnItemTypeButton").prop("disabled",false);
	   }if(thisTransactionItem.item_type == 2){
			   angular.element("#saleItemTypeButton").prop("disabled",true);
		 }else{
			 index=null;
			 $scope.default.item_type=1;
				angular.element("#saleItemTypeButton").prop("disabled",false);
	   }
	    }
		 }
		 
		 
   
   $scope.$watch(function() {
      return $scope.default.item_type;
    }, function(newValue, oldValue) {
      if (newValue === 1) {
        console.log('El botón "Sale" está seleccionado');
		 angular.element("#returnItemTypeButton").prop("disabled",true);
		 angular.element("#itemPosFlag1").prop("disabled",true);

      } else {
       angular.element("#returnItemTypeButton").prop("disabled",false);
	   angular.element("#itemPosFlag1").prop("disabled",true);
	   
      }if (newValue === 2) {
        console.log('El botón "Return" está seleccionado');
		 angular.element("#saleItemTypeButton").prop("disabled",true);
		 angular.element("#itemPosFlag1").prop("disabled",true);

      } else {
       angular.element("#saleItemTypeButton").prop("disabled",false); 
      } if (newValue === 3) {
        console.log('El botón "Reserva" está seleccionado');
		 angular.element("#itemPosFlag1").prop("disabled",true);

      } else {
		angular.element("#itemPosFlag1").prop("disabled",true);
	  
	   
      }
	  angular.element("#itemPosFlag1").prop("disabled",true);
	  
    });
	
	$scope.hola2 = function(thisTransactionItem, index) {
        console.log("Item index:", index);
        console.log("Item details:", thisTransactionItem);

        // Verificar si hay algún item con tipo 1 y tipo 2
        let hasType1 = false;
        let hasType2 = false;


        for (let item of $scope.posPaging.visibleItems) {
            if (item.item_type === 1) {
                hasType1 = true;
            }
            if (item.item_type === 2) {
                hasType2 = true;
            }
        }

        if (hasType1 && hasType2) {
            console.log("hay 2 tipos");
			angular.element("#tenderbutton").prop("disabled",true);
			
		NotificationService.addAlert("Solo puede realizar un tipo de transacción Venta/Devolución", "Error Transacción");
        }else{
			angular.element("#tenderbutton").prop("disabled",false);
			}
    };

console.log($scope.default);



}]);
