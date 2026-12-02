prismApp.controller("EnviarVentaSmart", ["$http","$scope",  function ($http, $scope){
    $scope.EnviarSmart = function () {
        var cantidad = document.getElementById("Tenderamount-Debit").value;
        cantidad = cantidad.replace(/\$/g, ''),
        cantidad = parseFloat(cantidad).toString();
        console.log("la cantidad es : " + cantidad);
        /*
        try{
            $http.get('http://127.0.0.1:8888/version')
              .then(function(response) {
                console.log(response);
                console.log(response.data.version);
              }, function(error) {
                // Maneja cualquier error aquí
                console.error('Error al obtener la versión:', error);
              });
          }catch (error) {
            console.error(error);
        }*/
        try {
            fetch('http://127.0.0.1:8888/Venta', {
            method: 'POST',
            headers: {
                "accept": "application/json; charset=utf-8;",
            },
            body: JSON.stringify({ amount: cantidad })
            })
            .then(response => response.json())
            .then(data => {
            console.log('Respuesta del servidor:', data);
            document.getElementById("mensajeSmart").innerHTML = data.echoed_value;
            })
            .catch(error => {
            console.error('Error al enviar la solicitud:', error);
            });
        } catch (error) {
            console.error(error);
        }
        
        /*
        var reqSettings = {
            url: "/api-arpis/Api.php?url=sendVentaAProxy",
            method: "POST",
            dataType: "json",
            contentType: 'application/json',
            params: {
                "cantidad": cantidad,
            },
            headers: {
                "accept": "application/json; charset=utf-8;",
                "Access-Control-Allow-Origin": "*"
            }
        };

        $http(reqSettings).then(function (response){
            try {
                console.log(response);
                console.log(response.data.msg);
            } catch (error) {
                console.error(error);
            }
        });*/
        


    }
}]);



