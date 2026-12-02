prismApp.service('CajeroService', ["$http", function($http){
    var cajero_name;

    this.getCajero = function(){
        return cajero_name;
    }

    this.setCajero = function(){
		console.log("hola hola");
		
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
  
            this.cajero_name = jsonCredentials[0].USER_NAME
        });
    }
}]);