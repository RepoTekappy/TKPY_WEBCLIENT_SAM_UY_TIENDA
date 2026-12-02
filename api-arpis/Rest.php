<?php  
	
 class Rest {  
   public $tipo = "application/json";  
   public $datosPeticion = array();  
   private $_codEstado = 200; 
   public $_A143BahjpaT1zuY2rn;
   
   public function __construct() {  
    $this->_A143BahjpaT1zuY2rn = "9Fh@7kL2!vQxP8#zR5mT1wE3&yH6uJcX";   
     $this->tratarEntrada();  
   }  

    private function getParam()
    {
        return hash('sha256', $this->_A143BahjpaT1zuY2rn, true);
    }

    private function getIV()
    {
        return substr(hash('sha256', 'iv_' . $this->_A143BahjpaT1zuY2rn, true), 0, 16);
    }

    private function base64url_decode($data)
    {
        $data = strtr($data, '-_', '+/');
        $padding = strlen($data) % 4;
        if ($padding > 0) {
            $data .= str_repeat('=', 4 - $padding);
        }
        return base64_decode($data, true);
    }
	
	private function xor_encrypt($data, $key)
	{
		$output = '';
		for ($i = 0; $i < strlen($data); $i++) {
			$output .= $data[$i] ^ $key[$i % strlen($key)];
		}
		return $output;
	}

    public function getVar($data)
	{
		if (!$data) return null;

		$data = trim($data, '{}');
		$data = $this->base64url_decode($data);

		if (strlen($data) <= 32) return null;

		$key = $this->getParam();

		$hmac = substr($data, 0, 32);
		$encrypted = substr($data, 32);

		$calc_hmac = hash_hmac('sha256', $encrypted, $key, true);

		if (!hash_equals($hmac, $calc_hmac)) {
			return null;
		}

		return $this->xor_encrypt($encrypted, $key);
	}   

   public function mostrarRespuesta($data, $estado) {  
     $this->_codEstado = ($estado) ? $estado : 200;//si no se envía $estado por defecto será 200  
     $this->setCabecera();  
     echo $data;  
     exit;  
   }  
   private function setCabecera() {  
     header("HTTP/1.1 " . $this->_codEstado . " " . $this->getCodEstado());  
     header("Content-Type:" . $this->tipo . ';charset=utf-8');  
   }  
   private function limpiarEntrada($data) { 
     $entrada = array();  
     if (is_array($data)) {  
       foreach ($data as $key => $value) { 	
         $entrada[$key] = $this->limpiarEntrada($value);  
       }  
     } else { 
       $entrada = trim($data);  
     }  
     return $entrada;  
   }  
   private function tratarEntrada() {  

     $metodo = $_SERVER['REQUEST_METHOD'];  
     switch ($metodo) {  
       case "GET": 
		 $this->datosPeticion = $this->limpiarEntrada($_GET);  
         break;  
       case "POST":  
         $this->datosPeticion = $this->limpiarEntrada($_POST);  
         break;  
       case "DELETE"://"falling though". Se ejecutará el case siguiente  
       case "PUT":  
         //php no tiene un método propiamente dicho para leer una petición PUT o DELETE por lo que se usa un "truco":  
         //leer el stream de entrada file_get_contents("php://input") que transfiere un fichero a una cadena.  
         //Con ello obtenemos una cadena de pares clave valor de variables (variable1=dato1&variable2=data2...)
         //que evidentemente tendremos que transformarla a un array asociativo.  
         //Con parse_str meteremos la cadena en un array donde cada par de elementos es un componente del array.  
         parse_str(file_get_contents("php://input"), $this->datosPeticion);  
         $this->datosPeticion = $this->limpiarEntrada($this->datosPeticion);  
         break;  
       default:  
         $this->response('', 404);  
         break;  
     }  
   }  
   private function getCodEstado() {  
     $estado = array(  
       200 => 'OK',  
       201 => 'Created',  
       202 => 'Accepted',  
       204 => 'No Content',  
       301 => 'Moved Permanently',  
       302 => 'Found',  
       303 => 'See Other',  
       304 => 'Not Modified',  
       400 => 'Bad Request',  
       401 => 'Unauthorized',  
       403 => 'Forbidden',  
       404 => 'Not Found',  
       405 => 'Method Not Allowed',  
       500 => 'Internal Server Error');  
     $respuesta = ($estado[$this->_codEstado]) ? $estado[$this->_codEstado] : $estado[500];  
     return $respuesta;  
   }  
 }  
 ?>  