prismApp.service('InvcSidService', function() {

    this.setInvcSid = function(valor){
        sessionStorage.setItem("invc_sid", valor)
        console.log("Valor guardado: " + sessionStorage.getItem("invc_sid"));
    }

    this.getInvcSid = function(){
        return sessionStorage.getItem("invc_sid");
    }

    this.clear = function()
    {
        sessionStorage.removeItem("invc_sid");
    }

});