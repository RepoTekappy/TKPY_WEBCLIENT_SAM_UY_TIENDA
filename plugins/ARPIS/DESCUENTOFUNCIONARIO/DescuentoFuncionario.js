/*Hooks para controlar validacion, consumo y reversa de cupones*/
ButtonHooksManager.addHandler(
  [
    "before_posTransactionTenderTransaction",
    "before_posTransactionCash",
    "before_posTransactionCreditCard",
    "before_posTransactionCentralGiftCard",
    "before_posTransactionGiftCertificate",
  ],
  function (
    $q,
    $log,
    ModelService,
    $http,
    Toast,
    PosFlagControlMain,
    DocumentPersistedData,
    alertService,
    $rootScope,
    $state,
    loginProvider,
    NotificationService,
    $timeout
  ) {
    if(sessionStorage.getItem("AplicandoDescuento") == "true"){
      deferred.reject();
    }else{
      sessionStorage.setItem("AplicandoDescuento", true);
      NotificationService.ajaxLoader("Validando Descuento de funcionario", 'Espere unos segundos...');


      console.log("ENTRA PARA VALIDACIONES CLOUDPROMO");
      var deferred = $q.defer();
      var documentSid = DocumentPersistedData.DocumentInformation.Sid;
      console.log("Validando cupon cloudpromo");

      function logCupones(condicion, msg, tipo){
        var reqSettings = {
          url: "/api-arpis/Api.php?url=logCupones",
          method: "POST",
          dataType: "json",
          contentType: 'application/json',
          params: {
              "condicion": condicion,
              "msg": msg,
              "tipo": tipo,
          },
          headers: {
              "accept": "application/json; charset=utf-8;",
              "Access-Control-Allow-Origin": "*"
          }
        };
                      
        $http(reqSettings);
      }

      async function obtenerDocumentoYProcesar(documentSid) {
        await ModelService.get("Document", {
          sid: documentSid,
          cols: "*,item.*,coupon.*,discount.*,item.discount.*",
        }).then(async function (data) {
          // DOCUMENTO - OBTENCIÓN
          var thisDocument = data[0];
          
          // Create a Date object from the dateString
          var date = new Date(thisDocument.created_datetime);
    
          // VALIDACIÓN - QUE SEA TICKET
          /*TODO - CAMBIAR CÓDIGO SEGÚN PAIS */
          if (
            thisDocument.pos_flag1.substring(0, 3) != "102" &&
          thisDocument.status != 4
        ) {
            console.log("DOCUMENT: ", thisDocument);
    
            //   var eliminadescuento = true;
    
            /*Elimando descuento anterior*/
            var itemsDoc = thisDocument.items;

            var reqSettingsConfiguracion = {
              url: "/api-arpis/Api.php?url=getConfiguracion",
              method: "POST",
              dataType: "json",
              contentType: "application/json",
              params: {
                opc: "TIPO_DESC_CNF",
              },
              headers: {
                accept: "application/json; charset=utf-8;",
                "Access-Control-Allow-Origin": "*",
              },
            };
            const response = await $http(reqSettingsConfiguracion);
            var valoresDiscGroup = []

            if(response.data.estado !== 'error'){
              for (var respuesta of response.data){
                if (respuesta.ACTIVO == "1"){
                  valoresDiscGroup.push(respuesta.VALOR);
                }
              }
            }else if(thisDocument.coupons.length > 0 ){
              Toast.Error("Error", "Falta configuración de cupones")
              return deferred.reject();
            }
            
            var eliminoDescuento = false;
    
            for (const itemDoc of itemsDoc) {
              if(itemDoc.item_type == 1){
                var descuentos = itemDoc.discounts;

                for (var elemento of descuentos){
                  if (elemento.disc_reason == "DCTOFUNCIONARIO" || elemento.disc_reason == "PUT_MANUAL_ITEM" || valoresDiscGroup.includes(elemento.disc_promo_group)) {
                    var respuesta = await $http({
                      url: elemento.link,
                      method: "delete",
                      dataType: "json",
                      data: {},
                      headers: {
                        accept: "text/json; charset=utf-8;",
                        "Auth-Session": sessionStorage.getItem("PRISMAUTH"),
                      },
                    });

                    eliminoDescuento = true;

                  }
                }
              }

            }
            
            if(eliminoDescuento){
              //Permite reprocesar
              sessionStorage.setItem("AplicandoDescuento", false)
              sessionStorage.setItem("LLamarDescuentoFuncionario", true);
              location.reload();
            }else{
              // DOCUMENTO - OBTENCIÓN CUPONES
              var cupones = thisDocument.coupons;
              console.log(cupones);

              if(cupones.length < 1){
                let reqSettings = {
                  url: "/api-arpis/Api.php?url=deleteDescuentoCupons",
                  method: "POST",
                  dataType: "json",
                  contentType: "application/json",
                  params: { doc_sid: thisDocument.sid, grupos : valoresDiscGroup},
                  headers: { accept: "application/json; charset=utf-8;" },
                };

                await $http(reqSettings);

                var reqDeleteComm = {
                  url: "/api-arpis/Api.php?url=deleteDocItemComm",
                  method: "POST",
                  dataType: "json",
                  contentType: "application/json",
                  params: {
                    sid: thisDocument.sid,
                  },
                  headers: {
                    accept: "application/json; charset=utf-8;",
                    "Access-Control-Allow-Origin": "*",
                  },
                };

                await $http(reqDeleteComm);

                $timeout(function() {
                    $(".modal").remove();
                    $(".modal-backdrop").remove();
                }, 200); 

                sessionStorage.setItem("AplicandoDescuento", false);
                deferred.resolve();
              }else{
                 // DOCUMENTO - OBTENCIÓN RFC ASOCIADO
                console.log("---COMIENZA VALIDACIÓN BOTÓN PAGAR TRANSACCIÓN---");
                var rfc_asociado = thisDocument.employee1_login_name;
        
                console.log(thisDocument.bt_info1);
        
                console.log("COMPARACIÓN RFC ASOCIADO: ", {
                  rfc_asociado,
                  bt_info1: thisDocument.bt_info1,
                });

                
                const normalizarRFC = (valor) => {
                    return String(valor || '')
                        .replace(/[.-]/g, '') // elimina puntos y guiones
                        .toUpperCase();       // convierte a mayúsculas
                };
                
                var reqConf= {
                  url: "/api-arpis/Api.php?url=getEmpleadoEmail",
                  method: "POST",
                  dataType: "json",
                  contentType: "application/json",
                  params: {
                    sid: thisDocument.cashier_sid,
                  },
                  headers: {
                    accept: "application/json; charset=utf-8;",
                    "Access-Control-Allow-Origin": "*",
                  },
                };
                const responseEmp = await $http(reqConf);

                var email_cashier = "";

                try{
                  if(responseEmp.data[0].EMAIL_ADDRESS){
                    email_cashier = responseEmp.data[0].EMAIL_ADDRESS
                  }else{
                    sessionStorage.setItem("AplicandoDescuento", false)
                  }
                  
                }catch(err){
                  sessionStorage.setItem("AplicandoDescuento", false)
                }

                if ((normalizarRFC(rfc_asociado) === normalizarRFC(thisDocument.bt_info1) || email_cashier.toUpperCase() == thisDocument.bt_email.toUpperCase()) && email_cashier.length > 0) {
                    
                  console.log("rfc asociado es el mismo del cliente");
        
                  var modalOptions555 = {
                    closeButtonText: "Cerrar",
                    headerText: "Error Validación de Cupones",
                    bodyText1:
                      "No se puden aplicar cupones cuando el cliente es igual al asociado",
                    bodyText2: "",
                  };
                  setTimeout(function () {
                    waitingDialog.hide();
                  }, 0);

                  sessionStorage.setItem("AplicandoDescuento", false);
                  await $timeout(function() {
                      $(".modal").remove();
                      $(".modal-backdrop").remove();
                  }, 1); 
                  var result = await alertService.showModal({}, modalOptions555)
                  
        
                  for (let item of thisDocument.items) {
                    var tieneDescuentoFuncionario = false;
        
                    if (item.item_type == 1) {
                      // solo si es tipo venta se elimina el descuento
                      var descuentositem = item.discounts;
        
                      //console.log("inicio foreach para ver si tiene descuento funcionario")
                      for (let elementoDesc of descuentositem) {
                        if (elementoDesc.disc_reason == "DCTOFUNCIONARIO" || elementoDesc.disc_reason == "DCTONOFUNCIONARIO") {
                          console.log("eliminando " + elementoDesc.link);

                          var resp = await $http({
                            url: elementoDesc.link,
                            method: "delete",
                            dataType: "json",
                            data: {},
                            headers: {
                              accept: "text/json; charset=utf-8;",
                              "Auth-Session": sessionStorage.getItem("PRISMAUTH"),
                            },
                          }).then((response) => {});
                        }
                      }
                    }
                  }
                  deferred.reject();
                } else {

                    
                    //VALIDACIÓN PARA ENCONTRAR CUPONES NO FUNCIONARIOS DUPLICADOS
                    const cupounsNoFunc = cupones.filter(
                      (elemento) =>
                        elemento.in_or_out == 1 &&
                        elemento.coupon_code.substring(0, 8) == "NO_FUNC_"
                    );
        
                    const codeCountsNoFunc = cupounsNoFunc.reduce((acc, item) => {
                      acc[item.coupon_code] = (acc[item.coupon_code] || 0) + 1;
                      return acc;
                    }, {});
        
                    const repeatedCodesNoFunc = Object.keys(codeCountsNoFunc).filter(
                      (code) => codeCountsNoFunc[code] > 1
                    );
        
                    const formatedCodesNoFunc = repeatedCodesNoFunc.map((code) =>
                      code.replace("NO_FUNC_", "")
                    );
        
                    if (repeatedCodesNoFunc.length !== 0) {
                      var modalOptions555 = {
                        closeButtonText: "Cerrar",
                        headerText: "Error Validación de Cupones",
                        bodyText1:
                          "Existen cupones duplicados, por favor elimínelos para continuar: " +
                          formatedCodesNoFunc.toString(),
                        bodyText2: "",
                      };
                      setTimeout(function () {
                        waitingDialog.hide();
                      }, 0);
                      sessionStorage.setItem("AplicandoDescuento", false);
                      $timeout(function() {
                          $(".modal").remove();
                          $(".modal-backdrop").remove();
                      }, 200); 
                      alertService
                        .showModal({}, modalOptions555)
                        .then(function (result) {
                          deferred.reject();
                        });
        
                      return;
                    }
        
                    if (cupounsNoFunc.length > 10) {
                      var modalOptions555 = {
                        closeButtonText: "Cerrar",
                        headerText: "Error Validación de Cupones",
                        bodyText1:
                          "No se pueden agregar mas de 10 cupones no funcionario.",
                        bodyText2: "",
                      };
                      setTimeout(function () {
                        waitingDialog.hide();
                      }, 0);
                      sessionStorage.setItem("AplicandoDescuento", false);
                      $timeout(function() {
                          $(".modal").remove();
                          $(".modal-backdrop").remove();
                      }, 200); 
                      alertService
                        .showModal({}, modalOptions555)
                        .then(function (result) {
                          deferred.reject();
                        });
        
                      return;
                    }
        
        
                    //VALIDACIÓN PARA ENCONTRAR CUPONES FUNCIONARIOS DUPLICADOS
        
                    const cupounsFunc = cupones.filter(
                      (elemento) =>
                        elemento.in_or_out == 1 &&
                        elemento.coupon_code.substring(0, 5) == "FUNC_"
                    );
        
                    const codeCounts = cupounsFunc.reduce((acc, item) => {
                      acc[item.coupon_code] = (acc[item.coupon_code] || 0) + 1;
                      return acc;
                    }, {});
        
                    const repeatedCodes = Object.keys(codeCounts).filter(
                      (code) => codeCounts[code] > 1
                    );
                    const formatedCodes = repeatedCodes.map((code) =>
                      code.replace("FUNC_", "")
                    );
        
                    if (cupounsFunc.length > 1) {
                      var modalOptions555 = {
                        closeButtonText: "Cerrar",
                        headerText: "Error Validación de Cupones",
                        bodyText1:
                          "Existe más de un cupón de funcionario. Por favor utilice sólo uno de ellos.",
                        bodyText2: "",
                      };
                      setTimeout(function () {
                        waitingDialog.hide();
                      }, 0);
                      sessionStorage.setItem("AplicandoDescuento", false);
                      $timeout(function() {
                          $(".modal").remove();
                          $(".modal-backdrop").remove();
                      }, 200); 
                      alertService
                        .showModal({}, modalOptions555)
                        .then(function (result) {
                          deferred.reject();
                        });
        
                      return;
                    }
        
                    if (repeatedCodes.length !== 0) {
                      var modalOptions555 = {
                        closeButtonText: "Cerrar",
                        headerText: "Error Validación de Cupones",
                        bodyText1:
                          "Existen cupones duplicados, por favor elimínelos para continuar: " +
                          formatedCodes.toString(),
                        bodyText2: "",
                      };
                      sessionStorage.setItem("AplicandoDescuento", false);
                      $timeout(function() {
                          $(".modal").remove();
                          $(".modal-backdrop").remove();
                      }, 200); 
                      setTimeout(function () {
                        waitingDialog.hide();
                      }, 0);
                      alertService
                        .showModal({}, modalOptions555)
                        .then(function (result) {
                          deferred.reject();
                        });
        
                      return;
                    }
        
                    var contador = 0;
        
                    async function procesarCupones() {  
                      if(cupounsNoFunc.length > 0){
                        let listaItemsValidacionNoFunc = [];
          
                        for (let item of thisDocument.items) {
                          console.log("AQUI EN ITEM : !!!!!!");
                          console.log(item);
                        
          
                          listaItemsValidacionNoFunc = [
                            ...listaItemsValidacionNoFunc,
                            {
                              alu: item.alu,
                              valor_venta: (
                                item.price * item.quantity +
                                Number(item.commission2_amount ?? 0) * item.quantity
                              ).toFixed(2),
                              valor_original: Number(item.original_price).toFixed(2),
                              marca: item.item_description3,
                              familia : item.item_description4,
                              cantidad: item.quantity,
                            },
                          ];
                        }
          
                        console.log("LISTA ITEMS: ", thisDocument.items);
                        console.log(
                          "LISTA DE PRODUCTOS A ENVIAR EN VALIDACION CUPON NO FUNCIONARIO: ",
                          listaItemsValidacionNoFunc
                        );
                        var rut_nofunc = "";
                        const info1NoFunc = thisDocument.bt_info1.toUpperCase().split("-");
                        rut_nofunc = info1NoFunc[0];
          
                        console.log(cupounsNoFunc)
          
                        const formattedNoFuncCodes = cupounsNoFunc.map((elemento) =>
                          elemento.coupon_code.replace("NO_FUNC_", "")
                        );
                        /*
                        listaItemsValidacionNoFunc = listaItemsValidacionNoFunc.map((item) => ({
                          ...item,
                          cupones: formattedNoFuncCodes, // Agregar los cupones formateados
                        }));*/
          
                        //Consulta de configuracion
                        var reqSettingsConfiguracion = {
                          url: "/api-arpis/Api.php?url=getConfiguracion",
                          method: "POST",
                          dataType: "json",
                          contentType: "application/json",
                          params: {
                            opc: "HOSTNAME_PROMOCIONES",
                          },
                          headers: {
                            accept: "application/json; charset=utf-8;",
                            "Access-Control-Allow-Origin": "*",
                          },
                        };
                        const response = await $http(reqSettingsConfiguracion);
                        var respuesta = response.data[0].ACTIVO;
                        const respuestaValor = response.data[0].VALOR;

                        if (respuesta == 1) {
                          var data = {
                            canal: "Prism",
                            dni: rut_nofunc,
                            correo: thisDocument.bt_email.toLowerCase(),
                            cupones: formattedNoFuncCodes,
                            detalles: listaItemsValidacionNoFunc,
                          };

                          var reqUploadSettings = {
                            url: "/api-arpis/Api.php?url=getDescuentoNoFuncCloudPromo",
                            method: "POST",
                            dataType: "json",
                            contentType: "application/json",
                            params: {
                              urlConfigurada: respuestaValor,
                              json: data,
                            },
                            headers: {
                              accept: "application/json; charset=utf-8;",
                            },
                          };

                          console.log(
                            "DATOS A ENVIAR ENDPOINT - getDescuentoNoFuncCloudPromo: ",
                            reqUploadSettings
                          );

                          logCupones("consultas", '[Datos de consulta : ] ' + JSON.stringify(reqUploadSettings)+ '', "nofunc");

                          const response = await $http(reqUploadSettings);

                          
                            console.log(
                              "respuesta cloudpromo - ENDPOINT VALIDACIÓN"
                            );
                            console.log(response);
                            if (response.status == 200) {
                              if (response.data.estado == "ok") {
                                respuesta = response.data.msg;
                                console.log(respuesta);
                                const json = JSON.parse(respuesta);
                                if (!respuesta) {
                                  sessionStorage.setItem("AplicandoDescuento", false);
                                  $timeout(function() {
                                      $(".modal").remove();
                                      $(".modal-backdrop").remove();
                                  }, 200); 
                                  Toast.Error(
                                    "Validación de Cupones",
                                    "Error no controlado. Comuníquese con Soporte.",
                                    0,
                                    true
                                  );
                                  deferred.reject();
                                }
                                logCupones("consultas", '[Respuesta del endpoint : ] ' + JSON.stringify(json) + '', "nofunc")
                                if (json.estado == "NOK") {
                                  //if (false) {
                                  console.log("hay un error");
                                  var errors = json.mensaje;
                                  var saldo = json.monto_saldo;
                                  console.log("ERRORES: ", errors);

                                  if (!errors) {
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    Toast.Error(
                                      "Validación de Cupones",
                                      "Error no controlado. Comuníquese con Soporte.",
                                      0,
                                      true
                                    );
                                    deferred.reject();
                                    return;
                                  }

                                  if (errors?.includes(`asociado ${rut_nofunc}`)) {
                                    var modalOptions555 = {
                                      closeButtonText: "Cerrar",
                                      headerText: "Error Validación de Cupones",
                                      bodyText1: errors.replace(
                                        "se encuentra desactivado",
                                        "no se encuentra activo."
                                      ),
                                      bodyText2: "",
                                    };
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    setTimeout(function () {
                                      waitingDialog.hide();
                                    }, 0);
                                    alertService
                                      .showModal({}, modalOptions555)
                                      .then(function (result) {
                                        deferred.reject();
                                      });
                                  } else if (errors?.includes("desactivado")) {
                                    var modalOptions555 = {
                                      closeButtonText: "Cerrar",
                                      headerText: "Error Validación de Cupones",
                                      bodyText1: errors.replace(
                                        "se encuentra desactivado",
                                        "ya fue utilizado con anterioridad. Por favor utilice otro cupón."
                                      ),
                                      bodyText2: "",
                                    };
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    setTimeout(function () {
                                      waitingDialog.hide();
                                    }, 0);
                                    alertService
                                      .showModal({}, modalOptions555)
                                      .then(function (result) {
                                        deferred.reject();
                                      });
                                  } else if (
                                    errors?.includes(
                                      "Campo 'cupon': size must be between 32 and 32"
                                    )
                                  ) {
                                    var modalOptions555 = {
                                      closeButtonText: "Cerrar",
                                      headerText: "Error Validación de Cupones",
                                      bodyText1: "Cupón no válido",
                                      bodyText2: "",
                                    };
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    setTimeout(function () {
                                      waitingDialog.hide();
                                    }, 0);
                                    alertService
                                      .showModal({}, modalOptions555)
                                      .then(function (result) {
                                        deferred.reject();
                                      });
                                  } else if (
                                    errors?.includes(
                                      "Asociado posee un saldo menor"
                                    )
                                  ) {
                                    var modalOptions555 = {
                                      closeButtonText: "Cerrar",
                                      headerText: "Error Validación de Cupones",
                                      bodyText1:
                                        "Asociado posee un saldo menor al que desea ocupar, su saldo actual es de: $" +
                                        saldo.toFixed(2),
                                      bodyText2: "",
                                    };
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    setTimeout(function () {
                                      waitingDialog.hide();
                                    }, 0);
                                    alertService
                                      .showModal({}, modalOptions555)
                                      .then(function (result) {
                                        deferred.reject();
                                      });
                                  } else {
                                    var modalOptions555 = {
                                      closeButtonText: "Cerrar",
                                      headerText: "Error Validación de Cupones",
                                      bodyText1: errors,
                                      bodyText2: "",
                                    };
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    setTimeout(function () {
                                      waitingDialog.hide();
                                    }, 0);
                                    alertService
                                      .showModal({}, modalOptions555)
                                      .then(function (result) {
                                        deferred.reject();
                                      });
                                  }
                                } else {
                                  let currentIndex = -1;
                                  let updatedItems = [];

                                  const detallesMap = new Map(json.detalles.map(item => [item.alu, item]));

                                  const itemsConCupones = thisDocument.items.map(item => {
                                    const detalle = detallesMap.get(item.alu);
                                    const cuponesOrdenados = detalle?.cupones
                                      ? [...detalle.cupones].sort((a, b) => a.prioridad - b.prioridad)
                                      : [];
                                  
                                    return {
                                      ...item,   
                                      cupones: cuponesOrdenados
                                    };
                                  });

                                  const listaOrdenada = itemsConCupones.sort((a, b) => {
                                    const prioridadA = a.cupones[0]?.prioridad ?? Infinity;
                                    const prioridadB = b.cupones[0]?.prioridad ?? Infinity;
                                    return prioridadA - prioridadB;
                                  });

                                  var descuentosPrism = [];

                                  for (var item of thisDocument.items){
                                    const valorOcupado = detallesMap.get(item.alu)?.valor_ocupado ?? 'VENTA';
                                    
                                    if(valorOcupado == 'VENTA'){
                                      for(var descuento of item.discounts){
                                        if(descuento.origin_application == "RPS" && descuento.disc_reason != "PUT_MANUAL_ITEM"){
                                          descuentosPrism.push(descuento);
                                        }
                                      }
                                    }
                                  
                                  }

                                  //Ingreso del descuento manual
                                  await listaOrdenada.reduce((previousPromise, originalItem) => {
                                      return previousPromise.then(() => {
                                        currentIndex++;

                                        if(originalItem.cupones.length > 0){
                                          let reqSettingsItem = {
                                          url: "/api-arpis/Api.php?url=getDocumentItemPorSid",
                                          method: "POST",
                                          dataType: "json",
                                          contentType: "application/json",
                                          params: { sid: originalItem.sid },
                                          headers: { accept: "application/json; charset=utf-8;" },
                                        };
                                  
                                        return $http(reqSettingsItem)
                                          .then((response) => {
                                            let currentInfoItemFromApi = response.data[0];
                                  
                                            const matchingResponseItem = json.detalles.find(
                                              (responseItem) => responseItem.alu === originalItem.alu
                                            );
                                  
                                            if (!matchingResponseItem) {
                                              console.warn(`⚠️ No matching response item found for ${originalItem.alu}`);
                                              return Promise.resolve();
                                            }
                                  
                                            console.group(`🔄 Modificando item ${originalItem.alu}`);
                                  
                                            const incrementedRowVersion = currentInfoItemFromApi.ROW_VERSION;
                                            const requestUrl = `${originalItem.link}?filter=row_version,ge,${incrementedRowVersion}`;
                                            
                                            let dataToSend = {
                                                  origin_application: "OTRO",
                                                  manual_disc_value:
                                                    matchingResponseItem.valor_venta /
                                                    originalItem.quantity,
                                                  manual_disc_type: 0,
                                                  manual_disc_reason: "PUT_MANUAL_ITEM",
                                                };
                                      
                                                console.log(`📤 Datos enviados para ${originalItem.alu}:`, dataToSend);
                                      
                                                return $http({
                                                  url: requestUrl,
                                                  method: "PUT",
                                                  dataType: "json",
                                                  data: [dataToSend],
                                                  headers: { accept: "text/json; charset=utf-8;" },
                                                }).then(() => {

                                                  const errors = response.data.errors;
                                                  if (errors) {
                                                    try {
                                                      const parsedErrors = JSON.parse(errors);
                                                      const timeoutError = parsedErrors.find(err => err.httpcode === 504);
                                                      if (timeoutError) {
                                                        Toast.Error(`Tiempo de espera agotado (timeout). Intente nuevamente.`, "Error");

                                                        logCupones("consultas", '[Respuesta del endpoint : ] ⛔ Error 504 PRISM item : ' + originalItem.alu + ' , SID: ' + thisDocument.sid, "nofunc");

                                                        console.error(`⛔ Error 504: ${timeoutError.errormsg} al actualizar el item ${originalItem.alu}`);
                                                        deferred.reject();
                                                        return;
                                                      }
                                                    } catch (parseErr) {
                                                      console.error("❌ Error al parsear el campo 'errors':", parseErr);
                                                    }
                                                  }

                                                  console.log(`✅ Item ${originalItem.alu} actualizado`);
                                            
                                                });
                                          })
                                          .catch((error) => {
                                            console.error(`❌ Error en item ${originalItem.alu}:`, error);
                                          })
                                          .finally(() => {
                                            console.groupEnd();
                                          });
                                        }
                                  
                                        
                                      });
                                  }, Promise.resolve()).then(async ()=>{
                                    //Ingreso de los descuentos de Prism
                                        
                                      let reqSettings = {
                                          url: "/api-arpis/Api.php?url=deleteDescuentoManual",
                                          method: "POST",
                                          dataType: "json",
                                          contentType: "application/json",
                                          params: { doc_sid: thisDocument.sid },
                                          headers: { accept: "application/json; charset=utf-8;" },
                                        };

                                      return await $http(reqSettings).then(async(response)=>{
                                        
                                        logCupones("consultas", "Respuesta delete descuento manual : " + response, "nofunc");

                                        if(descuentosPrism.length > 0){
                                          var reqSettings = {
                                            url: "/api-arpis/Api.php?url=setItemDiscountPrism",
                                            method: "POST",
                                            dataType: "json",
                                            contentType: 'application/json',
                                            data: JSON.stringify({ descuentos: descuentosPrism }),
                                            headers: {
                                              "accept": "application/json; charset=utf-8;",
                                              "Access-Control-Allow-Origin": "*"
                                            }
                                          };

                                          logCupones("consultas", "Datos llamada setItemDiscountPrism : " + JSON.stringify({ descuentos: descuentosPrism }), "nofunc");

                                          console.log(`📤 Enviando lista de descuentos:`, descuentosPrism);
                                          return await $http(reqSettings).then(function (response){
                                            logCupones("consultas", "Respuesta llamada setItemDiscountPrism : " + response, "nofunc");
                                          });
                                        }
                                      });
                                    
                                  })
                                  
                                  
                                  // 1️⃣ Procesar cada ítem en secuencia (uno tras otro)
                                  await listaOrdenada.reduce((previousPromise, originalItem) => {
                                      return previousPromise.then(() => {
                                        currentIndex++;
                                  
                                        let reqSettingsItem = {
                                          url: "/api-arpis/Api.php?url=getDocumentItemPorSid",
                                          method: "POST",
                                          dataType: "json",
                                          contentType: "application/json",
                                          params: { sid: originalItem.sid },
                                          headers: { accept: "application/json; charset=utf-8;" },
                                        };
                                  
                                        return $http(reqSettingsItem)
                                          .then( async (response) => {
                                            let currentInfoItemFromApi = response.data[0];
                                  
                                            const matchingResponseItem = json.detalles.find(
                                              (responseItem) => responseItem.alu === originalItem.alu
                                            );
                                  
                                            if (!matchingResponseItem) {
                                              console.warn(`⚠️ No matching response item found for ${originalItem.alu}`);
                                              return Promise.resolve();
                                            }
                                  
                                            console.group(`🔄 Modificando item ${originalItem.alu}`);
                                  
                                            const incrementedRowVersion = currentInfoItemFromApi.ROW_VERSION;
                                            const requestUrl = `${originalItem.link}/discount?filter=row_version,ge,${incrementedRowVersion}`;
                                            
                                            for (const cupon of originalItem.cupones) {
                                              var precio_previo = cupon.valor_inicial/originalItem.quantity;
                                              var precio_nuevo = cupon.valor_final/originalItem.quantity;
                                              var tipo_desc_cupon = 3;
                                              var valor_desc = 0;
                                              if(cupon.tipo_descuento === "$"){
                                                tipo_desc_cupon = 0;
                                                varlor_desc = cupon.valor_descuento;
                                              }else if(cupon.tipo_descuento === "%"){
                                                tipo_desc_cupon = 1;
                                                valor_desc = cupon.porcentaje_descuento;
                                              }

                                              var reqSettings = {
                                                url: "/api-arpis/Api.php?url=setItemDiscount",
                                                method: "POST",
                                                dataType: "json",
                                                contentType: 'application/json',
                                                params: {
                                                    "origin_application": "TKP_CUPON_NF",
                                                    "controller_sid": originalItem.controller_sid,
                                                    "spread": 0,
                                                    "lock_type": 0,
                                                    "disc_orig_value": originalItem.discount_perc,
                                                    "prev_price": precio_previo,
                                                    "new_price": precio_nuevo,
                                                    "disc_type": tipo_desc_cupon,
                                                    "disc_value": valor_desc,
                                                    "new_disc_perc": cupon.porcentaje_descuento,
                                                    "disc_reason": "DESC",
                                                    "disc_source": 30, //Descuento manual configuraciones de PRISM
                                                    "disc_pos": cupon.prioridad,
                                                    "doc_item_sid": originalItem.sid,
                                                    "dsc_promo_name" : cupon.cupon,
                                                    "dsc_promo_group": cupon.tipo_cupon,
                                                    "new_disc_amt": cupon.valor_descuento/originalItem.quantity,
                                                },
                                                  headers: {
                                                      "accept": "application/json; charset=utf-8;",
                                                      "Access-Control-Allow-Origin": "*"
                                                  }
                                                };
                      
                                                console.log(`📤 Datos enviados para ${originalItem.alu}:`, reqSettings);

                                                logCupones("consultas", "Datos llamado setItemDiscount : " + reqSettings ,"nofunc");
                                      
                                                await $http(reqSettings).then(function(response){
                                                  logCupones("consultas", "Respuesta setItemDiscount : " + response, "nofunc");
                                                })

                                              }
                                              return await updatedItems.push({sid: originalItem.sid, aluOrig: originalItem.alu, cant_cupones_nf: matchingResponseItem.cantidad_cupones_nf, row_version : originalItem.row_version, quantity : originalItem.quantity, valor_venta : matchingResponseItem.valor_venta, tax_perc: originalItem.tax_percent});
                                              
                                            
                                          })
                                          .catch((error) => {
                                            console.error(`❌ Error en item ${originalItem.alu}:`, error);
                                          })
                                          .finally(() => {
                                            console.groupEnd();
                                          });
                                      });
                                  }, Promise.resolve()) // Comenzamos con una promesa resuelta para encadenar
                                  .then(async () => {
                                    console.log("🎉 Todos los items han sido actualizados. Procediendo con updateDocItem");
                                
                                    // 2️⃣ Ejecutar updateDocItem en secuencia después de todos los `PUT`
                                    var firstFlag = true;
                                    return updatedItems.reduce((prevPromise, updatedItem) => {
                                      return prevPromise.then(async () => {

                                        const { sid, aluOrig, cant_cupones_nf } = updatedItem;

                                        var jsonDetalles = json.detalles.find(
                                          (responseItem) => responseItem.alu === aluOrig
                                        );

                                        if(jsonDetalles){
                                          var precio_unitario = jsonDetalles.valor_venta/updatedItem.quantity;

                                        var monto_tax = precio_unitario * (updatedItem.tax_perc/(100 + updatedItem.tax_perc))


                                        let reqUpdateDocItem = {
                                          url: "/api-arpis/Api.php?url=updateDocItemNF",
                                          method: "POST",
                                          dataType: "json",
                                          contentType: "application/json",
                                          params: { note6: JSON.stringify(jsonDetalles.cupones),
                                            note7: cant_cupones_nf, 
                                            monto_dsco_total: json.monto_descuento_total,
                                            porcentaje_dsco_final: json.porcentaje_descuento_final,
                                            ticket : json.ticket,
                                            doc_sid: documentSid,
                                            commission2_amount : jsonDetalles.valor_descuento / updatedItem.quantity,
                                            commission3_amount : jsonDetalles.porcentaje_descuento,
                                            due_amt : jsonDetalles.valor_venta,
                                            amt_flag: firstFlag,
                                            price: precio_unitario,
                                            tax_amt: monto_tax,
                                            sid: sid },
                                          headers: { accept: "application/json; charset=utf-8;" },
                                        };
                                
                                        logCupones("consultas", "Datos enviados a updateDocItemNF" + reqUpdateDocItem, "nofunc");

                                        return await $http(reqUpdateDocItem)
                                          .then((docUpdateResponse) => {
                                            firstFlag = false;
                                            console.log(`✅ updateDocItem ejecutado correctamente para SID: ${sid}`, docUpdateResponse);
                                            logCupones("consultas", "Respuesta updateDocItemNF: updateDocItem ejecutado correctamente " + docUpdateResponse, "nofunc")
                                          })
                                          .catch((error) => {
                                            console.error(`❌ Error en updateDocItem para SID: ${sid}`, error);
                                            logCupones("consultas", "Respuesta updateDocItemNF: Error " + error , "nofunc")
                                          });
                                        }

                                        
                                      });
                                    }, Promise.resolve()); // Comenzamos con una promesa resuelta
                                  })
                                  .then(async () => {
                                    console.log("Todos los updateDocItem han sido ejecutados correctamente.");
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 

                                    Toast.Success(
                                      "Validación de Cupones",
                                      "El cupon no funcionario se ha aplicado correctamente",
                                      0,
                                      true
                                    );

                                    // // Mueve el reload aquí, asegurando que todo termine antes
                                    // setTimeout(() => {
                                    //   location.reload();
                                    // }, 1000); // Opcional: un pequeño delay para asegurar que los datos se reflejen
                                    
                                    await procesarCuponesFunc();

                                    deferred.resolve();


                                  })
                                  .catch((error) => {
                                    // If any of the updates fail, this will be triggered
                                    console.error(
                                      "Error in sequential update process: ",
                                      error
                                    );

                                    const dataError = error?.data[0];

                                    const msgTitile = "Validación de Cupones";
                                    const msgGenerico = "Error no controlado. Comuníquese con Soporte.";
                                    const msgPermisoUsuario = "El usuario con el que ingreso a PRISM, no cuenta con permisos para aplicar descuentos. Favor comuníquese con soporte."

                                    if(dataError?.httpcode == 409 && dataError?.permissions == "GiveItemDiscount"){
                                      Toast.Error(
                                        msgTitile,
                                        msgPermisoUsuario,
                                        0,
                                        true
                                      );
                                    }else{

                                      Toast.Error(
                                        msgTitile,
                                        msgGenerico,
                                        0,
                                        true
                                      );
                                    }
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    deferred.reject();
                                  })
                                  
                                  
                                  if (
                                    currentIndex + 1 ==
                                    thisDocument.items.length
                                  ) {
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    deferred.resolve();
                                  }

                                    return deferred.promise; // 🔥 Asegura que el flujo padre espere correctamente
                                }
                              } else {
                                sessionStorage.setItem("AplicandoDescuento", false);
                                $timeout(function() {
                                    $(".modal").remove();
                                    $(".modal-backdrop").remove();
                                }, 200); 
                                Toast.Error(
                                  "Validación de Cupones",
                                  response.data[0].errormsg,
                                  0,
                                  true
                                );
                              }
                              deferred.reject();
                            } else {
                              sessionStorage.setItem("AplicandoDescuento", false);
                              $timeout(function() {
                                  $(".modal").remove();
                                  $(".modal-backdrop").remove();
                              }, 200); 
                              Toast.Error(
                                "Validación de Cupones",
                                response.data[0].errormsg,
                                0,
                                true
                              );
                              deferred.reject();
                            }
                          

                        }
                      }
                    }
                    async function procesarCuponesFunc() {
                      //LLamado a cupones funcionario
                      for (const elemento of cupones) {
                        if (
                          elemento.in_or_out == 1 &&
                          elemento.coupon_code.substring(0, 5) == "FUNC_" && elemento.coupon_code.length >= 37
                        ) {
                          //let descuentoFinal = 0
                          let listaItemsValidacion = [];

                          for (let item of thisDocument.items) {
                            if(item.item_type == 1){
                              console.log("AQUI EN ITEM : !!!!!!");
                              console.log(item);
                            

                              listaItemsValidacion = [
                                ...listaItemsValidacion,
                                {
                                  alu: item.alu,
                                  valor_venta: (
                                    item.price * item.quantity  
                                    //+ Number(item.commission4_amount ?? 0) * item.quantity
                                  ).toFixed(2),
                                },
                              ];
                            }
                          }

                          console.log("LISTA ITEMS: ", thisDocument.items);
                          console.log(
                            "LISTA DE PRODUCTOS A ENVIAR EN VALIDACION CUPON: ",
                            listaItemsValidacion
                          );
                          var rut_cp = "";

                          const myArray = thisDocument.bt_info1.toUpperCase().split("-");
                          rut_cp = myArray[0];

                          var cupon = elemento.coupon_code.replace("FUNC_", "");

                          //Consulta de configuracion
                          var reqSettingsConfiguracion = {
                            url: "/api-arpis/Api.php?url=getConfiguracion",
                            method: "POST",
                            dataType: "json",
                            contentType: "application/json",
                            params: {
                              opc: "HOSTNAME_PROMOCIONES",
                            },
                            headers: {
                              accept: "application/json; charset=utf-8;",
                              "Access-Control-Allow-Origin": "*",
                            },
                          };
                          
                          try{
                            const response = await new Promise((resolve, reject) => {
                              $http(reqSettingsConfiguracion)
                                .then(resolve)
                                .catch(reject);
                            });
                            
                            var respuesta = response.data[0].ACTIVO;
                            var respuestaValor = response.data[0].VALOR;

                            var customer_email = "";
                            if(thisDocument.bt_email){
                              customer_email = thisDocument.bt_email.toLowerCase()
                            }else{
                              await ModelService.get("Customer", {
                                sid: thisDocument.bt_cuid
                              }).then(async function (data) {
                                
                                try{
                                  return await $http({
                                    url: data[0].emails[0].link+'?cols=*',
                                    method: "GET",
                                    dataType: "json",
                                    headers: { accept: "text/json; charset=utf-8;" },
                                  }).then((respuesta) => {
                                    customer_email = respuesta.data[0].email_address
                                  });
                                }catch(err){
                                  console.log(err);
                                }
                              })
                            }

                            if (respuesta == 1) {
                              var data = {
                                canal: "Prism",
                                dni: rut_cp,
                                correo: customer_email,
                                cupon: cupon,
                                detalles: listaItemsValidacion,
                              };

                              var reqUploadSettings = {
                                url: "/api-arpis/Api.php?url=getDescuentoFuncCloudPromo",
                                method: "POST",
                                dataType: "json",
                                contentType: "application/json",
                                params: {
                                  urlConfigurada: respuestaValor,
                                  json: data,
                                },
                                headers: {
                                  accept: "application/json; charset=utf-8;",
                                },
                              };

                              logCupones("consultas", '[Datos de consulta : ] ' + JSON.stringify(reqUploadSettings)+ '', "funcionario")

                              console.log(
                                "DATOS A ENVIAR ENDPOINT - getDescuentoFuncCloudPromo: ",
                                reqUploadSettings
                              );

                              const response = await $http(reqUploadSettings);

                              /*
                              const requestData = reqUploadSettings.params.json;
                              
                              const response = {
                                status: 200,
                                data: {
                                  estado: "ok",
                                  msg: JSON.stringify({
                                    canal: requestData.canal,
                                    dni: requestData.dni,
                                    correo: requestData.correo,
                                    cupon: requestData.cupon,

                                    monto_venta: requestData.detalles.reduce(
                                      (total, item) => total + parseFloat(item.valor_venta || 0),
                                      0
                                    ),

                                    monto_saldo: 4000000,
                                    estado: "OK",
                                    mensaje: "Aplica descuento",
                                    prorrateo: false,

                                    monto_descuento_total: requestData.detalles.reduce(
                                      (total, item) => total + (parseFloat(item.valor_venta || 0) * 0.4),
                                      0
                                    ),

                                    porcentaje_descuento_final: 40,

                                    detalles: requestData.detalles.map(item => ({
                                      alu: item.alu,
                                      valor_venta: parseFloat(item.valor_venta),
                                      valor_descuento: parseFloat(item.valor_venta) * 0.4,
                                      porcentaje_descuento: 40
                                    }))
                                  })
                                }
                              };
                              */
                                
                              console.log(
                                "respuesta cloudpromo - ENDPOINT VALIDACIÓN"
                              );
                              console.log(response);
                              if (response.status == 200) {
                                if (response.data.estado == "ok") {
                                  var respuesta = response.data.msg;
                                  console.log(respuesta);
                                  const json = JSON.parse(respuesta);
                                  if (!respuesta) {
                                    Toast.Error(
                                      "Validación de Cupones",
                                      "Error no controlado. Comuníquese con Soporte.",
                                      0,
                                      true
                                    );
                                    sessionStorage.setItem("AplicandoDescuento", false);
                                    $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                    deferred.reject();
                                  }

                                  logCupones("consultas", '[Respuesta del endpoint : ] ' + JSON.stringify(json) + '', "funcionario");

                                  if (json.estado == "NOK") {
                                    //if (false) {
                                    console.log("hay un error");
                                    var errors = json.mensaje;
                                    var saldo = json.monto_saldo;
                                    console.log("ERRORES: ", errors);

                                    if (!errors) {
                                      sessionStorage.setItem("AplicandoDescuento", false);
                                      $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 
                                      Toast.Error(
                                        "Validación de Cupones",
                                        "Error no controlado. Comuníquese con Soporte.",
                                        0,
                                        true
                                      );
                                      deferred.reject();
                                      return;
                                    }

                                    if (errors?.includes(`asociado ${rut_cp}`)) {
                                      var modalOptions555 = {
                                        closeButtonText: "Cerrar",
                                        headerText: "Error Validación de Cupones",
                                        bodyText1: errors.replace(
                                          "se encuentra desactivado",
                                          "no se encuentra activo."
                                        ),
                                        bodyText2: "",
                                      };
                                      setTimeout(function () {
                                        waitingDialog.hide();
                                      }, 0);
                                      sessionStorage.setItem("AplicandoDescuento", false);
                                      $timeout(function() {
                                          $(".modal").remove();
                                          $(".modal-backdrop").remove();
                                      }, 200); 

                                      Toast.Error("Error Validación de Cupones", errors.replace(
                                          "se encuentra desactivado",
                                          "no se encuentra activo."
                                        ))
                                      alertService
                                        .showModal({}, modalOptions555)
                                        .then(function (result) {
                                          deferred.reject();
                                        });
                                    } else if (errors?.includes("desactivado")) {
                                      var modalOptions555 = {
                                        closeButtonText: "Cerrar",
                                        headerText: "Error Validación de Cupones",
                                        bodyText1: errors.replace(
                                          "se encuentra desactivado",
                                          "ya fue utilizado con anterioridad. Por favor utilice otro cupón."
                                        ),
                                        bodyText2: "",
                                      };
                                      sessionStorage.setItem("AplicandoDescuento", false);
                                      $timeout(function() {
                                          $(".modal").remove();
                                          $(".modal-backdrop").remove();
                                      }, 200); 
                                      Toast.Error("Error Validación de Cupones", errors.replace(
                                          "se encuentra desactivado",
                                          "ya fue utilizado con anterioridad. Por favor utilice otro cupón."
                                        ))
                                      setTimeout(function () {
                                        waitingDialog.hide();
                                      }, 0);
                                      alertService
                                        .showModal({}, modalOptions555)
                                        .then(function (result) {
                                          deferred.reject();
                                        });
                                    } else if (
                                      errors?.includes(
                                        "Campo 'cupon': size must be between 32 and 32"
                                      )
                                    ) {
                                      var modalOptions555 = {
                                        closeButtonText: "Cerrar",
                                        headerText: "Error Validación de Cupones",
                                        bodyText1: "Cupón no válido",
                                        bodyText2: "",
                                      };
                                      sessionStorage.setItem("AplicandoDescuento", false);
                                      $timeout(function() {
                                          $(".modal").remove();
                                          $(".modal-backdrop").remove();
                                      }, 200); 

                                      Toast.Error("Error Validación de Cupones", "Cupón no válido");
                                      setTimeout(function () {
                                        waitingDialog.hide();
                                      }, 0);
                                      alertService
                                        .showModal({}, modalOptions555)
                                        .then(function (result) {
                                          deferred.reject();
                                        });
                                    } else if (
                                      errors?.includes(
                                        "Asociado posee un saldo menor"
                                      )
                                    ) {
                                      var modalOptions555 = {
                                        closeButtonText: "Cerrar",
                                        headerText: "Error Validación de Cupones",
                                        bodyText1:
                                          "Asociado posee un saldo menor al que desea ocupar, su saldo actual es de: $" +
                                          saldo.toFixed(2),
                                        bodyText2: "",
                                      };
                                      sessionStorage.setItem("AplicandoDescuento", false);
                                      $timeout(function() {
                                          $(".modal").remove();
                                          $(".modal-backdrop").remove();
                                      }, 200); 

                                      Toast.Error("Error Validación de Cupones", "Asociado posee un saldo menor al que desea ocupar, su saldo actual es de: $" +
                                          saldo.toFixed(2));
                                      setTimeout(function () {
                                        waitingDialog.hide();
                                      }, 0);
                                      alertService
                                        .showModal({}, modalOptions555)
                                        .then(function (result) {
                                          deferred.reject();
                                        });
                                    } else {
                                      var modalOptions555 = {
                                        closeButtonText: "Cerrar",
                                        headerText: "Error Validación de Cupones",
                                        bodyText1: errors,
                                        bodyText2: "",
                                      };
                                      sessionStorage.setItem("AplicandoDescuento", false);
                                      $timeout(function() {
                                        $(".modal").remove();
                                        $(".modal-backdrop").remove();
                                    }, 200); 

                                    Toast.Error("Error Validación de Cupones", errors)
                                      setTimeout(function () {
                                        waitingDialog.hide();
                                      }, 0);
                                      alertService
                                        .showModal({}, modalOptions555)
                                        .then(function (result) {
                                          deferred.reject();
                                        });
                                    }
                                  } else {
                                    let currentIndex = -1;
                                    let updatedItems = [];

                                    var data2 = await ModelService.get("Document", {
                                      sid: documentSid,
                                      cols: "*,item.*,coupon.*,discount.*,item.discount.*",
                                    })

                                    thisDocument2 = data2[0];

                                    var descuentosPrism = [];
                                    for (var item of thisDocument2.items){
                                      if(item.item_type == 1){
                                        for(var descuento of item.discounts){
                                          if(descuento.origin_application == "RPS" && descuento.disc_reason != "PUT_MANUAL_ITEM" && descuento.disc_reason != "DCTOFUNCIONARIO"){
                                            descuentosPrism.push(descuento);
                                          }
                                        }
                                      }
                                    }
                                    
                                    // 1️⃣ Procesar cada ítem en secuencia (uno tras otro)
                                    thisDocument.items
                                      .reduce((previousPromise, originalItem) => {
                                        return previousPromise.then(() => {

                                          currentIndex++;

                                          if(originalItem.item_type == 1){
                                            let reqSettingsItem = {
                                            url: "/api-arpis/Api.php?url=getDocumentItemPorSid",
                                            method: "POST",
                                            dataType: "json",
                                            contentType: "application/json",
                                            params: { sid: originalItem.sid },
                                            headers: { accept: "application/json; charset=utf-8;" },
                                          };
                                    
                                          return $http(reqSettingsItem)
                                            .then((response) => {
                                              let currentInfoItemFromApi = response.data[0];
                                    
                                              const matchingResponseItem = json.detalles.find(
                                                (responseItem) => responseItem.alu === originalItem.alu
                                              );
                                    
                                              if (!matchingResponseItem) {
                                                console.warn(`⚠️ No matching response item found for ${originalItem.alu}`);
                                                return Promise.resolve();
                                              }
                                    
                                              console.group(`🔄 Modificando item ${originalItem.alu}`);

                                              var incrementedRowVersion = "";
                                              if(currentInfoItemFromApi){
                                                incrementedRowVersion = currentInfoItemFromApi.ROW_VERSION;
                                              }else{
                                                incrementedRowVersion = 0;
                                              }
                                    
                                              
                                              const requestUrl = `${originalItem.link}?filter=row_version,ge,${incrementedRowVersion}`;

                                    
                                              let dataToSend = {
                                                ...(originalItem.row_version === 1 && {
                                                  price: matchingResponseItem.valor_venta,
                                                }),
                                                commission4_amount:
                                                  matchingResponseItem.valor_descuento / originalItem.quantity,
                                                commission5_amount: matchingResponseItem.porcentaje_descuento,
                                                manual_disc_value:
                                                  (matchingResponseItem.valor_venta - matchingResponseItem.valor_descuento) /
                                                  originalItem.quantity,
                                                manual_disc_type: 0,
                                                manual_disc_reason: "DCTOFUNCIONARIO",
                                                //manual_disc_pos : (currentInfoItemFromApi.DISC_POS + 1)
                                              };
                                    
                                              console.log(`📤 Datos enviados para ${originalItem.alu}:`, dataToSend);
                                    
                                              return $http({
                                                url: requestUrl,
                                                method: "PUT",
                                                dataType: "json",
                                                data: [dataToSend],
                                                headers: { accept: "text/json; charset=utf-8;" },
                                              }).then(() => {
                                                updatedItems.push(originalItem.sid);
                                                console.log(`✅ Item ${originalItem.alu} actualizado`);
                                              });
                                            })
                                            .catch((error) => {
                                              console.error(`❌ Error en item ${originalItem.alu}:`, error);
                                            })
                                            .finally(() => {
                                              console.groupEnd();
                                            });
                                          }
                                    
                                          
                                        });
                                      }, Promise.resolve()) // Comenzamos con una promesa resuelta para encadenar
                                      .then(() => {
                                        console.log("🎉 Todos los items han sido actualizados. Procediendo con updateDocItem");
                                    
                                        // 2️⃣ Ejecutar updateDocItem en secuencia después de todos los `PUT`
                                        return updatedItems.reduce((prevPromise, sid) => {
                                          return prevPromise.then(() => {
                                            let reqUpdateDocItem = {
                                              url: "/api-arpis/Api.php?url=updateDocItem",
                                              method: "POST",
                                              dataType: "json",
                                              contentType: "application/json",
                                              params: { note5: json.cupon, sid: sid },
                                              headers: { accept: "application/json; charset=utf-8;" },
                                            };
                                    
                                            return $http(reqUpdateDocItem)
                                              .then((docUpdateResponse) => {
                                                console.log(`✅ updateDocItem ejecutado correctamente para SID: ${sid}`, docUpdateResponse);
                                              })
                                              .catch((error) => {
                                                console.error(`❌ Error en updateDocItem para SID: ${sid}`, error);
                                              });
                                          });
                                        }, Promise.resolve()); // Comenzamos con una promesa resuelta
                                      })
                                      .then(async () => {
                                        if(descuentosPrism.length > 0){
                                          var reqSettings = {
                                            url: "/api-arpis/Api.php?url=setItemDiscountPrismFunc",
                                            method: "POST",
                                            dataType: "json",
                                            contentType: 'application/json',
                                            data: JSON.stringify({ descuentos: descuentosPrism, sid: documentSid }),
                                            headers: {
                                              "accept": "application/json; charset=utf-8;",
                                              "Access-Control-Allow-Origin": "*"
                                            }
                                          };

                                          console.log(`📤 Enviando lista de descuentos:`, descuentosPrism);
                                          await $http(reqSettings);
                                        }
                                        console.log("Todos los updateDocItem han sido ejecutados correctamente.");
                                        sessionStorage.setItem("AplicandoDescuento", false);
                                        $timeout(function() {
                                            $(".modal").remove();
                                            $(".modal-backdrop").remove();
                                        }, 200); 
                                        Toast.Success(
                                          "Validación de Cupones",
                                          "El cupon de funcionario se ha aplicado correctamente",
                                          0,
                                          true
                                        );

                                        // // Mueve el reload aquí, asegurando que todo termine antes
                                        // setTimeout(() => {
                                        //   location.reload();
                                        // }, 1000); // Opcional: un pequeño delay para asegurar que los datos se reflejen
                                        
                                        deferred.resolve();
                                      })
                                      .catch((error) => {
                                        // If any of the updates fail, this will be triggered
                                        console.error(
                                          "Error in sequential update process: ",
                                          error
                                        );

                                        const dataError = error?.data[0];

                                        const msgTitile = "Validación de Cupones";
                                        const msgGenerico = "Error no controlado. Comuníquese con Soporte.";
                                        const msgPermisoUsuario = "El usuario con el que ingreso a PRISM, no cuenta con permisos para aplicar descuentos. Favor comuníquese con soporte."

                                        if(dataError?.httpcode == 409 && dataError?.permissions == "GiveItemDiscount"){
                                          Toast.Error(
                                            msgTitile,
                                            msgPermisoUsuario,
                                            0,
                                            true
                                          );
                                        }else{

                                          Toast.Error(
                                            msgTitile,
                                            msgGenerico,
                                            0,
                                            true
                                          );
                                        }
                                        sessionStorage.setItem("AplicandoDescuento", false);
                                        $timeout(function() {
                                            $(".modal").remove();
                                            $(".modal-backdrop").remove();
                                        }, 200); 
                                        deferred.reject();
                                      })
                                      
                                      if (
                                        currentIndex + 1 ==
                                        thisDocument.items.length
                                      ) {
                                        sessionStorage.setItem("AplicandoDescuento", false);
                                        $timeout(function() {
                                            $(".modal").remove();
                                            $(".modal-backdrop").remove();
                                        }, 200); 
                                        deferred.resolve();
                                      }

                                      return deferred.promise; // 🔥 Asegura que el flujo padre espere correctamente
                                  }
                                } else {
                                  Toast.Error(
                                    "Validación de Cupones",
                                    response.data[0].errormsg,
                                    0,
                                    true
                                  );
                                }
                                sessionStorage.setItem("AplicandoDescuento", false);
                                $timeout(function() {
                                    $(".modal").remove();
                                    $(".modal-backdrop").remove();
                                }, 200); 
                                deferred.reject();
                              } else {
                                Toast.Error(
                                  "Validación de Cupones",
                                  response.data[0].errormsg,
                                  0,
                                  true
                                );
                                sessionStorage.setItem("AplicandoDescuento", false);
                                $timeout(function() {
                                    $(".modal").remove();
                                    $(".modal-backdrop").remove();
                                }, 200); 
                                deferred.reject();
                              }
                                
                                
                            } else {
                              Toast.Error(
                                "Error Obtención Configuración",
                                "Falta configuración asociada a cupones",
                                0,
                                true
                              );
                              sessionStorage.setItem("AplicandoDescuento", false);
                              $timeout(function() {
                                  $(".modal").remove();
                                  $(".modal-backdrop").remove();
                              }, 200); 
                              deferred.reject();
                            }
                          }catch(err){
                            console.log(err);
                          }
                          

                          
                        } else {
                          if(elemento.coupon_code.substring(0, 5) == "FUNC_" && elemento.coupon_code.length < 37){
                            Toast.Error(
                              "Validación de Cupones", "Largo del cupon invalido"
                            );
                            deferred.reject();
                          }
                          contador = contador + 1;
                        }
                      };

                      console.log("CONTADOR: ", contador);
                      console.log("CUPONES LENGTH: ", cupones.length);
                      if (contador == cupones.length) {
                        sessionStorage.setItem("AplicandoDescuento", false);
                        $timeout(function() {
                            $(".modal").remove();
                            $(".modal-backdrop").remove();
                        }, 200); 
                        deferred.resolve();
                      }
                    }

                    await procesarCupones();
                    if(cupounsNoFunc.length ==  0){
                      await procesarCuponesFunc();
                    }
                }
              }  
            }
          } else {
            sessionStorage.setItem("AplicandoDescuento", false);
            $timeout(function() {
                      $(".modal").remove();
                      $(".modal-backdrop").remove();
                  }, 200); 
            deferred.resolve();
          }
        });
      }

      obtenerDocumentoYProcesar(documentSid);
    }

    

    return deferred.promise;
  }
);

//ButtonHooksManager.addHandler(["before_posTenderTake", "before_posTenderGive"],
ButtonHooksManager.addHandler(
  ["before_navPosTenderPrintUpdate"],
  async function (
    $q,
    $log,
    ModelService,
    $http,
    Toast,
    PosFlagControlMain,
    DocumentPersistedData,
    alertService,
    $rootScope,
    $state,
    loginProvider,
    ExternalDataService,
    modalNCReqInfService
  ) {
    var deferred = $q.defer();
    var documentSid = DocumentPersistedData.DocumentInformation.Sid;
    console.log("Validando cupon cloudpromo");
    console.log($rootScope)

    function logCupones(condicion, msg, tipo){
      var reqSettings = {
        url: "/api-arpis/Api.php?url=logCupones",
        method: "POST",
        dataType: "json",
        contentType: 'application/json',
        params: {
            "condicion": condicion,
            "msg": msg,
            "tipo": tipo,
        },
        headers: {
            "accept": "application/json; charset=utf-8;",
            "Access-Control-Allow-Origin": "*"
        }
      };
                    
      $http(reqSettings);
    }

    async function facturar() {
      var NroCopia=1;

      console.log("INICIO CONFIGFE")

      var errorCupones = false;
      scope = ExternalDataService.scope; 

        switch(scope.document.pos_flag1.substring(0,2))
        {
          case "33": DocType='33';
                        blnNotificar=true;
                
                        break;
          case "39":     DocType='39';
                        blnNotificar=true;
                
                        break;
          case "61":     DocType='61';
                        blnNotificar=true;
                        
                        break;
          case "00": 	
            DocType='00';
            blnNotificar=false;

            break;
          case "01": 		DocType='01';
                          blnNotificar=false;
                          break;
        }



        function getCurrentFormattedDate() {
          const now = new Date();
          const year = now.getFullYear();
          const month = String(now.getMonth() + 1).padStart(2, '0'); // Meses van de 0 a 11
          const day = String(now.getDate()).padStart(2, '0');
          const hours = String(now.getHours()).padStart(2, '0');
          const minutes = String(now.getMinutes()).padStart(2, '0');
          const seconds = String(now.getSeconds()).padStart(2, '0');

          return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
        }
        
        function updateInvoice(scope, $q, Folio, Comment1, Comment2, status, TED, URLPDF)
        {
          console.log("dentro de facturacion");
          var deferred = $q.defer();
          var promise = deferred.promise;
          
          ModelService.get('Document', { sid: scope.document.sid })
          .then(function(invoiceDoc)
          {
            scope.document = invoiceDoc[0];
            var fecha = getCurrentFormattedDate();

            scope.document.created_datetime = fecha;
            if (Comment1 != "")
            {
              if (scope.document.comment1=='')
                scope.document.comment1 = Comment1;
            }
              
            if (Comment2 != "")
              scope.document.comment2 = 'RP';
              //scope.document.comment2 = Comment2;
            if (Folio != "")
            {
              scope.document.tracking_number = Folio;
              scope.document.fiscal_document_number = Folio;
            }
            if (status != "")
              scope.document.status = status;
            if (TED != "")
              scope.document.udf_clob1 = TED;
            
            scope.document.save().then(function(data)
            {
              deferred.resolve(true);
            });
          }, function(){deferred.reject('');
          });
          
          return promise;
                
          }
          
            function SearchInfoOriginalDocument(scope,$q,invc_sid){
              var deferredOD = $q.defer();
              var promiseOD= deferredOD.promise;
              var headers;
              var incluirColCentral;
              if (scope.prefs.centrals_returns_enabled) {
                headers = {'Centrals-Mode': 'Primary'};
                incluirColCentral=',from_centrals';
              }
              $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Buscando Info Doc Original en PRISM");

              ModelService.get('Document', { 
                cols:'tracking_number,POS_flag1,CREATED_DATETIME,store_code,workstation_number'+ incluirColCentral ,
                filter: 'sid,eq,'+invc_sid
              }, headers).then(function(invoiceDocOD){
                if (invoiceDocOD.length==0)
                {
                  $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - No encontro Info Doc Original SID:" + invc_sid);

                  deferredOD.reject('Error buscando el documento original de la Nota de Cr\u00E9dito. No se encontro');
                  
                }
                else
                {
                  var invcOriginal = invoiceDocOD[0];
                  var TipoDocOrig=invcOriginal.pos_flag1.substring(0,2);
                  $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Encontro Info Doc Original SID:" + invc_sid + ", Tipo Doc Orig:" + TipoDocOrig +  ", Tienda:" + invcOriginal.store_code + ", Folio:" + invcOriginal.tracking_number +  ", Fecha:" + invcOriginal.created_datetime);
                  var dateSinHora= invcOriginal.created_datetime.replace('T',' ').split(' ')[0];
                  $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - fecha sin hora:" + dateSinHora);
                  //var dateDoc = new Date(dateSinHora);

                  //dateDoc = new Date(dateSinHora.split('/')[2]+'-'+dateSinHora.split('/')[1]+'-'+dateSinHora.split('/')[0]);

                  //var dateDocFormated= dateDoc.getFullYear() +'-' + (dateDoc.getMonth()+1).toString().padStart(2, "0") +'-' + dateDoc.getDate().toString().padStart(2, "0");
                  var dateDocFormated="";
                  var dateDocFormatedV9="";
                  var caractersplit="";
                  if (dateSinHora.indexOf("-")>0)//Hora com -
                    caractersplit="-";
                  else
                    caractersplit="/";

                  
                  if (dateSinHora.split(caractersplit)[2].length==4)//la fecha viene con el año al final
                  {
                    if(dateSinHora.split(caractersplit)[1].padStart(2, "0") <= 12 ){
                      dateDocFormated= dateSinHora.split(caractersplit)[2] +'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'-' + dateSinHora.split(caractersplit)[0].padStart(2, "0");
                      dateDocFormatedV9= dateSinHora.split(caractersplit)[0].padStart(2, "0")  +'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'/' + dateSinHora.split(caractersplit)[2];
                    }else{
                      dateDocFormated= dateSinHora.split(caractersplit)[2]  +'-' + dateSinHora.split(caractersplit)[0].padStart(2, "0")+'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
                      dateDocFormatedV9= dateSinHora.split(caractersplit)[0].padStart(2, "0")   +'/' + dateSinHora.split(caractersplit)[2]+'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
                    
                    }
                  }
                  else
                  {
                    if(dateSinHora.split(caractersplit)[1].padStart(2, "0") <= 12){
                    
                      dateDocFormated= dateSinHora.split(caractersplit)[0] +'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'-' + dateSinHora.split('-')[2].padStart(2, "0");
                      dateDocFormatedV9= dateSinHora.split(caractersplit)[2].padStart(2, "0")  +'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0") +'/' + dateSinHora.split('-')[0];
                    }else{
                      dateDocFormated= dateSinHora.split(caractersplit)[0]  +'-' + dateSinHora.split('-')[2].padStart(2, "0")+'-' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
                      dateDocFormatedV9= dateSinHora.split(caractersplit)[2].padStart(2, "0")   +'/' + dateSinHora.split('-')[0]+'/' + dateSinHora.split(caractersplit)[1].padStart(2, "0");
                    }	
                  }

                    
                  
                  
                  

                  $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Despues de Formatear fecha:" + dateDocFormated);
                  //var dateDocFormatedV9= (dateDoc.getMonth()+1).toString().padStart(2, "0")  +'/' + dateDoc.getDate().toString().padStart(2, "0") + '/' + dateDoc.getFullYear();

                  

                  //var result = TipoDocOrig+String.fromCharCode(165)+invcOriginal.tracking_number+String.fromCharCode(165)+dateDocFormated+String.fromCharCode(165)+invcOriginal.pos_flag1+String.fromCharCode(165)+invcOriginal.store_code+String.fromCharCode(165)+invcOriginal.workstation_number+String.fromCharCode(165)+dateDocFormatedV9; 
                  var result = TipoDocOrig+";"+invcOriginal.tracking_number+";"+dateDocFormated+";"+invcOriginal.pos_flag1+";"+invcOriginal.store_code+";"+invcOriginal.workstation_number+";"+dateDocFormatedV9;
                  deferredOD.resolve(result);
                }
              },function(){deferredOD.reject('Error buscando el documento original de la Nota de Cr\u00E9dito');});

            return promiseOD;
            }

              function ValidateIfReqInfoDocOriginal(scope,$q,DocType){
            var deferredIDO= $q.defer();
            var promiseIDO= deferredIDO.promise;

            if (DocType=='01') //VERIFICAR SI TIENE INFO DEL DOC ORIGINAL
            {
              
              if (scope.document.ref_sale_sid == "")
              {
                if (scope.document.comment1!='')//ES UNA DEVOLUCION DE IRS
                {
                  //REF;39 BOLETA ELECT;2884667;1;121;18/07/2023;MPOnline
                  Comment1=scope.document.comment1;
                  //39;546;2023-07-18;39 BOLETA ELECT;;;07/18/2023
                  var fechaFormatoAnoMesDia= Comment1.split(';')[5].split('/')[2] + '-' + Comment1.split(';')[5].split('/')[1]  + '-' + Comment1.split(';')[5].split('/')[0] 
                  deferredIDO.resolve(Comment1.split(';')[1].substring(0,2)+ ";"+ Comment1.split(';')[2]+ ";"+fechaFormatoAnoMesDia+ ";"+ Comment1.split(';')[1]+ ";"+Comment1.split(';')[4]+ ";"+Comment1.split(';')[3]+ ";"+Comment1.split(';')[5]);
                }
                else//NO ES UNA DEVOLUCION DE IRS
                {
                    var modalOptions = {
                    closeButtonText: 'Cancelar',
                    actionButtonText: 'Continuar',
                    headerText: 'Solicitud de informaci\u00F3n adicional Nota de Cr\u00E9dito',
                    bodyText1: 'Esta Nota de Cr\u00E9dito no posee los datos de la Factura Original. Por favor complete los siguientes datos. ' 
                  };
                  
                  modalNCReqInfService.showModal({}, modalOptions)
                  .then(function (resultContinuar) {
                    if (resultContinuar.split(';')[0]=="Si") 
                    {
                      var dateDocOrig = new Date(resultContinuar.split(';')[3]);
                      var dateDocFormated= dateDocOrig.getFullYear() +'-' + (dateDocOrig.getMonth()+1).toString().padStart(2, "0") +'-' + dateDocOrig.getDate().toString().padStart(2, "0");
                      var dateDocFormatedV9= (dateDocOrig.getMonth()+1).toString().padStart(2, "0")  +'/' + dateDocOrig.getDate().toString().padStart(2, "0") + '/' + dateDocOrig.getFullYear();
                      
                      //39;546;2023-07-18;39 BOLETA ELECT;;;07/18/2023
                      infoFCOriginalNC =  resultContinuar.split(';')[2].substring(0,2)+";"+resultContinuar.split(';')[1]+";"+dateDocFormated+";"+resultContinuar.split(';')[2]+";"+";"+";"+dateDocFormatedV9; 
                      Comment1 = "REF:" + resultContinuar.split(';')[2] + ";"+resultContinuar.split(';')[1] + ";;;" + dateDocFormatedV9;
                      deferredIDO.resolve(infoFCOriginalNC);
                    }
                    else
                    {
                      deferredIDO.reject("No");
                    }
                  });
                }
                
                
              }
              else
              {
                  SearchInfoOriginalDocument(scope,$q, scope.document.ref_sale_sid)
                .then(function(dataReturn){
                  //Comment1 ="REF:" + dataReturn.split(String.fromCharCode(165))[3] + ";"+dataReturn.split(String.fromCharCode(165))[1] + ";" + dataReturn.split(String.fromCharCode(165))[5] + ";" + dataReturn.split(String.fromCharCode(165))[4] + ";" + dataReturn.split(String.fromCharCode(165))[6];
                  //Comment1 ="REF:39 BOLETA ELECT;1028;1;001;16/02/2023
                  Comment1 ="REF:" + dataReturn.split(';')[3] + ";"+dataReturn.split(';')[1] + ";" + dataReturn.split(';')[5] + ";" + dataReturn.split(';')[4] + ";" + dataReturn.split(';')[6];
                  deferredIDO.resolve(dataReturn); //"39;1028;16-02-2023;39 BOLETA ELECT;001;1;16/02/2023"
                    

                })
                .catch(function(err){
                  deferredIDO.reject(err);
                  
                  
                });
              }
              
              
            }
            else
              deferredIDO.resolve("");
            
            return promiseIDO;
              }
          
        
        //alert('Tipo Documento: ' + scope.document.pos_flag1);
        //Toast.Success('Facturación Electrónica', scope.document.pos_flag1 + ' generada exitosamente: ');
        //Toast.Error('Facturación Electrónica','No se pudo actualizar el documento en PRISM con la información Fiscal.');
        
        if (blnNotificar == true)
        {
          
          ValidateIfReqInfoDocOriginal(scope,$q,DocType)
          .then(function(dataReturn) {
            
            var dataDevolucion = dataReturn;
            ModelService.get('Customization', { 
                  filter:'name,eq,EniacProxy_SAMCL',
                  cols:'configuration' 
                }).then(function(config){
                  if (config.length>0)
                  {
                    FEGeneralConfig = config[0].configuration;
                    var custom = angular.fromJson(FEGeneralConfig);
                    var strRUT = custom.RUTEMPRESA_FISCAL;
                    var strURL = custom.URL_ARPIS_FE;
                    var strACTECO = custom.ACTECO;
                    var strRznSocial = custom.RZNSOCIAL;
                    var strGiroEmisor = custom.GIROEMISOR;
                    var strURLARPIS_LINKPDF = custom.URL_ARPIS_LINKPDF;
                    var strUSER_LINKPDF = custom.USUARIO_LINKPDF;
                    var strPWD_LINKPDF = custom.PWD_LINKPDF;
                    var reqValidateFoliosRest = {
                      url: "/v1/rest/CALLCREATEFE",
                      method: "POST",
                      dataType: "json",
                      data: {"TipoDoc":DocType, "RUT":strRUT, "SID":scope.document.sid, "URL_ARPIS":strURL, "auth-session":sessionStorage.getItem("PRISMAUTH"),
                      "ACTECO":strACTECO, "RZNSOCIAL":strRznSocial, "GIROEMISOR":strGiroEmisor, "COMMENT1":dataReturn, "URL_ARPIS_LINKPDF":strURLARPIS_LINKPDF,
                      "USER_LINKPDF":strUSER_LINKPDF,  "PASSWORD_LINKPDF":strPWD_LINKPDF },
                      headers: { "accept":"text/json; charset=ISO-8859-1;", "auth-session":sessionStorage.getItem("PRISMAUTH")}
                      };
                      
                      $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Lo que se envia como COMMENT1:" + dataReturn);

                      var blnContinuarFE = true;
                      $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Enviando a Crear Documento Electronico");

                      waitingDialog.show('Iniciando Proceso de Notificaci\u00F3n de  Documento Electr\u00F3nico');

                      $http(reqValidateFoliosRest).then(function(responseValFacElec)
                      {
                        
                        $log.log( new Date().getHours()+ ':' + new Date().getMinutes() + ":" + new Date().getSeconds() + " - Proceso de validacion respondio");
                        
                        if (responseValFacElec.status == 200) 
                        {
                          var dataResponseValFacElec = responseValFacElec.data;
                          var respStatus = dataResponseValFacElec.split(String.fromCharCode(165))[0].split(':')[1];
                          
                          if (respStatus == "0")
                          {
                            var FolioNo = dataResponseValFacElec.split(String.fromCharCode(165))[1].split(':')[1];
                            var Comment2 = dataResponseValFacElec.split(String.fromCharCode(165))[2].split(':')[1];
                            var URLPDF = "";
                            try
                            {
                              URLPDF = dataResponseValFacElec.split(String.fromCharCode(165))[3].replace("URLPDF:","").replaceAll("'","");
                            }
                            catch {}
                            if (DocType=='61')
                              var Comment1 = dataResponseValFacElec.split(String.fromCharCode(165))[4].split(':')[1];
                            var TED = "";
                            try
                            {
                              TED = dataResponseValFacElec.substring(dataResponseValFacElec.indexOf("TED:")+4);
                            }
                            catch {}
                            // Update fields PRISM
                            updateInvoice(scope, $q, FolioNo, Comment1, Comment2, "", TED,URLPDF)
                            .then(function(resultUpdate)
                            {
                              if (resultUpdate === true)
                              {
                                //$(".modal").remove();
                                //$(".modal-backdrop").remove();
                                setTimeout(function () { waitingDialog.hide(); }, 0);
                                

                                if (DocType=='61')
                                  Toast.Success('Nota de Credito Generada y Firmada Exitosamente. Numero de Folio: ' + FolioNo);
                                if (DocType=='33')
                                  Toast.Success('Factura Generada y Firmada Exitosamente. Numero de Folio: ' + FolioNo);
                                if (DocType=='39')
                                  Toast.Success('Boleta Generada y Firmada Exitosamente. Numero de Folio: ' + FolioNo);
                                
                                deferred.resolve();
                                  //PrintersService.Print(Impresora, FolioNo,NroCopia, true, 'document', scope.document.sid,DisenoImp).then(function(data){
                                  //$log.log('Impresion realizada');                                                            
                                  //deferred.resolve();
                                    
                                  //}).catch(function(err){
                                  //	$log.log(err);
                                  //	Toast.Error('Error al imprimir');
                                    //deferred.resolve();
                                  
                                  //});


                                //deferred.resolve();
                              }
                              else
                              {
                                var Error1 = '';
                                var Error2 = '';
                                setTimeout(function () { waitingDialog.hide(); }, 0);

                                try {
                                  Error1 = 'Falla en actualizacion del Folio';
                                  Error2 = '';
                                } catch (error) {}
                                
                                var modalOptions = {
                                  closeButtonText: 'Cerrar',
                                  headerText: 'Error',
                                  bodyText1: Error1,
                                  bodyText2: Error2
                                };
                                alertService.showModal({}, modalOptions)
                                .then(function(result) {
                                  $(".modal").remove();
                                  $(".modal-backdrop").remove();
                                  deferred.reject();
                                });
                              }
                            })
                            .catch(function(err) {
                              setTimeout(function () { waitingDialog.hide(); }, 0);
                              var modalOptions555 = {
                                closeButtonText: 'Cerrar',
                                headerText: 'Error',
                                bodyText1: 'Error: ' + err,
                                bodyText2: ''
                              };
                              
                              alertService.showModal({}, modalOptions555)
                              .then(function(result) {
                                $(".modal").remove();
                                $(".modal-backdrop").remove();
                                deferred.reject();
                              });
                            });
                            
                          }
                        
                          else
                          {
                            setTimeout(function () { waitingDialog.hide(); }, 0);
                            var msgStatus = dataResponseValFacElec.split(String.fromCharCode(165))[1].split(':')[1];
                            if (msgStatus.lastIndexOf("re-imprimir")>0) 
                            {
                                                          
                                deferred.resolve();
                                Toast.Warning('Documento.', 'Status: ' + respStatus + ', Mensaje: ' + msgStatus);
                                
                            }
                            else{
                              Toast.Error('No se pudo generar la Factura Electronica.', 'Status: ' + respStatus + ', Mensaje: ' + msgStatus);
                              deferred.reject();
                            }
                          }
                        }
                        else									
                        {
                          setTimeout(function () { waitingDialog.hide(); }, 0);
                          Toast.Error('Comunicación','Error de comunicación con el EniacProxyApp: Estatus ' + responseValFacElec.status + ", " + responseValFacElec.statusText);
                          deferred.reject();
                        }
                        },  function(errorLogin)
                        {
                          setTimeout(function () { waitingDialog.hide(); }, 0);
                          if (errorLogin.status=="555")//ERROR DEL PROXYAPP
                          {    
                            Toast.Error('Comunicación','Error 555 de comunicación con el EniacProxyApp.');
                            deferred.reject();
                          }
                          else if (errorLogin.status=="501")//ERROR DEL PROXYAPP
                          {
                            Toast.Error('Comunicación',' No hay comunicación con la aplicación EniacProxyApp. Por favor cierre el PRISM Proxy y la aplicación EniacProxyApp y vuelva a iniciar.');
                            deferred.reject();
                          }
                          else
                          {		
                            Toast.Error('Comunicación',"ERROR: " + errorLogin.statusTex);
                            deferred.reject();
                          }
                        })
                        .catch(function(err){
                          Toast.Error('Comunicación',"ERROR: " + err.statusTex);
                          deferred.reject();
                        });
                            
                    }
                    else
                    {
                      Toast.Error('Configuracion','Error: no se ha encontrado el RUT fiscal dentro de la customizacion de PRISM.');
                      deferred.reject();
                    }
                  });
        
        });
        }
        else
        {
          console.log("Antes del llamado para cambiar fecha");
          ModelService.get('Document', { sid: scope.document.sid })
          .then(function(invoiceDoc)
          {
            scope.document = invoiceDoc[0];
            var fecha = getCurrentFormattedDate();

            scope.document.created_datetime = fecha;
            console.log("Dentro del llamado");
            
            scope.document.save().then(function(data)
            {
              console.log("Despues del llamado")
              deferred.resolve(true);
            });
          }, function(){deferred.reject('');
          });

        }

        return deferred.promise;
    }

    async function compararTotalesDocumento(){
      if (sessionStorage.getItem('PFCONTROL_POSFGLAG1') != '01 DEVOLUCIÓN') {
        var reqSettings = {
          url: "/api-arpis/Api.php?url=compararTotalesDocumento",
          method: "POST",
          dataType: "json",
          contentType: 'application/json',
          params: {
            "doc_sid": documentSid,
          },
          headers: {
            "accept": "application/json; charset=utf-8;",
            "Access-Control-Allow-Origin": "*"
          }
        };
        await $http(reqSettings).then(async function (result){
          var jsonrespuesta = angular.fromJson(result);
          var diferencias = jsonrespuesta.data.diferencias
          var datos = jsonrespuesta.data.datos;

          var logmsg = "[Consulta de diferencias] " +
            "DOC_SID: " + datos.SID + " | " +
            "TOTAL_DOC: " + datos.TRANSACTION_TOTAL_AMT + " | " +
            "TOTAL_ITEMS: " + datos.TOTAL_PRICE + " | " +
            "DIFERENCIA MONTO: " + datos.DIFF_TOTAL_AMT + " | " +
            "TOTAL_TAX_DOC: " + datos.TRANSACTION_TOTAL_TAX_AMT + " | " +
            "TOTAL_TAX_ITEMS: " + datos.TOTAL_TAX + " | " +
            "DIFERENCIA TAX: " + datos.DIFF_TOTAL_TAX_AMT;
          logCupones("consumos", logmsg, "funcionario");
          if(diferencias){
            Toast.Error("Error", "No se puede cerrar documento por diferencia en los montos, Por favor contactar a soporte");
            sessionStorage.setItem('cupones_estado', 'error');
            deferred.reject();
            return deferred.promise;
          }else{
            sessionStorage.setItem('cupones_estado', 'ok');
            deferred.resolve();
          }
          console.log(jsonrespuesta.data.datos);
          console.log(jsonrespuesta);
          
        })
      }else{
        sessionStorage.setItem('cupones_estado', 'ok');
      }
    }
     

    async function obtenerDocumentoYConsumir(documentSid) {
      await ModelService.get("Document", {
        sid: documentSid,
        cols: "*,item.*,coupon.*,discount.*",
      }).then(async function (data) {
        
        var thisDocument = data[0];
  
        console.log("documento info desde pagar o dar: ", thisDocument);
        // Create a Date object from the dateString
        var date = new Date();
  
        // CÁLCULO DE DESCUENTO TOTAL POR VALORES GUARDADOS DE ENDPOINT VALIDACIÓN EN ITEM
        const totalValuePercConsume = thisDocument.items.reduce(
          (sum, item) => sum + item.commission4_amount * item.quantity,
          0
        );
  
        const totalValuePercConsumeNoFunc = thisDocument.items.reduce(
          (sum, item) => sum + item.commission2_amount * item.quantity,
          0
        );
  
        const totalDiscPerc = thisDocument.items.reduce(
          (sum, item) => sum + item.commission5_amount,
          0
        );
  
        const totalDiscPercNoFunc = thisDocument.items.reduce(
          (sum, item) => sum + item.commission3_amount,
          0
        );
  
        let existError = false;
        console.log("---COMIENZA VALIDACIÓN PAGAR---");
        /*TODO - CAMBIAR CÓDIGO SEGÚN PAIS */
        if (!["102"].includes(thisDocument.pos_flag1.substring(0, 3))) {
          /*si es un documento de venta se consume cupon*/
          var cupones = thisDocument.coupons;
          
          console.log(cupones);
          if(cupones.length == 0){
            console.log("no tiene cupones");
            deferred.resolve();
          }else{
  
            const cupounsNoFunc = cupones.filter(
              (elemento) =>
                elemento.in_or_out == 1 &&
                elemento.coupon_code.substring(0, 8) == "NO_FUNC_"
            );
  
            async function consumirCuponesNoFunc(){
              if(cupounsNoFunc.length > 0){
                console.log("LISTA ITEMS: ", thisDocument.items);
              
                var rut_nofunc = "";
                const info1NoFunc = thisDocument.bt_info1.toUpperCase().split("-");
                rut_nofunc = info1NoFunc[0];
    
                console.log(cupounsNoFunc)
    
                const formattedNoFuncCodes = cupounsNoFunc.map((elemento) =>
                  elemento.coupon_code.replace("NO_FUNC_", "")
                );
    
                var reqSettingsConfiguracion = {
                  url: "/api-arpis/Api.php?url=getConfiguracion",
                  method: "POST",
                  dataType: "json",
                  contentType: "application/json",
                  params: {
                    opc: "HOSTNAME_PROMOCIONES",
                  },
                  headers: {
                    accept: "application/json; charset=utf-8;",
                    "Access-Control-Allow-Origin": "*",
                  },
                };
                const response = await $http(reqSettingsConfiguracion);
                var respuesta = response.data[0].ACTIVO;
                const respuestaValor = response.data[0].VALOR;
    
                if (respuesta == 1) {
                  var reqSettingsCupNoFunc = {
                    url: "/api-arpis/Api.php?url=getDatosCuponesNoFunc",
                    method: "POST",
                    dataType: "json",
                    contentType: 'application/json',
                    params: {
                        "sid": thisDocument.sid,
                    },
                    headers: {
                        "accept": "application/json; charset=utf-8;",
                        "Access-Control-Allow-Origin": "*"
                    }
                };
  
                  const respuestaDatos = await $http(reqSettingsCupNoFunc);
                  var responseData = respuestaDatos.data;
                  var jsonCredentials = angular.fromJson(responseData);
  
                  var data = {
                    tipo_transaccion: "VTA",
                    canal: "Prism",
                    ticket: jsonCredentials[0].NOTES_LOSTDOC,
                    fecha_transaccion: formatDate(date),
                    codigo_tienda: thisDocument.store_code,
                    nombre_tienda: thisDocument.store_name,
                    monto_venta: parseFloat((thisDocument.sale_total_amt).toFixed(2)),
                    monto_descuento_total: jsonCredentials[0].UDF4_FLOAT,
                    porcentaje_descuento_final: jsonCredentials[0].UDF5_FLOAT,
                    dni: rut_nofunc,
                    correo: thisDocument.bt_email.toLowerCase(),
                  };
    
                  var reqUploadSettings = {
                    url: "/api-arpis/Api.php?url=getConsumeCloudPromoNoFunc",
                    method: "POST",
                    dataType: "json",
                    contentType: "application/json",
                    params: {
                      urlConfigurada: respuestaValor,
                      json: data,
                    },
                    headers: {
                      accept: "application/json; charset=utf-8;",
                    },
                  };
    
                  console.log(
                    "DATOS A ENVIAR ENDPOINT - getConsumeCloudPromoNoFunc: ",
                    reqUploadSettings
                  );

                  logCupones("consumos", '[Datos a consumir : ] ' + JSON.stringify(reqUploadSettings)+ '', "nofunc");
    
                  const response = await $http(reqUploadSettings);
    
                  console.log("respuesta cloudpromo");
                  console.log(response);
                  if (response.status == 200) {
                    if (response.data.estado == "ok") {
                      var respuesta = response.data.msg;
                      console.log(respuesta);
                      const json = JSON.parse(respuesta);
                      if (!respuesta) {
                        Toast.Error(
                          "Validación de Cupones",
                          "Error no controlado. Comuníquese con Soporte.",
                          0,
                          true
                        );
                        existError = true;
                        deferred.reject();
                        return;
                      }

                      logCupones("consumos", '[Respuesta del endpoint : ] ' + JSON.stringify(json) + '', "nofunc");

                      if (json.estado == "NOK") {
                        //if (false) {
                        console.log("hay un error");
                        var errors = json.mensaje;
                        console.log("ERRORES: ", errors);
    
                        if (!errors) {
                          Toast.Error(
                            "Validación de Cupones",
                            "Error no controlado. Comuníquese con Soporte.",
                            0,
                            true
                          );
                          existError = true;
                          deferred.reject();
                          return;
                        }
    
                        var modalOptions555 = {
                          closeButtonText: "Cerrar",
                          headerText: "Error Validación de Cupones",
                          bodyText1: errors,
                          bodyText2: "",
                        };
                        setTimeout(function () {
                          waitingDialog.hide();
                        }, 0);
                        alertService
                          .showModal({}, modalOptions555)
                          .then(function (result) {
                            existError = true;
                            deferred.reject();
                          });
                      } else {

                        var reqSettings1 = {
                          url: "/api-arpis/Api.php?url=setTipoConsumoNF",
                          method: "POST",
                          dataType: "json",
                          contentType: 'application/json',
                          params: {
                              "tipo": "VTA",
                              "sid": thisDocument.sid,
                          },
                          headers: {
                              "accept": "application/json; charset=utf-8;",
                              "Access-Control-Allow-Origin": "*"
                          }
                        };
                        $http(reqSettings1);


                        Toast.Success(
                          "Validación de Cupones",
                          "El cupon fue consumido exitosamente",
                          0,
                          true
                        );
    
                        await consumirCuponesFunc();
                        deferred.resolve();
                      }
                    } else {
                      Toast.Error(
                        "Validación de Cupones",
                        response.data[0].errormsg,
                        0,
                        true
                      );
                      existError = true;
                      deferred.reject();
                    }
                    existError = true;
                    deferred.reject();
                  } else {
                    Toast.Error(
                      "Validación de Cupones",
                      response.data[0].errormsg,
                      0,
                      true
                    );
                    existError = true;
                    deferred.reject();
                  }
                }
              }
              
            }
  
            async function consumirCuponesFunc(){
              var contador = 0;
  
              for (const elemento of cupones) {
                contador = contador + 1;
                if (
                  elemento.in_or_out == 1 &&
                  elemento.coupon_code.substring(0, 5) == "FUNC_"
                ) {
                  console.log("LISTA ITEMS: ", thisDocument.items);
    
                  var rut_cp = "";
    
                  const myArray = thisDocument.bt_info1.toUpperCase().split("-");
                  rut_cp = myArray[0];
    
                  var cupon = elemento.coupon_code.replace("FUNC_", "");
    
                  //Consulta de configuracion
                  var reqSettingsConfiguracion = {
                    url: "/api-arpis/Api.php?url=getConfiguracion",
                    method: "POST",
                    dataType: "json",
                    contentType: "application/json",
                    params: {
                      opc: "HOSTNAME_PROMOCIONES",
                    },
                    headers: {
                      accept: "application/json; charset=utf-8;",
                      "Access-Control-Allow-Origin": "*",
                    },
                  };
                  try{
    
                    const response = await new Promise((resolve, reject) => {
                      $http(reqSettingsConfiguracion)
                        .then(resolve)
                        .catch(reject);
                    });
                    
                    
                    var respuesta = response.data[0].ACTIVO;
                    var respuestaValor = response.data[0].VALOR;

                    var customer_email = "";
                    if(thisDocument.bt_email){
                      customer_email = thisDocument.bt_email.toLowerCase()
                    }else{
                      await ModelService.get("Customer", {
                        sid: thisDocument.bt_cuid
                      }).then(async function (data) {
                        
                        return await $http({
                          url: data[0].emails[0].link+'?cols=*',
                          method: "GET",
                          dataType: "json",
                          headers: { accept: "text/json; charset=utf-8;" },
                        }).then((respuesta) => {
                          customer_email = respuesta.data[0].email_address
                        });
                      })
                    }
    
                    if (respuesta == 1) {
                      var data = {
                        canal: "Prism",
                        dni: rut_cp,
                        correo: customer_email,
                        subsidiaria_venta: 4,
                        fecha_transaccion: formatDate(date),
                        cupon,
                        codigo_tienda: thisDocument.store_code,
                        nombre_tienda: thisDocument.store_name,
                        monto_transaccion: totalValuePercConsume, //thisDocument.sale_total_amt,
                        tipo_transaccion: "VTA",
                      };
    
                      var reqUploadSettings = {
                        url: "/api-arpis/Api.php?url=getConsumeCloudPromo",
                        method: "POST",
                        dataType: "json",
                        contentType: "application/json",
                        params: {
                          urlConfigurada: respuestaValor,
                          json: data,
                        },
                        headers: {
                          accept: "application/json; charset=utf-8;",
                        },
                      };
    
                      console.log(
                        "DATOS A ENVIAR ENDPOINT - getConsumeCloudPromo: ",
                        reqUploadSettings
                      );

                      logCupones("consumos",'[Datos a consumir : ] ' + JSON.stringify(reqUploadSettings)+ '', "funcionario");
    
                      const response = await $http(reqUploadSettings);
                     
                      console.log("respuesta cloudpromo");
                      console.log(response);
                      if (response.status == 200) {
                        if (response.data.estado == "ok") {
                          var respuesta = response.data.msg;
                          console.log(respuesta);
                          const json = JSON.parse(respuesta);
                          if (!respuesta) {
                            Toast.Error(
                              "Validación de Cupones",
                              "Error no controlado. Comuníquese con Soporte.",
                              0,
                              true
                            );
                            existError = true;
                            deferred.reject();
                            return;
                          }

                          logCupones("consumos", '[Respuesta del endpoint : ] ' + JSON.stringify(json) + '', "funcionario");

                          if (json.estado == "NOK") {
                            //if (false) {
                            console.log("hay un error");
                            var errors = json.mensaje;
                            console.log("ERRORES: ", errors);
  
                            if (!errors) {
                              Toast.Error(
                                "Validación de Cupones",
                                "Error no controlado. Comuníquese con Soporte.",
                                0,
                                true
                              );
                              existError = true;
                              deferred.reject();
                              return;
                            }
  
                            var modalOptions555 = {
                              closeButtonText: "Cerrar",
                              headerText: "Error Validación de Cupones",
                              bodyText1: errors,
                              bodyText2: "",
                            };
                            setTimeout(function () {
                              waitingDialog.hide();
                            }, 0);
                            alertService
                              .showModal({}, modalOptions555)
                              .then(function (result) {
                                existError = true;
                                deferred.reject();
                              });
                          } else {
                            Toast.Success(
                              "Validación de Cupones",
                              "El cupon fue consumido exitosamente",
                              0,
                              true
                            );
                            await compararTotalesDocumento();
                          }
                        } else {
                          Toast.Error(
                            "Validación de Cupones",
                            response.data[0].errormsg,
                            0,
                            true
                          );
                          existError = true;
                          deferred.reject();
                        }
                        existError = true;
                        deferred.reject();
                      } else {
                        Toast.Error(
                          "Validación de Cupones",
                          response.data[0].errormsg,
                          0,
                          true
                        );
                        existError = true;
                        deferred.reject();
                      }
                        
                    } else {
                      Toast.Error(
                        "Error Obtención Configuración",
                        "Falta configuración asociada a cupones",
                        0,
                        true
                      );
                      existError = true;
                      deferred.reject();
                    }
                    
                  }catch(err){
                    console.log(err);
                  }
                  
                }
    
                if (contador == cupones.length && !existError) {
                  deferred.resolve();
                }
              };
            }
            await consumirCuponesNoFunc();

            if(cupounsNoFunc.length == 0){
             await consumirCuponesFunc();
            }
            
           
          }
            
          
        } else {
          try{
            console.log("---COMIENZA VALIDACIÓN NC---");
            console.log("Anulando cupon");
            const sessionInfo = JSON.parse(sessionStorage.getItem("session"));
            const flagCentrals = true;

            const documentSidRef = thisDocument.ref_sale_sid;

            async function realizaDevNF(){
              var reqSettingsConfiguracion = {
                url: "/api-arpis/Api.php?url=getConfiguracion",
                method: "POST",
                dataType: "json",
                contentType: "application/json",
                params: {
                  opc: "HOSTNAME_PROMOCIONES",
                },
                headers: {
                  accept: "application/json; charset=utf-8;",
                  "Access-Control-Allow-Origin": "*",
                },
              };
              const response = await $http(reqSettingsConfiguracion);
              var respuesta = response.data[0].ACTIVO;
              const respuestaValor = response.data[0].VALOR;
    
    
              if (respuesta == 1) {
                var reqSettingsCupNoFunc = {
                  url: "/api-arpis/Api.php?url=getDatosCuponesNoFunc",
                  method: "POST",
                  dataType: "json",
                  contentType: 'application/json',
                  params: {
                      "sid": documentSidRef,
                  },
                  headers: {
                      "accept": "application/json; charset=utf-8;",
                      "Access-Control-Allow-Origin": "*"
                  }
                };
    
                  const respuestaDatos = await $http(reqSettingsCupNoFunc);
                  var responseData = respuestaDatos.data;
                  var jsonCredentials = angular.fromJson(responseData);
                  console.log(jsonCredentials);
    
                  var rut_nofunc = "";
                  const info1NoFunc = thisDocument.bt_info1.toUpperCase().split("-");
                  rut_nofunc = info1NoFunc[0];
    
                  var data = {
                    tipo_transaccion: "DEV",
                    canal: "Prism",
                    ticket: jsonCredentials[0].NOTES_LOSTDOC,
                    fecha_transaccion: formatDate(date),
                    codigo_tienda: thisDocument.store_code,
                    nombre_tienda: thisDocument.store_name,
                    monto_venta: parseFloat(jsonCredentials[0].SALE_TOTAL_AMT).toFixed(2),
                    monto_descuento_total: jsonCredentials[0].UDF4_FLOAT,
                    porcentaje_descuento_final: jsonCredentials[0].UDF5_FLOAT,
                    dni: rut_nofunc,
                    correo: thisDocument.bt_email.toLowerCase(),
                    detalle_cupones: []
                  };
    
    
    
                  var reqCuponesNF = {
                    url: "/api-arpis/Api.php?url=getCuponesVentaNF",
                    method: "POST",
                    dataType: "json",
                    contentType: "application/json",
                    params: {
                      sid: documentSidRef,
                    },
                    headers: {
                      accept: "application/json; charset=utf-8;",
                      "Access-Control-Allow-Origin": "*",
                    },
                  };
        
                  const respuestaCupones = await $http(reqCuponesNF);
        
                  
        
                  var producto_asociado_sin_dev = "";
        
                  for (let cupon of respuestaCupones.data.data){
        
                    var reqCuponesDevNF = {
                      url: "/api-arpis/Api.php?url=getCuponesNCNF",
                      method: "POST",
                      dataType: "json",
                      contentType: "application/json",
                      params: {
                        sid: thisDocument.sid,
                        cupon: cupon.CUPON,
                        alu: cupon.ALU
                      },
                      headers: {
                        accept: "application/json; charset=utf-8;",
                        "Access-Control-Allow-Origin": "*",
                      },
                    };
        
                    var respuestaCuponesDev = await $http(reqCuponesDevNF);
                    console.log(respuestaCuponesDev);
                    console.log(cupon.CUPON);
                    console.log(cupon.QTY_FINALIZADOS);
        
                    for (let cuponNC of respuestaCuponesDev.data.data){
                      if(cuponNC.QTY < cupon.QTY_FINALIZADOS){
                        producto_asociado_sin_dev = 'S';
                      }else if(cuponNC.QTY == cupon.QTY_FINALIZADOS){
                        producto_asociado_sin_dev = 'N';
                      }else{
                        producto_asociado_sin_dev = 'E';
                      }
    
                      data.detalle_cupones.push({
                        cupon: cupon.CUPON,
                        prioridad: cupon.DISC_POS,
                        valor_inicial: cupon.PREV_PRICE,
                        valor_final: cupon.NEW_PRICE,
                        valor_descuento: cupon.DISC_VALUE,
                        porcentaje_descuento: parseFloat(cupon.NEW_DISC_PERC).toFixed(2),
                        producto_asociado_sin_dev: producto_asociado_sin_dev
                      });
    
                    }
                  }
                  console.log(data);
                  
                  if(data.detalle_cupones.length > 0){
                    var reqUploadSettings = {
                                      url: "/api-arpis/Api.php?url=getConsumeCloudPromoNoFunc",
                                      method: "POST",
                                      dataType: "json",
                                      contentType: "application/json",
                                      params: {
                                        urlConfigurada: respuestaValor,
                                        json: data,
                                      },
                                      headers: {
                                        accept: "application/json; charset=utf-8;",
                                      },
                                    };
                      
                                    const response = await $http(reqUploadSettings);
                      
                                    if (response.status == 200) {
                                      if (response.data.estado == "ok") {
                                        var respuesta = response.data.msg;
                                        console.log(respuesta);
                                        const json = JSON.parse(respuesta);
                                        if (!respuesta) {
                                          Toast.Error(
                                            "Validación de Cupones",
                                            "Error no controlado. Comuníquese con Soporte.",
                                            0,
                                            true
                                          );
                                          existError = true;
                                          deferred.reject();
                                          return;
                                        }

                                        logCupones("consumos", '[Respuesta del endpoint : ] ' + JSON.stringify(json) + '', "nofunc");

                                        if (json.estado == "NOK") {
                                          //if (false) {
                                          console.log("hay un error");
                                          var errors = json.mensaje;
                                          console.log("ERRORES: ", errors);
                      
                                          if (!errors) {
                                            Toast.Error(
                                              "Validación de Cupones",
                                              "Error no controlado. Comuníquese con Soporte.",
                                              0,
                                              true
                                            );
                                            existError = true;
                                            deferred.reject();
                                            return;
                                          }
                      
                                          var modalOptions555 = {
                                            closeButtonText: "Cerrar",
                                            headerText: "Error Validación de Cupones",
                                            bodyText1: errors,
                                            bodyText2: "",
                                          };
                                          setTimeout(function () {
                                            waitingDialog.hide();
                                          }, 0);
                                          alertService
                                            .showModal({}, modalOptions555)
                                            .then(function (result) {
                                              existError = true;
                                              deferred.reject();
                                            });
                                        } else {
                      
                                          var reqSettings1 = {
                                            url: "/api-arpis/Api.php?url=setTipoConsumoNF",
                                            method: "POST",
                                            dataType: "json",
                                            contentType: 'application/json',
                                            params: {
                                                "tipo": "DEV",
                                                "sid": documentSidRef,
                                            },
                                            headers: {
                                                "accept": "application/json; charset=utf-8;",
                                                "Access-Control-Allow-Origin": "*"
                                            }
                                          };
                                          $http(reqSettings1);
                      
                      
                                          Toast.Success(
                                            "Validación de Cupones",
                                            "El cupon fue reversado exitosamente",
                                            0,
                                            true
                                          );
                      
                                          //await consumirCuponesFunc();
                                          deferred.resolve();
                                        }
                                      } else {
                                        Toast.Error(
                                          "Validación de Cupones",
                                          response.data[0].errormsg,
                                          0,
                                          true
                                        );
                                        existError = true;
                                        deferred.reject();
                                      }
                                      existError = true;
                                      deferred.reject();
                                    } else {
                                      Toast.Error(
                                        "Validación de Cupones",
                                        response.data[0].errormsg,
                                        0,
                                        true
                                      );
                                      existError = true;
                                      deferred.reject();
                                    }
                  }else{
                    deferred.resolve();
                  }
                  
              }
            }

            
            await realizaDevNF();
            
    
            //Consulta de configuracion HOSTNAME HQ
            var reqSettingsConfiguracionHQ = {
              url: "/api-arpis/Api.php?url=getConfiguracion",
              method: "POST",
              dataType: "json",
              contentType: "application/json",
              params: {
                opc: "HOSTNAME_HQ",
              },
              headers: {
                accept: "application/json; charset=utf-8;",
                "Access-Control-Allow-Origin": "*",
              },
            };
    
            $http(reqSettingsConfiguracionHQ).then(async function (response) {
              var respuesta = response.data[0].ACTIVO;
              var respuestaValor = response.data[0].VALOR;
    
              console.log("respuesta: ", { respuesta, respuestaValor });
              if (respuesta == 1) {
                const hostName = respuestaValor;
    
                let urlData = `http://${hostName}/v1/rest/document/${documentSidRef}?cols=*,item.*,coupon.*,discount.*,item.discount.*`;
                var reqSettings = {
                  url: "/api-tekappy/Api.php?url=getDocumentoHqUrl",
                  method: "POST",
                  dataType: "json",
                  contentType: "application/json",
                  params: {
                    data: urlData,
                    hostname: hostName,
                  },
                  headers: {
                    accept: "application/json; charset=utf-8;",
                    "Access-Control-Allow-Origin": "*",
                  },
                };
    
                $http(reqSettings)
                  .then((response) => {
                    console.log(
                      "RESPUESTA DE DOCUMENTO POR URL NATIVA: ",
                      response
                    );
    
                    const respuesta = JSON.parse(response?.data?.msg);
                    console.log("RESPUESTA PARSEADA A JSON: ", respuesta);
    
                    /*RESPUESTA EXITOSA */
                    if (
                      respuesta[0] &&
                      ![0, 400, 401, 403, 500].includes(respuesta[0]?.httpcode)
                    ) {
                      realizarDevolucionHQ(respuesta[0]);
                      //return deferred.promise;
                    } else {
                      realizarDevolucionLocal();
                      //return deferred.promise;
                    }
                  })
                  .catch((error) => {
                    console.log(
                      "ERROR DE RESPUESTA DE DOCUMENTO POR URL NATIVA: ",
                      error
                    );
                    realizarDevolucionLocal();
                    //return deferred.promise;
                  });
              } else {
                Toast.Error(
                  "Error Obtención Configuración",
                  "Falta configuración asociada a hostname HQ",
                  0,
                  true
                );
                deferred.reject();
              }
            });
    
            function realizarDevolucionHQ(dataHq) {
              console.group("FLUJO REALIZAR DEVOLUCION HQ");
    
              var thisDocumentRef = dataHq;
              console.log("DOCUMENTO REF: ", thisDocumentRef);
    
              if (thisDocumentRef) {
                var cupones = thisDocumentRef.coupons;
                console.log("DOCUMENTO REF - LISTADO CUPONES: ", cupones);
                if (
                  cupones.length == 0 ||
                  thisDocumentRef.bt_info1 == "" ||
                  thisDocumentRef.bt_email == ""
                ) {
                  console.log("no tiene cupones o no tiene rut o no tiene email");
                  deferred.resolve();
                } else {
                  // CÁLCULO DE DESCUENTO TOTAL POR VALORES GUARDADOS DE ENDPOINT VALIDACIÓN EN ITEM
                  const matchingItems = thisDocumentRef.items.filter((refItem) =>
                    thisDocument.items.some((item) => item.alu === refItem.alu)
                  );
    
                  // Then, apply `reduce` on the filtered items.
                  const totalValuePercReversa = matchingItems.reduce(
                    (sum, refItem) => {
                      // Find the matching item in `thisDocument` based on the `alu` property.
                      const matchingItem = thisDocument.items.find(
                        (item) => item.alu === refItem.alu
                      );
    
                      // If a matching item is found, add its `commission4_amount` multiplied by its `quantity` to the sum.
                      return (
                        sum + refItem.commission4_amount * matchingItem?.quantity
                      );
                    },
                    0
                  );

                  const cuponesNoFunc = cupones.filter(
                    (elemento) =>
                      elemento.in_or_out == 1 &&
                      elemento.coupon_code.substring(0, 8) == "NO_FUNC_"
                  );
                  
                  async function reversaCuponesNoFunc(){
                    if(cuponesNoFunc.length >0){
                      for (let item of thisDocumentRef.items) {
                        listaItemsReversa = [
                          ...listaItemsReversa,
                          {
                            alu: item.alu,
                            valor_venta: item.price * item.quantity,
                          },
                        ];
                      }
    
                      console.log(
                        "LISTA DE PRODUCTOS A ENVIAR EN REVERSA CUPON: ",
                        listaItemsReversa
                      );
    
                      var rut_cp = "";
    
                      const myArray = thisDocumentRef.bt_info1
                        .toUpperCase()
                        .split("-");
                      rut_cp = myArray[0];

                      const formattedNoFuncCodes = cupounsNoFunc.map((elemento) =>
                        elemento.coupon_code.replace("NO_FUNC_", "")
                      );
          
                      var reqSettingsConfiguracion = {
                        url: "/api-arpis/Api.php?url=getConfiguracion",
                        method: "POST",
                        dataType: "json",
                        contentType: "application/json",
                        params: {
                          opc: "HOSTNAME_PROMOCIONES",
                        },
                        headers: {
                          accept: "application/json; charset=utf-8;",
                          "Access-Control-Allow-Origin": "*",
                        },
                      };
                      const response = await $http(reqSettingsConfiguracion);
                      var respuesta = response.data[0].ACTIVO;
                      const respuestaValor = response.data[0].VALOR;
                      if (respuesta == 1) {
                        var reqSettingsCupNoFunc = {
                          url: "/api-arpis/Api.php?url=getDatosCuponesNoFunc",
                          method: "POST",
                          dataType: "json",
                          contentType: 'application/json',
                          params: {
                              "sid": thisDocumentRef.sid,
                          },
                          headers: {
                              "accept": "application/json; charset=utf-8;",
                              "Access-Control-Allow-Origin": "*"
                          }
                        };
          
                          const respuestaDatos = await $http(reqSettingsCupNoFunc);
                          var responseData = respuestaDatos.data;
                          var jsonCredentials = angular.fromJson(responseData);

                          var data = {
                            canal: "Prism",
                            ticket: jsonCredentials[0].NOTES_LOSTDOC,
                            fecha_transaccion: formatDate(date),
                            codigo_tienda: thisDocument.store_code,
                            nombre_tienda: thisDocument.store_name,
                            monto_venta: thisDocument.sale_total_amt,
                            monto_descuento_total: jsonCredentials[0].UDF4_FLOAT,
                            porcentaje_descuento_final: jsonCredentials[0].UDF5_FLOAT,
                            dni: rut_nofunc,
                            correo: thisDocument.bt_email.toLowerCase(),
                          };
                          
                      }
                    }
                  }



                  var contador = 0;

                  if(cupones.length == 0){
                    deferred.resolve();
                  }

                  cupones.forEach(async (elemento) => {
                    contador = contador + 1;
                    let existError = false;
    
                    if (
                      elemento.in_or_out == 1 &&
                      elemento.coupon_code.substring(0, 5) == "FUNC_"
                    ) {
                      let listaItemsReversa = [];
    
                      for (let item of thisDocumentRef.items) {
                        listaItemsReversa = [
                          ...listaItemsReversa,
                          {
                            alu: item.alu,
                            valor_venta: item.price * item.quantity,
                          },
                        ];
                      }
    
                      console.log(
                        "LISTA DE PRODUCTOS A ENVIAR EN REVERSA CUPON: ",
                        listaItemsReversa
                      );
    
                      var rut_cp = "";
    
                      const myArray = thisDocumentRef.bt_info1
                        .toUpperCase()
                        .split("-");
                      rut_cp = myArray[0];
    
                      var cupon = elemento.coupon_code.replace("FUNC_", "");
    
                      //Consulta de configuracion
                      var reqSettingsConfiguracion = {
                        url: "/api-arpis/Api.php?url=getConfiguracion",
                        method: "POST",
                        dataType: "json",
                        contentType: "application/json",
                        params: {
                          opc: "HOSTNAME_PROMOCIONES",
                        },
                        headers: {
                          accept: "application/json; charset=utf-8;",
                          "Access-Control-Allow-Origin": "*",
                        },
                      };

                      var customer_email = "";
                    if(thisDocument.bt_email){
                      customer_email = thisDocument.bt_email.toLowerCase()
                    }else{
                      await ModelService.get("Customer", {
                        sid: thisDocument.bt_cuid
                      }).then(async function (data) {
                        
                        return await $http({
                          url: data[0].emails[0].link+'?cols=*',
                          method: "GET",
                          dataType: "json",
                          headers: { accept: "text/json; charset=utf-8;" },
                        }).then((respuesta) => {
                          customer_email = respuesta.data[0].email_address
                        });
                      })
                    }
    
                      $http(reqSettingsConfiguracion).then(async (response) => {
                        var respuesta = response.data[0].ACTIVO;
                        var respuestaValor = response.data[0].VALOR;
    
                        if (respuesta == 1) {
                          var data = {
                            canal: "Prism",
                            dni: rut_cp,
                            correo: customer_email,
                            subsidiaria_venta: 4,
                            fecha_transaccion: formatDate(date),
                            cupon,
                            codigo_tienda: thisDocumentRef.store_code,
                            nombre_tienda: thisDocumentRef.store_name,
                            monto_transaccion: totalValuePercReversa,
                            tipo_transaccion: "DEV",
                          };
    
                          var reqUploadSettings = {
                            url: "/api-arpis/Api.php?url=getReversaCloudPromo",
                            method: "POST",
                            dataType: "json",
                            contentType: "application/json",
                            params: {
                              urlConfigurada: respuestaValor,
                              json: data,
                            },
                            headers: {
                              accept: "application/json; charset=utf-8;",
                            },
                          };
    
                          console.log(
                            "DATOS A ENVIAR ENDPOINT - getReversaCloudPromo: ",
                            reqUploadSettings
                          );
    
                          $http(reqUploadSettings)
                            .then(async (response) => {
                              console.log("respuesta cloudpromo");
                              console.log(response);
                              if (response.status == 200) {
                                if (response.data.estado == "ok") {
                                  var respuesta = response.data.msg;
                                  console.log(respuesta);
                                  const json = JSON.parse(respuesta);
                                  if (!respuesta) {
                                    Toast.Error(
                                      "Validación de Cupones",
                                      "Error no controlado. Comuníquese con Soporte.",
                                      0,
                                      true
                                    );
                                    existError = true;
                                    deferred.reject();
                                    return;
                                  }
                                  if (json.estado == "NOK") {
                                    //if (false) {
                                    console.log("hay un error");
                                    var errors = json.mensaje;
                                    console.log("ERRORES: ", errors);
    
                                    if (!errors) {
                                      Toast.Error(
                                        "Validación de Cupones",
                                        "Error no controlado. Comuníquese con Soporte.",
                                        0,
                                        true
                                      );
                                      existError = true;
                                      deferred.reject();
                                      return;
                                    }
    
                                    var modalOptions555 = {
                                      closeButtonText: "Cerrar",
                                      headerText: "Error Validación de Cupones",
                                      bodyText1: errors,
                                      bodyText2: "",
                                    };
                                    setTimeout(function () {
                                      waitingDialog.hide();
                                    }, 0);
                                    alertService
                                      .showModal({}, modalOptions555)
                                      .then(function (result) {
                                        existError = true;
                                        deferred.reject();
                                      });
                                  } else {
                                    Toast.Success(
                                      "Validación de Cupones",
                                      "El cupon fue reversado exitosamente",
                                      0,
                                      true
                                    );
                                    
                                    // Loop through matching items to update note5
                                    thisDocument.items.forEach((originalItem) => {
                                      let matchingItem = thisDocumentRef.items.find(
                                        (refItem) => refItem.alu === originalItem.alu
                                      );
    
                                      if (matchingItem) {
                                        
                                        var reqUpdateDocItem = {
                                          url: "/api-arpis/Api.php?url=updateDocItem",
                                          method: "POST",
                                          dataType: "json",
                                          contentType: "application/json",
                                          params: {
                                            sid: originalItem.sid,
                                            note5: matchingItem.note5,
                                            commission4_amount: -matchingItem?.commission4_amount,
                                            commission5_amount: matchingItem?.commission5_amount
                                          },
                                          headers: {
                                            accept: "application/json; charset=utf-8;",
                                          },
                                        };
    
                                        $http(reqUpdateDocItem)
                                          .then((response) => {
                                            console.log("RESPUESTA updateDocItem", response);
                                          })
                                          .catch((error) => {
                                            console.error("ERROR updateDocItem", error);
                                          });
                                      }
                                    });
    
                                    deferred.resolve();
                                  }
                                } else {
                                  Toast.Error(
                                    "Validación de Cupones",
                                    response.data[0].errormsg,
                                    0,
                                    true
                                  );
                                  existError = true;
                                  deferred.reject();
                                }
                                existError = true;
                                deferred.reject();
                              } else {
                                Toast.Error(
                                  "Validación de Cupones",
                                  response.data[0].errormsg,
                                  0,
                                  true
                                );
                                existError = true;
                                deferred.reject();
                              }
                            })
                            .catch((error) => {
                              console.log(
                                "ERROR EN CATCH AL LLAMAR ENDPOINT: ",
                                error
                              );
                              Toast.Error(
                                "Validación de Cupones",
                                "Error no controlado. Comuníquese con Soporte.",
                                0,
                                true
                              );
                              existError = true;
                              deferred.reject();
                            });
                        } else {
                          Toast.Error(
                            "Error Obtención Configuración",
                            "Falta configuración asociada a cupones",
                            0,
                            true
                          );
                          existError = true;
                          deferred.reject();
                        }
                      });
                    }
    
                    if (contador == cupones.length && !existError) {
                      deferred.resolve();
                    }
                  });
                  
                }
              } else {
                realizarDevolucionLocal();
              }
              console.groupEnd();
            }
    
            function realizarDevolucionLocal() {
              console.group("FLUJO REALIZAR DEVOLUCION LOCAL");
    
              ModelService.get("Document", {
                sid: documentSid,
                cols: "*,item.*,coupon.*,discount.*",
              })
                .then((data) => {
                  thisDocument = data[0];
                  console.log("DOCUMENTO: ", thisDocument);
    
                  var documentSidRef = thisDocument.ref_sale_sid;
                  console.log("DOCUMENTO REF SID: ", documentSidRef);
    
                  ModelService.get("Document", {
                    sid: documentSidRef,
                    cols: "*,item.*,coupon.*,discount.*",
                  })
                    .then((data) => {
                      var thisDocumentRef = data[0];
                      console.log("DOCUMENTO REF: ", thisDocumentRef);
    
                      if (thisDocumentRef) {
                        var cupones = thisDocumentRef.coupons;
                        console.log("DOCUMENTO REF - LISTADO CUPONES: ", cupones);
                        if (
                          cupones.length == 0 ||
                          thisDocumentRef.bt_info1 == "" ||
                          thisDocumentRef.bt_email == ""
                        ) {
                          console.log(
                            "no tiene cupones o no tiene rut o no tiene email"
                          );
                          deferred.resolve();
                        } else {
                          // CÁLCULO DE DESCUENTO TOTAL POR VALORES GUARDADOS DE ENDPOINT VALIDACIÓN EN ITEM
                          const matchingItems = thisDocumentRef.items.filter(
                            (refItem) =>
                              thisDocument.items.some(
                                (item) => item.alu === refItem.alu
                              )
                          );
    
                          // Then, apply `reduce` on the filtered items.
                          const totalValuePercReversa = matchingItems.reduce(
                            (sum, refItem) => {
                              // Find the matching item in `thisDocument` based on the `alu` property.
                              const matchingItem = thisDocument.items.find(
                                (item) => item.alu === refItem.alu
                              );
    
                              // If a matching item is found, add its `commission4_amount` multiplied by its `quantity` to the sum.
                              return (
                                sum +
                                refItem.commission4_amount * matchingItem?.quantity
                              );
                            },
                            0
                          );
    
                          var contador = 0;
                          cupones.forEach((elemento) => {
                            contador = contador + 1;
                            let existError = false;
    
                            if (
                              elemento.in_or_out == 1 &&
                              elemento.coupon_code.substring(0, 5) == "FUNC_"
                            ) {
                              let listaItemsReversa = [];
    
                              for (let item of thisDocumentRef.items) {
                                listaItemsReversa = [
                                  ...listaItemsReversa,
                                  {
                                    alu: item.alu,
                                    valor_venta: item.price * item.quantity,
                                  },
                                ];
                              }
    
                              console.log(
                                "LISTA DE PRODUCTOS A ENVIAR EN REVERSA CUPON: ",
                                listaItemsReversa
                              );
    
                              var rut_cp = "";
    
                              const myArray = thisDocumentRef.bt_info1
                                .toUpperCase()
                                .split("-");
                              rut_cp = myArray[0];
    
                              var cupon = elemento.coupon_code.replace("FUNC_", "");
    
                              //Consulta de configuracion
                              var reqSettingsConfiguracion = {
                                url: "/api-arpis/Api.php?url=getConfiguracion",
                                method: "POST",
                                dataType: "json",
                                contentType: "application/json",
                                params: {
                                  opc: "HOSTNAME_PROMOCIONES",
                                },
                                headers: {
                                  accept: "application/json; charset=utf-8;",
                                  "Access-Control-Allow-Origin": "*",
                                },
                              };
    
                              $http(reqSettingsConfiguracion)
                                .then(async (response) => {
                                  var respuesta = response.data[0].ACTIVO;
                                  var respuestaValor = response.data[0].VALOR;
    
                                  if (respuesta == 1) {
                                    var data = {
                                      canal: "Prism",
                                      dni: rut_cp,
                                      correo:
                                        thisDocumentRef.bt_email.toLowerCase(),
                                      subsidiaria_venta: 4,
                                      fecha_transaccion: formatDate(date),
                                      cupon,
                                      codigo_tienda: thisDocumentRef.store_code,
                                      nombre_tienda: thisDocumentRef.store_name,
                                      monto_transaccion: totalValuePercReversa,
                                      tipo_transaccion: "DEV",
                                    };
    
                                    var reqUploadSettings = {
                                      url: "/api-arpis/Api.php?url=getReversaCloudPromo",
                                      method: "POST",
                                      dataType: "json",
                                      contentType: "application/json",
                                      params: {
                                        urlConfigurada: respuestaValor,
                                        json: data,
                                      },
                                      headers: {
                                        accept: "application/json; charset=utf-8;",
                                      },
                                    };
    
                                    console.log(
                                      "DATOS A ENVIAR ENDPOINT - getReversaCloudPromo: ",
                                      reqUploadSettings
                                    );
    
                                    $http(reqUploadSettings)
                                      .then(async (response) => {
                                        console.log("respuesta cloudpromo");
                                        console.log(response);
                                        if (response.status == 200) {
                                          if (response.data.estado == "ok") {
                                            var respuesta = response.data.msg;
                                            console.log(respuesta);
                                            const json = JSON.parse(respuesta);
                                            if (!respuesta) {
                                              Toast.Error(
                                                "Validación de Cupones",
                                                "Error no controlado. Comuníquese con Soporte.",
                                                0,
                                                true
                                              );
                                              existError = true;
                                              deferred.reject();
                                              return;
                                            }
                                            if (json.estado == "NOK") {
                                              //if (false) {
                                              console.log("hay un error");
                                              var errors = json.mensaje;
                                              console.log("ERRORES: ", errors);
    
                                              if (!errors) {
                                                Toast.Error(
                                                  "Validación de Cupones",
                                                  "Error no controlado. Comuníquese con Soporte.",
                                                  0,
                                                  true
                                                );
                                                existError = true;
                                                deferred.reject();
                                                return;
                                              }
    
                                              var modalOptions555 = {
                                                closeButtonText: "Cerrar",
                                                headerText:
                                                  "Error Validación de Cupones",
                                                bodyText1: errors,
                                                bodyText2: "",
                                              };
                                              setTimeout(function () {
                                                waitingDialog.hide();
                                              }, 0);
                                              alertService
                                                .showModal({}, modalOptions555)
                                                .then(function (result) {
                                                  existError = true;
                                                  deferred.reject();
                                                });
                                            } else {
                                              Toast.Success(
                                                "Validación de Cupones",
                                                "El cupon fue reversado exitosamente",
                                                0,
                                                true
                                              );
                                              
                                              // Loop through matching items to update note5
                                              thisDocument.items.forEach((originalItem) => {
                                                let matchingItem = thisDocumentRef.items.find(
                                                  (refItem) => refItem.alu === originalItem.alu
                                                );
    
                                                if (matchingItem) {
                                                  var reqUpdateDocItem = {
                                                    url: "/api-arpis/Api.php?url=updateDocItem",
                                                    method: "POST",
                                                    dataType: "json",
                                                    contentType: "application/json",
                                                    params: {
                                                      sid: originalItem.sid,
                                                      note5: matchingItem.note5,
                                                      commission4_amount: -matchingItem?.commission4_amount,
                                                      commission5_amount: matchingItem?.commission5_amount
                                                    },
                                                    headers: {
                                                      accept: "application/json; charset=utf-8;",
                                                    },
                                                  };
    
                                                  $http(reqUpdateDocItem)
                                                    .then((response) => {
                                                      console.log("RESPUESTA updateDocItem", response);
                                                    })
                                                    .catch((error) => {
                                                      console.error("ERROR updateDocItem", error);
                                                    });
                                                }
                                              });
    
                                              deferred.resolve();
                                            }
                                          } else {
                                            Toast.Error(
                                              "Validación de Cupones",
                                              response.data[0].errormsg,
                                              0,
                                              true
                                            );
                                            existError = true;
                                            deferred.reject();
                                          }
                                          existError = true;
                                          deferred.reject();
                                        } else {
                                          Toast.Error(
                                            "Validación de Cupones",
                                            response.data[0].errormsg,
                                            0,
                                            true
                                          );
                                          existError = true;
                                          deferred.reject();
                                        }
                                      })
                                      .catch((error) => {
                                        console.log(
                                          "ERROR EN CATCH AL LLAMAR ENDPOINT: ",
                                          error
                                        );
                                        Toast.Error(
                                          "Validación de Cupones",
                                          "Error no controlado. Comuníquese con Soporte.",
                                          0,
                                          true
                                        );
                                        existError = true;
                                        deferred.reject();
                                      });
                                  } else {
                                    Toast.Error(
                                      "Error Obtención Configuración",
                                      "Falta configuración asociada a cupones",
                                      0,
                                      true
                                    );
                                    existError = true;
                                    deferred.reject();
                                  }
                                })
                                .catch((error) => {
                                  Toast.Error(
                                    "Error Obtención Configuración",
                                    "Falta configuración asociada a cupones",
                                    0,
                                    true
                                  );
                                  existError = true;
                                  deferred.reject();
                                });
                            }
    
                            if (contador == cupones.length && !existError) {
                              //deferred.resolve();
                            }
                          });
                        }
                      } else {
                        deferred.resolve();
                      }
                    })
                    .catch((error) => {
                      console.log(
                        "ERROR DE RESPUESTA REALIZAR DEVOLUCION LOCAL: ",
                        error
                      );
                      Toast.Error(
                        "Validación de Cupones",
                        "Se perdió la conectividad con el servidor. Comuníquese con Soporte.",
                        0,
                        true
                      );
                      deferred.reject();
                    });
                })
                .catch((error) => {
                  console.log("ERROR DE REALIZAR DEVOLUCION LOCAL: ", error);
                  Toast.Error(
                    "Validación de Cupones",
                    "Se perdió la conectividad con el servidor. Comuníquese con Soporte.",
                    0,
                    true
                  );
                  deferred.reject();
                });
    
              console.groupEnd();
            }
          }catch(err){
            console.log(err);
            logCupones("consumos", 'Error de consulta : ' + err);
            deferred.resolve();
          }
          
        }
      });
    }

    await obtenerDocumentoYConsumir(documentSid);
    
    return deferred.promise;
  }
);

// Function to format the date as dd-MM-yyyy HH:mm:ss
function formatDate(date) {
  var dd = String(date.getDate()).padStart(2, "0");
  var MM = String(date.getMonth() + 1).padStart(2, "0"); // January is 0!
  var yyyy = date.getFullYear();
  var HH = String(date.getHours()).padStart(2, "0");
  var mm = String(date.getMinutes()).padStart(2, "0");
  var ss = String(date.getSeconds()).padStart(2, "0");

  return dd + "-" + MM + "-" + yyyy + " " + HH + ":" + mm + ":" + ss;
}
