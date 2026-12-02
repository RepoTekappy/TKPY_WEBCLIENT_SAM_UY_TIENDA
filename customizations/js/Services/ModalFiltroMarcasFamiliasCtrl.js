//***V.1.0***
prismApp.controller("FiltroMarcasFamiliasCtrl", [
  "$http",
  "$q",
  "$log",
  "$scope",
  "ModalMarcasFamiliasService",
  "Toast",
  "$window",
  "ModelService",
  "prismSessionInfo",
  "NotificationService",
  "alertService",
  "PiSheetService",
  "$window",
  "FileService",
  function (
    $http,
    $q,
    $log,
    $scope,
    ModalMarcasFamiliasService,
    Toast,
    $window,
    ModelService,
    prismSessionInfo,
    NotificationService,
    alertService,
    PiSheetService,
    $window,
    fileService,
  ) {
    this.pisheet = null;

  //Guarda los archivos agregados
  $scope.submitFiles = function(invPiSheet){
    var files = fileService.getFiles();
    var formData = new FormData();
    angular.forEach(files, function(file) {
        formData.append('files[]', file);
    });

    //var sheetScope = angular.element('#sheetName').scope();
    console.log("Sheet Scope");
    console.log(PiSheetService.activePiSheet.store_sid);

    formData.append('name', invPiSheet.sid);
    formData.append('store_code', invPiSheet.store_code);
    formData.append('sbs_sid', invPiSheet.sbs_sid);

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

    $scope.operations = [
      { value: "eq", label: "Igual" },
      { value: "ne", label: "No es Igual" },
      { value: "lk", label: "Contiene" },
      { value: "nl", label: "Está Vacío" },
      { value: "nn", label: "No está vacío" },
    ];
    $scope.listaBuscarPor = [{ BUSCARPOR: "Marca-Familia" }, { BUSCARPOR: "ALU" }];
    $scope.listaMarcas = [];
    $scope.listaFamilias = [];
    $scope.buscarPorLista = [];
    $scope.buscarPor = null;
    $scope.marcaSeleccionada = null;
    $scope.familiaSeleccionada = null;
    $scope.showMarcaOptions = false;
    $scope.showFamiliaOptions = false;
    $scope.listaFiltros = [];
    $scope.w = [];

    //
    $scope.onSelectMarca = function (marca) {
      $scope.marcaSeleccionada = marca;
      $scope.listaFamilias = [];
      $scope.familiaSeleccionada = null;
      $scope.showMarcaOptions = false;
    };

    $scope.onSelectFamilia = function (familia) {
      $scope.familiaSeleccionada = familia;

      this.showFamiliaOptions = !this.showFamiliaOptions;
    };

    $scope.toggleMarcaOptions = function () {
      this.showMarcaOptions = !this.showMarcaOptions;

      console.log("showMarcaOptions: ", this.showMarcaOptions);
    };

    $scope.toggleFamiliaOptions = function () {
      this.showFamiliaOptions = !this.showFamiliaOptions;

      console.log("showFamiliaOptions: ", this.showFamiliaOptions);
    };

    $scope.onChangeMarca = function () {
      $scope.marcaSeleccionada = this.marcaSeleccionada;
    };

    $scope.onChangeFamilia = function () {
      $scope.familiaSeleccionada = this.familiaSeleccionada;
    };

    $scope.onChangeBuscarPor = function () {
      if (!$scope.buscarPorLista.includes("Marca-Familia")) {
        $scope.buscarPorLista = $scope.buscarPorLista.filter((item) => item !== "ALU");
        $scope.w = [];
        $scope.buscarPorLista = [this.buscarPor];
      }

      if (!$scope.buscarPorLista.includes("ALU")) {
        $scope.buscarPorLista = $scope.buscarPorLista.filter((item) => item !== "Marca-Familia");
        $scope.marcaSeleccionada = null;
        $scope.familiaSeleccionada = null;
        $scope.buscarPorLista = [...$scope.buscarPorLista, this.buscarPor];
      }

      console.log("buscarPorLista: ", this.buscarPorLista);
    };

    //LÓGICA NUEVA PARA AGREGAR DINAMICAMENTE

    $scope.isActive = function (filter) {
      return $scope.buscarPorLista.includes(filter);
    };

    //ALU

    $scope.add = function () {
      $scope.w.push(new ModelAlu());

      console.log("$scope.w: ", this.w);
    };

    $scope.removerAlu = function (ww, $event) {
      $event.preventDefault();

      var index = this.w.indexOf(ww);
      if (index >= 0) this.w.splice(index, 1);

      if ($scope.w.length === 0) {
        $scope.buscarPorLista = $scope.buscarPorLista.filter((item) => item !== "ALU");
      }
    };

    //MARCA - FAMILIA
    $scope.removerMarcaFamilia = function () {
      $scope.buscarPorLista = $scope.buscarPorLista.filter((item) => item !== "Marca-Familia");
    };

    //
    //Obtiene Marcas
    var d = $q.defer();

    var reqUploadSettings = {
      url: "/api-arpis/Api.php?url=getMarcas",
      method: "POST",
      dataType: "json",
      contentType: "application/json",
      params: {
        store_sid: "2",
      },
      headers: {
        accept: "application/json; charset=utf-8;",
      },
    };

    $http(reqUploadSettings).then(
      function (responseUpload) {
        var respuesta = responseUpload.data;
        console.log(respuesta);
        if (respuesta.estado == "error") {
          var modalOptions555 = {
            closeButtonText: "Cerrar",
            headerText: "Error",
            bodyText1: "Error: " + respuesta.msg,
            bodyText2: "",
          };
          setTimeout(function () {
            waitingDialog.hide();
          }, 0);
          alertService.showModal({}, modalOptions555).then(function (result) {
            d.reject();
          });
        } else {
          if (respuesta[0].ESTADO == "0") {
            var modalOptions555 = {
              closeButtonText: "Cerrar",
              headerText: "Error",
              bodyText1: "",
              bodyText2: "",
            };
            setTimeout(function () {
              waitingDialog.hide();
            }, 0);
            alertService.showModal({}, modalOptions555).then(function (result) {
              d.reject();
            });
          } else {
            console.log("estamos OK");
            $scope.listaMarcas = respuesta.filter((marca) => marca.DESCRIPTION3);
            console.log("scope listaMarcas: ", $scope.listaMarcas);
            d.resolve();
          }
        }
      },
      function (error) {
        var modalOptions555 = {
          closeButtonText: "Cerrar",
          headerText: "Error",
          bodyText1: "Error: No fue posible conectarse con servidor",
          bodyText2: "",
        };
        setTimeout(function () {
          waitingDialog.hide();
        }, 0);
        alertService.showModal({}, modalOptions555).then(function (result) {
          d.reject();
        });
      }
    );

    function getFamilias(marcaSeleccionada) {
      var d = $q.defer();

      if (marcaSeleccionada) {
        var reqUploadSettings = {
          url: "/api-arpis/Api.php?url=getFamilias",
          method: "POST",
          dataType: "json",
          contentType: "application/json",
          params: {
            marca: marcaSeleccionada,
          },
          headers: {
            accept: "application/json; charset=utf-8;",
          },
        };

        $http(reqUploadSettings).then(
          function (responseUpload) {
            var respuesta = responseUpload.data;
            console.log(respuesta);

            if (respuesta.estado == "error") {
              var modalOptions555 = {
                closeButtonText: "Cerrar",
                headerText: "Error",
                bodyText1: "Error: " + respuesta.msg,
                bodyText2: "",
              };
              setTimeout(function () {
                waitingDialog.hide();
              }, 0);
              alertService.showModal({}, modalOptions555).then(function (result) {
                d.reject();
              });
            } else {
              if (respuesta[0].ESTADO == "0") {
                var modalOptions555 = {
                  closeButtonText: "Cerrar",
                  headerText: "Error",
                  bodyText1: "",
                  bodyText2: "",
                };
                setTimeout(function () {
                  waitingDialog.hide();
                }, 0);
                alertService.showModal({}, modalOptions555).then(function (result) {
                  d.reject();
                });
              } else {
                console.log("estamos OK");
                $scope.listaFamilias = respuesta.filter((marca) => marca.DESCRIPTION4);
                console.log("scope listaFamilias: ", $scope.listaFamilias);
                d.resolve();
              }
            }
          },
          function (error) {
            var modalOptions555 = {
              closeButtonText: "Cerrar",
              headerText: "Error",
              bodyText1: "Error: No fue posible conectarse con servidor de validaciones",
              bodyText2: "",
            };
            setTimeout(function () {
              waitingDialog.hide();
            }, 0);
            alertService.showModal({}, modalOptions555).then(function (result) {
              d.reject();
            });
          }
        );
      } else {
        // Limpia la listaFamilias
        $scope.listaFamilias = [];
      }
    }

    function getFinalFiltered(marca, familia, alus) {
      console.log("marca y familia: ", { marca, familia });
      console.log("alus: ", alus);

      validacionFiltros(marca, familia, alus);

      let filtros = "";

      if (marca && familia) {
        if (filtros.length === 0) {
          filtros = filtros.concat(`(description3,eq,${marca})AND(description4,eq,${familia})`);
        } else {
          filtros = filtros.concat(`AND(description3,eq,${marca})AND(description4,eq,${familia})`);
        }
      }

      if (alus.length === 1) {
        let aluFiltros = [];

        if (alus[0].op === "lk") {
          aluFiltros.push(`(alu,${alus[0].op},*${alus[0].alu}*)`);
        } else if (["nl", "nn"].includes(alus[0].op)) {
          aluFiltros.push(`(alu,${alus[0].op})`);
        } else {
          aluFiltros.push(`(alu,${alus[0].op},${alus[0].alu})`);
        }

        if (filtros.length === 0) {
          filtros = filtros.concat(aluFiltros);
        } else {
          filtros = filtros.concat("AND" + aluFiltros);
        }
      } else if (alus.length === 0) {
		  
	  }
	  else {
        let aluFiltros = [];

        alus.map((aluInfo) => {
          if (aluInfo.op === "lk") {
            aluFiltros.push(`(alu,${aluInfo.op},*${aluInfo.alu}*)`);
          } else if (["nl", "nn"].includes(aluInfo.op)) {
            aluFiltros.push(`(alu,${aluInfo.op})`);
          } else {
            aluFiltros.push(`(alu,${aluInfo.op},${aluInfo.alu})`);
          }
        });

        if (filtros.length === 0) {
          filtros = filtros.concat("(" + aluFiltros.join("OR") + ")");
        } else {
          filtros = filtros.concat("AND(" + aluFiltros.join("OR") + ")");
        }
      }

      console.log("filtros getFinalFiltered: ", filtros);
      var reqUploadSettings = {
        url: "/v1/rest/inventory",
        method: "GET",
        dataType: "json",
        contentType: "text/json; charset=UTF-8",
        params: {
          cols: "sid",
          filter: filtros,
          page_size: "1",
        },
        headers: {
          accept: "application/json, text/plain, version=2",
        },
      };

      $http(reqUploadSettings).then(
        function (responseUpload) {
          var respuesta = responseUpload.data;
          console.log(respuesta);

          if (respuesta.estado == "error") {
            var modalOptions555 = {
              closeButtonText: "Cerrar",
              headerText: "Error",
              bodyText1: "Error: " + respuesta.msg,
              bodyText2: "",
            };
            setTimeout(function () {
              waitingDialog.hide();
            }, 0);
            alertService.showModal({}, modalOptions555).then(function (result) {
              d.reject();
            });
          } else {
            if (respuesta.length === 0) {
              var modalOptions555 = {
                closeButtonText: "Cerrar",
                headerText: "Inventario Físico",
                bodyText1: "No hay resultados para filtro ingresado, cambie criterios de Búsqueda.",
                bodyText2: "",
              };
              setTimeout(function () {
                waitingDialog.hide();
              }, 0);
              alertService.showModal({}, modalOptions555).then(function (result) {
                d.reject();
              });
            } else {
              console.log("estamos OK");
              $scope.listaFamilias = respuesta.filter((marca) => marca.DESCRIPTION4);

              postPisheet(marca, familia, alus);

              d.resolve();
            }
          }
        },
        function (error) {
          var modalOptions555 = {
            closeButtonText: "Cerrar",
            headerText: "Error",
            bodyText1: "Error: No fue posible conectarse con servidor de validaciones",
            bodyText2: "",
          };
          setTimeout(function () {
            waitingDialog.hide();
          }, 0);
          alertService.showModal({}, modalOptions555).then(function (result) {
            d.reject();
          });
        }
      );
    }

    function postPisheet(marca, familia, alus) {
      var d = $q.defer();

      console.log("PiSheetService: ", PiSheetService);

      validacionFiltros(marca, familia, alus);

      let filtros = "";

      if (marca && familia) {
        if (filtros.length === 0) {
          filtros = filtros.concat(`(description3,eq,${marca})AND(description4,eq,${familia})`);
        } else {
          filtros = filtros.concat(`AND(description3,eq,${marca})AND(description4,eq,${familia})`);
        }
      }

      if (alus.length === 1) {
        let aluFiltros = [];

        if (alus[0].op === "lk") {
          aluFiltros.push(`(alu,${alus[0].op},*${alus[0].alu}*)`);
        } else if (["nl", "nn"].includes(alus[0].op)) {
          aluFiltros.push(`(alu,${alus[0].op})`);
        } else {
          aluFiltros.push(`(alu,${alus[0].op},${alus[0].alu})`);
        }

        if (filtros.length === 0) {
          filtros = filtros.concat(aluFiltros);
        } else {
          filtros = filtros.concat("AND" + aluFiltros);
        }
      } else if (alus.length === 0) {
		  
	  }
	  else {
        let aluFiltros = [];

        alus.map((aluInfo) => {
          if (aluInfo.op === "lk") {
            aluFiltros.push(`(alu,${aluInfo.op},*${aluInfo.alu}*)`);
          } else if (["nl", "nn"].includes(aluInfo.op)) {
            aluFiltros.push(`(alu,${aluInfo.op})`);
          } else {
            aluFiltros.push(`(alu,${aluInfo.op},${aluInfo.alu})`);
          }
        });

        if (filtros.length === 0) {
          filtros = filtros.concat("(" + aluFiltros.join("OR") + ")");
        } else {
          filtros = filtros.concat("AND(" + aluFiltros.join("OR") + ")");
        }
      }
      console.log("filtros postPisheet: ", filtros);

      const pisheetInfo = PiSheetService.activePiSheet;

      if (pisheetInfo.name && pisheetInfo.note) {
        var reqUploadBody = [
          {
            origin_application: pisheetInfo.origin_application,
            store_sid: pisheetInfo.store_sid,
            name: pisheetInfo.name,
            note: pisheetInfo.note,
            filter: filtros,
          },
        ];

        var reqUploadSettings = {
          url: "/v1/rest/pisheet",
          method: "POST",
          dataType: "json",
          contentType: "application/json; charset=UTF-8",
          data: reqUploadBody,
          headers: {
            accept: "application/json, text/plain, version=2",
          },
        };

        $http(reqUploadSettings).then(
          function (responseUpload) {
            var respuesta = responseUpload.data;
            console.log(respuesta);

            if (respuesta.estado == "error") {
              var modalOptions555 = {
                closeButtonText: "Cerrar",
                headerText: "Error",
                bodyText1: "Error: " + respuesta.msg,
                bodyText2: "",
              };
              setTimeout(function () {
                waitingDialog.hide();
              }, 0);
              alertService.showModal({}, modalOptions555).then(function (result) {
                d.reject();
              });
            } else {
              if (respuesta.length === 0) {
                var modalOptions555 = {
                  closeButtonText: "Cerrar",
                  headerText: "Inventario Físico",
                  bodyText1:
                    "No hay resultados para filtro ingresado, cambie criterios de Búsqueda.",
                  bodyText2: "",
                };
                setTimeout(function () {
                  waitingDialog.hide();
                }, 0);
                alertService.showModal({}, modalOptions555).then(function (result) {
                  d.reject();
                });
              } else {
                console.log("estamos OK");
                this.pisheet = respuesta;
                console.log("pisheet");
                console.log(this.pisheet);
                postPisheetRpc();

                d.resolve();
              }
            }
          },
          function (error) {
            var modalOptions555 = {
              closeButtonText: "Cerrar",
              headerText: "Error",
              bodyText1: "Error: No fue posible conectarse con servidor",
              bodyText2: "",
            };
            setTimeout(function () {
              waitingDialog.hide();
            }, 0);
            alertService.showModal({}, modalOptions555).then(function (result) {
              d.reject();
            });
          }
        );
      } else {
        var modalOptions = {
          closeButtonText: "Cerrar",
          headerText: "Error",
          bodyText1: "No hay Nombre, Nota seleccionadas o válidas.",
          bodyText2: "",
        };
        $(".modal").remove();
        $(".modal-backdrop").remove();
        setTimeout(function () {
          waitingDialog.hide();
        }, 0);
        alertService.showModal({}, modalOptions).then(function (result) {
          d.reject();
        });
      }
    }

    function postPisheetRpc() {
      var d = $q.defer();

      console.log("this.pisheet: ", this.pisheet);
      $scope.submitFiles(this.pisheet[0]);
      if (this.pisheet[0]) {
        var reqUploadBody = [
          {

            MethodName: "PIInitPISheetMethod",
            Params: {
              PISheetSID: this.pisheet[0].sid,
            },
          },
        ];

        var reqUploadSettings = {
          url: "/v1/rpc/",
          method: "POST",
          dataType: "json",
          contentType: "application/json; charset=UTF-8",
          data: reqUploadBody,
          headers: {
            accept: "application/json, text/plain, version=2",
          },
        };

        $http(reqUploadSettings).then(
          function (responseUpload) {
            var respuesta = responseUpload.data;
            console.log(respuesta);

            if (respuesta.estado == "error") {
              var modalOptions555 = {
                closeButtonText: "Cerrar",
                headerText: "Error",
                bodyText1: "Error: " + respuesta.msg,
                bodyText2: "",
              };
              setTimeout(function () {
                waitingDialog.hide();
              }, 0);
              alertService.showModal({}, modalOptions555).then(function (result) {
                d.reject();
              });
            } else {
                if (respuesta.length === 0) {
                var modalOptions555 = {
                  closeButtonText: "Cerrar",
                  headerText: "Inventario Físico",
                  bodyText1:
                    "No hay resultados para filtro ingresado, cambie criterios de Búsqueda.",
                  bodyText2: "",
                };
                setTimeout(function () {
                  waitingDialog.hide();
                }, 0);
                alertService.showModal({}, modalOptions555).then(function (result) {
                  d.reject();
                });
              } else {
                console.log("estamos OK");
              
                d.resolve();
				$window.location.reload();

              }
            }
          },
          function (error) {
            var modalOptions555 = {
              closeButtonText: "Cerrar",
              headerText: "Error",
              bodyText1: "Error: No fue posible conectarse con servidor",
              bodyText2: "",
            };
            setTimeout(function () {
              waitingDialog.hide();
            }, 0);
            alertService.showModal({}, modalOptions555).then(function (result) {
              d.reject();
            });
          }
        );
      } else {
        var modalOptions = {
          closeButtonText: "Cerrar",
          headerText: "Error",
          bodyText1: "No hay Nombre, Nota, Marca u Familia seleccionadas o válidas.",
          bodyText2: "",
        };
        $(".modal").remove();
        $(".modal-backdrop").remove();
        setTimeout(function () {
          waitingDialog.hide();
        }, 0);
        alertService.showModal({}, modalOptions).then(function (result) {
          d.reject();
        });
      }
    }

    // Watch for changes in the marcaSeleccionada and call getFamilias
    $scope.$watch("marcaSeleccionada", function (newValue, oldValue) {
      if (newValue !== oldValue) {
        getFamilias(newValue);
      }
    });

    $scope.CargarModalFiltroMarcasFamilias = function () {
      var d = $q.defer();

      var modalOptions = {
        closeButtonText: "Cancelar",
        headerText: "Filtro Marca - Familia",
        actionButtonText: "Continuar",
        bodyText1: "",
      };

      ModalMarcasFamiliasService.showModal({}, modalOptions).then(function (result) {
        if (result == "Error") {
          var modalOptions = {
            closeButtonText: "Cerrar",
            headerText: "Error",
            bodyText1: "Datos no son válidos.",
            bodyText2: "",
          };
          $(".modal").remove();
          $(".modal-backdrop").remove();
          setTimeout(function () {
            waitingDialog.hide();
          }, 0);
          alertService.showModal({}, modalOptions).then(function (result) {
            d.reject();
          });
        } else {
          if (result == "No") {
            d.reject();
          } else {
            console.log("result: ", JSON.parse(result));
            console.log("scope: ", $scope);

            const resultJson = JSON.parse(result);

            getFinalFiltered(resultJson.marca, resultJson.familia, resultJson.alus);
            //Cierra el modal padre
            $scope.$parent.$parent.close();
          }
        }
      });
    };

    function validacionFiltros(marca, familia, alus) {
      if (!marca && !familia && alus.length === 0) {
        var modalOptions = {
          closeButtonText: "Cerrar",
          headerText: "Error",
          bodyText1: "No hay Marca - Familia u Alus seleccionadas o válidas.",
          bodyText2: "",
        };
        $(".modal").remove();
        $(".modal-backdrop").remove();
        setTimeout(function () {
          waitingDialog.hide();
        }, 0);
        alertService.showModal({}, modalOptions).then(function (result) {
          d.reject();
        });

        return;
      }
    }

    $scope.esOperacionNulaOVacia = function (op) {
      return ["nl", "nn"].includes(op);
    };
  },
]);

function ModelAlu() {
  this.alu = null;
  this.op = "eq";
}

function ModelMarcaFamilia() {
  this.marca = null;
  this.familia = null;
  this.op = "eq";
}
