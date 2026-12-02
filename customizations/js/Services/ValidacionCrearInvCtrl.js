//***V.1.0***
prismApp.controller("ValidacionCrearInvCtrl", [
  "$http",
  "$q",
  "$log",
  "$scope",
  "Toast",
  "$window",
  "ModelService",
  "prismSessionInfo",
  "NotificationService",
  "alertService",
  "$window",
  "FileService",
  function (
    $http,
    $q,
    $log,
    $scope,
    Toast,
    $window,
    ModelService,
    prismSessionInfo,
    NotificationService,
    alertService,
    $window,
    fileService,
	) {

  //Guarda los archivos agregados
  $scope.submitFiles = function(){
    var files = fileService.getFiles();
    var formData = new FormData();
    angular.forEach(files, function(file) {
        formData.append('files[]', file);
    });

    formData.append('name', document.getElementById('sheetName').value);
    formData.append('tipo', "General");
    console.log("Formulario de envio de archivo: ", formData);

    $http.post('/api-arpis/Api.php?url=uploadInvFiles', formData, {
        headers: {
            'Content-Type': undefined
        },
        transformRequest: angular.identity
    }).then(function(response) {
        console.log(response.data); // Log the response from PHP
    });

    fileService.clearFiles();
    
  };

  //Obtiene Info de la sesion desde localstorage
	$scope.sessionInfo;
	$scope.employeeInfo;

	$scope.listaInfoUserGroups = [];
    $scope.nombreUserGroupsPermitidos = ['ADMIN', 'AUDITOR'];

	var d = $q.defer();

    //Obtiene info de la sesion actual
   $http({ method: 'GET', url: '/v1/rest/session' }).then(function(response){
	    const responseSession = response.data;
	   
		$scope.sessionInfo = responseSession[0];
		
				
	}).then(function (){
		//Obtiene Objeto employee de sesion actual por sid
		var reqUploadSettings = {
		  url: `/api/common/employee/${$scope.sessionInfo.employeesid}`,
		  method: "GET",
		  dataType: "json",
		  contentType: "application/json",
		  params: {
			  cols: '*,emplphone.*,empladdress.*,emplemail.*,employeeextend.*,employeestore.*,employeesubsidiary.*,usergroupuser.*'
		  },
		  headers: {
			accept: "application/json, text/plain, version=2",
		  },
		};

		$http(reqUploadSettings).then(function(response){
			const responseEmployee = response.data;
			
			$scope.employeeInfo = responseEmployee.data[0];
						
			d.resolve();
		});

	});	
 
	/*VALIDA SI EMPLOYEE ES PARTE DE UN USER GROUP PERMITIDO*/
    $scope.userGroupPermitido = function () {
	
      return $scope.employeeInfo?.usergroupuser.some(item => this.nombreUserGroupsPermitidos.includes(item.usergroupname))

    };
  },
  
]);
