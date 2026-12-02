
prismApp.controller("BultosCtrl", ["$scope", "ModelService", "$http", "NotificationService", "Toast","modalService",function ($scope, ModelService, $http, NotificationService, Toast, modalService) {

    $scope.listaDeAsn = [];

    $scope.modTabla = function (){
        var titulo = (document.getElementById("tituloLookUp").innerText).trim();
        if(titulo == "Buscar ASN" /*|| titulo == "Búsqueda de Recepciones"*/){
            $scope.searchResults.gridOptions.multiSelect = true;
            $scope.searchResults.gridOptions.enableSelectAll = true;
        }
    };

    $scope.seleccionados = function(){
        console.log($scope.rLookup.resourceLookup.resourceData.selectedItems.length);
    }

    $scope.$watch('rLookup.resourceLookup.resourceData.selectedItems.length', function(newVal, oldVal) {
        console.log( oldVal + " cambio a : " + newVal );
        try{
            console.log($scope);
            $scope.listaDeAsn = $scope.rLookup.resourceLookup.resourceData.selectedItems;
        }catch(err){
            console.log("");
        }
        
        
    });

    async function getRowVersion(asnSid) {
        try {
            const response = await $http.get(`api/backoffice/receiving/${asnSid}?cols=rowversion`);
            console.log("Dentro de rowVersion");
            console.log(response.data.data[0].rowversion);
            return response.data.data[0].rowversion;      
        } catch (error) {
            if (error.status === 400) {
                console.error("Error 400: Solicitud incorrecta.");
                return "Error 400: obteniendo rowversion.";
            } else if (error.status === 500) {
                console.error("Error 500: Error interno del servidor.");
                return "Error 500: obteniendo rowversion.";
            } else {
                console.error("Otro error: ", error.status, error.statusText);
                // Manejo genérico para otros errores
                return `Error ${error.status}: ${error.statusText}, obteniendo rowversion`;
            }
        }
    }

    function getGuiaId(asn){
        if(asn.trackingno){
            return asn.trackingno + "(tracking)";
        }else if(asn.vouno){
            return asn.vouno + "(vouno)";
        }else{
            return asn.sid;
        }
    }
    
    async function procesarAsn(asn, respuesta) {
        try {
            // Primer llamado para obtener clerkSid
            const reqSettings = {
                url: "/api-arpis/Api.php?url=getClerkSid",
                method: "POST",
                dataType: "json",
                contentType: 'application/json',
                params: { "nombre": asn.createdby },
                headers: {
                    "accept": "application/json; charset=utf-8;",
                    "Access-Control-Allow-Origin": "*"
                }
            };
    
            var response = await $http(reqSettings);
            var jsonCredentials = angular.fromJson(response.data);
            const clerkSid = jsonCredentials[0].SID;
    
            // Transformar el asn a voucher
            try{
                await $http.post("api/backoffice/receiving?action=convertasntovoucher", {
                    data: [{
                        clerksid: clerkSid,
                        asnsidlist: asn.sid,
                        doupdatevoucher: false,
                        originapplication: "RProPrismWeb",
                    }]
                });
            }catch(error){
                respuesta.push(["Error Guia: " + getGuiaId(asn), "Error convirtiendo a voucher", 1]);
                return respuesta;
            }
            
            var rowversionUp = await getRowVersion(asn.sid);

            if(typeof rowversionUp === "string" && rowversionUp.startsWith("Error")){
                respuesta.push(["Error Guia: " + getGuiaId(asn) , rowversionUp, 1]);
            }else{
                console.log("primer rowversion");
                console.log(rowversionUp);
                
                try{
                    await $http.put("api/backoffice/receiving/" + asn.sid, {
                        data: [{
                            rowversion: rowversionUp,
                            publishstatus: 1
                        }]
                    });
                }catch(error){
                    respuesta.push(["Error Guia: " + getGuiaId(asn), "Error actualizando publishstatus a 1", 1]);
                    return respuesta;
                }
               
                try{
                    await $http.post("api/backoffice?action=GetDocSerialLotInfo", {
                        data: [{
                            docsid: asn.sid,
                            doctype: "receiving"
                        }]
                    });
                }catch(error){
                    respuesta.push(["Error Guia: " + getGuiaId(asn), "Error actualizando GetDocSerialLotInfo", 1]);
                    return respuesta;
                }
                
                console.log("ASN : ");
                console.log(asn);
    
                const reqQty = {
                    url: "/api-arpis/Api.php?url=getAsnQty",
                    method: "POST",
                    dataType: "json",
                    contentType: 'application/json',
                    params: { 
                        "store_name": asn.storename,
                        "sid": asn.sid
                     },
                    headers: {
                        "accept": "application/json; charset=utf-8;",
                        "Access-Control-Allow-Origin": "*"
                    }
                };
        
                response = await $http(reqQty);
                jsonCredentials = angular.fromJson(response.data);
                var orig_qty = jsonCredentials[0].ORIG_QTY;
                var qty = jsonCredentials[0].QTY;
    
                console.log("ORIG_QTY: " + orig_qty + ", QTY: " + qty);
                if(orig_qty != qty){
                    respuesta.push(["Error Guia: " + getGuiaId(asn), " Cantidades diferentes", 1]);
                }else{

                    //  ##############      Recepcionar     #####################
    
                    var rowversionUp = await getRowVersion(asn.sid);
                    console.log("segundo rowversion");
                    console.log(rowversionUp)
                    try{
                        await $http.put("api/backoffice/receiving/" + asn.sid, {
                            data: [{
                                rowversion: rowversionUp,
                                status: 4,
                                approvbysid: clerkSid,
                                approvdate: new Date().toISOString(),
                                approvstatus: 2,
                                publishstatus: 2
                            }]
                        });
                    }catch(error){
                        respuesta.push(["Error Guia: " + getGuiaId(asn), "Error actualizando estados", 2]);
                        return respuesta;
                    }
                   
    
                    var rowversionUp = await getRowVersion(asn.sid);
                    console.log("tercera rowversion");
                    console.log(rowversionUp)
            
                    try{
                        await $http.put("api/backoffice/receiving/" + asn.sid, {
                            data: [{
                                rowversion: rowversionUp,
                                publishstatus: 1
                            }]
                        }); 
                    }catch(error){
                        respuesta.push(["Error Guia: " + getGuiaId(asn), "Error actualizando publishstatus a 1 (2)", 2]);
                        return respuesta;
                    }
                    
                    try{
                        await $http.post("api/backoffice?action=GetDocSerialLotInfo", {
                            data: [{
                                docsid: asn.sid,
                                doctype: "receiving"
                            }]
                        });
                    }catch(error){
                        respuesta.push(["Error Guia: " + getGuiaId(asn), "Error actualizando GetDocSerialLotInfo (2)", 2]);
                        return respuesta;
                    }
                    
                }
            }
           
            return respuesta;
    
        } catch (error) {
            console.error("Error en el procesamiento de ASN:", error);
            respuesta.push(["Error Guia: " + asn.sid, error, 2]);
            return respuesta;
        }
    }

    async function procesarListaDeAsn() {
        NotificationService.ajaxLoader('Cargando', 'ACTUALIZANDO');
        
        console.log($scope.listaDeAsn);
        console.log($scope);

        var storename =  await $http.get("api/common/store/"+$scope.rLookup.resourceLookup.resourceData.activeStore+"?cols=storename")
            .then(function(response){
                return response.data.data[0].storename;
            });
        console.log(storename);
        
        
        if($scope.listaDeAsn.length === 0){
            Toast.Error("Error ", "Lista de guias vacias");
        }else{
            
            var guiasCompletas = 0;
            for (const asn of $scope.listaDeAsn) {
                var respuesta = [];


                respuesta = await procesarAsn(asn, respuesta);
                
                if(respuesta.length > 0){
                    for(const valor of respuesta){
                        Toast.Error(valor[0], valor[1]);

                        const reqError = {
                            url: "/api-arpis/Api.php?url=updateError",
                            method: "POST",
                            dataType: "json",
                            contentType: 'application/json',
                            params: { 
                                "error_guia": valor[1] + " fecha: " + new Date().toISOString(),
                                "sid": asn.sid,
                                "proceso": valor[2]
                             },
                            headers: {
                                "accept": "application/json; charset=utf-8;",
                                "Access-Control-Allow-Origin": "*"
                            }
                        };
                        
                        try{
                            var resuestaError = await $http(reqError);
                            var rowversionUp = await getRowVersion(asn.sid);
                    
                            try{
                                await $http.put("api/backoffice/receiving/" + asn.sid, {
                                    data: [{
                                        rowversion: rowversionUp,
                                        publishstatus: 1
                                    }]
                                }); 
                            }catch(error){
                                console.log("Error obteniendo rowversion update BBDD");
                            }

                        }catch(error){
                            console.log("No se encontro voucher");
                        }
                        
                    }   
                }else{
                    guiasCompletas += 1;
                }                
            }

            if(guiasCompletas > 0){
                Toast.Success("Recepciónes exitosas", guiasCompletas + " guias recepcionadas");
            }

            $(".modal").remove();
            $(".modal-backdrop").remove();
        }
    }

    $scope.seleccionados = function(){
        var modalOptions = {
            closeButtonText : 'Volver',
            actionButtonText : 'Continuar',
            bodyText : 'Usted esta a punto de realizar ' + $scope.listaDeAsn.length + ' recepciones al 100%',
            headerText : "Validar"					
        };
    
        modalService.showModal({}, modalOptions).then(function (confirm) {
            if(confirm == "Si"){
                console.log("si");
                procesarListaDeAsn().then(function(){
                    $(".modal").remove();
                    $(".modal-backdrop").remove();
                }); 
            }else{
                console.log("no");
                //return false;
            }}
        );

        // 
    };


}])