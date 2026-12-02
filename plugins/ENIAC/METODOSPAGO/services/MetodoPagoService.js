//* V.1.

var MetodoPagoService = ['$q', 'ModelService','PrismUtilities', 'prismSessionInfo',
function ($q, ModelService,l, r) {

return {
	
	//***********************************************
	//BUSCA LA CANTIDAD DE ITEMS EN EL DOC Y VALIDA SI ALCANZO EL MAXIMO
	//***********************************************
	OrigenDevolucion: function (posFlag,SIDDoc,comment1) {
		var d 	= $q.defer();
		if (posFlag=="61")
		{
			if (((comment1!='') && (comment1!=null)) && ((SIDDoc=='') || (SIDOriginalSale==null))) //ES UN RETURN DE IRS
			{
				var FormaPagoDocOriginal= comment1.split(';')[6];
				if (FormaPagoDocOriginal=='MPOnline') 
					d.resolve(true);
				else
					d.resolve(false);
			}
			else
			{
				var SIDOriginalSale= SIDDoc;
				let filter =
                "(status,eq,4)AND(SOLD_QTY,GT,0)AND(Item.item_type,eq,1)AND(sbs_no,eq," +
                r.get().subsidiarynumber +
                ")";
				var OrigDocParam = {
					sid: SIDOriginalSale,
					cols: '*'
				};
				
				var CentralsMode = {
					"Centrals-Mode": "Primary" 
				};
				
				if ((SIDOriginalSale!=null) && (SIDOriginalSale!=""))
				{
					const sessionInfo =  JSON.parse(sessionStorage.getItem("session"));
					const flagCentrals = l.toBoolean(sessionInfo.preferences.centrals_returns_enabled);
			
				
					ModelService.get('Document', OrigDocParam).then(function (dataDocOrig) {
						console.log("Buscando doc centrales");
						console.log(dataDocOrig);
						if (dataDocOrig!=undefined && dataDocOrig.length)
						{
							if(dataDocOrig[0].comment2 !=undefined){
								if ((dataDocOrig[0].comment2=="SHOPIFY") ||  (dataDocOrig[0].comment2=="MULTIVENDE"))
									d.resolve(true);
								else
									d.resolve(false);
							}else
								d.resolve(false);
						}
						else
							d.resolve(false);
						
					});

				}
				else{
					d.resolve(false);
				}
			}
			
			
		}
		else{
			d.resolve(false);
		}
		return d.promise;
		
	}

	
};



}];


var app = window.angular.module('prismPluginsEniac.service.MetodoPagoService', [])
.service('MetodoPagoService', MetodoPagoService);
