prismApp.controller("GetAsociadoCtrl", ["ModelService", "$scope" , function (ModelService, $scope) {

    $scope.getAsociado = function(sid){
        ModelService.get('Document', {sid: sid}).then(function (doc){
            $scope.asociado = doc[0].employee1_full_name;
        })
    }
}]);