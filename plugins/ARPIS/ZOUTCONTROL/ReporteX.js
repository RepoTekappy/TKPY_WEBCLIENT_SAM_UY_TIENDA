function controlReporteHandler(
  $q,
  $http,
  ModelService,
  $rootScope,
  DocumentPersistedData,
  zoutInfo
) {
  console.log("ENTRA PARA VALIDACIONES REPORTE X");
  console.log("DocumentPersistedData: ", DocumentPersistedData);
  console.log("$rootScope: ", $rootScope);

  let reporteXInfo =
    zoutInfo || JSON.parse(sessionStorage.getItem("zOutControlReporteX"));

  var d = $q.defer();

  if (!reporteXInfo?.sid) {
    console.error("Missing report SID. Rejecting.");
    d.resolve();
    return d.promise;
  }

  const actualizacionReporte = () => {
    console.log(
      "DocumentPersistedData despues de RPC: ",
      DocumentPersistedData
    );

    let dataToSend = {
      url: "/api-tekappy/Api.php?url=actualizaReporteX",
      method: "POST",
      dataType: "json",
      params: {
        sid: reporteXInfo?.sid,
      },
      headers: {
        accept: "application/json, text/plain, version=2",
        "auth-session": sessionStorage.getItem("PRISMAUTH"),
      },
    };

    console.log("INFO A ENVIAR A PROCEDIMIENTO REPORTE X: ", dataToSend);

    return $http(dataToSend)
      .then((response) => {
        console.log("respuesta procedimiento: ", response);
        const res = response?.data;
        const getFormatted = res?.msg?.split("||");

        if (getFormatted[0] == "OK") {
          return ModelService.get("ZoutControl", {
            sid: reporteXInfo?.sid,
            cols: "*",
          }).then((data) => {
            const res = data[0];
            console.log(
              "RESPUESTA ZOUT CONTROL DESPUES DE XML OBTENIDO: ",
              res
            );
            let fragmentoActualizar = `<ITEMIZEDTENDERS>${getFormatted[1]}</ITEMIZEDTENDERS>`;
            let updatedXmlString = res?.report_xml.replace(
              /<ITEMIZEDTENDERS(?:\/>|>.*?<\/ITEMIZEDTENDERS>)/s,
              fragmentoActualizar.trim()
            );

            console.log("XML FINAL X ACTUALIZADO: ", updatedXmlString);

            sessionStorage.setItem(
              "zOutControlReporteXXML",
              JSON.stringify(updatedXmlString)
            );

            const chunks = [];
            const chunkSize = 1000;

            for (let i = 0; i < updatedXmlString.length; i += chunkSize) {
              chunks.push(updatedXmlString.substring(i, i + chunkSize));
            }

            const updateDataToSend = {
              url: "/api-tekappy/Api.php?url=actualizarReporteXML",
              method: "POST",
              dataType: "json",
              data: {
                sid: reporteXInfo?.sid,
                reportXmlChunks: chunks,
              },
              headers: {
                accept: "application/json, text/plain, version=2",
                "auth-session": sessionStorage.getItem("PRISMAUTH"),
              },
            };

            return $http(updateDataToSend).then((response) => {
              console.log(
                "respuesta report_xml actualizado en zoutcontrol: ",
                response
              );
            });
          });
        } else {
          throw new Error("Procedure response invalid: " + getFormatted[0]);
        }
      })
      .catch((error) => {
        console.error("Error in procedure: ", error);
        throw error;
      });
  };

  const rpcCall = () => {
    const dataToSend = [
      {
        Params: {
          PMODE: dicTiposReportes[reporteXInfo?.report_type] || "1",
          PCONTROLSID: reporteXInfo?.sid,
          PREPORTDATE: reporteXInfo?.post_date,
          PSOURCE: null,
          PDESTSBSNO: subsidiaryNo,
          PDATEFORMAT: null,
          PDISCREPANCYLIST: null,
          PNETCURRENCYTOT: null,
          PNETNONCURRENCYTOT: null,
          PCASHDROPAMT: null,
          PUSERID: null,
          PZREGISTERROWID: null,
          PTRANSLATEDSTRINGS: null,
          PDESIGNSID: null,
          PDESTINATION: "preview",
        },
        MethodName: "GenerateXZOutReport",
      },
    ];

    return $http.post("v1/rpc", dataToSend).then((response) => {
      console.log("RESPUESTA RPC ZOUTXONTROL: ", response);
    });
  };

  const dicTiposReportes = {
    3: "2",
    1: "1",
  };
  const subsidiaryNo = sessionStorage.getItem("originalSubsidiary");

  if (reporteXInfo?.report_xml == "") {
    rpcCall()
      .then(() => actualizacionReporte())
      .then(() => d.resolve())
      .catch((error) => d.reject(error));
  } else {
    actualizacionReporte()
      .then(() => d.resolve())
      .catch((error) => d.reject(error));
  }

  return d.promise;
}

window.angular
  .module("prismPluginsARPIS.service.ControlReporteXZ", [])
  .service("ControlReporteXZService", [
    "$q",
    "$http",
    "ModelService",
    "$rootScope",
    "DocumentPersistedData",
    function ($q, $http, ModelService, $rootScope, DocumentPersistedData) {
      this.runHandlerReporteXZ = function (
        // $q,
        // $http,
        // ModelService,
        // $rootScope,
        // DocumentPersistedData,
        zoutInfo
      ) {
        return controlReporteHandler(
          $q,
          $http,
          ModelService,
          $rootScope,
          DocumentPersistedData,
          zoutInfo
        );
      };
    },
  ]);

var controlButtonHandlerReporteXZ = [
  "after_navXOutPrint",
  "after_navZoutPrint",
  "before_posPrintDialoguePreview",
  "before_posPrintDialoguePrint",
  "before_posPrintDialogueEmail",
  "before_posPrintDialoguePrintEmail",
];

function handleReporteXZ(
  $q,
  $http,
  ModelService,
  $rootScope,
  DocumentPersistedData
) {
  return controlReporteHandler(
    $q,
    $http,
    ModelService,
    $rootScope,
    DocumentPersistedData,
    null
  );
}

ButtonHooksManager.addHandler(controlButtonHandlerReporteXZ, handleReporteXZ);
