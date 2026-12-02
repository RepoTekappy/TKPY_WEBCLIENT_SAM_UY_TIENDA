window.angular
  .module("prismPluginsARPIS.service.ModalMarcasFamilias", [])
  .service("ModalMarcasFamiliasService", [
    "$uibModal",
    "$q",
	"$http",
    function ($uibModal, $q, $http, $uibModalInstance) {
		var deferred = $q.defer();
	  
      var modalDefaults = {
        backdrop: true,
        keyboard: true,
        modalFade: true,
        templateUrl: "/plugins/ARPIS/FILTRO_MARCAS_FAMILIAS/FiltroMarcasFamilias.htm",
      };
	  
	  
      var d = new Date();
      var currentMonth = d.getMonth() + 1;
      if ((currentMonth.length = 1)) currentMonth = "0" + currentMonth;
      var modalOptions = {
        closeButtonText: "Cancelar",
        actionButtonText: "Continuar",
        headerText: "Filtro Marca Familia",
        bodyText1: "",
        DocType: [],
        Date: d.getFullYear() + "-" + currentMonth + "-" + d.getDate(),
        errorValidacion: "",
      };

      this.showModal = function (customModalDefaults, customModalOptions) {
        if (!customModalDefaults) customModalDefaults = {};
        customModalDefaults.backdrop = "static";
        return this.show(customModalDefaults, customModalOptions);
      };

      this.show = function (customModalDefaults, customModalOptions) {
        var tempModalDefaults = {};
        var tempModalOptions = {};

        angular.extend(tempModalDefaults, modalDefaults, customModalDefaults);

        angular.extend(tempModalOptions, modalOptions, customModalOptions);

        if (!tempModalDefaults.controller) {
          tempModalDefaults.controller = function ($scope, $uibModalInstance) {
			 
	  
			$scope.modalOptions = tempModalOptions;
			$scope.modalOptions.ok = function (marcaSeleccionada, familiaSeleccionada, w) {
			  console.log("MODAL OK")		
				console.log("w: ", w)
				
				const resultObj = {
					alus: w,
					marca: marcaSeleccionada,
					familia: familiaSeleccionada
				}

				if ((marcaSeleccionada!=undefined && familiaSeleccionada!=undefined) || w.length !== 0){

					$uibModalInstance.close(JSON.stringify(resultObj));
				} else{
					 $uibModalInstance.close('Error');
				 }
			};
			$scope.modalOptions.close = function (result) {
			  $uibModalInstance.close("No");
			};
          };
        }
        return $uibModal.open(tempModalDefaults).result;
      };
	  
	  
    },
  ]);

