var corrigeBugPrism = ['ModelEvent', 'ModelService', 'Toast', '$state','$http',
    function (ModelEvent, ModelService, Toast, $state,$http) {
        var disponibles = [];

		var handlerBefore = function ($q, item) {
			console.log("handlerBefore CORRIGE BUG PRISM");
            var d = $q.defer();
            d.resolve();
            return d.promise;
        };

        var handlerAfter = function ($q, item) {
			console.log("handlerAfter Redondeo CORRIGE BUG PRISM");
            d.resolve();
            return d.promise;
        };



        var handlerBeforeSave = function ($q, item) {
			console.log("handlerBeforeSave CORRIGE BUG PRISM");
            var d = $q.defer();
			d.resolve();
			return d.promise;
		}
		
		
		
		ModelEvent.addListener('item', 'onAfterInsert', handlerBefore);
       // ModelEvent.addListener('item', 'onAfterInsert', handlerAfter);
        ModelEvent.addListener('item', 'onBeforeSave', handlerBeforeSave);

    }
];

ConfigurationManager.addHandler(corrigeBugPrism);
