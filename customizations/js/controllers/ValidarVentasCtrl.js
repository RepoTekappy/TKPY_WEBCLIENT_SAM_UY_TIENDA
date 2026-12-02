prismApp.controller("ValidarVentas", ["$http", "$scope","NotificationService", "$timeout", "$rootScope", "ModelService",function ($http, $scope, NotificationService,$timeout, $rootScope, ModelService) {

    $scope.validarLineas = function (){
        var reqSettings = {
            url: "/api-arpis/Api.php?url= getLineasVenta",
            method: "POST",
            dataType: "json",
            contentType: 'application/json',
            headers: {
                "accept": "application/json; charset=utf-8;",
                "Access-Control-Allow-Origin": "*"
            }
        };

        $http(reqSettings).then(function(response){
            var responseData = response.data;
            var jsonRespuesta = angular.fromJson(responseData);
  
            console.log(jsonRespuesta0);
            console.log("Numero de lineas : ")
            console.log(jsonRespuesta[0].VALOR);
        });
    };

}]);