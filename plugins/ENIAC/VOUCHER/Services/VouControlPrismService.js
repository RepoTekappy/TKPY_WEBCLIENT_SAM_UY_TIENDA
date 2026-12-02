//* V.1.1 (UY) - Homologado con MX
//* putItem acepta el item de getVoucherItems (QTY, ORIG_QTY, SID) y,
//* por compatibilidad, el formato anterior de recvitem (qty, origqty, sid).

var VouControlPrismService = ['$q', '$http', '$cookieStore', 'ModelService','ModelService2', 'prismSessionInfo','NotificationService','ResourceNotificationService','$state','$uibModal','DocumentPersistedData',
function ($q, $http, $cookieStore, ModelService,ModelService2, prismSessionInfo,NotificationService,ResourceNotificationService,$state,$uibModal,DocumentPersistedData) {

return {

	//***********************************************
	//BUSCA LA CANTIDAD DE ITEMS EN EL DOC Y VALIDA SI ALCANZO EL MAXIMO
	//***********************************************
	CheckIfDocHaveMaxItem: function(sid,proceso){
		var d 	= $q.defer();

		ModelService2.get('Receiving',{sid:sid,cols:'*'}).then(function(data){
			var thisDocument= data[0];
			if (thisDocument.voutype==1)
			{
				var TotalItems= thisDocument.lineitems;
				if (proceso=='I')
					TotalItems= TotalItems+1;
				var MaxLineBol = sessionStorage.getItem("PFCONTROL_MAXLINEBOL");
				var MaxLineOtr = sessionStorage.getItem("PFCONTROL_MAXLINEOT");

				if (TotalItems<=MaxLineOtr)
					d.resolve(false);
				else
					d.resolve(true);
			}
			else
				d.resolve(false);
		});

		return d.promise;
	},

	putItem:function(vousid,vouItem,tipoRecepcion) {
		var d 	= $q.defer();

		// Normaliza: formato getVoucherItems (MAYUSCULA) o recvitem de Prism (minuscula)
		var itemSid  = (vouItem.SID      !== undefined) ? vouItem.SID      : vouItem.sid;
		var qty      = Number((vouItem.QTY      !== undefined) ? vouItem.QTY      : vouItem.qty);
		var origQty  = Number((vouItem.ORIG_QTY !== undefined) ? vouItem.ORIG_QTY : vouItem.origqty);

		if (!itemSid || isNaN(qty) || isNaN(origQty))
		{
			console.log("VouControlPrismService.putItem: item invalido", vouItem);
			d.resolve(false);
			return d.promise;
		}

		var qtyEnviar;
		if (qty > origQty || tipoRecepcion == 'TRANSFERENCIA')
			qtyEnviar = origQty;
		else
			qtyEnviar = -1;

		var reqCambioCantidad = {
			url: "/api-tekappy/Api.php?url=getModificarCantidadASN",
			method: "POST",
			dataType: "json",
			params: {
						"vousid": vousid,
						"recvitem": itemSid,
						"itemnote1": qty,
						"qty": qtyEnviar
					},
			headers: { "accept":"application/json, text/plain, version=2", "auth-session":sessionStorage.getItem("PRISMAUTH")}
		};

		$http(reqCambioCantidad).then(function (responseCambioCantidad)
		{
			if (responseCambioCantidad.status==200)
				d.resolve(true);
			else
				d.resolve(false);
		},function (error) {
			d.resolve(false);
		});

		return d.promise;
	}

};

}];


var app = window.angular.module('prismPluginsEniac.service.VouControlPrismService', [])
.service('VouControlPrismService', VouControlPrismService);