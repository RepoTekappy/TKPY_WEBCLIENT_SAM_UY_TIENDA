prismApp.controller('SubirArchivoController', ['$scope', 'FileService', function($scope, fileService) {
    $scope.files = fileService.getFiles();

    document.getElementById('fileInput').addEventListener('change', updateFiles, false);

    function updateFiles (event){
        var files = event.target.files;
        $scope.$apply(function() {
            for (var i = 0; i < files.length; i++) {
                fileService.addFile(files[i]);
            }
        });
    };

    $scope.removeFile = function(index) {
        fileService.removeFile(index);
        $scope.files = fileService.getFiles();
    };

}]);