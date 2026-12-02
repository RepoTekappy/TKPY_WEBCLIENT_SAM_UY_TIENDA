<?php 
require_once("Rest.php");
class Api extends Rest 
{  
	private $_conn = NULL;  
	private $_connCMS = NULL;  
	private $_metodo;  
	private $_argumentos; 
	private $_sbs_no = 1;
	private $_ip_hq = "10.30.66.80";
	private $_version_apk = "4.5";
	
	public function __construct()
	{  
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: *");
		header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
		header("Allow: GET, POST, PUT, DELETE");
		parent::__construct();  
		//$this->conectarDBOracle();  
		//$this->conectarDBOracleCms("10.30.66.15"); 
		ini_set('max_execution_time', 300);
	} 
	
	private function escribe_log($archivo,$texto){ 
	 $ddf = fopen("Logs/".date("Ymd")."_".$archivo.'.log','a'); 
	 fwrite($ddf,"[".date("r")."] $texto\r\n"); 
	 fclose($ddf); 
	} 
	
	private function conectarDBOracle() { 
		$db ="(DESCRIPTION=
					(ADDRESS=
					  (PROTOCOL=TCP)
					  (HOST=127.0.0.1)
					  (PORT=1521)
					)
					(CONNECT_DATA=
					  (SERVER=dedicated)
					  (SERVICE_NAME=RPROODS)
					)
				  )";
		$usuario_db = $this->getVar("{iztDxOpIqg8YnpotWLK-jmzjm8hw6VAUdyFjA2nBchqq3Ls}"); 
		$pwd_db = $this->getVar("{N93q4_pYvVM_9LM1nqiEPutGLR8l-tMUzrdCk_woFECLv4PaE5Ad}");
		try
		{	
			$_conn = oci_connect($usuario_db, $pwd_db, $db, 'UTF8');
			if ($_conn) 
			{    
				return $_conn;
			}
		}
		catch (PDOException $e) 
		{  
			var_dump(PDOException);
			echo 'Falló la conexión: ' . $e->getMessage();  
		}  
	}
	private function conectarDBOracleCms($ip) { 
		$db ="(DESCRIPTION=
					(ADDRESS=
					  (PROTOCOL=TCP)
					  (HOST=$ip)
					  (PORT=1521)
					)
					(CONNECT_DATA=
					  (SERVER=dedicated)
					  (SERVICE_NAME=RPROODS)
					)
				  )";
		$usuario_db = $this->getVar("{uiDlp2Onk3rPoKSNOhqPSQrsdT0Tzy6uUnvRItkkw6Wb4Zs}"); 
		$pwd_db = $this->getVar("{_DrfxKKXDtgyeZ3D6Dyyzto4frjxvw9WldSWWsy6SyuIv5rcRsdMlgQ}"); 
		try
		{	
			$_connCMS = oci_connect($usuario_db, $pwd_db, $db);
			if ($_connCMS) 
			{    
				return $_connCMS;
			}
		}
		catch (PDOException $e) 
		{  
			echo 'Falló la conexión: ' . $e->getMessage();  
		}  
	}
	
	private function devolverError($id) 
	{  
		$errores = array
		(  
			array('estado' => "error", "msg" => "petición no encontrada"),  
			array('estado' => "error", "msg" => "petición no aceptada"),  
			array('estado' => "error", "msg" => "petición sin contenido"),
			array('estado' => "error", "msg" => "Coordenadas no coinciden"),
			array('estado' => "error", "msg" => "Documento no fue encontrado"),
			array('estado' => "error", "msg" => "No se puede volver a inyectar un documento que ya se encuentra en Prism"),
			array('estado' => "error", "msg" => "El documento no posee items activos")
		);  
		return $errores[$id];  
	}
	public function procesarLLamada() 
	{  
		if (isset($_REQUEST['url'])) 
		{  
			//si por ejemplo pasamos explode('/','////controller///method////args///') el resultado es un array con elem vacios;
			//Array ( [0] => [1] => [2] => [3] => [4] => controller [5] => [6] => [7] => method [8] => [9] => [10] => [11] => args [12] => [13] => [14] => )
			$url = explode('/', trim($_REQUEST['url'])); 
			//con array_filter() filtramos elementos de un array pasando función callback, que es opcional.
			//si no le pasamos función callback, los elementos false o vacios del array serán borrados 
			//por lo tanto la entre la anterior función (explode) y esta eliminamos los '/' sobrantes de la URL
			$url = array_filter($url);  
			$this->_metodo = strtolower(array_shift($url));  
			$this->_argumentos = $url;  
			$func = $this->_metodo; 
			
			if ((int) method_exists($this, $func) > 0) 
			{  
				if (count($this->_argumentos) > 0) 
				{  
					call_user_func_array(array($this, $this->_metodo), $this->_argumentos);  
				} 
				else 
				{//si no lo llamamos sin argumentos, al metodo del controlador  
					call_user_func(array($this, $this->_metodo));  
				}  
			}  
			else 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(0)), 404);  
			}
		} {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(0)), 404); 
		}		
		 
	}
	private function convertirJson($data) 
	{  
		return json_encode($data);  
	}

	private function obtenerIpParametro($nombreMetodo = '')
	{
		$ip = null;

		if (isset($_REQUEST['ip']) && trim($_REQUEST['ip']) !== '') {
			$ip = trim($_REQUEST['ip']);
		} elseif (isset($_REQUEST['ip_tienda']) && trim($_REQUEST['ip_tienda']) !== '') {
			$ip = trim($_REQUEST['ip_tienda']);
		} elseif (isset($_REQUEST['IP_TIENDA']) && trim($_REQUEST['IP_TIENDA']) !== '') {
			$ip = trim($_REQUEST['IP_TIENDA']);
		}

		if (!$ip) {
			throw new Exception('Debe enviar parametro ip para ' . $nombreMetodo);
		}

		if (!filter_var($ip, FILTER_VALIDATE_IP)) {
			throw new Exception('Parametro ip invalido para ' . $nombreMetodo . ': ' . $ip);
		}
		
		return $ip;
	}	
	
	private function tokenBBDD() 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select valor TOKEN
										from REPORTUSER.TKPY_RS_PARAMETROS
										where TIPO = 'TOKEN'
										and ACTIVO = 'S'
										and FECHA >= sysdate - 16/24 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneSid() 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select  RPS.GetSid SID
										from DUAL
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$obj_json = json_decode($this->convertirJson($res), true);
				$obj_json2 = $obj_json[0];
				$sid = $obj_json2["SID"];
			   return $sid ; 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosBase() 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	SELECT
									  nvl((select valor from reportuser.TKPY_RS_PARAMETROS where tipo = 'USER_DEFAULT' and activo = 'S'),'SYSADMIN') created_by
									  , d.controller_sid controller_sid
									  ,'RSAMSONITE' origin_application
									  ,1 ROW_VERSION
									  ,0 STATUS
									  ,1 USE_VAT
									  ,d.sbs_no SBS_NO
									  ,d.store_no STORE_NO
									  ,d.subsidiary_sid SUBSIDIARY_SID
									  ,d.store_sid STORE_SID
									  ,SYSDATE CREATED_DATETIME
									FROM rps.document d
									WHERE  rownum = 1
									AND D.STORE_NO = nvl((select valor from reportuser.TKPY_RS_PARAMETROS where tipo = 'STORE_DEFAULT' and activo = 'S'),D.STORE_NO)
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneRowversion($tabla,$sid) 
	{  	
		try {
			/*Token con una vida de 16 horas */
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select  row_version as ROWVERSION
										from $tabla
										where sid = $sid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$obj_json = json_decode($this->convertirJson($res), true);
				$obj_json2 = $obj_json[0];
				$row_version = $obj_json2["ROWVERSION"];
			   return $row_version ; 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtenerTokenLogin($ip,$user,$password) 
	{  	
		try {	

				$url = 'http://'.$ip.'/v1/rest/auth';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				$pos = strpos($header, "Auth-Nonce:");
				$AuthNonce = trim(str_replace("Auth-Nonce:","",substr($header, $pos,22)));

				$AuthNonceNumerico = intval($AuthNonce,10);
				$AuthNonceResponse =(intval($AuthNonceNumerico/13,10)%99999)*17;

				curl_close($curl);
				


				$url = 'http://'.$ip.'/v1/rest/auth?usr='.$user.'&pwd='.$password;
				$curl = curl_init();
				
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Nonce: $AuthNonce",
						"Auth-Nonce-Response: $AuthNonceResponse",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				
				$pos = strpos($header, "Auth-Session:");
				$AuthSession = trim(str_replace("Auth-Session:","",substr($header, $pos,47)));
				curl_close($curl);				
				
				$url = 'http://'.$ip.'/v1/rest/sit?ws=webclient';
				$curl = curl_init();
								
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Session: $AuthSession",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
								
				curl_close($curl);				
				
				if($json_token == ""){
					$conn = $this->conectarDBOracle($ip);
					$stid = oci_parse($conn, "	DELETE FROM REPORTUSER.TKPY_RS_PARAMETROS
												where TIPO = 'TOKEN'
											 ");
			
					$r = oci_execute($stid);
					
					$conn = $this->conectarDBOracle($ip);
					$stid = oci_parse($conn, "	INSERT INTO REPORTUSER.TKPY_RS_PARAMETROS
												(TIPO,VALOR,FECHA,ACTIVO)
												VALUES ('TOKEN','$AuthSession',SYSDATE,'S')
											 ");
			
					$r = oci_execute($stid);
				}
				
				
				return $AuthSession;
		} catch (Exception $e) {
				
		}				
	}
	
	private function obtenerFolioBBDD() 
	{  	
		$json_folio = $this->folioBBDD();
		if($json_folio == "0"){
				return "1";
		}else{
			$obj_json = json_decode($json_folio, true);
			$obj_json2 = $obj_json[0];
			$folio = $obj_json2["FOLIO"];
			$folio = $folio + 1;
			return $folio;
		}
	}
	
	private function folioBBDD() 
	{  	
		try {

			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select valor FOLIO
										from REPORTUSER.TKPY_RS_PARAMETROS
										where TIPO = 'FOLIO_RS'
										and ACTIVO = 'S' 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	INSERT INTO REPORTUSER.TKPY_RS_PARAMETROS
											(TIPO,VALOR,FECHA,ACTIVO)
											VALUES ('FOLIO_RS','0',SYSDATE,'S')
										 ");
		
				$r = oci_execute($stid);
				
				return "0";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function getDatosLogin($usuario) 
	{  	

		try {
				$_sbs_no = $this->_sbs_no;
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select e.FULL_NAME NOMBRE,
											  '' APELLIDO,
											  '' CARGO,
											  e.sid||'-'||store_no CODIGO_EXTERNO,
											  '' EMAIL,
											  'Samsonite' EMPRESA,
											  '' FOTO,
											  '' ID_EMPRESA_GRUPO_USUARIO,
											  e.sid ID_USUARIO,
											  'UY' PAIS,
											  S.ADDRESS4 ST_CIUDAD,
											  S.SID ST_CODIGO_EXTERNO,
											  S.ADDRESS2 || S.ADDRESS3 ST_DIRECCION,
											  S.SID ST_ID_TIENDA,
											  '' ST_IMAGEN,
											  S.STORE_CODE ST_NEMOTECNICO,
											  S.STORE_NAME ST_NOMBRE,
											  '' ST_PLATAFORMA_PAGO_MED_PAGOS ,
											  '' ST_PLATAFORMA_PAGO_PASS ,
											  '' ST_PLATAFORMA_PAGO_URL,
											  '' ST_PLATAFORMA_PAGO_USER,
											  '' POLITICA_CAMBIO,
											  '' TICKET_CAMBIO,
											  '' URL_SERVICIO
										from rps.employee e,rps.store s
										where UPPER(USER_NAME) = UPPER('$usuario')
										and s.sid = e.base_store_sid
										and rownum = 1
											");

				
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					return $this->convertirJson($res);		
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	private function getConfiguracionClover(){
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "SELECT NOMBRE_CONFIGURACION,VALOR FROM REPORTUSER.TKP_CONFIGURACION_PRISM WHERE NOMBRE_CONFIGURACION like 'CLOVER_%' AND ACTIVO = 1 " );
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";
			}
            $nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res);
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
					return "ERROR ".$e;

		}		
	}
	
private function getLogin() 
	{  	
		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$user = $_REQUEST['user'];
			$pass = $_REQUEST['pass'];

			$this->escribe_log("RS_LOG", "************** getLogin ****************");
			$this->escribe_log("RS_LOG", "IP: " . $ip);
			$this->escribe_log("RS_LOG", "USER: " . $user);

			$token = $this->obtenerTokenLogin($ip, $user, $pass); 

			$this->escribe_log("RS_LOG", "TOKEN RESPUESTA: " . $token);

			if (strpos($token, "Unauthorized") !== false) {
				$this->escribe_log("RS_LOG", "Login fallido - Usuario o password incorrectos: " . $user);

				$this->mostrarRespuesta($this->convertirJson(array('status' => "error", "error" => "Usuario o password incorrectos")), 200); 
			} else {
				$this->escribe_log("RS_LOG", "Login exitoso, llamar a getDatosLogin");

				$datos = $this->getDatosLogin($user);

				$this->escribe_log("RS_LOG", "DATOS LOGIN (RAW): " . $datos);

				$obj_json = json_decode($datos, true);

				if (!is_array($obj_json) || empty($obj_json)) {
					$this->escribe_log("RS_LOG", "ERROR: getDatosLogin no devolvió un JSON válido o vino vacío para user: " . $user);

					$this->mostrarRespuesta($this->convertirJson(array('status' => "error", "error" => "No fue posible obtener los datos del usuario")), 200);
					return;
				}

				$obj_json2 = $obj_json[0];
				
				$this->escribe_log("RS_LOG", "asignando valores a variables");
				$nombre = $obj_json2["NOMBRE"];
				$apellido = $obj_json2["APELLIDO"];
				$cargo = $obj_json2["CARGO"];
				$codigo_externo = $obj_json2["CODIGO_EXTERNO"];
				$email = $obj_json2["EMAIL"];
				$empresa = $obj_json2["EMPRESA"];
				$foto = $obj_json2["FOTO"];
				$id_empresa_grupo_usuario = $obj_json2["ID_EMPRESA_GRUPO_USUARIO"];
				$id_usuario = $obj_json2["ID_USUARIO"];
				$pais = $obj_json2["PAIS"];
				$st_ciudad = $obj_json2["ST_CIUDAD"];
				$st_codigo_externo = $obj_json2["ST_CODIGO_EXTERNO"];
				$st_direccion = $obj_json2["ST_DIRECCION"];
				$st_id_tienda = $obj_json2["ST_ID_TIENDA"];
				$st_imagen = $obj_json2["ST_IMAGEN"];
				$st_nemotecnico = $obj_json2["ST_NEMOTECNICO"];
				$st_nombre = $obj_json2["ST_NOMBRE"];
				$plataforma_pago_med_pagos = $obj_json2["PLATAFORMA_PAGO_MED_PAGOS"];
				$plataforma_pago_pass = $obj_json2["PLATAFORMA_PAGO_PASS"];
				$plataforma_pago_url = $obj_json2["PLATAFORMA_PAGO_URL"];
				$plataforma_pago_user = $obj_json2["PLATAFORMA_PAGO_USER"];
				$politica_cambio = $obj_json2["POLITICA_CAMBIO"];
				$ticket_cambio = $obj_json2["TICKET_CAMBIO"];
				$url_servicio = $obj_json2["URL_SERVICIO"];

				$this->escribe_log("RS_LOG", "ID_USUARIO: " . $id_usuario . " | ID_TIENDA: " . $st_id_tienda . " | PAIS: " . $pais);
				$this->escribe_log("RS_LOG", "paso 1");
				
				// Asignaciones
				$BASE_API    = "";
				$CLOVER_BASE = "";
				$DEVICE_ID   = "";
				$MERCHANT_ID = "";
				$POS_ID      = "";
				$POS_KEY     = "";

				
				$version_apk = $this->_version_apk;
				$usuario = [
							[
								"id_usuario" => "$id_usuario",
								"codigo_externo" => "$codigo_externo",
								"nombre" => "$nombre",
								"apellido" => "$apellido",
								"email" => null,
								"foto" => null,
								"cargo" => null,
								"id_empresa_grupo_usuario" => null,
								"empresa" => "$empresa",
								"pais" => "$pais",
								"tiendas" => [
									[
										"id_tienda" => "$st_id_tienda",
										"version_apk" => "$version_apk",
										"codigo_externo" => "$st_codigo_externo",
										"nemotecnico" => "$st_nemotecnico",
										"nombre" => "$st_nombre",
										"imagen" => null,
										"direccion" => "$st_direccion",
										"ciudad" => "$st_ciudad",
										"politica_cambio" => "",
										"ticket_cambio" => "",
										"url_servicio" => null,
										"plataforma_pago_url" => "$plataforma_pago_url",
										"plataforma_pago_user" => "$plataforma_pago_user",
										"plataforma_pago_pass" => "$plataforma_pago_pass",
										"plataforma_pago_med_pagos" => "$plataforma_pago_med_pagos",
										"config_pos_base" => "$CLOVER_BASE",
										"device_id" => "$DEVICE_ID",
										"merchant_id" => "$MERCHANT_ID",
										"pos_id" => "$POS_ID",
										"pos_key" => "$POS_KEY",
										"base_api" => "$BASE_API"
									]
								],
								"permisos" => [
									["modulo" => "reserva"],
									["modulo" => "inventario_offline"],
									["modulo" => "recepcion_offline"],
									["modulo" => "transferencia"],
									["modulo" => "devolucion"],
									["modulo" => "vendedor"],
									["modulo" => "crear_cliente"]
								],
								"tipos_venta" => [
									["id_tipo_venta" => 1, "nombre" => "Venta Rapida"],
									["id_tipo_venta" => 2, "nombre" => "Venta con despacho a domicilio"],
									["id_tipo_venta" => 3, "nombre" => "Reserva venta"]
								]
							]
						];

				$this->escribe_log("RS_LOG", "Respuesta final armada correctamente para user: " . $user);
				
				$this->mostrarRespuesta($this->convertirJson(array('status' => "ok", "error" => "", "token" => "NOAPLICA", "usuario"=> $usuario )), 200); 
			}		
		} catch (Exception $e) {
			$this->escribe_log("RS_LOG", "EXCEPTION getLogin: " . $e->getMessage());

			$this->mostrarRespuesta($this->convertirJson(array('status' => "error", "error" => "Error inesperado al iniciar sesión")), 200);
		}				
	}

	private function obtieneDatosVendedores($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select e.user_name ID_VENDEDOR
										, Upper(e.full_name) NOMBRE 
										from rps.employee e, RPS.employee_store s, rps.document d
										where d.sid = $sid
										and s.store_sid = d.store_sid
										and s.empl_sid = e.sid
										order by e.full_name asc 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtieneDatosClientes($store, $texto, $ip) 
	{  	
		try {
			$conn = $this->conectarDBOracle();

			if (!$conn) {
				return json_encode([
					'estado' => 'error',
					'msg' => 'No se pudo conectar a Oracle CMS'
				]);
			}

			$sql = "
				SELECT SID,FIRST_NAME,LAST_NAME,INFO1
				FROM rps.customer c
				WHERE (
					UPPER(info1) LIKE UPPER(:texto)
					OR UPPER(first_name) LIKE UPPER(:texto)
					OR UPPER(last_name) LIKE UPPER(:texto)
				)
				AND sbs_sid = (
					SELECT sbs_sid 
					FROM rps.store 
					WHERE sid = :store
				)
				AND ACTIVE = 1
				AND rownum <= 50
			";

			$stid = oci_parse($conn, $sql);

			$textoLike = '%' . $texto . '%';

			oci_bind_by_name($stid, ':texto', $textoLike);
			oci_bind_by_name($stid, ':store', $store);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				return json_encode([
					'estado' => 'error',
					'msg' => $e['message']
				]);
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			if ($nrows > 0) {
				return $this->convertirJson($res); 
			}

			return "[]";

		} catch (Exception $e) {
			return json_encode([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]);
		}			
	}
	
	
	
	private function obtieneDatosVendedor($user_name) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select e.user_name ID_VENDEDOR
										, Upper(e.full_name) NOMBRE 
										from rps.employee e
										where e.user_name = '$user_name' 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	private function obtieneDatosCabVentaDTE($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select c.info1 RUT_CLIENTE
											  , TRIM(c.first_name ||' '||c.last_name) NOMBRE_CLIENTE
											  , d.employee1_login_name ID_USUARIO
											  , d.transaction_total_amt MONTO
											  , d.store_no NUMERO_TIENDA
										from rps.document d,rps.customer c
										where d.sid = $sid
										and c.sid(+) = d.bt_cuid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosDetVentaDTE($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select i.alu SKU
											, description1 NOMBRE
											, description1 DESCRIPCION
											, i.qty CANTIDAD
											, i.price PRECIO_UNITARIO
											, i.qty * i.price PRECIO_TOTAL
										from rps.document d, rps.document_item i
										where d.sid = $sid
										and i.doc_sid = d.sid
										order by i.item_pos asc
									  ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	private function obtieneDatosTiendaDTE($num_tienda) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select s.fiscal_code RUT_EMPRESA
											  ,replace(replace(replace(REPLACE(s.address2,'º',''),'ñ','n'),'Ñ','N'),'''','') DIRECION_DTE
											  ,s.udf2_string  GIRO_DTE
											  ,'2008-03-24'  FECHA_RESOLUCION
											  ,s.udf4_string  RAZON_SOCIAL
											  ,s.udf1_string  COD_SII_SUCURSAL
											  ,replace(replace(replace(REPLACE(s.address5,'º',''),'ñ','n'),'Ñ','N'),'''','') COMUNA
											  ,replace(replace(replace(REPLACE(s.address4,'º',''),'ñ','n'),'Ñ','N'),'''','') ciudad
										from rps.store s
										where s.store_no = $num_tienda
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	} 



	private function emitirDTE($tipo_dte,$rut_cliente,$nombre_cliente,$id_usuario, $monto,$json_datos_tienda,$json_productos)
	{	

		if($tipo_dte!="" && $monto !="" && $json_datos_tienda !=""){
			$urldte = "http://localhost:8089/WSFactLocal/DteLocal.asmx?WSDL";
			//$urldte = "http://10.30.64.139:81/WSFactLocal/DteLocal.asmx?WSDL";
			$this->escribe_log("CierraVenta", $urldte);
			
			$obj_json = json_decode($json_datos_tienda, true);
			$result	 = $obj_json[0];
				
			$rut_empresa = $result["RUT_EMPRESA"];
			$direcion_dte = $result["DIRECION_DTE"];
			$giro_dte = $result["GIRO_DTE"];
			$fecha_resolucion = $result["FECHA_RESOLUCION"];
			$razon_social = $result["RAZON_SOCIAL"];
			$cod_sii_sucursal = $result["COD_SII_SUCURSAL"];
			$comuna = $result["COMUNA"];
			$ciudad =  $result["CIUDAD"];
			$porc_iva = 19;
			$date = date("d/m/Y"); 
			$boleta = "";
			$mensaje_error  = "";
			$mensaje_boleta = "";
			$detalleProd = "";
			$detalleProdDte = "";
			$emaildte="";
				
			$monto_total = round($monto);
			$cont = 1;

			if($monto > 0){

					$result_json = json_decode($json_productos, true);
					foreach ($result_json as $k => $producto) {

						$sku = $producto["SKU"];
						$nombre = $producto["NOMBRE"];
						$descripcion = $producto["DESCRIPCION"];
						$cantidad = $producto["CANTIDAD"];
						$precio_unitario = $producto["PRECIO_UNITARIO"];
						$precio_total = $producto["PRECIO_TOTAL"];
						
						$detalleProdDte = $detalleProdDte."<Detalle>
										<NroLinDet>$cont</NroLinDet>
										<CdgItem>
											<TpoCodigo>ALU</TpoCodigo>
											<VlrCodigo>$sku</VlrCodigo>
										</CdgItem>
										<NmbItem>$nombre</NmbItem>
										<DscItem>$descripcion</DscItem>
										<QtyItem>$cantidad</QtyItem>
										<UnmdItem>Un.</UnmdItem>
										<PrcItem>$precio_unitario</PrcItem>
										<MontoItem>$precio_total</MontoItem>
									</Detalle>";
									
									$cont = $cont  + 1;
					}
					
					
					if($rut_cliente == ""){
						$rut_cliente = "66666666-6";
						$nombre_cliente = "CLIENTE VENTA RAPIDA";
					}	

					$client = new SoapClient(trim($urldte));
					$resultdte = $client->Solicitar_Folio(array('RutEmpresa' => str_replace("-","",$rut_empresa) ,'TipoDocto' => $tipo_dte));
					$status_dte = $resultdte->Solicitar_FolioResult->Estatus;
					
					if($status_dte  == "0"){
						$boleta = $resultdte->Solicitar_FolioResult->Folio;

						$sysdatetime = date("YmdHis", time());
						$timestamp = date("Y-m-d")."T".date("H:i:s");
						$fecha_emision = date("Y-m-d");
						$rut_receptor = $rut_cliente;
						$nombre_receptor = $nombre_cliente;
						$direcion_receptor = "";
						$comuna_receptor = "";
						$ciudad_receptor = "";
						
						$monto_neto = round($monto_total / (1 + ($porc_iva/100) ));
						$monto_exento = 0;
						$monto_iva = round($monto_total - $monto_neto) ;
						$idcabecera = "R".$rut_empresa."T".$tipo_dte."F".$boleta;
						$vendedor = $id_usuario;
						$direcion_dte = $direcion_dte;// substr($direcion_dte,0,70);
						$giro_dte = $giro_dte; //substr($giro_dte,0,80);	
						$mto_email = "";
						if($emaildte != ""){
							$mto_email = "<Referencia>
											<NroLinRef>2</NroLinRef>
											<CodRef>MTO</CodRef>
											<RazonRef>$emaildte</RazonRef>
											<CodVndor ></CodVndor>
											<CodCaja ></CodCaja>
										</Referencia>";
						}
										
						$plantillaDTEBoleta = "<EnvioBOLETA version=\"1.0\"  xmlns=\"http://www.sii.cl/SiiDte\" xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\" xsi:schemaLocation = \"http://www.sii.cl/SiiDte EnvioBOLETA_v11.xsd\">
												<SetDTE ID = \"ENVBOL-$sysdatetime\">
													<Caratula version = \"1.0\">
														<RutEmisor>$rut_empresa</RutEmisor>
														<RutEnvia>$rut_empresa</RutEnvia>
														<RutReceptor>$rut_receptor</RutReceptor>
														<FchResol>$fecha_resolucion</FchResol>
														<NroResol>1</NroResol>
														<TmstFirmaEnv>$timestamp</TmstFirmaEnv>
														<SubTotDTE>
															<TpoDTE>$tipo_dte</TpoDTE>
															<NroDTE>$boleta</NroDTE>
														</SubTotDTE>
													</Caratula>
													<DTE version = \"1.0\">
														<Documento ID = \"$idcabecera\">
															<Encabezado>
																<IdDoc>
																	<TipoDTE>$tipo_dte</TipoDTE>
																	<Folio>$boleta</Folio>
																	<FchEmis>$fecha_emision</FchEmis>
																	<IndServicio>1</IndServicio>
																	<FchVenc>$fecha_emision</FchVenc>
																</IdDoc>
																<Emisor>
																	<RUTEmisor>$rut_empresa</RUTEmisor>
																	<RznSocEmisor>$razon_social</RznSocEmisor>
																	<GiroEmisor>$giro_dte</GiroEmisor>
																	<CdgSIISucur>$cod_sii_sucursal</CdgSIISucur>
																	<DirOrigen>$direcion_dte</DirOrigen>
																	<CmnaOrigen>$comuna</CmnaOrigen>
																	<CiudadOrigen>$ciudad</CiudadOrigen>
																</Emisor>
																<Receptor>
																	<RUTRecep>$rut_receptor</RUTRecep>
																	<RznSocRecep>$nombre_receptor</RznSocRecep>
																	<DirRecep>$direcion_receptor</DirRecep>
																	<CmnaRecep>$comuna_receptor</CmnaRecep>
																	<CiudadRecep>$ciudad_receptor</CiudadRecep>
																</Receptor>
																<Totales>
																	<MntNeto>$monto_neto</MntNeto>
																	<MntExe>$monto_exento</MntExe>
																	<IVA>$monto_iva</IVA>
																	<MntTotal>$monto_total</MntTotal>
																</Totales>
															</Encabezado>
															$detalleProdDte
															<Referencia>
																<NroLinRef>1</NroLinRef>
																<CodRef>CAJA</CodRef>
																<RazonRef ></RazonRef>
																<CodVndor>$vendedor</CodVndor>
																<CodCaja>RS</CodCaja>
															</Referencia>
															$mto_email
														</Documento>
													</DTE>
												</SetDTE>
											</EnvioBOLETA>";
															
							$plantillaDTEBoleta = str_replace(
										array('ñ', 'Ñ','Á','É','Í','Ó','Ú','á','é','í','ó','ú','&'),
										array('n', 'N','A','E','I','O','U','a','e','i','o','u','Y'),
										$plantillaDTEBoleta
									);					
							
							$this->escribe_log("CierraVenta", $plantillaDTEBoleta);
							
							$soap_data = array('ArchivoTXT' => $plantillaDTEBoleta,'TipoArchivo' => 'XML');	
							$resultdte2 = $client->Carga_TXTBoleta($soap_data);
							$status_dte2 = $resultdte2->Carga_TXTBoletaResult->Estatus;
							
							if($status_dte2  != "0"){
									return "ERROR|No se pudo generar la boleta, por favor contactese con el administrador. Codigo error =".$result2->Carga_TXTBoletaResult->Estatus;	
							}else{
								//$env_xml = base64_encode($plantillaDTEBoleta);
								//$resp_pdf = base64_encode($resultdte2->Carga_TXTBoletaResult->PDF);
								$resp_xml = base64_encode($resultdte2->Carga_TXTBoletaResult->XML);
								return "OK|$boleta|$resp_xml";	
							}		
					}else{
						return "ERROR|No se pudo obtener folio para el DTE, por favor contactese con el administrador";	
					}					
			}else{
				return "ERROR|El monto de la boleta debe ser mayor que 0";	
			}		
		
		}else{
			return "ERROR|No se han ingresado parametros";	
		}//fin el if($tipo_dte!="" && $monto !="")
	}//fin de la funcion
	
	private function obtieneTED($xml_b64) 
	{  	
		try {

			$xml = base64_decode($xml_b64);
			$pos_ini = strpos($xml, "<TED version=\"1.0\">");
			$pos_fin = strpos($xml, "</TED>");
			$ted = substr($xml,$pos_ini, $pos_fin - $pos_ini);
			
			return str_replace("<TED version=\"1.0\">","<TED>",$ted."</TED>");
		} catch (Exception $e) {
			return "";
		}			
	} 
	
	/*METODOS PARA INTEGRACION CON RSAMSONITE*/
	private function obtenerToken($ip) 
	{  	
		try {
			$json_token = $this->tokenBBDD();
			if($json_token == ""){
				$conn = $this->conectarDBOracle($ip);
				$stid = oci_parse($conn, "	DELETE FROM REPORTUSER.TKPY_RS_PARAMETROS
											where TIPO = 'TOKEN'
										 ");
		
				$r = oci_execute($stid);
				
			
				$url = 'http://'.$ip.'/v1/rest/auth';
				$this->escribe_log("Login", "$url ");
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				$pos = strpos($header, "Auth-Nonce:");
				$AuthNonce = trim(str_replace("Auth-Nonce:","",substr($header, $pos,22)));

				$AuthNonceNumerico = intval($AuthNonce,10);
				$AuthNonceResponse =(intval($AuthNonceNumerico/13,10)%99999)*17;

				curl_close($curl);
				


				$url = 'http://'.$ip.'/v1/rest/auth?usr='.$this->getVar("{wTB2j-D7KtU0VS6FurM7Cxrb4gZiuLGXCYzTak50evGo_oHcTsAxmQ_9mwZ9}").'&pwd='.$this->getVar("{lNN3hbmCyalIflpdcfvLQqXQ_AR-PEPw_jYrt4_St6G7vIbJEsYsilDvkVchxO-KVeWS}");
				$curl = curl_init();

				$this->escribe_log("Login", "url de login : ".$url);
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Nonce: $AuthNonce",
						"Auth-Nonce-Response: $AuthNonceResponse",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);

				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
				
				$pos = strpos($header, "Auth-Session:");
				$AuthSession = trim(str_replace("Auth-Session:","",substr($header, $pos,47)));
				curl_close($curl);				

				$conn = $this->conectarDBOracle($ip);
				$stid = oci_parse($conn, "	INSERT INTO REPORTUSER.TKPY_RS_PARAMETROS
											(TIPO,VALOR,FECHA,ACTIVO)
											VALUES ('TOKEN','$AuthSession',SYSDATE,'S')
										 ");
		
				$r = oci_execute($stid);
				
				
				$url = 'http://'.$ip.'/v1/rest/sit?ws=webclient';
				$curl = curl_init();
				
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_HEADER => true,
					CURLOPT_HTTPHEADER => [
						"Auth-Session: $AuthSession",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
					],
				]);
				
				$response = curl_exec($curl);
				$err = curl_error($curl);
				$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
				$header = substr($response, 0, $header_size);
								
				curl_close($curl);				

				
				
				return $AuthSession;
			}else{
				$obj_json = json_decode($json_token, true);
				$obj_json2 = $obj_json[0];
				$token = $obj_json2["TOKEN"];
				return $token;
			}	
		} catch (Exception $e) {
				
		}				
	}
	
	private function getPing() 
	{  	
		try {
			$this->mostrarRespuesta($this->convertirJson(array('status' => "ok", "msg" => "Ping Realizdo con exito")), 200);
		} catch (Exception $e) {
				
		}				
	}
	
	private function getVentasproceso() 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select d.sid id_venta
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,''))  nombre_cliente
											,d.bt_email correo
											,to_char(d.created_datetime,'dd-mm-yyyy HH24:mi') fecha
											,1 id_tipo_venta
											,null es_reserva
											,decode(d.status,0,1,2,1,3,1,4,2,d.status) id_estado_venta
											,c.info1 rut
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,'')) nombre
											,c.sid id_cliente
											,d.employee1_sid id_vendedor
											,d.employee1_full_name  nombre_vendedor
											,d.eft_invc_no id_pago
											from rps.document d, RPS.customer c,rps.employee e
											where d.status <> 4
											and d.origin_application = 'RSAMSONITE'
											and c.sid(+) = d.bt_cuid
											and e.sid(+) = d.employee1_sid
											and rownum <= 50
											order by d.created_datetime desc
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta(strtolower($this->convertirJson($res)), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getVentasFinalizadas() 
	{  	
		try {
			$conn = $this->conectarDBOracle();

			$fecha_desde = isset($_REQUEST['fecha_desde']) && $_REQUEST['fecha_desde'] != ''
				? $_REQUEST['fecha_desde']
				: date('Y-m-d');

			$fecha_hasta = isset($_REQUEST['fecha_hasta']) && $_REQUEST['fecha_hasta'] != ''
				? $_REQUEST['fecha_hasta']
				: date('Y-m-d');

			$id_vendedor = isset($_REQUEST['id_vendedor']) && $_REQUEST['id_vendedor'] != ''
				? $_REQUEST['id_vendedor']
				: '';

			$sql = "
				SELECT *
				FROM (
					SELECT 
						d.sid id_venta,
						TO_CHAR(d.created_datetime, 'dd-mm-yyyy HH24:mi') fecha,
						d.tracking_no,
						d.transaction_total_amt total,
						d.total_item_count,
						d.employee1_sid id_vendedor,
						d.employee1_full_name nombre_vendedor,
						t.tender_name
					FROM rps.document d
					LEFT JOIN rps.employee e 
						ON e.sid = d.employee1_sid
					INNER JOIN rps.tender t 
						ON t.doc_sid = d.sid
					WHERE d.status = 4
					AND d.origin_application = 'RSAMSONITE'
					AND d.created_datetime >= TO_DATE(:fecha_desde, 'YYYY-MM-DD')
					AND d.created_datetime < TO_DATE(:fecha_hasta, 'YYYY-MM-DD') + 1
					AND (
						:id_vendedor IS NULL 
						OR d.employee1_sid = :id_vendedor
					)
					ORDER BY d.created_datetime DESC
				)
				WHERE ROWNUM <= 50
			";

			$stid = oci_parse($conn, $sql);

			oci_bind_by_name($stid, ':fecha_desde', $fecha_desde);
			oci_bind_by_name($stid, ':fecha_hasta', $fecha_hasta);

			if ($id_vendedor == '') {
				$id_vendedor_bind = null;
			} else {
				$id_vendedor_bind = $id_vendedor;
			}

			oci_bind_by_name($stid, ':id_vendedor', $id_vendedor_bind);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => $e['message']
				]), 200);
				return;
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			if ($nrows > 0) {
				$this->mostrarRespuesta(strtolower($this->convertirJson([
					'estado' => 'ok',
					'data' => $res
				])), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'ok',
					'data' => []
				]), 200); 		
			}

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}				
	}
	
	private function getVenta($sid,$ip) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select d.sid id_venta
											,d.store_sid id_tienda 
											,c.sid id_cliente
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,''))  nombre_cliente
											,decode(d.status,0,1,2,1,3,1,4,2,d.status) id_estado_venta
											,d.transaction_total_amt monto
											,null trx_codigo_externo
											,null trx_codigo_autorizacion
											,null trx_num_operacion
											,d.tender_name trx_medio_pago
											,null trx_num_cuotas
											,null trx_estado
											,null id_tipo_dte
											,d.tracking_no num_folio_dte
											,d.bt_email email_envio
											,null fecha_pago
											,null unidades
											,3348 id_terminal
											,null id_venta_externo
											,null fecha_integracion
											,1 id_tipo_venta
											,null es_reserva
											,c.info1 rut
											,Trim(NVL(c.first_name,'Cliente Venta Rapida')||' '||NVL(c.last_name,''))  nombre
											,d.bt_email correo
											,d.eft_invc_no id_pago
											,d.employee1_sid id_vendedor
											,d.employee1_full_name  nombre_vendedor
											,'#ITEMS#' items
											from rps.document d, RPS.customer c,rps.employee e
											where d.sid = $sid
											and d.origin_application = 'RSAMSONITE'
											and c.sid(+) = d.bt_cuid
											and e.sid(+) = d.employee1_sid
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$json_cabecera = $this->convertirJson($res);
					$json_items = $this->getVentaDetalle($sid,$ip); 
					$json_cabecera_final = str_replace("#ITEMS#",$json_items,$json_cabecera);
					
					return $json_cabecera_final;
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	private function getVentaDetalle($sid,$ip) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select di.sid token
											,di.sid id_empresa_producto
											,di.alu sku
											,di.scan_upc ean
											,di.description1 descripcion_corta 
											,di.description1 descripcion_larga
											,null id_empresa_categoria
											,null talla
											,null color
											,null temporada
											,Round(price - tax_amt,2) precio_sin_impuesto
											,Round(price * di.qty,2) precio_con_impuesto
											,Round(disc_amt,2) descuento
											,di.qty cantidad
											,Round(orig_price - orig_tax_amt,2) precio_final_unitario_sin_imp
											,Round((orig_price - orig_tax_amt)*qty,2) precio_final_extendido_sin_imp
											,Round((price-tax_amt)/qty,2) precio_final_unitario_con_imp
											,Round(price,2) precio_final_extendido_con_imp
											,null lote
											,null serie
											,'S' activo
											,null codigo_externo_prod
											,row_version row_version
											,di.orig_price precio_original
										    ,di.price precio_venta
										    ,Round(di.disc_perc,2) porc_descuento
										    ,di.price * di.qty total 
											from rps.document_item di
											where di.doc_sid = $sid

											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$recalcular = "N";
					/*foreach ($res as $col) {
						$precio = intval($col["PRECIO_FINAL_EXTENDIDO_CON_IMP"]);
						$resto = $precio % 10;
						if($resto > 0 ){
							$precio_redondeado = $precio - $resto ;
							if($this->redondeaPrecio($sid,$col["TOKEN"],$ip,$col["ROW_VERSION"],$precio_redondeado) == "OK"){
								$recalcular = "S";
							}			
						}	
					}
					*/

					if($recalcular == "N"){
						return $this->convertirJson($res);
					}else{
						return $this->getVentaDetalle($sid,$ip);
					}		
				}
				else
				{
					return "[]";		
				}		

		} catch (Exception $e) {
			return "[]";
		}				
	}
	
	private function existeProducto($sku,$sid) 
	{  	

		try {

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select i.sid invn_sbs_item_sid 
												   ,d.store_sid fulfill_store_sid
												   ,d.sbs_no fulfill_store_sbs_no
												  ,d.store_no fulfill_store_no
											from rps.invn_sbs_item i,RPS.invn_sbs_item_qty q, rps.document d
											where d.sid = $sid
											and (UPPER(i.alu) = UPPER('$sku') or to_char(i.upc) = '$sku' or UPPER(i.description2) = UPPER('$sku'))
											and q.invn_sbs_item_sid = i.sid
											and q.qty > 0
											and q.store_sid = d.store_sid
										 ");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					
					return $this->convertirJson($res);
				}
				else
				{
					return "N";		
				}		

		} catch (Exception $e) {
			return "N";
		}				
	}
	
	private function getCrearVenta() 
	{  	

		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$sid_cliente = $_REQUEST['sid_cliente'];
			
			$this->escribe_log("RS_CREAR_VENTA", " ip = $ip");
			
			$token = $this->obtenerToken($ip); 
			$this->escribe_log("RS_CREAR_VENTA", " token = $token");
			$sid = $this->obtieneSid(); 
			$this->escribe_log("RS_CREAR_VENTA", " sid = $sid");
			$json_base = $this->obtieneDatosBase(); 
			$this->escribe_log("RS_CREAR_VENTA", " json_base = $json_base");

			$obj_json = json_decode($json_base, true);
			$obj_json2 = $obj_json[0];

			
			$created_by = $obj_json2["CREATED_BY"];
			$origin_application = $obj_json2["ORIGIN_APPLICATION"];
			$sbs_no = $obj_json2["SBS_NO"];
			$store_no = $obj_json2["STORE_NO"];
			$subsidiary_sid = $obj_json2["SUBSIDIARY_SID"];
			$store_sid = $obj_json2["STORE_SID"];

			$mensaje = '[{"sid": "'.$sid.'",
						"created_by": "'.$created_by.'",
						"origin_application": "'.$origin_application.'",
						"subsidiary_uid":"'.$subsidiary_sid.'",
						"store_uid":"'.$store_sid.'",
						"original_store_uid":"'.$store_sid.'",
						"pos_flag1": "101 e-Ticket"
						}]';
			
			
			$url = 'http://'.$ip.'/v1/rest/document';
			$this->escribe_log("RS_CREAR_VENTA", " url = $url");
		
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);


			curl_close($curl);
			$this->escribe_log("RS_CREAR_VENTA", " response = $response");
			
			$json_base = $this->getVenta($sid,$ip); 
			$json_base = strtolower($json_base);
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));
			
			$this->escribe_log("RS_CREAR_VENTA", " json_base = $json_base");
			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
				
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getAsociaClienteEnVenta() 
	{  	

		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$sid = $_REQUEST['sid'];
			$sid_cliente = $_REQUEST['sid_cliente'];
			
			$token = $this->obtenerToken($ip); 
			$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 

			$mensaje = '[{"bt_cuid":"'.$sid_cliente.'"}]';
			
			$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version.'';
		
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "PUT",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);


			curl_close($curl);
			
			$json_base = $this->getVenta($sid,$ip); 
			$json_base = strtolower($json_base);
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));
			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getBorrarVenta() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			
			$conn = $this->conectarDBOracle($ip);
			$stid = oci_parse($conn, "	DELETE FROM RPS.DOCUMENT
										where SID = $sid 
									 ");
	
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" =>"Registro Eliminado" )), 200); 
			}	
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getJsonVenta() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			
			$json_base = $this->getVenta($sid,$ip); 
			$json_base = str_replace('"[]"','[]',$json_base);
			$json_base = str_replace('"[','[',$json_base);
			$json_base = strtolower(str_replace(']"',']',$json_base));

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getVendedores() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			
			$json_base = $this->obtieneDatosVendedores($sid,$ip); 

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "data" => $json_base)), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getActualizaVendedor() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$vendedor =$_REQUEST['vendedor'];
			
			try {
				$json_base = $this->obtieneDatosVendedor($vendedor); 
				$obj_json = json_decode($json_base, true);
				$obj_json2 = $obj_json[0];
				$user_name = $obj_json2["ID_VENDEDOR"];
				$full_name = $obj_json2["NOMBRE"];
				
				$query_update = "	update RPS.document T
											set (employee1_login_name, employee1_full_name) 
											= (select e.user_name, Upper(e.full_name)
												from rps.employee e
												where e.user_name = '$vendedor')
											where T.SID = $sid
										";

				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, $query_update);
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'vendedor'=>"$full_name",  "msg" => "Proceso ejecutado exitosamente")), 200); 
				}
				

			} catch (Exception $e) {
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getClientes() 
	{  	
		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$id_tienda = isset($_REQUEST['id_tienda']) ? $_REQUEST['id_tienda'] : '';
			$texto = isset($_REQUEST['texto']) ? $_REQUEST['texto'] : '';

			if ($id_tienda == '') {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'Debe enviar id_tienda'
				]), 200);
				return;
			}

			$json_base = $this->obtieneDatosClientes($id_tienda, $texto, $ip); 

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'ok',
				'data' => json_decode($json_base, true)
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 500);
		}				
	}
	
	
	private function redondeaPrecio($sid,$item,$ip,$rownumber,$precio) 
	{  	

		try {
				$token = $this->obtenerToken($ip); 

				$mensaje = '[{"manual_disc_value": '.$precio.', "manual_disc_type": 0}]';

				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/item/'.$item.'?filter=row_version,eq,'.$rownumber;
				
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "PUT",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);
				if ($err) {
					return "$err";					
				} else {
					return "OK";
				}

		} catch (Exception $e) {
			return "$e";	
		}				
	}
	
	private function getAddProducto() 
	{  	

		try {
			$sid =$_REQUEST['sid'];
			$sku =$_REQUEST['sku'];
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			
			$this->escribe_log("BuscaProducto",$sid);
			$this->escribe_log("BuscaProducto",$sku);
			$this->escribe_log("BuscaProducto",$ip);
			
			$existe_producto = $this->existeProducto($sku,$sid); 

			if ($existe_producto == "N") {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No existe el producto o no tiene stock")), 200); 
			} else {
				$token = $this->obtenerToken($ip); 
				
				$obj_json = json_decode($existe_producto, true);
				$obj_json2 = $obj_json[0];

												  
				$invn_sbs_item_sid = $obj_json2["INVN_SBS_ITEM_SID"];
				$fulfill_store_sid = $obj_json2["FULFILL_STORE_SID"];
				$fulfill_store_sbs_no = $obj_json2["FULFILL_STORE_SBS_NO"];
				$fulfill_store_no = $obj_json2["FULFILL_STORE_NO"];


				$mensaje = '[{"origin_application": "RSAMSONITE",
							"invn_sbs_item_sid": "'.$invn_sbs_item_sid.'",
							"fulfill_store_sid": "'.$fulfill_store_sid.'",
							"document_sid":"'.$sid.'",
							"fulfill_store_sbs_no":"'.$fulfill_store_sbs_no.'",
							"fulfill_store_no":"'.$fulfill_store_no.'",
							"quantity": 1,
							"item_type": 1
							}]';
				
				
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/item';
				
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);

				$json_base = $this->getVenta($sid,$ip); 
				$json_base = str_replace('"[]"','[]',$json_base);
				$json_base = str_replace('"[','[',$json_base);
				$json_base = strtolower(str_replace(']"',']',$json_base));
				

				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
				}

				
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getBorrarProducto() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$sid =$_REQUEST['sid'];
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			
			$token = $this->obtenerToken($ip); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/item/'.$sid;
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "DELETE",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json_base)), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getModificarCantidadProducto() 
	{  	

		try {
			$docsid =$_REQUEST['docsid'];
			$sid =$_REQUEST['sid'];
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$cantidad =$_REQUEST['cantidad'];
			
			$mensaje = '[{
							"quantity": '.$cantidad.'
							}]';
							
			
			$token = $this->obtenerToken($ip); 
			$row_version = $this->obtieneRowversion("RPS.DOCUMENT_ITEM",$sid); 
			$url = 'http://'.$ip.'/v1/rest/document/'.$docsid.'/item/'.$sid.'?filter=row_version,eq,'.$row_version;
				
			$curl = curl_init();

			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "PUT",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Auth-Session: $token",
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
			],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);			

			if ($err) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "cantidad modificada exitosamente")), 200); 
			}
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getCierraVenta() 
	{  	
		/*el mensaje debe devolver
		estado --> el ok o error
		imprimir --> flag que imprime boleta debe ser "si"
		data --> base64 con el xml del dte
		*/	
		try {
			$sid =$_REQUEST['sid'];
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$mensaje =$_REQUEST['mensaje'];
			
			
			
			$this->escribe_log("CierraVenta", "************** getCierraVenta  ****************" );
			$this->escribe_log("CierraVenta", $sid);
			$this->escribe_log("CierraVenta", $ip);
			$this->escribe_log("CierraVenta", $mensaje);
			$imprimir = "si";
			$xml_dte = "";

			$json_data_pago = base64_decode($mensaje);
			$obj_data_pago  = json_decode($json_data_pago, true);
			
			$this->escribe_log("CierraVenta", "antes de obtener daos de cabecera");
			$datos_cab_venta = $this->obtieneDatosCabVentaDTE($sid);
			$this->escribe_log("CierraVenta", "antes de obtener datos de detalle");
			$datos_det_venta = $this->obtieneDatosDetVentaDTE($sid);
			
			$obj_cab_venta = json_decode($datos_cab_venta, true);
			

			$obj_json2 = $obj_cab_venta[0];
			$rut_cliente =  $obj_json2["RUT_CLIENTE"];
			$nombre_cliente =  $obj_json2["NOMBRE_CLIENTE"];
			$id_usuario =  $obj_json2["ID_USUARIO"];
			$monto = $obj_json2["MONTO"];
			$num_tienda = $obj_json2["NUMERO_TIENDA"];
			
			$this->escribe_log("CierraVenta", "antes de obtieneDatosTiendaDTE");
			$datos_tienda = $this->obtieneDatosTiendaDTE($num_tienda) ;
	
			$this->escribe_log("CierraVenta", "antes de emitirDte");
			$resp_dte = $this->emitirDTE("39",$rut_cliente,$nombre_cliente,$id_usuario, $monto,$datos_tienda,$datos_det_venta);
			
			$this->escribe_log("CierraVenta", $resp_dte);
			
			$explode_resp = explode("|", $resp_dte);

			if ($explode_resp[0] != "OK") {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $explode_resp[1])), 200); 
			} else {
				$folio = $explode_resp[1];
				$xml_b64 = $explode_resp[2];

				$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"];
				
				$json_log_smart = base64_decode($rdc_datos_adquirencia["LOG_SMART"]);
				$obj_log_smart  = json_decode($json_log_smart, true);

				$rdc_pos_transaction_details = $obj_log_smart['posTransactionDetail'];

				$marca_tarjeta = "";

				switch ($rdc_pos_transaction_details["cardAbbreviation"]) {
					case "VI":
						$marca_tarjeta = "VISA";
						break;
					case "MC":
						$marca_tarjeta = "MASTERCARD";
						break;
					case "CA":
						$marca_tarjeta = "CABAL";
						break;
					case "CR":
						$marca_tarjeta = "CREDENCIAL";
						break;
					case "AX":
						$marca_tarjeta = "AMEX";
						break;
					case "CE":
						$marca_tarjeta = "CERRADA";
						break;
					case "DC":
						$marca_tarjeta = "DINNERS";
						break;
					case "TP":
						$marca_tarjeta = "PRESTO";
						break;
					case "MG":
						$marca_tarjeta = "MAGNA";
						break;
					case "TM":
						$marca_tarjeta = "MAS (CENCOSUD)";
						break;
					case "RP":
						$marca_tarjeta = "RIPLEY";
						break;
					case "EX":
						$marca_tarjeta = "EXTRA";
						break;
					case "TC":
						$marca_tarjeta = "CMR";
						break;
					case "DB":
						$marca_tarjeta = "REDCOMPRA";
						break;
					default:
						$marca_tarjeta = $rdc_pos_transaction_details["cardAbbreviation"];
						break;
				}


				$medio_pago = "";
				$rdc_medio_pago = $obj_data_pago["medio_pago"];
				if(str_contains($rdc_medio_pago, "CR")){
					$medio_pago = "CREDITO_GETNET";
				}else{
					$medio_pago = "DEBITO_GETNET";
				}		

				$mensaje = '[{"origin_application":"RSAMSONITE"
							 ,"taken":'.$monto.'
							 ,"document_sid":"'.$sid.'"
							 ,"creditAuth":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
							 ,"authorization_code":"'.$rdc_datos_adquirencia["COD_AUTO"].'"
							 ,"eftdatabscust":"'.base64_encode($json_data_pago).'"
							 ,"tender_type":2
							 ,"tender_name":"'.$medio_pago.'"
							 ,"creditType":"'.$medio_pago.'"
							 ,"eftdata0":"'.str_replace("*","",$rdc_pos_transaction_details["cardLastNumbers"]).'"
							 ,"eftdata3":"'.str_replace("*","",$rdc_pos_transaction_details["cardLastNumbers"]).'"
							 ,"eftdata1":"'.str_replace("*","",$obj_data_pago["num_cuotas"]).'"
							 ,"eftdata2":"'.str_replace("*","",$marca_tarjeta).'"
							 ,"card_type_name":"'.$medio_pago.'"}]';
							
				$this->escribe_log("CierraVenta",$mensaje);
				$token = $this->obtenerToken($ip); 
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/tender/?sort=created_datetime,asc';
				$this->escribe_log("CierraVenta",$url);	
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);			
				$this->escribe_log("CierraVenta",$response);	
				
				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$ted = $this->obtieneTED($xml_b64);
					
					$mensaje2 = '[{"tracking_number":"'.$folio.'"
								  ,"fiscal_document_number":"'.$folio.'"
								  ,"udf_clob1":"'.str_replace('"','\"',$ted).'"
								  ,"comment2":"RSAMSONITE"}]';
								
					$this->escribe_log("CierraVenta",$mensaje2);
					$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
					$url2 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
					$this->escribe_log("CierraVenta",$url2);	
					$curl2 = curl_init();

					curl_setopt_array($curl2, [
					CURLOPT_URL => $url2,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_CUSTOMREQUEST => "PUT",
					CURLOPT_POSTFIELDS => $mensaje2,
					CURLOPT_HTTPHEADER => [
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
					],
					]);

					$response2 = curl_exec($curl2);
					$err2 = curl_error($curl2);
					curl_close($curl2);			
					$this->escribe_log("CierraVenta",$response2);
					if ($err2) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err2)), 200); 
					} else {
						$mensaje3 = '[{"status":4}]';
									
						$this->escribe_log("CierraVenta",$mensaje3);
						$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
						$url3 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
						$this->escribe_log("CierraVenta",$url3);	
						$curl3 = curl_init();

						curl_setopt_array($curl3, [
						CURLOPT_URL => $url3,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_ENCODING => "",
						CURLOPT_MAXREDIRS => 10,
						CURLOPT_TIMEOUT => 30,
						CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
						CURLOPT_SSL_VERIFYPEER => false,
						CURLOPT_CUSTOMREQUEST => "PUT",
						CURLOPT_POSTFIELDS => $mensaje3,
						CURLOPT_HTTPHEADER => [
						"Auth-Session: $token",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
						],
						]);

						$response3 = curl_exec($curl3);
						$err3 = curl_error($curl3);
						curl_close($curl3);			
						$this->escribe_log("CierraVenta",$response3);
						if ($err3) {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err3)), 200); 
						}else{
							
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'imprimir'=> "si",'folio'=> "$folio", "data" => "$xml_b64")), 200);
						}
					}
				}

			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function getCierraVentaUrovo()
	{
		/*
			Respuesta esperada:
			estado  -> ok/error
			folio   -> folio generado
			imprimir -> no, porque la impresión se realiza desde el middleware/app
			data    -> reservado
		*/

		try {
			$sid = $_REQUEST['sid'] ?? '';
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$mensajeRequest = $_REQUEST['mensaje'] ?? '';

			$this->escribe_log("CierraVenta", "************** getCierraVentaUrovo ****************");
			$this->escribe_log("CierraVenta", "SID: " . $sid);
			$this->escribe_log("CierraVenta", "IP: " . $ip);
			$this->escribe_log("CierraVenta", "MENSAJE_BASE64: " . $mensajeRequest);

			if (empty($sid) || empty($mensajeRequest)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Parámetros incompletos para cerrar venta Urovo.'
					)),
					200
				);
				return;
			}

			$json_data_pago = base64_decode($mensajeRequest, true);

			if ($json_data_pago === false || empty($json_data_pago)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible decodificar el mensaje de pago.'
					)),
					200
				);
				return;
			}

			$obj_data_pago = json_decode($json_data_pago, true);

			if (!is_array($obj_data_pago)) {
				$this->escribe_log("CierraVenta", "JSON pago inválido: " . $json_data_pago);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'El mensaje de pago no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"] ?? array();
			$montoSmart = $obj_data_pago["total"] ?? 0;

			/*
				Smart retorna el monto en centavos.
				Ejemplo:
				319900 = 3199.00 MXN

				Prism espera el monto en moneda normal.
			*/
			$monto = round(((float)$montoSmart) / 100, 2);

			/*
				LOG_SMART viene desde la app como JSON.
				No se debe aplicar base64_decode acá.

				Para Prism, eftdata0 debe quedar en base64 para auditoría.
			*/
			$logSmartRaw = $rdc_datos_adquirencia["LOG_SMART"] ?? '';

			if (empty($logSmartRaw)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No se recibió LOG_SMART en datos_adquirencia.'
					)),
					200
				);
				return;
			}

			$obj_smart = json_decode($logSmartRaw, true);

			if (!is_array($obj_smart)) {
				$this->escribe_log("CierraVenta", "LOG_SMART inválido: " . $logSmartRaw);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'LOG_SMART no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$this->escribe_log("CierraVenta", "**************** SMART RAW JSON ****************");
			$this->escribe_log("CierraVenta", $logSmartRaw);
			$this->escribe_log("CierraVenta", "************************************************");

			/*
				eftdata0 debe guardar el mensaje Smart en base64.
				Esto evita romper el JSON del tender y permite auditoría futura.
			*/
			$eftdata0Base64 = base64_encode($logSmartRaw);

			$cardType = $obj_smart["CARD_TYPE"] ?? '';
			$brandName = $obj_smart["BRAND_NAME"] ?? '';
			$cardName = $obj_smart["CARD_NAME"] ?? '';
			$authCode = $rdc_datos_adquirencia["COD_AUTO"]
				?? $obj_smart["TXN_APPROVAL_CODE"]
				?? '';

			$numTarjeta = $rdc_datos_adquirencia["NUM_TARJETA"]
				?? $obj_smart["ACCOUNT_NUMBER"]
				?? '';

			/*
				Según tu lógica:
				CARD_TYPE = 1 => crédito
				distinto de 1 => débito
			*/
			if ($cardType == "1") {
				$medio_pago = "RPSCRE";
				$tender_type = "2";
			} else {
				$medio_pago = "RPSDEB";
				$tender_type = "11";
			}

			/*
				Folio se obtiene acá, pero solo se incrementa después de cerrar correctamente.
			*/
			$folio = $this->obtenerFolioBBDD();
			$this->escribe_log("CierraVenta", "FOLIO: " . $folio);

			/*
				Importante:
				Construir JSON con json_encode.
				No concatenar manualmente, porque LOG_SMART contiene comillas, acentos, llaves, etc.
			*/
			$payloadTender = array(
				array(
					"origin_application" => "RSAMSONITE",
					"taken" => $monto,
					"document_sid" => (string)$sid,
					"creditAuth" => (string)$authCode,
					"authorization_code" => (string)$authCode,
					"eftdata0" => $eftdata0Base64,
					"eftdata1" => (string)$cardName,
					"eftdata2" => (string)$brandName,
					"tender_type" => (string)$tender_type,
					"tender_name" => (string)$brandName,
					"creditType" => (string)$medio_pago,
					"card_number" => substr((string)$numTarjeta, -4),
					"card_type_name" => (string)$medio_pago
				)
			);

			$mensajeTender = json_encode(
				$payloadTender,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);

			if ($mensajeTender === false) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible generar el JSON del tender.'
					)),
					200
				);
				return;
			}

			$this->escribe_log("CierraVenta", "************** PAYLOAD TENDER ****************");
			$this->escribe_log("CierraVenta", $mensajeTender);
			$this->escribe_log("CierraVenta", "**********************************************");

			$token = $this->obtenerToken($ip);

			/*
				1. Registrar tender.
			*/
			$urlTender = 'http://' . $ip . '/v1/rest/document/' . $sid . '/tender/?sort=created_datetime,asc';
			$this->escribe_log("CierraVenta", "URL TENDER: " . $urlTender);

			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => $urlTender,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensajeTender,
				CURLOPT_HTTPHEADER => array(
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
				),
			));

			$responseTender = curl_exec($curl);
			$errTender = curl_error($curl);
			$httpCodeTender = curl_getinfo($curl, CURLINFO_HTTP_CODE);
			curl_close($curl);

			$this->escribe_log("CierraVenta", "HTTP TENDER: " . $httpCodeTender);
			$this->escribe_log("CierraVenta", "RESPONSE TENDER: " . $responseTender);

			if ($errTender) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error registrando tender: ' . $errTender
					)),
					200
				);
				return;
			}

			if ($httpCodeTender < 200 || $httpCodeTender >= 300) {
				/*
					No cerrar venta si el tender falló.
					Esto evita el error: Document is not tendered properly.
				*/
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Prism rechazó el tender de la venta.',
						'detalle' => $responseTender
					)),
					200
				);
				return;
			}

			/*
				2. Cerrar documento.
			*/
			$payloadClose = array(
				array(
					"status" => 4,
					"document_number" => (int)$folio
				)
			);

			$mensajeClose = json_encode(
				$payloadClose,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);

			$this->escribe_log("CierraVenta", "PAYLOAD CLOSE: " . $mensajeClose);

			$row_version = $this->obtieneRowversion("RPS.DOCUMENT", $sid);
			$urlClose = 'http://' . $ip . '/v1/rest/document/' . $sid . '?filter=row_version,eq,' . $row_version;

			$this->escribe_log("CierraVenta", "URL CLOSE: " . $urlClose);

			$curlClose = curl_init();

			curl_setopt_array($curlClose, array(
				CURLOPT_URL => $urlClose,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "PUT",
				CURLOPT_POSTFIELDS => $mensajeClose,
				CURLOPT_HTTPHEADER => array(
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
				),
			));

			$responseClose = curl_exec($curlClose);
			$errClose = curl_error($curlClose);
			$httpCodeClose = curl_getinfo($curlClose, CURLINFO_HTTP_CODE);
			curl_close($curlClose);

			$this->escribe_log("CierraVenta", "HTTP CLOSE: " . $httpCodeClose);
			$this->escribe_log("CierraVenta", "RESPONSE CLOSE: " . $responseClose);

			if ($errClose) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error cerrando documento: ' . $errClose
					)),
					200
				);
				return;
			}

			if ($httpCodeClose < 200 || $httpCodeClose >= 300) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Prism rechazó el cierre del documento.',
						'detalle' => $responseClose
					)),
					200
				);
				return;
			}

			/*
				3. Incrementar folio solo después de cierre correcto.
			*/
			$conn = $this->conectarDBOracle();

			$stid = oci_parse($conn, "
				UPDATE REPORTUSER.TKPY_RS_PARAMETROS
				SET VALOR = VALOR + 1
				WHERE TIPO = 'FOLIO_RS'
				AND ACTIVO = 'S'
			");

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("CierraVenta", "Error actualizando FOLIO_RS: " . $e['message']);
			}

			/*
				4. Ajustes Prism posteriores al cierre.
			*/
			$stidSeq = oci_parse($conn, "
				UPDATE RPS.PRISM_SEQUENCE
				SET previous_value = previous_value - 1
				WHERE STORE_SID IS NULL
				AND WORKSTATION_SID IS NULL
				AND SEQ_LEVEL = 0
				AND DOC_SEQ_TYPE = 0
				AND TENANT_SID IS NOT NULL
			");

			$rSeq = oci_execute($stidSeq);

			if (!$rSeq) {
				$e = oci_error($stidSeq);
				$this->escribe_log("CierraVenta", "Error actualizando PRISM_SEQUENCE: " . $e['message']);
			}

			$stidDoc = oci_parse($conn, "
				UPDATE RPS.DOCUMENT
				SET CASHIER_LOGIN_NAME = EMPLOYEE1_LOGIN_NAME,
					CASHIER_FULL_NAME = EMPLOYEE1_FULL_NAME,
					employee1_sid = (
						SELECT sid
						FROM RPS.employee
						WHERE user_name = EMPLOYEE1_LOGIN_NAME
					),
					cashier_sid = (
						SELECT sid
						FROM RPS.employee
						WHERE user_name = EMPLOYEE1_LOGIN_NAME
					)
				WHERE origin_application = 'RSAMSONITE'
				AND SID = $sid
			");

			$rDoc = oci_execute($stidDoc);

			if (!$rDoc) {
				$e = oci_error($stidDoc);
				$this->escribe_log("CierraVenta", "Error actualizando cashier en DOCUMENT: " . $e['message']);
			}

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => "ok",
					'imprimir' => "no",
					'folio' => "$folio",
					'data' => ""
				)),
				200
			);

		} catch (Exception $e) {
			$this->escribe_log("CierraVenta", "EXCEPTION getCierraVentaUrovo: " . $e->getMessage());

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => "error",
					'msg' => $e->getMessage()
				)),
				200
			);
		}
	}
	
	
	private function getCierraVentaRedeban()
	{
		/*
			Respuesta esperada:
			estado  -> ok/error
			folio   -> folio generado
			imprimir -> no, porque la impresión se realiza desde el middleware/app
			data    -> reservado
		*/

		try {
			$sid = $_REQUEST['sid'] ?? '';
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$mensajeRequest = $_REQUEST['mensaje'] ?? '';

			$this->escribe_log("getCierraVentaRedeban", "************** getCierraVentaRedeban ****************");
			$this->escribe_log("getCierraVentaRedeban", "SID: " . $sid);
			$this->escribe_log("getCierraVentaRedeban", "IP: " . $ip);
			$this->escribe_log("getCierraVentaRedeban", "MENSAJE_BASE64: " . $mensajeRequest);

			if (empty($sid) || empty($mensajeRequest)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Parámetros incompletos para cerrar venta Redeban.'
					)),
					200
				);
				return;
			}
			$this->escribe_log("getCierraVentaRedeban", "MENSAJE_BASE64: " . $mensajeRequest);

			$json_data_pago = base64_decode($mensajeRequest, true);

			if ($json_data_pago === false || empty($json_data_pago)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible decodificar el mensaje de pago.'
					)),
					200
				);
				return;
			}

			$obj_data_pago = json_decode($json_data_pago, true);

			if (!is_array($obj_data_pago)) {
				$this->escribe_log("getCierraVentaRedeban", "JSON pago inválido: " . $json_data_pago);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'El mensaje de pago no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"] ?? array();
			$monto = $obj_data_pago["total"] ?? 0;

			/*
				LOG_REDEBAN viene desde la app como JSON.
				No se debe aplicar base64_decode acá.

				Para Prism, eftdata0 debe quedar en base64 para auditoría.
			*/
			$logSmartRaw = $rdc_datos_adquirencia["LOG_REDEBAN"] ?? '';

			if (empty($logSmartRaw)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No se recibió LOG_REDEBAN en datos_adquirencia.'
					)),
					200
				);
				return;
			}

			$obj_smart = json_decode($logSmartRaw, true);

			if (!is_array($obj_smart)) {
				$this->escribe_log("getCierraVentaRedeban", "REDEBAN inválido: " . $logSmartRaw);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'REDEBAN no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$this->escribe_log("getCierraVentaRedeban", "**************** REDEBAN RAW JSON ****************");
			$this->escribe_log("getCierraVentaRedeban", $logSmartRaw);
			$this->escribe_log("getCierraVentaRedeban", "************************************************");

			/*
				eftdata0 debe guardar el mensaje Smart en base64.
				Esto evita romper el JSON del tender y permite auditoría futura.
			*/
			$eftdata0Base64 = base64_encode($logSmartRaw);

			$cardType = $rdc_datos_adquirencia["TIPO_CUENTA"] ?? '';//$obj_smart["TIPO_CUENTA"] ?? '';
			$brandName = $rdc_datos_adquirencia["FRANQUICIA"] ?? '';//$obj_smart["FRANQUICIA"] ?? '';
			$cardName = $rdc_datos_adquirencia["FRANQUICIA"] ?? '';//$obj_smart["FRANQUICIA"] ?? '';
			$authCode = $rdc_datos_adquirencia["COD_AUTO"] ?? '';
			$NumCuotas = $rdc_datos_adquirencia["NUM_CUOTAS"] ?? '';

			$numTarjeta = $rdc_datos_adquirencia["NUM_TARJETA"] ?? '';

			/*
				Según tu lógica:
				CARD_TYPE = 1 => crédito
				distinto de 1 => débito
			*/
			if (stripos($cardType, "cr") !== false) {
				$medio_pago = "RPSCRE";
				$tender_type = "2";
			} else {
				$medio_pago = "RPSDEB";
				$tender_type = "11";
			}
			
			/*
				EMPEZAMOS FLUJO DE FACTURACION
			*/
			$conn = $this->conectarDBOracle();

			$stmtFact = oci_parse($conn, "
				BEGIN
					REPORTUSER.TKPY_GENERA_TRAMA_CO_BOLETA(
						P_SID       => :p_sid,
						P_RESPUESTA => :p_respuesta
					);
				END;
			");

			// Descriptor para el parámetro OUT tipo CLOB
			$pRespuesta = oci_new_descriptor($conn, OCI_D_LOB);

			oci_bind_by_name($stmtFact, ':p_sid', $sid);
			oci_bind_by_name($stmtFact, ':p_respuesta', $pRespuesta, -1, OCI_B_CLOB);

			$this->escribe_log("getCierraVentaRedeban", "Ejecutando TKPY_GENERA_TRAMA_CO_BOLETA_RS con SID: " . $sid);

			$rFact = oci_execute($stmtFact, OCI_DEFAULT);

			if (!$rFact) {
				$eFact = oci_error($stmtFact);
				$this->escribe_log("getCierraVentaRedeban", "Error ejecutando TKPY_GENERA_TRAMA_CO_BOLETA_RS: " . $eFact['message']);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible generar la trama de facturación.'
					)),
					200
				);
				return;
			}

			// Confirmar la transacción del procedimiento (quitar si el SP es solo lectura)
			oci_commit($conn);

			$respuestaFact = $pRespuesta->load();
			$pRespuesta->free();

			$this->escribe_log("getCierraVentaRedeban", "**************** RESPUESTA SP FACTURACION ****************");
			$this->escribe_log("getCierraVentaRedeban", $respuestaFact);
			$this->escribe_log("getCierraVentaRedeban", "************************************************************");

			if (empty($respuestaFact)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'El procedimiento de facturación no devolvió respuesta.'
					)),
					200
				);
				return;
			}

			/*
				Formatos esperados del SP:
				OK||XML||FOLIO
				ERROR||MENSAJE_ERROR
			*/
			$partesFact = explode("||", $respuestaFact);
			$estadoFact = strtoupper(trim($partesFact[0] ?? ''));

			if ($estadoFact === 'ERROR') {
				$mensajeErrorFact = trim($partesFact[1] ?? 'Error desconocido en facturación.');

				$this->escribe_log("getCierraVentaRedeban", "ERROR SP FACTURACION: " . $mensajeErrorFact);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error en facturación: ' . $mensajeErrorFact
					)),
					200
				);
				return;
			}

			if ($estadoFact !== 'OK' || count($partesFact) < 3) {
				$this->escribe_log("getCierraVentaRedeban", "Formato de respuesta inesperado del SP: " . $respuestaFact);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Formato de respuesta de facturación inválido (se esperaba OK||XML||FOLIO).'
					)),
					200
				);
				return;
			}

			$xmlFacturacion   = trim($partesFact[1]);
			$folioFacturacion = trim($partesFact[2]);

			$this->escribe_log("getCierraVentaRedeban", "XML FACTURACION (SP): " . $xmlFacturacion);
			$this->escribe_log("getCierraVentaRedeban", "FOLIO FACTURACION (SP): " . $folioFacturacion);
			
			
	        /*
				El folio de facturación viene con formato PREFIJO-NUMERO (ej: SETT-21497).
				Se parte por "-" para obtener sus componentes.
			*/
			$partesFolioFact = explode("-", $folioFacturacion);

			$prefijoFolioFact = trim($partesFolioFact[0] ?? '');
			$numeroFolioFact  = trim($partesFolioFact[1] ?? '');

			$this->escribe_log("getCierraVentaRedeban", "PREFIJO FOLIO FACTURACION: " . $prefijoFolioFact);
			$this->escribe_log("getCierraVentaRedeban", "NUMERO FOLIO FACTURACION: " . $numeroFolioFact);

			/*
				ENVÍO DE FACTURACIÓN A TEKAPPY (FactColombia)
			*/
			//$urlFacturacion = $this->obtenerUrlFacturacionParametro(__FUNCTION__);
			$urlFacturacion = 'http://localhost:8089/TekappyFacturacion/api/FactColombia';

			$this->escribe_log("getCierraVentaRedeban", "URL FACTURACION: " . $urlFacturacion);
			$this->escribe_log("getCierraVentaRedeban", "**************** XML ENVIADO A FACTURACION ****************");
			$this->escribe_log("getCierraVentaRedeban", $xmlFacturacion);
			$this->escribe_log("getCierraVentaRedeban", "*************************************************************");

			$curlFact = curl_init();

			curl_setopt_array($curlFact, array(
				CURLOPT_URL => $urlFacturacion,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $xmlFacturacion,
				CURLOPT_HTTPHEADER => array(
					"Content-Type: application/xml"
				),
			));

			$responseFact = curl_exec($curlFact);
			$errFact = curl_error($curlFact);
			$httpCodeFact = curl_getinfo($curlFact, CURLINFO_HTTP_CODE);
			curl_close($curlFact);

			$this->escribe_log("getCierraVentaRedeban", "HTTP FACTURACION: " . $httpCodeFact);
			$this->escribe_log("getCierraVentaRedeban", "**************** RESPUESTA FACTURACION (JSON) ****************");
			$this->escribe_log("getCierraVentaRedeban", $responseFact);
			$this->escribe_log("getCierraVentaRedeban", "*****************************************************************");

			if ($errFact) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error de conexión con el servicio de facturación: ' . $errFact
					)),
					200
				);
				return;
			}

			if ($httpCodeFact < 200 || $httpCodeFact >= 300) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'El servicio de facturación respondió con error HTTP ' . $httpCodeFact,
						'detalle' => $responseFact
					)),
					200
				);
				return;
			}

			$objFact = json_decode($responseFact, true);

			if (!is_array($objFact)) {
				$this->escribe_log("getCierraVentaRedeban", "Respuesta de facturación no es JSON válido: " . $responseFact);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'La respuesta del servicio de facturación no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$statusFact    = strtoupper(trim($objFact['status'] ?? ''));
			$codigoFact    = $objFact['codigo'] ?? '';
			$mensajeFact   = $objFact['mensaje'] ?? '';
			$cufeFact      = $objFact['cufe'] ?? '';
			$qrFact        = $objFact['qr'] ?? '';
			$xmlBase64Fact = $objFact['raw'] ?? '';
			$fechaDocumento = $objFact['fechaDocumento'] ?? '';
			

			if ($statusFact !== 'OK') {
				/*
					La factura NO fue aceptada por el servicio de facturación.
					Ej: "La longitud del campo Token Password no cumple con el rango permitido."
				*/
				$this->escribe_log("getCierraVentaRedeban", "FACTURACION RECHAZADA - Codigo: $codigoFact - Mensaje: $mensajeFact");

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Facturación rechazada: ' . $mensajeFact,
						'codigo' => $codigoFact
					)),
					200
				);
				return;
			}

			/*
				Se debe partir el CUFE en 3 segmentos de 25 caracteres cada uno.
			*/
			$cufeParte1 = substr($cufeFact, 0, 25);
			$cufeParte2 = substr($cufeFact, 25, 25);
			$cufeParte3 = substr($cufeFact, 50, 25);
			$cufeParte4 = substr($cufeFact, 75, 25);

			$this->escribe_log("getCierraVentaRedeban", "FACTURACION OK - CUFE: $cufeFact");
			$this->escribe_log("getCierraVentaRedeban", "CUFE PARTE 1: $cufeParte1");
			$this->escribe_log("getCierraVentaRedeban", "CUFE PARTE 2: $cufeParte2");
			$this->escribe_log("getCierraVentaRedeban", "CUFE PARTE 3: $cufeParte3");
			$this->escribe_log("getCierraVentaRedeban", "CUFE PARTE 4: $cufeParte4");


			/*
				Importante:
				Construir JSON con json_encode.
				No concatenar manualmente, porque LOG_SMART contiene comillas, acentos, llaves, etc.
				
				
				$NumCuotas
			*/
			$payloadTender = array(
				array(
					"origin_application" => "RSAMSONITE",
					"taken" => $monto,
					"document_sid" => (string)$sid,
					"creditAuth" => (string)$authCode,
					"authorization_code" => (string)$authCode,
					"eftdata0" => $eftdata0Base64,
					"eftdata1" => (string)$cardName,
					"eftdata2" => (string)$brandName,
					"eftdata4" => (string)$NumCuotas,
					"tender_type" => (string)$tender_type,
					"tender_name" => (string)$brandName,
					"creditType" => (string)$medio_pago,
					"card_number" => substr((string)$numTarjeta, -4),
					"card_type_name" => (string)$medio_pago
				)
			);
			
			

			$mensajeTender = json_encode(
				$payloadTender,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);

			if ($mensajeTender === false) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible generar el JSON del tender.'
					)),
					200
				);
				return;
			}

			$this->escribe_log("getCierraVentaRedeban", "************** PAYLOAD TENDER ****************");
			$this->escribe_log("getCierraVentaRedeban", $mensajeTender);
			$this->escribe_log("getCierraVentaRedeban", "**********************************************");

			$token = $this->obtenerToken($ip);

			/*
				1. Registrar tender.
			*/
			$urlTender = 'http://' . $ip . '/v1/rest/document/' . $sid . '/tender/?sort=created_datetime,asc';
			
			$this->escribe_log("getCierraVentaRedeban", "URL TENDER: " . $urlTender);

			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => $urlTender,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensajeTender,
				CURLOPT_HTTPHEADER => array(
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
				),
			));

			$responseTender = curl_exec($curl);
			$errTender = curl_error($curl);
			$httpCodeTender = curl_getinfo($curl, CURLINFO_HTTP_CODE);
			curl_close($curl);

			$this->escribe_log("getCierraVentaRedeban", "HTTP TENDER: " . $httpCodeTender);
			$this->escribe_log("getCierraVentaRedeban", "RESPONSE TENDER: " . $responseTender);

			if ($errTender) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error registrando tender: ' . $errTender
					)),
					200
				);
				return;
			}

			if ($httpCodeTender < 200 || $httpCodeTender >= 300) {
				/*
					No cerrar venta si el tender falló.
					Esto evita el error: Document is not tendered properly.
				*/
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Prism rechazó el tender de la venta.',
						'detalle' => $responseTender
					)),
					200
				);
				return;
			}
			
			
			
			/*Actualizar venta manual */
			
			$conn = $this->conectarDBOracle();



			$stid = oci_parse($conn, "
				UPDATE RPS.DOCUMENT
				SET 
				TRACKING_NO = :tracking_no,
				fiscal_doc_no = :tracking_no,
				custom0 = :custom0,
				custom1 = :custom1,
				custom2 = :custom2,
				custom3 = :custom3,
				custom4 = 'CUFE-SHA384',
				custom7 = :custom7,
				udf_clob = :udf_clob,
				cust_field = :cust_field
				WHERE SID = :sid
			");
			
			oci_bind_by_name($stid, ':tracking_no', $numeroFolioFact);
			oci_bind_by_name($stid, ':custom0', $cufeParte1);
			oci_bind_by_name($stid, ':custom1', $cufeParte2);
			oci_bind_by_name($stid, ':custom2', $cufeParte3);
			oci_bind_by_name($stid, ':custom3', $cufeParte4);
			oci_bind_by_name($stid, ':custom7', $fechaDocumento);
			oci_bind_by_name($stid, ':udf_clob', $qrFact);
			oci_bind_by_name($stid, ':cust_field', $prefijoFolioFact);

			oci_bind_by_name($stid, ':sid', $sid);


			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("getCierraVentaRedeban", "Error actualizando DOCUMENT MANUAL: " . $e['message']);
			}
			
			

			/*
				2. Cerrar documento.
			*/
			$payloadClose = array(
				array(
					"status" => 4
				)
			);
			
			
		/*	
			{
    "status": "OK",
    "mensaje": "Consulta exitosa.",
    "tracking_no": "SE311350",
    "cust_field": "SE31",
    "fiscal_doc_no": "1350",
    "Udf_Clob": "FecFac: 2026-05-31\r\nHorFac: 14:05:58-05:00\r\nNitFac: 900518732\r\nDocAdq: 52113010\r\nValFac: 100756.30\r\nValIva: 19143.70\r\nValOtroIm: 0.00\r\nValTolFac: 119900.00\r\nCUFE: 2325c64df6efe4933c442750e13f7b4d70b5c4644a62f5ed0d68da5242c2d7663d42d27875f62d5e4eeb4dbe09d8b840\r\nhttps://catalogo-vpfe.dian.gov.co/document/searchqr?documentkey=2325c64df6efe4933c442750e13f7b4d70b5c4644a62f5ed0d68da5242c2d7663d42d27875f62d5e4eeb4dbe09d8b840",
    "custom0": "2325c64df6efe4933c442750",
    "custom1": "e13f7b4d70b5c4644a62f5ed",
    "custom2": "0d68da5242c2d7663d42d278",
    "custom3": "75f62d5e4eeb4dbe09d8b840",
    "custom4": "CUFE-SHA384",
    "custom7": "2026-05-31 14:05:58"
}
*/

			$mensajeClose = json_encode(
				$payloadClose,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);

			$this->escribe_log("getCierraVentaRedeban", "PAYLOAD CLOSE: " . $mensajeClose);

			$row_version = $this->obtieneRowversion("RPS.DOCUMENT", $sid);
			$urlClose = 'http://' . $ip . '/v1/rest/document/' . $sid . '?filter=row_version,eq,' . $row_version;

			$this->escribe_log("getCierraVentaRedeban", "URL CLOSE: " . $urlClose);

			$curlClose = curl_init();

			curl_setopt_array($curlClose, array(
				CURLOPT_URL => $urlClose,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "PUT",
				CURLOPT_POSTFIELDS => $mensajeClose,
				CURLOPT_HTTPHEADER => array(
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
				),
			));

			$responseClose = curl_exec($curlClose);
			$errClose = curl_error($curlClose);
			$httpCodeClose = curl_getinfo($curlClose, CURLINFO_HTTP_CODE);
			curl_close($curlClose);

			$this->escribe_log("getCierraVentaRedeban", "HTTP CLOSE: " . $httpCodeClose);
			$this->escribe_log("getCierraVentaRedeban", "RESPONSE CLOSE: " . $responseClose);

			if ($errClose) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error cerrando documento: ' . $errClose
					)),
					200
				);
				return;
			}

			if ($httpCodeClose < 200 || $httpCodeClose >= 300) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Prism rechazó el cierre del documento.',
						'detalle' => $responseClose
					)),
					200
				);
				return;
			}

			/*
				3. Incrementar folio solo después de cierre correcto.
			*/
			$conn = $this->conectarDBOracle();

			$stid = oci_parse($conn, "
				UPDATE REPORTUSER.TKP_CORRELATIVO_DTE
				SET FOLIO_ACTUAL = FOLIO_ACTUAL + 1
				WHERE 
				TIPO_DOC = 'FACTURA'
			");

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("getCierraVentaRedeban", "Error actualizando TKP_CORRELATIVO_DTE: " . $e['message']);
			}

			/*
				4. Ajustes Prism posteriores al cierre.
			
			$stidSeq = oci_parse($conn, "
				UPDATE RPS.PRISM_SEQUENCE
				SET previous_value = previous_value - 1
				WHERE STORE_SID IS NULL
				AND WORKSTATION_SID IS NULL
				AND SEQ_LEVEL = 0
				AND DOC_SEQ_TYPE = 0
				AND TENANT_SID IS NOT NULL
			");

			$rSeq = oci_execute($stidSeq);

			if (!$rSeq) {
				$e = oci_error($stidSeq);
				$this->escribe_log("CierraVenta", "Error actualizando PRISM_SEQUENCE: " . $e['message']);
			}
			*/
			
			
			

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => "ok",
					'imprimir' => "no",
					'folio' => "$folioFacturacion",
					'data' => ""
				)),
				200
			);

		} catch (Exception $e) {
			$this->escribe_log("getCierraVentaRedeban", "EXCEPTION getCierraVentaRedeban: " . $e->getMessage());

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => "error",
					'msg' => $e->getMessage()
				)),
				200
			);
		}
	}
	
	

	private function getCierraVentaFiserv()
	{
		/*
			Respuesta esperada:
			estado  -> ok/error
			folio   -> folio generado
			imprimir -> no, porque la impresión se realiza desde el middleware/app
			data    -> reservado
		*/

		try {
			$sid = $_REQUEST['sid'] ?? '';
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$mensajeRequest = $_REQUEST['mensaje'] ?? '';

			$this->escribe_log("getCierraVentaFiserv", "************** getCierraVentaFiserv ****************");
			$this->escribe_log("getCierraVentaFiserv", "SID: " . $sid);
			$this->escribe_log("getCierraVentaFiserv", "IP: " . $ip);
			$this->escribe_log("getCierraVentaFiserv", "MENSAJE_BASE64: " . $mensajeRequest);

			if (empty($sid) || empty($mensajeRequest)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Parámetros incompletos para cerrar venta Redeban.'
					)),
					200
				);
				return;
			}

			$json_data_pago = base64_decode($mensajeRequest, true);

			if ($json_data_pago === false || empty($json_data_pago)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible decodificar el mensaje de pago.'
					)),
					200
				);
				return;
			}

			$obj_data_pago = json_decode($json_data_pago, true);

			if (!is_array($obj_data_pago)) {
				$this->escribe_log("getCierraVentaFiserv", "JSON pago inválido: " . $json_data_pago);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'El mensaje de pago no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"] ?? array();
			$monto = $obj_data_pago["total"] ?? 0;

			/*
				LOG_FISERV viene desde la app como JSON.
				No se debe aplicar base64_decode acá.

				Para Prism, eftdata0 debe quedar en base64 para auditoría.
			*/
			$logSmartRaw = $rdc_datos_adquirencia["LOG_FISERV"] ?? '';

			if (empty($logSmartRaw)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No se recibió LOG_FISERV en datos_adquirencia.'
					)),
					200
				);
				return;
			}

			$obj_smart = json_decode($logSmartRaw, true);

			if (!is_array($obj_smart)) {
				$this->escribe_log("getCierraVentaFiserv", "FISERV inválido: " . $logSmartRaw);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'FISERV no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$this->escribe_log("getCierraVentaFiserv", "**************** FISERV RAW JSON ****************");
			$this->escribe_log("getCierraVentaFiserv", $logSmartRaw);
			$this->escribe_log("getCierraVentaFiserv", "************************************************");

			/*
				eftdata0 debe guardar el mensaje Smart en base64.
				Esto evita romper el JSON del tender y permite auditoría futura.
			*/
			$eftdata0Base64 = base64_encode($logSmartRaw);

			$cardType = $rdc_datos_adquirencia["TIPO_CUENTA"] ?? '';//$obj_smart["TIPO_CUENTA"] ?? '';
			$brandName = $rdc_datos_adquirencia["FRANQUICIA"] ?? '';//$obj_smart["FRANQUICIA"] ?? '';
			$cardName = $rdc_datos_adquirencia["FRANQUICIA"] ?? '';//$obj_smart["FRANQUICIA"] ?? '';
			$authCode = $rdc_datos_adquirencia["COD_AUTO"] ?? '';
			$NumCuotas = $rdc_datos_adquirencia["NUM_CUOTAS"] ?? '';

			$numTarjeta = $rdc_datos_adquirencia["NUM_TARJETA"] ?? '';

			/*
				Según tu lógica:
				CARD_TYPE = 1 => crédito
				distinto de 1 => débito
			*/
			if (stripos($cardType, "cr") !== false) {
				$medio_pago = "RPSCRE";
				$tender_type = "2";
			} else {
				$medio_pago = "RPSDEB";
				$tender_type = "11";
			}
			
			/*
				EMPEZAMOS FLUJO DE FACTURACION
			*/
			$conn = $this->conectarDBOracle();

			$stmtFact = oci_parse($conn, "
				BEGIN
					REPORTUSER.TKPY_GENERA_TRAMA_UY_BOLETA(
						P_SID       => :p_sid,
						P_RESPUESTA => :p_respuesta
					);
				END;
			");

			// Descriptor para el parámetro OUT tipo CLOB
			$pRespuesta = oci_new_descriptor($conn, OCI_D_LOB);

			oci_bind_by_name($stmtFact, ':p_sid', $sid);
			oci_bind_by_name($stmtFact, ':p_respuesta', $pRespuesta, -1, OCI_B_CLOB);

			$this->escribe_log("getCierraVentaFiserv", "Ejecutando TKPY_GENERA_TRAMA_UY_BOLETA_RS con SID: " . $sid);

			$rFact = oci_execute($stmtFact, OCI_DEFAULT);

			if (!$rFact) {
				$eFact = oci_error($stmtFact);
				$this->escribe_log("getCierraVentaFiserv", "Error ejecutando TKPY_GENERA_TRAMA_UY_BOLETA_RS: " . $eFact['message']);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible generar la trama de facturación.'
					)),
					200
				);
				return;
			}

			// Confirmar la transacción del procedimiento (quitar si el SP es solo lectura)
			oci_commit($conn);

			$respuestaFact = $pRespuesta->load();
			$pRespuesta->free();

			$this->escribe_log("getCierraVentaFiserv", "**************** RESPUESTA SP FACTURACION ****************");
			$this->escribe_log("getCierraVentaFiserv", $respuestaFact);
			$this->escribe_log("getCierraVentaFiserv", "************************************************************");

			if (empty($respuestaFact)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'El procedimiento de facturación no devolvió respuesta.'
					)),
					200
				);
				return;
			}

			/*
				Formatos esperados del SP:
				OK||XML||FOLIO
				ERROR||MENSAJE_ERROR
			*/
			$partesFact = explode("||", $respuestaFact);
			$estadoFact = strtoupper(trim($partesFact[0] ?? ''));

			if ($estadoFact === 'ERROR') {
				$mensajeErrorFact = trim($partesFact[1] ?? 'Error desconocido en facturación.');

				$this->escribe_log("getCierraVentaFiserv", "ERROR SP FACTURACION: " . $mensajeErrorFact);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error en facturación: ' . $mensajeErrorFact
					)),
					200
				);
				return;
			}

			if ($estadoFact !== 'OK' || count($partesFact) < 3) {
				$this->escribe_log("getCierraVentaFiserv", "Formato de respuesta inesperado del SP: " . $respuestaFact);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Formato de respuesta de facturación inválido (se esperaba OK||XML||FOLIO).'
					)),
					200
				);
				return;
			}

			$xmlFacturacion   = trim($partesFact[1]);
			$folioFacturacion = trim($partesFact[2]);
			
			
			

			$this->escribe_log("getCierraVentaFiserv", "XML FACTURACION (SP): " . $xmlFacturacion);
			$this->escribe_log("getCierraVentaFiserv", "FOLIO FACTURACION (SP): " . $folioFacturacion);
			
			
			$partesXmlFacturacion = explode("|", $xmlFacturacion);
			$xml = (trim($partesXmlFacturacion[0] ?? ''));
			$jsonApi = (trim($partesXmlFacturacion[1] ?? ''));
			
			
			
			$xmlBase64 = base64_encode($xml);
			$jsonApi = str_replace('P_BASE_64', $xmlBase64, $jsonApi);
			$this->escribe_log("getCierraVentaFiserv", "JSON armado para enviar a Facturar: " . $jsonApi);
			
			
			
			
			
			
	        /*
				El folio de facturación viene con formato PREFIJO-NUMERO (ej: SETT-21497).
				Se parte por "-" para obtener sus componentes.
			*/
			$partesFolioFact = explode("-", $folioFacturacion);

			$prefijoFolioFact = trim($partesFolioFact[0] ?? '');
			$numeroFolioFact  = trim($partesFolioFact[1] ?? '');

			$this->escribe_log("getCierraVentaFiserv", "PREFIJO FOLIO FACTURACION: " . $prefijoFolioFact);
			$this->escribe_log("getCierraVentaFiserv", "NUMERO FOLIO FACTURACION: " . $numeroFolioFact);

			/*
				ENVÍO DE FACTURACIÓN A TEKAPPY (FactUruguay)
			*/
			
			
			
			
			
			//$urlFacturacion = $this->obtenerUrlFacturacionParametro(__FUNCTION__);
			$urlHermesWeb = 'https://api.hermesweb.net/api/Document/SendDocumentToAuthority';

			$this->escribe_log("getCierraVentaFiserv", "URL HERMESWEB: " . $urlHermesWeb);

			$curlFact = curl_init();

			curl_setopt_array($curlFact, array(
				CURLOPT_URL            => $urlHermesWeb,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING       => "",
				CURLOPT_MAXREDIRS      => 10,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_TIMEOUT        => 30,
				CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_SSL_VERIFYHOST => 0,
				CURLOPT_CUSTOMREQUEST  => "POST",
				CURLOPT_POSTFIELDS     => $jsonApi,
				CURLOPT_HTTPHEADER     => array(
					"Content-Type: application/json",
					"Authorization: Basic OTIzODc2NGItMjBjOS00NmY5LWE2OTYtM2E5MDJmMThhMmUyOnBrdDdqempxaXVlN3NjbQ=="
				),
			));

			$responseFact = curl_exec($curlFact);
			$errFact      = curl_error($curlFact);
			$httpCodeFact = curl_getinfo($curlFact, CURLINFO_HTTP_CODE);
			curl_close($curlFact);

            
			$this->escribe_log("getCierraVentaFiserv", "HTTP HERMESWEB: " . $httpCodeFact);
			$this->escribe_log("getCierraVentaFiserv", "**************** RESPUESTA HERMESWEB (RAW) ****************");
			$this->escribe_log("getCierraVentaFiserv", $responseFact);

			$objFact = json_decode($responseFact, true);

			// La respuesta de HermesWeb viene doble-serializada (string JSON dentro de string)
			if (is_string($objFact)) {
				$objFact = json_decode($objFact, true);
			}

			if (!is_array($objFact)) {
				$this->escribe_log("getCierraVentaFiserv", "Respuesta de facturación no es JSON válido: " . $responseFact);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'La respuesta del servicio de facturación no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			/*
				Mapeo real de campos según respuesta de HermesWeb (SendDocumentToAuthority)
			*/
			$successFact       = $objFact['Success'] ?? false;
			$codigoFact         = $objFact['Code'] ?? '';
			$mensajeFact        = $objFact['Description'] ?? '';
			$errorExceptionFact = $objFact['ErrorException'] ?? '';
			$globalDocumentId   = $objFact['GlobalDocumentId'] ?? '';
			$countryDocumentId  = $objFact['CountryDocumentId'] ?? '';
			$responseValueFact  = $objFact['ResponseValue'] ?? '';
			$otherDataFact      = $objFact['OtherData'] ?? null;
			$folioFact          = $objFact['Folio'] ?? 0;

			$this->escribe_log("getCierraVentaFiserv", "SUCCESS: " . var_export($successFact, true));
			$this->escribe_log("getCierraVentaFiserv", "CODE: " . $codigoFact);
			$this->escribe_log("getCierraVentaFiserv", "DESCRIPTION: " . $mensajeFact);
			$this->escribe_log("getCierraVentaFiserv", "ERROR EXCEPTION: " . $errorExceptionFact);
			$this->escribe_log("getCierraVentaFiserv", "GLOBAL DOCUMENT ID: " . $globalDocumentId);
			$this->escribe_log("getCierraVentaFiserv", "COUNTRY DOCUMENT ID: " . $countryDocumentId);
			$this->escribe_log("getCierraVentaFiserv", "FOLIO: " . $folioFact);
			
			$messagesFact = $objFact['Messages'] ?? array();
			$mensajesTexto = is_array($messagesFact) ? implode(' | ', $messagesFact) : (string) $messagesFact;

			// Extra: acá vienen QR y datos del CAE cuando Success = true
			$extraFact       = $objFact['Extra'] ?? array();
			$qrFact          = $extraFact['QR'] ?? '';
			$numeroCaeFact   = $extraFact['NumeroCAE'] ?? '';
			$desdeNumFact    = $extraFact['DesdeNum'] ?? '';
			$hastaNumFact    = $extraFact['HastaNum'] ?? '';
			$vencimientoCaeFact = $extraFact['VencimientoCAE'] ?? '';

			$this->escribe_log("getCierraVentaFiserv", "SUCCESS: " . var_export($successFact, true));
			$this->escribe_log("getCierraVentaFiserv", "GLOBAL DOCUMENT ID: " . $globalDocumentId);
			$this->escribe_log("getCierraVentaFiserv", "COUNTRY DOCUMENT ID: " . $countryDocumentId);
			$this->escribe_log("getCierraVentaFiserv", "FOLIO: " . $folioFact);
			$this->escribe_log("getCierraVentaFiserv", "MESSAGES: " . $mensajesTexto);
			$this->escribe_log("getCierraVentaFiserv", "QR: " . $qrFact);
			$this->escribe_log("getCierraVentaFiserv", "NUMERO CAE: " . $numeroCaeFact);
			$this->escribe_log("getCierraVentaFiserv", "VENCIMIENTO CAE: " . $vencimientoCaeFact);
			

			if ($successFact !== true) {
				/*
					Documento rechazado por HermesWeb (ej: Code 99 - error de validación,
					CAE vencido/no cargado, documento duplicado, etc.)
				*/
				$this->escribe_log("getCierraVentaFiserv", "FACTURACIÓN RECHAZADA: [" . $codigoFact . "] " . $mensajeFact . " - " . $errorExceptionFact);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'aprobado' => false,
						'codigo' => $codigoFact,
						'msg' =>   $errorExceptionFact ,
						'detalle' => $mensajeFact,
						'countryDocumentId' => $countryDocumentId
					)),
					200
				);
				return;
			}
			/*
				Importante:
				Construir JSON con json_encode.
				No concatenar manualmente, porque LOG_SMART contiene comillas, acentos, llaves, etc.
				
				
				$NumCuotas
			*/

			
			
			
			/*Actualizar venta manual */
			
			$fecha = new DateTime('now', new DateTimeZone('America/Montevideo'));
            $fechaDocumento = $fecha->format('Y-m-d H:i:s');
			
			$conn = $this->conectarDBOracle();



			$stid = oci_parse($conn, "
				UPDATE RPS.DOCUMENT
				SET 
				TRACKING_NO = :tracking_no,
				fiscal_doc_no = :fiscal_doc_no,
				custom7 = :custom7,
				udf_clob = :udf_clob,
				cust_field = :cust_field
				WHERE SID = :sid
			");
			
			oci_bind_by_name($stid, ':tracking_no', $folioFacturacion);
			oci_bind_by_name($stid, ':fiscal_doc_no', $numeroFolioFact);
			oci_bind_by_name($stid, ':custom7', $fechaDocumento);
			oci_bind_by_name($stid, ':udf_clob', $qrFact);
			oci_bind_by_name($stid, ':cust_field', $folioFacturacion);

			oci_bind_by_name($stid, ':sid', $sid);
			$this->escribe_log("getCierraVentaFiserv", "QRY DOCUMENT MANUAL: " . $stid);



			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("getCierraVentaFiserv", "Error actualizando DOCUMENT MANUAL: " . $e['message']);
			}
			
			

			/*
				2. Cerrar documento.
			*/
			
			$token = $this->obtenerToken($ip);
			
			$payloadClose = array(
				array(
					"status" => 4
				)
			);

			$mensajeClose = json_encode(
				$payloadClose,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);

			$this->escribe_log("getCierraVentaFiserv", "PAYLOAD CLOSE: " . $mensajeClose);

			$row_version = $this->obtieneRowversion("RPS.DOCUMENT", $sid);
			$urlClose = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;

			$this->escribe_log("getCierraVentaFiserv", "URL CLOSE: " . $urlClose);

			$curlClose = curl_init();

			curl_setopt_array($curlClose, array(
				CURLOPT_URL => $urlClose,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "PUT",
				CURLOPT_POSTFIELDS => $mensajeClose,
				CURLOPT_HTTPHEADER => array(
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
				),
			));

			$responseClose = curl_exec($curlClose);
			$errClose = curl_error($curlClose);
			$httpCodeClose = curl_getinfo($curlClose, CURLINFO_HTTP_CODE);
			curl_close($curlClose);

			$this->escribe_log("getCierraVentaFiserv", "HTTP CLOSE: " . $httpCodeClose);
			$this->escribe_log("getCierraVentaFiserv", "RESPONSE CLOSE: " . $responseClose);

			if ($errClose) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error cerrando documento: ' . $errClose
					)),
					200
				);
				return;
			}

			if ($httpCodeClose < 200 || $httpCodeClose >= 300) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Prism rechazó el cierre del documento.',
						'detalle' => $responseClose
					)),
					200
				);
				return;
			}

			/*
				3. Incrementar folio solo después de cierre correcto.
			*/
			$conn = $this->conectarDBOracle();

/* EL PROCEDIMIENTO CORRE EL FOLIO 
			$stid = oci_parse($conn, "
				UPDATE REPORTUSER.TKP_CORRELATIVO_DTE
				SET FOLIO_ACTUAL = FOLIO_ACTUAL + 1
				WHERE TIPO_DOCUMENTO = '101'
			");


			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("getCierraVentaFiserv", "Error actualizando FOLIO_RS: " . $e['message']);
			}
*/
			/*
				4. Ajustes Prism posteriores al cierre.
			
			$stidSeq = oci_parse($conn, "
				UPDATE RPS.PRISM_SEQUENCE
				SET previous_value = previous_value - 1
				WHERE STORE_SID IS NULL
				AND WORKSTATION_SID IS NULL
				AND SEQ_LEVEL = 0
				AND DOC_SEQ_TYPE = 0
				AND TENANT_SID IS NOT NULL
			");

			$rSeq = oci_execute($stidSeq);

			if (!$rSeq) {
				$e = oci_error($stidSeq);
				$this->escribe_log("CierraVenta", "Error actualizando PRISM_SEQUENCE: " . $e['message']);
			}
			*/
			

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => "ok",
					'imprimir' => "no",
					'qr' => "$qrFact",
					'folio' => "$folioFacturacion",
					'data' => ""
				)),
				200
			);

		} catch (Exception $e) {
			$this->escribe_log("getCierraVentaFiserv", "EXCEPTION getCierraVentaRedeban: " . $e->getMessage());

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => "error",
					'msg' => $e->getMessage()
				)),
				200
			);
		}
	}
	
		private function valorParametrosBBDD($nombreMetodo = '',$tipo)
	{	
		try {

			$conn = $this->conectarDBOracle();
			$sql = "
				SELECT VALOR
				FROM (
					SELECT VALOR
					FROM REPORTUSER.TKPY_RS_PARAMETROS
					WHERE TIPO = '".$tipo."'
					AND ACTIVO = 'S'
					ORDER BY FECHA DESC
				)
				WHERE ROWNUM = 1
			";
			$stid = oci_parse($conn, $sql);
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("valorParametrosBBDD", "Error obteniendo VALOR LATAM : " . $e['message']);
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if ($nrows > 0) {
			   return $this->convertirJson($res); 
			}
			return "";
		} catch (Exception $e) {
			$this->escribe_log("valorParametrosBBDD", "Error tokenBBDD LATAM: " . $e->getMessage());
			return "";
		}			
	} 
	
	private function valorConfiguracionPrismBBDD($nombreMetodo = '',$tipo)
	{	
		try {

			$conn = $this->conectarDBOracle();
			$sql = "
				SELECT VALOR
				FROM (
					SELECT VALOR
					FROM REPORTUSER.TKP_CONFIGURACION_PRISM
					WHERE NOMBRE_CONFIGURACION = '".$tipo."'
					AND ACTIVO = 1
				)
				WHERE ROWNUM = 1
			";
			$stid = oci_parse($conn, $sql);
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("valorParametrosBBDD", "Error obteniendo VALOR LATAM : " . $e['message']);
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if ($nrows > 0) {
			   return $this->convertirJson($res); 
			}
			return "";
		} catch (Exception $e) {
			$this->escribe_log("valorParametrosBBDD", "Error tokenBBDD LATAM: " . $e->getMessage());
			return "";
		}			
	} 
	
	
	
	
	
		private function getProcesarVentaFiserv()
	{
		try {
			$sid = $_REQUEST['sid'] ?? '';
			$cuotas = $_REQUEST['cuotas'] ?? 1;
			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$this->escribe_log("getProcesarVentaFiserv", "************** getProcesarVentaFiserv ****************");
			$this->escribe_log("getProcesarVentaFiserv", "SID: " . $sid);
			$this->escribe_log("getProcesarVentaFiserv", "CUOTAS: " . $cuotas);
			$this->escribe_log("getProcesarVentaFiserv", "IP: " . $ip);

			if (empty($sid)) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Parámetros incompletos para procesar venta Fiserv.'
					)),
					200
				);
				return;
			}

			/*
				Datos del documento de venta (workstation, cajero, fecha).
				Se recuperan de RPS.DOCUMENT igual que en el resto del middleware.
			*/
			$conn = $this->conectarDBOracle();

			$stmtDoc = oci_parse($conn, "
				SELECT
					WORKSTATION_NAME,
					CASHIER_LOGIN_NAME,
					CREATED_DATETIME,
					TRANSACTION_TOTAL_AMT
				FROM RPS.DOCUMENT
				WHERE SID = :sid
			");
			oci_bind_by_name($stmtDoc, ':sid', $sid);
			oci_execute($stmtDoc);
			$rowDoc = oci_fetch_assoc($stmtDoc);

			if (empty($rowDoc)) {
				$this->escribe_log("getProcesarVentaFiserv", "No se encontró el documento de venta SID: " . $sid);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No se encontró el documento de venta.'
					)),
					200
				);
				return;
			}

			$clientAppId = $rowDoc['WORKSTATION_NAME'] ?? '';
			$userId = $rowDoc['CASHIER_LOGIN_NAME'] ?? '';
			$monto = $rowDoc['TRANSACTION_TOTAL_AMT'] ?? '';
			
			
			$this->escribe_log("getProcesarVentaFiserv", "MONTO: " . $monto);


			/*
				Fecha/hora de la transaccion en el formato exacto que pide Fiserv:
				yyyyMMddHHmmssSSS (17 digitos: anio, mes, dia, hora, minuto, segundo, milisegundos)
			*/
			$fechaTransaccion = new DateTime('now', new DateTimeZone('America/Montevideo'));
			$transactionDateTime = $fechaTransaccion->format('YmdHis') . '000';

			/*
				TODO: CONFIRMAR ORIGEN REAL de estos valores.
				En el ejemplo de facturacion, valores similares (SBS_NO, STORE_NO) salen de
				obtenerContextoTiendaParametro() y de REPORTUSER.TKPY_RS_PARAMETROS_STORE.
				Se deja un helper propio para no asumir de mas — hay que completarlo con la
				fuente real (config de tienda, tabla de parametros, etc.).
			*/
			$jsonResponse = $this->valorParametrosBBDD(__FUNCTION__, 'POS_ID');
			$decoded = json_decode($jsonResponse, true);
			$config = (is_array($decoded) && isset($decoded[0])) ? $decoded[0] : null;
			$pos_id = $config['VALOR'] ?? '';
			$this->escribe_log("getProcesarVentaFiserv", "POS_ID = " . $pos_id);
			
			
			$jsonResponse = $this->valorParametrosBBDD(__FUNCTION__, 'SYSTEM_ID');
			$decoded = json_decode($jsonResponse, true);
			$config = (is_array($decoded) && isset($decoded[0])) ? $decoded[0] : null;
			$system_id = $config['VALOR'] ?? '';
			$this->escribe_log("getProcesarVentaFiserv", "SYSTEM_ID = " . $system_id);
			
			$jsonResponse = $this->valorConfiguracionPrismBBDD(__FUNCTION__, 'POS - Sec. InvoiceNumber');
			$decoded = json_decode($jsonResponse, true);
			$config = (is_array($decoded) && isset($decoded[0])) ? $decoded[0] : null;
			$invoice_number = $config['VALOR'] ?? '';
			$this->escribe_log("getProcesarVentaFiserv", "POS - Sec. InvoiceNumber = " . $invoice_number);
			
			
			$jsonResponse = $this->valorParametrosBBDD(__FUNCTION__, 'STORE_DEFAULT');
			$decoded = json_decode($jsonResponse, true);
			$config = (is_array($decoded) && isset($decoded[0])) ? $decoded[0] : null;
			$branch = $config['VALOR'] ?? '';
			$this->escribe_log("getProcesarVentaFiserv", "STORE_DEFAULT = " . $branch);
			

			$payloadVenta = array(
				"sid" => (string) $sid,
				"monto" => (float) $monto,
				"cuotas" => (int) $cuotas,
				"PosID" => $pos_id,
				"SystemId" => $system_id,
				"Branch" => (string) $branch,
				"ClientAppId" => (string) $clientAppId,
				"UserId" => (string) $userId,
				"TransactionDateTimeyyyyMMddHHmmssSSS" => $transactionDateTime,
				"calculoIva" => "BRUTO",
				"valorIva" => 22,
				"decimalesMontos" => 2,
				"invoiceNumber" => $invoice_number
			);

			$mensajeVenta = json_encode(
				$payloadVenta,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);

			$this->escribe_log("getProcesarVentaFiserv", "************** PAYLOAD VENTA FISERV ****************");
			$this->escribe_log("getProcesarVentaFiserv", $mensajeVenta);
			$this->escribe_log("getProcesarVentaFiserv", "*****************************************************");

			/*
				ENVIO DE VENTA A TEKAPPY (FiservUruguay)
			*/
			// TODO: confirmar la URL/puerto real del endpoint FiservUruguay
			$urlVentaFiserv = 'http://localhost:8089/TekappyFacturacion/api/FiservUruguay';

			$this->escribe_log("getProcesarVentaFiserv", "URL VENTA FISERV: " . $urlVentaFiserv);

			$curlVenta = curl_init();

			curl_setopt_array($curlVenta, array(
				CURLOPT_URL => $urlVentaFiserv,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				// El polling de Fiserv espera ~3s entre consultas y puede reintentar varias veces,
				// por lo que el timeout debe ser bastante mayor al de una llamada REST comun.
				CURLOPT_TIMEOUT => 180,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensajeVenta,
				CURLOPT_HTTPHEADER => array(
					"Content-Type: application/json"
				),
			));

			$responseVenta = curl_exec($curlVenta);
			$errVenta = curl_error($curlVenta);
			$httpCodeVenta = curl_getinfo($curlVenta, CURLINFO_HTTP_CODE);
			curl_close($curlVenta);

			$this->escribe_log("getProcesarVentaFiserv", "HTTP VENTA FISERV: " . $httpCodeVenta);
			$this->escribe_log("getProcesarVentaFiserv", "**************** RESPUESTA VENTA FISERV (JSON) ****************");
			$this->escribe_log("getProcesarVentaFiserv", $responseVenta);
			$this->escribe_log("getProcesarVentaFiserv", "*****************************************************************");

			if ($errVenta) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error de conexión con el servicio de venta Fiserv: ' . $errVenta
					)),
					200
				);
				return;
			}

			if ($httpCodeVenta < 200 || $httpCodeVenta >= 300) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'El servicio de venta Fiserv respondió con error HTTP ' . $httpCodeVenta,
						'detalle' => $responseVenta
					)),
					200
				);
				return;
			}

			$objVenta = json_decode($responseVenta, true);

			if (!is_array($objVenta)) {
				$this->escribe_log("getProcesarVentaFiserv", "Respuesta de venta Fiserv no es JSON válido: " . $responseVenta);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'La respuesta del servicio de venta no tiene formato JSON válido.'
					)),
					200
				);
				return;
			}

			$statusVenta = strtoupper(trim($objVenta['status'] ?? ''));

			if ($statusVenta !== 'OK') {
				/*
					La venta no fue aprobada (rechazo del banco, timeout, error de comunicacion, etc.)
				*/
				$mensajeVentaError = $objVenta['mensaje'] ?? ($objVenta['posMensaje'] ?? 'Venta rechazada.');

				$this->escribe_log("getProcesarVentaFiserv", "VENTA FISERV RECHAZADA: " . $mensajeVentaError);

				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'aprobado' => false,
						'msg' => $mensajeVentaError
					)),
					200
				);
				return;
			}

			/*
				Venta aprobada. Si corresponde, incrementar la secuencia de InvoiceNumber
				(el endpoint indica con "incrementarSecuencia" si hay que subir el contador).
			*/

			$stid = oci_parse($conn, "
				UPDATE REPORTUSER.TKP_CONFIGURACION_PRISM
				SET VALOR = VALOR + 1
				WHERE NOMBRE_CONFIGURACION = 'POS - Sec. InvoiceNumber'
				AND ACTIVO = 1
				
			");
			oci_bind_by_name($stid, ':sbs_no', $sbsNoFolio);
			oci_bind_by_name($stid, ':store_no', $storeNoFolio);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->escribe_log("getProcesarVentaFiserv", "Error actualizando FOLIO_RS: " . $e['message']);
			}

			$datosProceso = $objVenta['datosProceso'] ?? array();
			
			$rdc_medio_pago = $datosProceso['nombre_tarjeta'];
			
			if (stripos($rdc_medio_pago, "cr") !== false) {
				$medio_pago = "RPSCRE";
				$tender_type = "2";
			} else {
				$medio_pago = "RPSDEB";
				$tender_type = "11";
			}
			
			
			$payloadTender = array(
				array(
					"origin_application" => "RSAMSONITE",
					"taken" => $monto,
					"document_sid" => (string)$sid,
					"creditAuth" => (string)$datosProceso['cod_autorizacion'],
					"authorization_code" => (string)$datosProceso['cod_autorizacion'],
					"eftdata0" => $responseVenta,
					"eftdata1" => (string)$datosProceso['nombre_tarjeta'] ?? '',
					"eftdata2" => (string)$datosProceso['marca_tarjeta'] ?? '',
					"eftdata4" => (string)$datosProceso['nro_cuota'],
					"tender_type" => (string)$tender_type,
					"tender_name" => (string)$datosProceso['marca_tarjeta'] ?? '',
					"creditType" => (string)$medio_pago,
					"card_number" => substr((string)$datosProceso['nro_tarjeta'], -4),
					"card_type_name" => (string)$medio_pago
				)
			);
			
			/*
							'idTransaccion' => $objVenta['idTransaccion'] ?? '',
					'msg' => $objVenta['posMensaje'] ?? 'Operación exitosa',
					'datos' => array(
						'marca_tarjeta' => $datosProceso['marca_tarjeta'] ?? '',
						'nro_tarjeta' => $datosProceso['nro_tarjeta'] ?? '',
						'nombre_tarjeta' => $datosProceso['nombre_tarjeta'] ?? '',
						'nro_cuota' => $datosProceso['nro_cuota'] ?? '',
						'cod_autorizacion' => $datosProceso['cod_autorizacion'] ?? '',
						'ticket_number' => $datosProceso['ticket_number'] ?? '',
						'nro_folio' => $datosProceso['nro_folio'] ?? '',
						'acquirer' => $datosProceso['acquirer'] ?? ''
					)
			*/
			

			$mensajeTender = json_encode(
				$payloadTender,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			);

			if ($mensajeTender === false) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'No fue posible generar el JSON del tender.'
					)),
					200
				);
				return;
			}

			$this->escribe_log("getProcesarVentaFiserv", "************** PAYLOAD TENDER ****************");
			$this->escribe_log("getProcesarVentaFiserv", $mensajeTender);
			$this->escribe_log("getProcesarVentaFiserv", "**********************************************");

			$token = $this->obtenerToken($ip);

			/*
				1. Registrar tender.
			*/
						
			$urlTender = 'http://'.$ip.'/v1/rest/document/'.$sid.'/tender/?sort=created_datetime,asc';
			$this->escribe_log("getProcesarVentaFiserv", "URL TENDER: " . $urlTender);

			$curl = curl_init();

			curl_setopt_array($curl, array(
				CURLOPT_URL => $urlTender,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensajeTender,
				CURLOPT_HTTPHEADER => array(
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
				),
			));

			$responseTender = curl_exec($curl);
			$errTender = curl_error($curl);
			$httpCodeTender = curl_getinfo($curl, CURLINFO_HTTP_CODE);
			curl_close($curl);

			$this->escribe_log("getProcesarVentaFiserv", "HTTP TENDER: " . $httpCodeTender);
			$this->escribe_log("getProcesarVentaFiserv", "RESPONSE TENDER: " . $responseTender);

			if ($errTender) {
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Error registrando tender: ' . $errTender
					)),
					200
				);
				return;
			}

			if ($httpCodeTender < 200 || $httpCodeTender >= 300) {
				/*
					No cerrar venta si el tender falló.
					Esto evita el error: Document is not tendered properly.
				*/
				$this->mostrarRespuesta(
					$this->convertirJson(array(
						'estado' => 'error',
						'msg' => 'Prism rechazó el tender de la venta.',
						'detalle' => $responseTender
					)),
					200
				);
				return;
			}

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => 'ok',
					'aprobado' => true,
					'idTransaccion' => $objVenta['idTransaccion'] ?? '',
					'msg' => $objVenta['posMensaje'] ?? 'Operación exitosa',
					'datos' => array(
						'marca_tarjeta' => $datosProceso['marca_tarjeta'] ?? '',
						'nro_tarjeta' => $datosProceso['nro_tarjeta'] ?? '',
						'nombre_tarjeta' => $datosProceso['nombre_tarjeta'] ?? '',
						'nro_cuota' => $datosProceso['nro_cuota'] ?? '',
						'cod_autorizacion' => $datosProceso['cod_autorizacion'] ?? '',
						'ticket_number' => $datosProceso['ticket_number'] ?? '',
						'nro_folio' => $datosProceso['nro_folio'] ?? '',
						'acquirer' => $datosProceso['acquirer'] ?? ''
					)
				)),
				200
			);

		} catch (Exception $e) {
			$this->escribe_log("getProcesarVentaFiserv", "EXCEPTION getProcesarVentaFiserv: " . $e->getMessage());

			$this->mostrarRespuesta(
				$this->convertirJson(array(
					'estado' => "error",
					'msg' => $e->getMessage()
				)),
				200
			);
		}
	}
	
	
	
	private function obtieneSecuenciaARCA_CAEA_RS($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select dte.id, dte.punto_venta,dte.caea, dte.valor
										from reportuser.tkp_conf_dte_folio_caea dte
										where 
									    dte.workstation = 'rsamsonite'
										and dte.tipo_documento= '906'
										and dte.activo = 'S'
										and sysdate between dte.fecha_inicial and dte.fecha_final
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	
		private function getDatosFacturaARCA($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select to_number(substr(d.pos_flag1, 1, 3)) as TIPO_CBTE
										,substr(d.pos_flag1, 1, 3) as TIPO_CBTE_CAEA
										,nvl(c.info2,'96') as TIPO_DOC
										,replace(replace( nvl(c.info1,'99999999995'), '-', ''),'.', '') as NRO_DOC
										,nvl(c.first_name||' '||last_name,'') as NOMBRE_CLIENTE
										,(select address_1 ||' '||address_2||' '||address_3 from rps.customer_address where cust_sid = c.sid  and rownum = 1) as DOMICILIO_CLIENTE
										,nvl(c.ALTERNATE_ID2,'5') as CONDICION_IVA
										,'Los cambios se efectúan en los 30 días siguientes a la compra' as OBS_COMERCIALES
										,'147 número gratuito caba atención al consumidor' as OBS_GENERALES
										,'Contado' FORMA_PAGO
										,to_char(abs(d.transaction_total_amt - d.transaction_total_tax_amt), 'fm9999999990D00','nls_numeric_characters='',.''') as IMP_NETO
										,to_char(abs(d.transaction_total_tax_amt), 'fm9999999990D00','nls_numeric_characters='',.''') as IMP_IVA
										,to_char(abs(d.transaction_total_amt), 'fm9999999990D00','nls_numeric_characters='',.''') as IMP_TOTAL
										,to_char(abs(d.transaction_total_tax_amt), 'fm9999999990D00','nls_numeric_characters='',.''') as IMPORTE_IVA
										,d.ref_sale_sid 
										,d.workstation_name
										,s.address1 store_address1
										,s.address2 store_address2
										,s.store_code 
										,s.store_name
										,d.cashier_sid
										,d.employee1_sid
										from rps.document d
										left join rps.store s on s.sid = d.store_sid
										left outer join rps.customer c on  c.sid = d.bt_cuid  
										where d.sid = $sid
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
		private function getDetalleFacturaARCA($sid) 
	{  	

		try {
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select di.qty QTY
											,'7' UMED
											,di.alu CODIGO
											,di.description1 DS 
											,to_char(abs(price - tax_amt), 'fm9999999990D00','nls_numeric_characters='',.''')   PRECIO
											,to_char(abs(price), 'fm9999999990D00','nls_numeric_characters='',.''')  IMPORTE
											,to_char(abs(tax_amt), 'fm9999999990D00','nls_numeric_characters='',.''')  IMP_IVA
											,5 IVA_ID
											from rps.document_item di
											where di.doc_sid = $sid
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					return $this->convertirJson($res);		
				}
				else
				{
					return "";		
				}		

		} catch (Exception $e) {
			return "";
		}				
	}
	
	
		private function getDatosFacturaReferenciaARCA($sid, $sid_rpro9) 
	{  	
		$this->escribe_log("IntegracionARCA", "dentro de funcion");
		try {

			if($sid){
				$this->escribe_log("IntegracionARCA", "dentro del sid");
				$conn = $this->conectarDBOracleCms('10.30.66.80');
				$stid = oci_parse($conn, "	select to_number(substr(d.pos_flag1, 1, 3)) as CBTE_TIPO,
												to_number(substr(tracking_no, 1, instr(tracking_no, '-') - 1)) as CBTE_PUNTO_VTA,
												to_number(substr(tracking_no, instr(tracking_no, '-') + 1)) as CBTE_NRO,
												TO_CHAR(D.INVC_POST_DATE,'YYYYMMDD') as CBTE_FCH,
												replace(C.INFO1,'-','') CUIT
											from rps.document d,rps.customer c
											where d.sid = $sid
											and c.sid(+) = d.BT_CUID
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					return "";	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
				return $this->convertirJson($res); 
				}
			}
			else{
				$this->escribe_log("IntegracionARCA", "Dentro de busqueda por rpro9");
				$jsonResponse = $this->getConfiguracionParamPRISM("IP_RPRO9");
				$config = json_decode($jsonResponse, true)[0];
				$conn = $this->conectarDBOracleRpro9($config['VALOR']);

				$this->escribe_log("IntegracionARCA", "ya realizo la conexion");
				//Query
				$stid = oci_parse($conn, "SELECT
								  TO_NUMBER(I.CUST_FLD) AS CBTE_PUNTO_VTA,
								  I.fiscal_doc_id  AS CBTE_NRO,
								  TO_CHAR(I.POST_DATE,'YYYYMMDD') AS CBTE_FCH,
								  REPLACE(NVL(C.CUST_ID, '99999995'), '-', '') AS CUIT,
								  CASE TO_CHAR(IU.UDF_1)
									WHEN 'Factura Elec A'   THEN 1
									WHEN 'Nota Elec A'      THEN 3
									WHEN 'Factura Elec B'   THEN 6
									WHEN 'Nota Elec B'      THEN 8
									WHEN 'Factura Manual A' THEN 901
									WHEN 'Nota Manual A'    THEN 903
									WHEN 'Factura Manual B' THEN 906
									WHEN 'Nota Manual B'    THEN 908
									ELSE NULL
								  END   AS CBTE_TIPO
								FROM CMS.INVOICE I
								LEFT JOIN CMS.CUSTOMER  C ON C.CUST_SID = I.CUST_SID 
								JOIN      INVC_UDF_V  IU ON IU.INVC_SID = I.INVC_SID 
								WHERE I.INVC_SID = $sid_rpro9 ");
				
				$this->escribe_log("IntegracionARCA", "antes de ejecutar query rpro9");
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					return "";	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					return $this->convertirJson($res); 
				}else{
					return "";	
				}


			}
			
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	
	private function verificaFolioBBDD_RS($sid,$tipo_doc,$folio) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select d.tracking_no
										from rps.document d
										where d.sid <> $sid
										and d.origin_application  in ('RSAMSONITE')
										and to_number(substr(d.pos_flag1, 1, 3)) = $tipo_doc
										and d.fiscal_doc_no = $folio
										and d.status = 4
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	
	
	private function obtieneSecuenciaARCA_RS($sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select dte.valor
										from reportuser.TKPY_RS_PARAMETROS dte
										where
										dte.TIPO = 'FOLIO_RS' 
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	
	
	
	
	
	
	private function getConfiguracionParamRS($opc){
		try {
			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT ACTIVO, VALOR FROM REPORTUSER.TKPY_RS_PARAMETROS WHERE TIPO = '".$opc."' AND ROWNUM <= 1 and ACTIVO = 'S' " );
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";
			}
            $nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
					return "ERROR ".$e;

		}		
	}


		private function getCierraVentaClover() 
	{  	
		/*el mensaje debe devolver
		estado --> el ok o error
		imprimir --> flag que imprime boleta debe ser "si"
		data --> base64 con el xml del dte
		*/	
		try {
			$sid =$_REQUEST['sid'];
			$ip =$_REQUEST['ip'];
			$mensaje =$_REQUEST['mensaje'];
			
			$this->escribe_log("CierraVenta", "************** getCierraVenta  ****************" );
			$this->escribe_log("CierraVenta", $sid);
			$this->escribe_log("CierraVenta", $ip);
			$this->escribe_log("CierraVenta", $mensaje);
			$imprimir = "si";
			$xml_dte = "";
			
			//Datos Arca
			$jsonResponse = $this->getConfiguracionParamRS("ARCA_CUIT");
			$config = json_decode($jsonResponse, true)[0];
			$arca_cuit = $config['VALOR'];
			$this->escribe_log("CierraVenta", "ARCA_CUIT = ".$arca_cuit);
			
			$jsonResponse = $this->getConfiguracionParamRS("ARCA_CBU");
			$config = json_decode($jsonResponse, true)[0];
			$arca_cbu = $config['VALOR'];
			$this->escribe_log("CierraVenta", "ARCA_CBU = ".$arca_cbu);
			
			$jsonResponse = $this->getConfiguracionParamRS("ARCA_PUNTO_VENTA_RS");
			$config = json_decode($jsonResponse, true)[0];
			$arca_punto_venta = $config['VALOR'];
			$this->escribe_log("CierraVenta", "PUNTO_VENTA_RS = ".$arca_punto_venta);
			
			
			
			$jsonResponseFacturaARCA = $this->getDatosFacturaARCA($sid);
			
			
			
			if($jsonResponseFacturaARCA == ""){
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No se pudieron obtener los datos de cabecera para la Factura ARCA del sid $sid. Código de error: ARCA001" )), 200); 	
			}else{
				$this->escribe_log("CierraVenta", "json cabecera factura = ".$jsonResponseFacturaARCA);
				
				//obtencion de datos de detalle
				$jsonResponseDetalleFacturaARCA = $this->getDetalleFacturaARCA($sid);
				
				if($jsonResponseDetalleFacturaARCA == ""){
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No se pudieron obtener los datos del detalle para la Factura ARCA del sid $sid. Código de error: ARCA002" )), 200); 	
				}else{
					$this->escribe_log("CierraVenta", "json detalle factura = ".$jsonResponseDetalleFacturaARCA);
					
					//iteramos sobre el detalle de items para generar el objeto detalles
					$items =json_decode($jsonResponseDetalleFacturaARCA, true);
					$detalles = array();
					$detallesReceiptItem = array();
					foreach ($items as &$item) {
						$detalles[] = array(
									'qty'      => (string)$item['QTY'],               // cantidad
									'umed'     => (string)$item['UMED'],                // unidad de medida
									'codigo'   => (string)$item['CODIGO'],
									'ds'       => (string)$item['DS'],
									'precio'   => (string)$item['PRECIO'],    // dos decimales, punto decimal
									'importe'  => (string)$item['IMPORTE'], // dos decimales, punto decimal
									'imp_iva'  => (string)$item['IMP_IVA'],
									'iva_id'   => (string)$item['IVA_ID'],
									'u_mtx'    => null,
									'cod_mtx'  => null,
									'despacho' => null,
									'dato_a'   => null,
									'dato_b'   => null,
									'dato_c'   => null,
									'dato_d'   => null,
									'dato_e'   => null,
									'bonif'    => null
								);
								
						$detallesReceiptItem[] = array(
									'sku'      => (string)$item['CODIGO'],              
									'descripcion'     => (string)$item['DS'],               
									'unidad'   => 'Un.',
									'cantidad'       => (string)$item['QTY'],
									'precioSinIVA'   => (string)($item['PRECIO']),    
									'precioConIVA'  => (string)$item['IMPORTE'], 
									'total'  => (string)($item['IMPORTE']*$item['QTY'])
								);		
					
					}
					

					$configFacturaARCA = json_decode($jsonResponseFacturaARCA, true)[0];
					
					//verificamos si objeto cabecera tiene documentos asociados
					$asociados = array();
					$tipo_cbte = (string)$configFacturaARCA['TIPO_CBTE'];
					$cbte_nro = 0;
					
					$this->escribe_log("CierraVenta", "Sid rpro9 = ".$sid_rpro9);
					$this->escribe_log("CierraVenta", "Sid de referencia PRISM = ".$configFacturaARCA['REF_SALE_SID']);
					
					if($configFacturaARCA['REF_SALE_SID'] || $sid_rpro9){
						$this->escribe_log("CierraVenta", "Entrando a obtencion de referencia");
						$jsonResponseFacturaReferenciaARCA = $this->getDatosFacturaReferenciaARCA($configFacturaARCA['REF_SALE_SID'], $sid_rpro9);
						$this->escribe_log("CierraVenta", "json cabecera factura referencia= ".$jsonResponseFacturaReferenciaARCA);
						if($jsonResponseDetalleFacturaARCA == ""){
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No se pudieron obtener los datos del documento de referencia para la Factura ARCA del sid $sid. Código de error: ARCA003" )), 200); 	
						}else{
							$configReferencia = json_decode($jsonResponseFacturaReferenciaARCA, true)[0];
							
							if ($tipo_cbte === "203" || $tipo_cbte === "208") {
								$asociados[] = array(
									'cbte_nro'      => (string)$configReferencia['CBTE_NRO'],             
									'cbte_punto_vta'     => (string)$configReferencia['CBTE_PUNTO_VTA'],               
									'cbte_tipo'   => (string)$configReferencia['CBTE_TIPO'],
									'cbte_fch'   => (string)$configReferencia['CBTE_FCH'],
									'cuit'   => "$arca_cuit"
								);
							}else{
								$asociados[] = array(
									'cbte_nro'      => (string)$configReferencia['CBTE_NRO'],             
									'cbte_punto_vta'     => (string)$configReferencia['CBTE_PUNTO_VTA'],               
									'cbte_tipo'   => (string)$configReferencia['CBTE_TIPO'],
									'cbte_fch'   => NULL,
									'cuit'   => NULL
								);
							}	

						}	
					}
					
					
					
					
					$fecha_venc_pago = "";
					$opcionales = array();
					if ($tipo_cbte === "201" || $tipo_cbte === "206"|| $tipo_cbte === "203"|| $tipo_cbte === "208") {
						if ($tipo_cbte === "201" || $tipo_cbte === "206") {
							$fecha_venc_pago = date('Ymd'); 
							$opcionales[] = array(
							'opcional_id' => "2101", // CBU
							'valor' => "$arca_cbu"
							);
							$opcionales[] = array(
								'opcional_id' => "27", 
								'valor' => "SCA"
							);
						}	
						if ($tipo_cbte === "203" || $tipo_cbte === "208") {
							$opcionales[] = array(
							'opcional_id' => "22", // Condición de venta
							'valor' => (string)"3" // 1 = Contado, 2 = Crédito, etc. (consultar catálogo AFIP)
						);
						}
						
						/*
						$opcionales[] = array(
							'opcional_id' => "2102", // Alias CBU 
							'valor' => "mi.alias.cbu"
						);
						
						$opcionales[] = array(
							'opcional_id' => "2103", // CUIT del pagador
							'valor' => (string)$configFacturaARCA['NRO_DOC']
						);
						*/
						
						
						
					}	

					$factura = array(
								 'id' => (string)$sid,                     							// identificador único (obligatorio WSFEX)
								 'punto_vta' => (string)$arca_punto_venta,							// punto de venta asignado por ARCA para la caja en la que estamos trabajando
								 'tipo_cbte' => (string)$tipo_cbte, 								// corresponde al tipo de comprobante a realizar 1: FCA, 3:NCA, 6: FCB, 8: NCB es el NUMBER de los 3 primeros caracteres del POS_FLAG1
								 'cbte_nro' => $cbte_nro,               									// se llena mas adelante con el ultimo folio mas 1 (debe pasar el proceso de validacion)

								 'tipo_doc' => (string)$configFacturaARCA['TIPO_DOC'],      		// 96: DNI, 80: CUIT, 99: Consumidor Final
								 'nro_doc' => (string)$configFacturaARCA['NRO_DOC'],    			// Nro. de CUIT o DNI
								 
								 'fecha_cbte' => (string)date('Ymd'),   							// Formato AAAAMMDD
								 'fecha_serv_desde' => NULL,    							// competar si concepto > 1
								 'fecha_serv_hasta' => NULL,   	 							// competar si concepto > 1
								 'fecha_venc_pago' => (string)$fecha_venc_pago,     				// competar si concepto > 1
								 'concepto' => 1,               							// 1: Productos, 2: Servicios, 3/4: Ambos
								 'id_cond_iva'	=> (string)$configFacturaARCA['CONDICION_IVA'],	// 1:IVA Responsable Inscripto,5:Consumidor Final,6:Responsable Monotributo,4:IVA Sujeto Exento
								 'nombre_cliente' => (string)$configFacturaARCA['NOMBRE_CLIENTE'],
								 'domicilio_cliente' => (string)$configFacturaARCA['DOMICILIO_CLIENTE'],
								 'moneda_ctz' => 1,   										// 1 para pesos
								 'moneda_id' => 'PES',  									// 'PES': pesos argentinos, 'DOL': dolares (solo exportacion)
								 'obs_comerciales' => (string)$configFacturaARCA['OBS_COMERCIALES'],//   'Observaciones Comerciales, texto libre',
								 'obs_generales' => (string)$configFacturaARCA['OBS_GENERALES'], 	// 'Observaciones Generales, texto libre',
								 'forma_pago' => (string)$configFacturaARCA['FORMA_PAGO'],         	// Condicion de pago factura    
								 'incoterms' => '',                  						// solo exportacion
								 'id_impositivo' => '',    			 						// solo exportacion
			

								 // importes subtotales generales:
								 'imp_neto' => (string)$configFacturaARCA['IMP_NETO'],            	// neto gravado
								 'imp_op_ex' => '0.00',             						// operacioens exentas
								 'imp_tot_conc' => '0.00',          						// no gravado
								 'imp_iva' => (string)$configFacturaARCA['IMP_IVA'],              	// IVA liquidado
								 'imp_trib' => '0.00',              						// otros tributos
								 'imp_total' => (string)$configFacturaARCA['IMP_TOTAL'],            // total de la factura

								 // Datos devueltos por AFIP (completados luego al llamar al webservice):
								 'cae' => '',                       // ej. '61123022925855'
								 'fecha_vto' => '',                 // ej. '20110320'
								 'motivos_obs' => '',               // ej. '11'
								 'err_code' => '',                  // ej. 'OK'

								 'descuento' => 0,
								 'detalles' => $detalles,
								 'ivas' => array (
									  array(
										 'base_imp' =>  (string)$configFacturaARCA['IMP_NETO'],
										 'importe' => (string)$configFacturaARCA['IMPORTE_IVA'],
										 'iva_id' => 5,
									  ),
									),
								 'cbtes_asoc' => $asociados,	
								 'opcionales' => $opcionales,	
								 'permisos' => array (),
								 'datos' => array (),
							);
				
				
					/*************************************************************************************************************************
					logica para comparar numero de folio de ARCA (ex AFIP) con el registro de secuencia de la CAJA
					en caso que la secuencia no se encuentre registrada en la se tomara el valor entregado por ARCA y se creara el registro
					**************************************************************************************************************************/

					// Obtener el último número para este tipo de comprobante / punto de venta en la base de datos local
					$dte_ultimo_documento_local_bd =  $this->obtieneSecuenciaARCA_RS($sid);
					$config_ultimo_documento_local = json_decode($dte_ultimo_documento_local_bd, true)[0];
					$dte_ultimo_documento_local = $config_ultimo_documento_local['VALOR'];
					
					$this->escribe_log("CierraVenta", "DTE_ULT_FOLIO_LOCAL = ".$dte_ultimo_documento_local);
					
					// Obtener el último número para este tipo de comprobante / punto de venta en el servicio de ARCA
					$curl = curl_init();
					
					$this->escribe_log("CierraVenta", "ejecutando url = ".'http://10.30.66.12:8089/TekappyWebApi/api/FactArgentina?puntoVenta='.$arca_punto_venta.'&tipoDoc='.$tipo_cbte);	
					curl_setopt_array($curl, array(
					  CURLOPT_URL => 'http://10.30.66.12:8089/TekappyWebApi/api/FactArgentina?puntoVenta='.$arca_punto_venta.'&tipoDoc='.$tipo_cbte,
					  CURLOPT_RETURNTRANSFER => true,
					  CURLOPT_ENCODING => '',
					  CURLOPT_MAXREDIRS => 10,
					  CURLOPT_TIMEOUT => 0,
					  CURLOPT_FOLLOWLOCATION => true,
					  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					  CURLOPT_CUSTOMREQUEST => 'GET',
					  CURLOPT_HTTPHEADER => array(
						'Content-Type: application/json'
					  ),
					));
					 
					$response = curl_exec($curl);
					curl_close($curl);
					$this->escribe_log("CierraVenta", "respuesta = ".$response);
					$folioActual = "";
					$data = json_decode($response, true);
					if ($data && isset($data['status']) && $data['status'] === "OK") {
						$folioActual = $data['folioActual'];
						$this->escribe_log("CierraVenta", "DTE_ULT_FOLIO_ARCA = ".$folioActual);
					} else {
						$this->escribe_log("CierraVenta", "No se pudo obtener el ultimo folio de ARCA");
					}
					
					// leo el ultimo numero de factura del archivo procesado (salida)
					if (!isset($folioActual) || trim($folioActual) === '') {
						$this->escribe_log("CierraVenta", "No se logró obtener correlativo de ARCA");
						
						//VAMOS A CAEA PARA CERRAR VENTA
						$this->getFacturaAFIP_CAEA_RS($sid,$mensaje,$ip,$detallesReceiptItem) ;
						return;
					}
										
					
					$dte_ultimo_documento_arca = intval($folioActual);

					if ($dte_ultimo_documento_local == ""){
						//insertare en la BBDD local 
						$conn2 = $this->conectarDBOracle();
						$query = "INSERT INTO REPORTUSER.TKP_CONF_DTE_FOLIO
									(ACTIVO, TIPO, VALOR,FECHA)
									VALUES (
										'S',
										'FOLIO_RS',
										'".$dte_ultimo_documento_arca."',
										SYSDATE
									)";
 
						$this->escribe_log("CierraVenta", "query = ".$query);
						
						$stid = oci_parse($conn2, $query);
						$r = oci_execute($stid);
					}
						
					//valido que el ultimo numero entregado por ARCA sea el mismo que tengo en la BBDD
					if($dte_ultimo_documento_local != "" &&  $dte_ultimo_documento_local != $dte_ultimo_documento_arca){
						$this->escribe_log("CierraVenta", "Los correlativos no coinciden entre los registrados por ARCA($dte_ultimo_documento_arca) y el registrado en el sistema($dte_ultimo_documento_local).Por favor contacte a soporte.");
						//VAMOS A CAEA 
						$this->getFacturaAFIP_CAEA_RS($sid,$mensaje,$ip,$detallesReceiptItem) ;
						return;
											
						//$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "Los correlativos no coinciden entre los registrados por ARCA($dte_ultimo_documento_arca) y el registrado en el sistema($dte_ultimo_documento_local).Por favor contacte a soporte." )), 200); 	
					}else{
						$cbte_nro = $dte_ultimo_documento_arca + 1;							
						//verifico que el folio entregado no exista previamente
						$jsonResponseFolioBBDD =  $this->verificaFolioBBDD_RS($sid,$tipo_cbte,$cbte_nro); 
						if($jsonResponseFolioBBDD != ""){
							//si no es vacio es porque este folio ya esta asignado a otro documento
							$this->escribe_log("CierraVenta", "El correlativo ARCA($dte_ultimo_documento_arca) se encuentra registrado en otra venta. Por favor contacte a soporte.");
							
							//Vamos CAEA
						$this->getFacturaAFIP_CAEA_RS($sid,$mensaje,$ip,$detallesReceiptItem) ;
							return;
							//$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "El correlativo ARCA($dte_ultimo_documento_arca) se encuentra registrado en otra venta. Por favor contacte a soporte." )), 200); 	
						}else{			
							//todo OK con el control de folios se puede continuar con el proceso
							
							
							// Vuelvo a guardar el archivo json para actualizar el número de factura:
							$factura['cbt_desde'] = $cbte_nro;  // para WSFEv1
							$factura['cbt_hasta'] = $cbte_nro;  // para WSFEv1
							$factura['cbte_nro'] = $cbte_nro;   // para PDF
							
							
							$this->escribe_log("IntegracionARCA", "cbte_nro " . $cbte_nro);

							$jsonData = json_encode($factura);							
							$curl = curl_init();
 							$this->escribe_log("CierraVenta", "ejecutando url = ".'http://10.30.66.12:8089/TekappyWebApi/api/FactArgentina');	
							$this->escribe_log("CierraVenta", "mensaje enviado = ".$jsonData);	

							curl_setopt_array($curl, array(
							  CURLOPT_URL => 'http://10.30.66.12:8089/TekappyWebApi/api/FactArgentina',
							  CURLOPT_RETURNTRANSFER => true,
							  CURLOPT_ENCODING => '',
							  CURLOPT_MAXREDIRS => 10,
							  CURLOPT_TIMEOUT => 0,
							  CURLOPT_FOLLOWLOCATION => true,
							  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							  CURLOPT_CUSTOMREQUEST => 'POST',
							  CURLOPT_POSTFIELDS =>$jsonData,
							  CURLOPT_HTTPHEADER => array(
								'Content-Type: application/json',
								'Content-Length: ' . strlen($jsonData)
							  ),
							));
							 
							$response = curl_exec($curl);
							$this->escribe_log("CierraVenta", "respuesta = ".$response);	
							curl_close($curl);
							// Decodificar JSON
							$result =   json_decode($response, true);
							$this->escribe_log("CierraVenta", "respuesta json = ".$result);	
							$this->escribe_log("CierraVenta", " result[status] = ".$result['status']);	
							
							if ($result && isset($result['status']) && $result['status'] === 'OK') {
								$this->escribe_log("CierraVenta", "es OK");	
								$facturas[0]['cae'] = $result['cae'];
								$facturas[0]['fch_venc_cae'] = $result['vencimiento'];
							} else {
								$this->escribe_log("CierraVenta", "Error al generar Factura ".$result['descripcion']);
						$this->getFacturaAFIP_CAEA_RS($sid,$mensaje,$ip,$detallesReceiptItem) ;
								return;
								//$this->mostrarRespuesta($this->convertirJson(array('estado' => 'error','cae'=>'','folio'=>'',  "msg" => $result['err_msg'],  'obs' => $result['observacion'])), 200); 

							}
							
							$this->escribe_log("CierraVenta", "Voy a llenar los valores");							
							// Vuelvo a guardar el archivo json para actualizar el CAE y otros datos:
							$factura['cae'] = $facturas[0]['cae'];
							$factura['fecha_vto'] = $facturas[0]['fch_venc_cae'];
							//$factura['motivos_obs'] = $facturas[0]['motivos_obs'];
							//$factura['err_code'] = $facturas[0]['err_code'];
							//$factura['err_msg'] = $facturas[0]['err_msg'];

							$this->escribe_log("CierraVenta", "voy a ver si llega cae ". $facturas[0]['cae']);
							if (!$facturas[0]['cae']) {
								
								//$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $facturas[0]['err_msg'].$facturas[0]['motivos_obs'])), 200); 	
							    $this->escribe_log("CierraVenta", "Error al generar Factura ".$facturas[0]['err_msg'].$facturas[0]['motivos_obs']);
						        $this->getFacturaAFIP_CAEA_RS($sid,$mensaje,$ip,$detallesReceiptItem) ;
								return;

							}else {
								/*Actualizo objeto Documento para conservar todos los valores retornados por el facturador*/
								$this->escribe_log("CierraVenta", "voy a armar el qr ");
								$qrData = [
									"ver"        => 1,
									"fecha"      => date('Y-m-d'),
									"cuit"       => $arca_cuit,
									"ptoVta"     => $factura['punto_vta'],
									"tipoCmp"    => $factura['tipo_cbte'],
									"nroCmp"     => $factura['cbte_nro'],
									"importe"    => $factura['imp_total'],
									"moneda"     => $factura['moneda_id'],
									"ctz"        => $factura['moneda_ctz'],
									"tipoDocRec" => $factura['tipo_doc'],
									"nroDocRec"  => $factura['nro_doc'],
									"tipoCodAut" => "E",
									"codAut"     => $facturas[0]['cae']
								];
								$this->escribe_log("CierraVenta", "voy a escribir el qr ");
								$jsonQr = json_encode($qrData, JSON_UNESCAPED_SLASHES);
								$base64Qr = base64_encode($jsonQr);
								$urlQr = 'https://www.arca.gob.ar/fe/qr/?p=' . $base64Qr;
								$tracking_no = str_pad($factura['punto_vta'], 4, '0', STR_PAD_LEFT) . '-' . str_pad($factura['cbte_nro'], 8, '0', STR_PAD_LEFT);
								$cust_field = $factura['punto_vta'];
								$fiscal_doc_no = $factura['cbte_nro'];
								$custom0 = $facturas[0]['cae'];
								$custom5 = $tracking_no;
								$custom1 = $factura['fecha_vto'];
								$date = DateTime::createFromFormat('Ymd', $custom1);
								$custom1 = $date->format('d-m-Y');
								$this->escribe_log("CierraVenta", "armando update ");
								//Actualizacion en tabla de control de folios
								$query_update = "	update REPORTUSER.TKPY_RS_PARAMETROS 
													set valor = $cbte_nro
													where TIPO = 'FOLIO_RS'
													and activo = 'S'
												";

								$this->escribe_log("CierraVenta", "Update de la tabla TKP_CONF_DTE_FOLIO = ".$query_update);
								$conn = $this->conectarDBOracle();
								$stid = oci_parse($conn, $query_update);
								$r = oci_execute($stid);
								
								
								$query_update = "	update RPS.document 
													set created_datetime = sysdate
													,tracking_no = '$tracking_no'
													,cust_field = '$cust_field'
													,fiscal_doc_no = '$fiscal_doc_no'
													,udf_clob = '$urlQr'
													,custom0 = '$custom0'
													,custom1 = '$custom1'
													,custom5 = '$custom5'
													,comment2= 'RSAMSONITE'
													where SID = $sid
												";

								$this->escribe_log("CierraVenta", "Update de la tabla DOCUMENT = ".$query_update);
								$conn = $this->conectarDBOracle();
								$stid = oci_parse($conn, $query_update);
								
								$r = oci_execute($stid);
								if (!$r) {
									$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
									$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "La factura se genero correctamente pero ocurrio un error al cerrar la venta, por favor contactar a soporte.")), 200); 	
								}
							}
								
						
						}
					}
						
				}			
			}
			
			$this->escribe_log("CierraVenta", " Ingresa a proceso de actualizacion de tender ".$facturas[0]['cae']);


			$json_data_pago = base64_decode($mensaje);
			$obj_data_pago  = json_decode($json_data_pago, true);
					

			if (!$facturas[0]['cae']) {
				$this->escribe_log("CierraVenta", " No se logro obtener cae");
				$this->getFacturaAFIP_CAEA_RS($sid,$mensaje,$ip,$detallesReceiptItem) ;
				return;
			} else {

				$rdc_datos_adquirencia = $obj_data_pago["datos_adquirencia"];
				$this->escribe_log("CierraVenta", " Ingresa a proceso de actualizacion de tender ");

				
				$medio_pago = "";
				$rdc_medio_pago = $obj_data_pago["medio_pago"];
				if (stripos($rdc_medio_pago, "cr") !== false) {
					$medio_pago = "RPSCRE";
					$tender_type = "2";
					$eftdata3 = "Tarjeta de Crédito";
				} else {
					$medio_pago = "RPSDEB";
					$tender_type = "11";
					$eftdata3 = "Tarjeta de Débito";
				}
				
				

				$mensaje = '[{"origin_application":"RSAMSONITE"
							 ,"taken":'.$obj_data_pago["total"].'
							 ,"document_sid":"'.$sid.'"
							 ,"creditAuth":"'.$obj_data_pago["codaut"].'"
							 ,"authorization_code":"'.$obj_data_pago["codaut"].'"
							 ,"eftdata0":"'.base64_encode($json_data_pago).'"
							 ,"tender_type":'.$tender_type.'
							 ,"tender_name":"'.$medio_pago.'"
							 ,"creditType":"'.$medio_pago.'"
							 ,"eftdata6":"'.$obj_data_pago["batchNumber"].'"
							 ,"eftdata7":"'.$obj_data_pago["receiptNumber"].'"
							 ,"eftdata4":"'.$obj_data_pago["num_cuotas"].'"
							 ,"eftdata1":""
							 ,"eftdata2":"'.$medio_pago.'"
							 ,"eftdata3":"'.$eftdata3.'"
							 ,"eftdata19":"'.$obj_data_pago["paymentId"].'"
							 ,"card_number":"'.str_replace("*","",$obj_data_pago["last4"]).'"
							 ,"card_type_name":"'.$medio_pago.'"}]';
							
				$this->escribe_log("CierraVenta",$mensaje);
				$token = $this->obtenerToken($ip); 
				$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/tender/?sort=created_datetime,asc';
				$this->escribe_log("CierraVenta",$url);	
				$curl = curl_init();

				curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
				"Auth-Session: $token",
				"Content-Type: application/json; charset=UTF-8",
				"Accept: application/json,version=2"
				],
				]);

				$response = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);			
				$this->escribe_log("CierraVenta",$response);	
				
				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					$mensaje3 = '[{"status":4}]';
									
						$this->escribe_log("CierraVenta",$mensaje3);
						$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
						$url3 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
						$this->escribe_log("CierraVenta",$url3);	
						$curl3 = curl_init();

						curl_setopt_array($curl3, [
						CURLOPT_URL => $url3,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_ENCODING => "",
						CURLOPT_MAXREDIRS => 10,
						CURLOPT_TIMEOUT => 30,
						CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
						CURLOPT_SSL_VERIFYPEER => false,
						CURLOPT_CUSTOMREQUEST => "PUT",
						CURLOPT_POSTFIELDS => $mensaje3,
						CURLOPT_HTTPHEADER => [
						"Auth-Session: $token",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json,version=2"
						],
						]);

						$response3 = curl_exec($curl3);
						$err3 = curl_error($curl3);
						curl_close($curl3);			
						$this->escribe_log("CierraVenta",$response3);
						if ($err3) {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err3)), 200); 
						}else{
							
							$store_address1 = (string)$configFacturaARCA['STORE_ADDRESS1'];
							$store_address2 = (string)$configFacturaARCA['STORE_ADDRESS2'];
							$store_code = (string)$configFacturaARCA['STORE_CODE'];
							$store_name = (string)$configFacturaARCA['STORE_NAME'];
							$cashier_sid = (string)$configFacturaARCA['CASHIER_SID'];
							$employee1_sid = (string)$configFacturaARCA['EMPLOYEE1_SID'];
							$fecha = date('d-m-Y');
							$hora = date('H:i');
							$tipo_cbte = (string)$configFacturaARCA['TIPO_CBTE_CAEA'];
							$tipo_doc = (string)$configFacturaARCA['TIPO_DOC'];      		// 96: DNI, 80: CUIT, 99: Consumidor Final
							$nro_doc =(string)$configFacturaARCA['NRO_DOC'];    			// Nro. de CUIT o DNI
							$nombre_cliente = (string)$configFacturaARCA['NOMBRE_CLIENTE'];
							$domicilio_cliente = (string)$configFacturaARCA['DOMICILIO_CLIENTE'];
							$imp_neto = (string)$configFacturaARCA['IMP_NETO'];            	// neto gravado
    						$imp_iva = (string)$configFacturaARCA['IMP_IVA'];              	// IVA liquidado
							$imp_total = (string)$configFacturaARCA['IMP_TOTAL'];            // total de la factura
							$monto_pago = $obj_data_pago["total"];
							$codaut = $obj_data_pago["codaut"];
							$fecha_vto =  $factura['fecha_vto'];
							
							
							$payload = [
										  "ReceiptHeader" => [
											"companyName"    => "SAMSONITE ARGENTINA",
											"addressLines1"  => $store_address1,
											"addressLines2"  => $store_address2,
											"extraLines1"    => "INGRESOS BRUTOS:901-177676-2",
											"extraLines2"    => "CUIT:30-57213064-5",
											"extraLines3"    => "FECHA DE INICIO DE ACTIVIDADES: 07/12/19",
											"extraLines4"    => "IVA RESPONSABLE INSCRIPTO",
											"storeName"      => "$store_code $store_name",
										  ],
										  "ReceiptDocument" => [
											"tipo"      => '006 FACTURA ELECT B',
											"numero"    => $tracking_no,
											"fecha"     => $fecha,
											"hora"      => $hora,
											"cajero"    => $cashier_sid,
											"vendedor"  => $employee1_sid,
										  ],
										  "ReceiptCustomer" => [
											"nombre"    => $nombre_cliente,
											"dni"       => $nro_doc,
											"direccion" => $domicilio_cliente,
										  ],
										  "ReceiptTotals" => [
											"neto"                 => $imp_neto,
											"regimenTransparencia" => $imp_iva,
											"otrosImpuestos"       => 0,
											"total"                => $imp_total,
											"currency"             => "ARS",
										  ],
										  "ReceiptPayment" => [
											"metodo"       => $medio_pago,
											"monto"        => $monto_pago,
											"autorizacion" => $codaut,
										  ],
										  "ReceiptFooter" => [
											"textos"  => "",
											"cae"     => $custom0,
											"caeVto"  => $fecha_vto,
											"qrData"  => $urlQr,
										  ],
										  "ReceiptItem" => array_values($detallesReceiptItem), 
										];
							$data_arca = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
							$this->escribe_log("CierraVenta"," JSON IMPRESION PARA RS: ". $data_arca);							
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'imprimir'=> "si",'folio'=> "$tracking_no", "data" => $data_arca )), 200);
						}
				}

			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	
	private function verificaFolioBBDD_CAEA_RS($sid,$tipo_doc,$folio) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select d.tracking_no
										from rps.document d
										where d.sid <> $sid
										and d.origin_application in ('RSAMSONITE')
										and substr(d.pos_flag1, 1, 3) = $tipo_doc
										and d.fiscal_doc_no = $folio
										");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return "";	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   return $this->convertirJson($res); 
			}
			else
			{
				return "";		
			}
			
		} catch (Exception $e) {
			return "";
		}			
	}
	
	
	
    private function getFacturaAFIP_CAEA_RS($sid,$mensaje,$ip,$detallesReceiptItem) 
	{  	
	try {
			
		$this->escribe_log("IntegracionARCA_CAEA_RS", "****************************************************************************************************");
		$this->escribe_log("IntegracionARCA_CAEA_RS", "SID = ".$sid);
		
		$jsonResponse = $this->getConfiguracionParamRS("ARCA_CUIT");
		$config = json_decode($jsonResponse, true)[0];
		$arca_cuit = $config['VALOR'];
		$this->escribe_log("IntegracionARCA_CAEA_RS", "ARCA_CUIT = ".$arca_cuit);
		
		//Obtencion de datos de cabecera
		$jsonResponseFacturaARCA = $this->getDatosFacturaARCA($sid);
		
		if($jsonResponseFacturaARCA == ""){
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No se pudieron obtener los datos de cabecera para la Factura ARCA del sid $sid. Código de error: ARCA001" )), 200); 	
		}else{
			$this->escribe_log("IntegracionARCA_CAEA_RS", "json cabecera factura = ".$jsonResponseFacturaARCA);
			$configFacturaARCA = json_decode($jsonResponseFacturaARCA, true)[0];
			$tipo_cbte = (string)$configFacturaARCA['TIPO_CBTE_CAEA'];
			
			// Obtener el último número para este tipo de comprobante / punto de venta en la base de datos local
			$dte_ultimo_documento_local_bd =  $this->obtieneSecuenciaARCA_CAEA_RS($sid);
			$config_ultimo_documento_local = json_decode($dte_ultimo_documento_local_bd, true)[0];
			
			$jsonResponse = $this->getConfiguracionParamRS("ARCA_PUNTO_VENTA_RS_CAEA");
			$config = json_decode($jsonResponse, true)[0];
			$dte_ultimo_documento_local_punto_venta = $config['VALOR'];
			$this->escribe_log("IntegracionARCA_CAEA_RS", "ARCA_PUNTO_VENTA_RS_CAEA = ".$dte_ultimo_documento_local_punto_venta);
			
			$jsonResponse = $this->getConfiguracionParamRS("CAEA");
			$config = json_decode($jsonResponse, true)[0];
			$dte_ultimo_documento_local_caea = $config['VALOR'];
			$this->escribe_log("IntegracionARCA_CAEA_RS", "CAEA = ".$dte_ultimo_documento_local_caea);
			
			
			$jsonResponse = $this->getConfiguracionParamRS("FOLIO_RS_CAEA");
			$config = json_decode($jsonResponse, true)[0];
			$dte_ultimo_documento_local_valor = $config['VALOR'];
			$this->escribe_log("IntegracionARCA_CAEA_RS", "FOLIO ACTUAL CAEA = ".$dte_ultimo_documento_local_valor);
				

			$dte_imp_iva = $config_ultimo_documento_local['IMP_IVA'];
			$dte_imp_total = $config_ultimo_documento_local['IMP_TOTAL'];
			$dte_tipo_doc = $config_ultimo_documento_local['TIPO_DOC'];
			$dte_nro_doc = $config_ultimo_documento_local['NRO_DOC'];
			
			$this->escribe_log("IntegracionARCA_CAEA_RS", " PUNTO_VENTA = ".$dte_ultimo_documento_local_punto_venta.", CAEA = ".$dte_ultimo_documento_local_caea." " );
			
			if(!$dte_ultimo_documento_local_caea){
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "No se pudieron obtener los datos del CAEA. Código de error: ARCA004" )), 200); 	
			}else{	
				$cbte_nro = $dte_ultimo_documento_local_valor + 1;
				//verifico que el folio entregado no exista previamente
				$jsonResponseFolioBBDD =  $this->verificaFolioBBDD_CAEA_RS($sid,$tipo_cbte,$cbte_nro); 
				if($jsonResponseFolioBBDD != ""){
					//si no es vacio es porque este folio ya esta asignado a otro documento
					$this->escribe_log("IntegracionARCA_CAEA_RS", "El correlativo CAEA($cbte_nro) se encuentra registrado en otra venta. Por favor contacte a soporte.");
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "El correlativo CAEA($cbte_nro) se encuentra registrado en otra venta. Por favor contacte a soporte." )), 200); 	
				}else{	

					//Actualizacion en tabla de control de folios
					$query_update = "	update REPORTUSER.TKPY_RS_PARAMETROS  
										set valor = $cbte_nro
										where TIPO = 'FOLIO_RS_CAEA' 
										AND ACTIVO = 'S'
									";

					$this->escribe_log("IntegracionARCA_CAEA_RS", "Update de la tabla TKP_CONF_DTE_FOLIO_CAEA = ".$query_update);
					$conn = $this->conectarDBOracle();
					$stid = oci_parse($conn, $query_update);
					$r = oci_execute($stid);
					
					$fecha = date('Ymd');
		
					$qrData = [
								"ver"        => 1,
								"fecha"      => date('Y-m-d'),
								"cuit"       => $arca_cuit,
								"ptoVta"     => $dte_ultimo_documento_local_punto_venta,
								"tipoCmp"    => $tipo_cbte,
								"nroCmp"     => $cbte_nro,
								"importe"    => $dte_imp_total,
								"moneda"     => 'PES',
								"ctz"        => '1',
								"tipoDocRec" => $dte_tipo_doc,
								"nroDocRec"  => $dte_nro_doc,
								"tipoCodAut" => "E",
								"codAut"     => $dte_ultimo_documento_local_caea
							];

					$jsonQr = json_encode($qrData, JSON_UNESCAPED_SLASHES);
					$base64Qr = base64_encode($jsonQr);
					$urlQr = 'https://www.arca.gob.ar/fe/qr/?p=' . $base64Qr;
					$tracking_no = str_pad($dte_ultimo_documento_local_punto_venta, 4, '0', STR_PAD_LEFT) . '-' . str_pad($cbte_nro, 8, '0', STR_PAD_LEFT);
					$cust_field = $dte_ultimo_documento_local_punto_venta;
					$fiscal_doc_no = $cbte_nro;
					$custom0 = $dte_ultimo_documento_local_caea;
					$custom1 = $fecha;
					$custom5 = $tracking_no;
					$date = DateTime::createFromFormat('Ymd', $custom1);
					$custom1 = $date->format('d-m-Y');
					
					$query_update = "	update RPS.document 
										set created_datetime = sysdate
										,tracking_no = '$tracking_no'
										,cust_field = '$cust_field'
										,fiscal_doc_no = '$fiscal_doc_no'
										,udf_clob = '$urlQr'
										,custom0 = '$custom0'
										,custom1 = '$custom1'
										,custom5 = '$custom5'
										,pos_flag1 = '906 CAEA FACT. B'
										where SID = $sid
									";

					$this->escribe_log("IntegracionARCA_CAEA_RS", "Update de la tabla DOCUMENT = ".$query_update);
					$conn = $this->conectarDBOracle();
					$stid = oci_parse($conn, $query_update);

					if (!$stid) {
						$e = oci_error($conn);
						$this->escribe_log("IntegracionARCA_CAEA_RS", "Error parseando SQL: " . $e['message']);
					} else {
						if (!oci_execute($stid)) {
							$e = oci_error($stid);
							$this->escribe_log("IntegracionARCA_CAEA_RS", "Error al ejecutar UPDATE: " . $e['message']);
						} else {
							$this->escribe_log("IntegracionARCA_CAEA_RS", "UPDATE ejecutado correctamente para SID = $sid");
						}
					}
					
					//Cerramos con datos de facturacion
					
					$json_data_pago = base64_decode($mensaje);
					$obj_data_pago  = json_decode($json_data_pago, true);

					$medio_pago = "";
					$rdc_medio_pago = $obj_data_pago["medio_pago"];
					
					if (stripos($rdc_medio_pago, "cr") !== false) {
						$medio_pago = "RPSCRE";
						$tender_type = "2";
					} else {
						$medio_pago = "RPSDEB";
						$tender_type = "11";
					}	
					
					$mensaje = '[{"origin_application":"RSAMSONITE"
								 ,"taken":'.$obj_data_pago["total"].'
								 ,"document_sid":"'.$sid.'"
								 ,"creditAuth":"'.$obj_data_pago["codaut"].'"
								 ,"authorization_code":"'.$obj_data_pago["codaut"].'"
								 ,"eftdata0":"'.base64_encode($json_data_pago).'"
							     ,"tender_type":'.$tender_type.'
							 	 ,"tender_name":"'.$medio_pago.'"
								 ,"creditType":"'.$medio_pago.'"
								 ,"eftdata6":"'.$obj_data_pago["batchNumber"].'"
								 ,"eftdata7":"'.$obj_data_pago["receiptNumber"].'"
							     ,"eftdata4":"'.$obj_data_pago["num_cuotas"].'"
								 ,"eftdata1":""
								 ,"eftdata2":"'.$medio_pago.'"
								 ,"eftdata19":"'.$obj_data_pago["paymentId"].'"
								 ,"card_number":"'.str_replace("*","",$obj_data_pago["last4"]).'"
								 ,"card_type_name":"'.$medio_pago.'"}]';
								
					$this->escribe_log("IntegracionARCA_CAEA_RS",$mensaje);
					$token = $this->obtenerToken($ip); 
					$url = 'http://'.$ip.'/v1/rest/document/'.$sid.'/tender/?sort=created_datetime,asc';
					$this->escribe_log("IntegracionARCA_CAEA_RS",$url);	
					$curl = curl_init();

					curl_setopt_array($curl, [
						CURLOPT_URL => $url,
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_ENCODING => "",
						CURLOPT_MAXREDIRS => 10,
						CURLOPT_TIMEOUT => 30,
						CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
						CURLOPT_SSL_VERIFYPEER => false,
						CURLOPT_CUSTOMREQUEST => "POST",
						CURLOPT_POSTFIELDS => $mensaje,
						CURLOPT_HTTPHEADER => [
							"Auth-Session: $token",
							"Content-Type: application/json; charset=UTF-8",
							"Accept: application/json,version=2"
						],
					]);

					$response = curl_exec($curl);
					$err = curl_error($curl);
					curl_close($curl);			
					$this->escribe_log("IntegracionARCA_CAEA_RS",$response);	
					
					if ($err) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
					} else {
						$mensaje3 = '[{"status":4}]';
										
						$this->escribe_log("IntegracionARCA_CAEA_RS",$mensaje3);
						$row_version = $this->obtieneRowversion("RPS.DOCUMENT",$sid); 
						$url3 = 'http://'.$ip.'/v1/rest/document/'.$sid.'?filter=row_version,eq,'.$row_version;
						$this->escribe_log("IntegracionARCA_CAEA_RS",$url3);	
						$curl3 = curl_init();

						curl_setopt_array($curl3, [
							CURLOPT_URL => $url3,
							CURLOPT_RETURNTRANSFER => true,
							CURLOPT_ENCODING => "",
							CURLOPT_MAXREDIRS => 10,
							CURLOPT_TIMEOUT => 30,
							CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							CURLOPT_SSL_VERIFYPEER => false,
							CURLOPT_CUSTOMREQUEST => "PUT",
							CURLOPT_POSTFIELDS => $mensaje3,
							CURLOPT_HTTPHEADER => [
								"Auth-Session: $token",
								"Content-Type: application/json; charset=UTF-8",
								"Accept: application/json,version=2"
							],
						]);

						$response3 = curl_exec($curl3);
						$err3 = curl_error($curl3);
						curl_close($curl3);			
						$this->escribe_log("IntegracionARCA_CAEA_RS",$response3);
						
						if ($err3) {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err3)), 200); 
						}else{
                             
							$this->escribe_log("IntegracionARCA_CAEA_RS","Iniciando formato de impresion");


							$store_address1 = (string)$configFacturaARCA['STORE_ADDRESS1'];
							$store_address2 = (string)$configFacturaARCA['STORE_ADDRESS2'];
							$store_code = (string)$configFacturaARCA['STORE_CODE'];
							$store_name = (string)$configFacturaARCA['STORE_NAME'];
							$cashier_sid = (string)$configFacturaARCA['CASHIER_SID'];
							$employee1_sid = (string)$configFacturaARCA['EMPLOYEE1_SID'];
							$fecha = date('d-m-Y');
							$hora = date('H:i');
							$tipo_cbte = '903';
							$tipo_doc = '96';      		// 96: DNI, 80: CUIT, 99: Consumidor Final
							$nro_doc =(string)$configFacturaARCA['NRO_DOC'];    			// Nro. de CUIT o DNI
							$nombre_cliente = (string)$configFacturaARCA['NOMBRE_CLIENTE'];
							$domicilio_cliente = (string)$configFacturaARCA['DOMICILIO_CLIENTE'];
							$imp_neto = (string)$configFacturaARCA['IMP_NETO'];            // neto gravado
							$imp_iva = (string)$configFacturaARCA['IMP_IVA'];              // IVA liquidado
							$imp_total = (string)$configFacturaARCA['IMP_TOTAL'];          // total de la factura
							$monto_pago = $obj_data_pago["total"];
							$codaut = $obj_data_pago["codaut"];
							$fecha_vto =  date('Ymd');

							$this->escribe_log("IntegracionARCA_CAEA_RS","Generando Payload");


							$payload = [
								"ReceiptHeader" => [
									"companyName"    => "SAMSONITE ARGENTINA",
									"addressLines1"  => $store_address1,
									"addressLines2"  => $store_address2,
									"extraLines1"    => "INGRESOS BRUTOS:901-177676-2",
									"extraLines2"    => "CUIT:30-57213064-5",
									"extraLines3"    => "FECHA DE INICIO DE ACTIVIDADES: 07/12/19",
									"extraLines4"    => "IVA RESPONSABLE INSCRIPTO",
									"storeName"      => "$store_code $store_name",
								],
								"ReceiptDocument" => [
									"tipo"      => '906 CAEA FACT. B',
									"numero"    => $tracking_no,
									"fecha"     => $fecha,
									"hora"      => $hora,
									"cajero"    => $cashier_sid,
									"vendedor"  => $employee1_sid,
								],
								"ReceiptCustomer" => [
									"nombre"    => $nombre_cliente,
									"dni"       => $nro_doc,
									"direccion" => $domicilio_cliente,
								],
								"ReceiptTotals" => [
									"neto"                 => $imp_neto,
									"regimenTransparencia" => $imp_iva,
									"otrosImpuestos"       => 0,
									"total"                => $imp_total,
									"currency"             => "ARS",
								],
								"ReceiptPayment" => [
									"metodo"       => $medio_pago,
									"monto"        => $monto_pago,
									"autorizacion" => $codaut,
								],
								"ReceiptFooter" => [
									"textos"  => " ",
									"cae"     => $custom0,
									"caeVto"  => $fecha_vto,
									"qrData"  => $urlQr,
								],
								"ReceiptItem" => array_values($detallesReceiptItem), 
							];
						     

							$data_arca = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);	
							$this->escribe_log("IntegracionARCA_CAEA_RS","Enviando impresion a RS: ".$data_arca);		
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'imprimir'=> "si",'folio'=> "$tracking_no", "data" => $data_arca )), 200);
						}

						$r = oci_execute($stid);
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "La factura se genero correctamente pero ocurrio un error al cerrar la venta, por favor contactar a soporte.")), 200); 	
						}else {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok",'cae'=>$dte_ultimo_documento_local_caea,'folio'=>$dte_ultimo_documento_local_punto_venta .'-'.$cbte_nro,  "msg" => "",  "obs" => "")), 200); 
						}
					} // fin else verificaFolioBBDD vacío
				} // fin else existe CAEA
			} // fin else jsonResponseFacturaARCA != ""
		} // fin if/else principal de cabecera

	} catch (Exception $e) {
		$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
	}
}

	
	



	private function getApiPayPayment() 
	{  	
		try {
			$this->escribe_log("ApiPay_trx","********************************* getApiPayPayment **************************************");		
			$sid     = $_REQUEST['sid'];
			$storeno = $_REQUEST['storeno'];
			$cajero  = $_REQUEST['cajero'];
			$monto   = $_REQUEST['monto'];
			$buyorder = $_REQUEST['buyorder'];
			$codFormaPago = $_REQUEST['codFormaPago'];

			$conn = $this->conectarDBOracle();
			if (!$conn) {
				throw new Exception("No se pudo conectar a Oracle");
			}

			$sql = "UPDATE rps.document 
					SET custom8 = NVL(custom8,0) + 1
					WHERE sid = :sid
				RETURNING custom8 INTO :new_value";

			$stid = oci_parse($conn, $sql);
			oci_bind_by_name($stid, ":sid", $sid);
			oci_bind_by_name($stid, ":new_value", $custom8, 32); // variable de salida

			$r = oci_execute($stid, OCI_NO_AUTO_COMMIT);
			if (!$r) {
				$e = oci_error($stid);
				throw new Exception("Error ejecutando UPDATE: ".$e['message']);
			}

			oci_commit($conn);
			oci_free_statement($stid);
			oci_close($conn);

			$this->escribe_log("ApiPay_trx","Nuevo custom8 = ".$custom8);

			$buyorderUnico = $buyorder . "" . $custom8;

			$fecha = date("Ymd");
			$hora  = date("His");
			
			$mensaje = '{
							"pais": "CL",
							"canal": "POS",
							"moneda": "CLP",
							"empresa": "SSN",
							"local": "'.$storeno.'",
							"fecha": "'.$fecha.'",
							"hora": "'.$hora.'",
							"numeroDoc": "'.$buyorderUnico.'",
							"operador": "99999999",
							"tipoTrx": "VT",
							"version": "1",
							"codFormaPago": "'.$codFormaPago.'",
							"posBodyRequest": {
								"pos": "1",
								"employee": "99999999",
								"amount": "'.$monto.'",
								"sbifCode": "CLP",
								"buyOrder": "'.$buyorderUnico.'",
								"feeQuantity": 1,
								"deferredMonth": 1,
								"rutAfiliado": null,
								"numDoc": null,
								"authorizationCode": null,
								"idBss": null
							}
						}';
			
			$url = 'http://localhost:8000/payment';	
			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 300,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json"
				],
			]);
			
			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);		
			
			$this->escribe_log("ApiPay_trx","URL --> ".$url);
			$this->escribe_log("ApiPay_trx","MENSAJE --> ".$mensaje);
			$this->escribe_log("ApiPay_trx","RESPONSE --> ".$response);
			
			// ================================
			// 🚀 Paso 4: Procesar respuesta
			// ================================
			$json = json_decode($response, true, 512, JSON_BIGINT_AS_STRING);
			
			if (isset($json['code'])) {
				if ($json['code'] == 200 && isset($json['posTransactionDetail'])) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $json['message'])), 200); 
				}
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "respuesta invalida")), 200); 
			}		
			
		} catch (Exception $e) {
			$this->escribe_log("ApiPay_trx","EXCEPCION --> ".$e->getMessage());
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}

	
	private function getApiPayConfirm() 
	{  	
		try {
			$this->escribe_log("ApiPay_trx","******************************** getApiPayConfirm ***************************************");		
			$sid     = $_REQUEST['sid'];       // acá está llegando el buyorder
			$storeno = $_REQUEST['storeno'];
			$cajero  = $_REQUEST['cajero'];
			$monto   = $_REQUEST['monto'];
			$buyorder = $_REQUEST['buyorder'];
			$idbss = $_REQUEST['idbss'];
			$codFormaPago = $_REQUEST['codFormaPago'];

			$this->escribe_log("ApiPay_trx","sid = ".$sid);	
			$this->escribe_log("ApiPay_trx","storeno = ".$storeno);	
			$this->escribe_log("ApiPay_trx","cajero = ".$cajero);	
			$this->escribe_log("ApiPay_trx","monto = ".$monto);
			$this->escribe_log("ApiPay_trx","buyorder = ".$buyorder);
			$this->escribe_log("ApiPay_trx","idbss = ".$idbss);			

			// ===================================
			// 🚀 Buscar el custom8 en rps.document
			// ===================================
			$conn = $this->conectarDBOracle();
			if (!$conn) {
				throw new Exception("No se pudo conectar a Oracle");
			}

			$sql = "SELECT custom8 
					FROM rps.document 
					WHERE sid = :sid";

			$stid = oci_parse($conn, $sql);
			oci_bind_by_name($stid, ":sid", $sid);
			oci_execute($stid);

			$custom8 = null;
			if ($row = oci_fetch_assoc($stid)) {
				$custom8 = $row['CUSTOM8'];
			}

			oci_free_statement($stid);
			oci_close($conn);

			if ($custom8 === null) {
				$this->escribe_log("ApiPay_trx","⚠ No se encontró custom8 para sid = ".$sid);
				$custom8 = 0; // por seguridad asigno 0 si no existe
			}

			// 🚀 Concatenar custom8 al sid (buyorder)
			$buyorderFinal = $buyorder . "" . $custom8;
			$this->escribe_log("ApiPay_trx","sidFinal con custom8 = ".$buyorderFinal);

			$fecha = date("Ymd");
			$hora  = date("His");

			// ===================================
			// 🚀 Construir el mensaje JSON
			// ===================================
			$mensaje = '{
							"pais": "CL",
							"canal": "POS",
							"moneda": "CLP",
							"empresa": "SSN",
							"local": "'.$storeno.'",
							"fecha": "'.$fecha.'",
							"hora": "'.$hora.'",
							"numeroDoc": "'.$buyorderFinal.'",
							"operador": "99999999",
							"tipoTrx": "CN",
							"version": "1",
							"codFormaPago": "'.$codFormaPago.'",
							"posBodyRequest": {
								"pos": "1",
								"Doc": "'.$buyorderFinal.'",
								"authorizationCode": null,
								"idBss": "'.$idbss.'",
								"amount": "'.$monto.'"
							}
						}';

			// ===================================
			// 🚀 Request HTTP
			// ===================================
			$url = 'http://localhost:8000/confirm';	
			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 300,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json"
				],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);		

			$this->escribe_log("ApiPay_trx","URL --> ".$url);
			$this->escribe_log("ApiPay_trx","MENSAJE --> ".$mensaje);
			$this->escribe_log("ApiPay_trx","RESPONSE --> ".$response);

			// ===================================
			// 🚀 Procesar respuesta
			// ===================================
			$json = json_decode($response, true);

			if (isset($json['code'])) {
				if ($json['code'] == 200) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json)), 200); 
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $json['message'])), 200); 
				}
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "respuesta invalida")), 200); 
			}
			
		} catch (Exception $e) {
			$this->escribe_log("ApiPay_trx","EXCEPCION --> ".$e->getMessage());
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}

	
	
	private function getApiPayLocalCancelPayment() 
	{  	

		try {
			$this->escribe_log("ApiPay_trx","******************************** getApiPayLocalCancelPayment ***************************************");		
			$sid =$_REQUEST['sid'];
			$storeno =$_REQUEST['storeno'];
			$cajero =$_REQUEST['cajero'];
			$monto =$_REQUEST['monto'];
			$idBss =$_REQUEST['idBss'];
			
			$this->escribe_log("ApiPay_trx","sid = ".$sid);	
			$this->escribe_log("ApiPay_trx","storeno = ".$storeno);	
			$this->escribe_log("ApiPay_trx","cajero = ".$cajero);	
			$this->escribe_log("ApiPay_trx","monto = ".$monto);	
			$this->escribe_log("ApiPay_trx","idBss = ".$idBss);	
			$fecha = date("Ymd");
			$hora = date("His");

			
			$mensaje = '{
							"pais": "CL",
							"canal": "POS",
							"moneda": "CLP",
							"empresa": "SSN",
							"local": "'.$storeno.'",
							"fecha": "'.$fecha.'",
							"hora": "'.$hora.'",
							"numeroDoc": "'.$sid.'",
							"operador": "'.$cajero.'",
							"tipoTrx": "AN",
							"version": "1",
							"codFormaPago": "TBK",
							"posBodyRequest": {
								"Doc": "'.$sid.'",
								"authorizationCode": null,
								"idBss": "'.$idBss.'"
							}
						}';
					
							
			 
			$url = 'http://localhost:8000/cancelPayment';	
			$curl = curl_init();
			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 30,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json"
			],
			]);
			
			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);		
			
			$this->escribe_log("ApiPay_trx","URL --> ".$url);
			$this->escribe_log("ApiPay_trx","MENSAJE --> ".$mensaje);
			$this->escribe_log("ApiPay_trx","RESPONSE --> ".$response);
			
			$json = json_decode($response, true);
			
			if (isset($json['code'])) {
				if ($json['code'] == 200 && isset($json['posTransactionDetail'])) {
					// Caso exitoso
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json)), 200); 
				} else {
					// Caso error/rechazado
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $json['message'])), 200); 
				}
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "respuesta invalida")), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}
	
	private function getApiPayCancelPayment() 
	{  	

		try {
			$this->escribe_log("ApiPay_trx","*********************************** getApiPayCancelPayment ************************************");		
			$sid =$_REQUEST['sid'];
			$storeno =$_REQUEST['storeno'];
			$cajero =$_REQUEST['cajero'];
			$monto =$_REQUEST['monto'];
			$idBss = $_REQUEST['idBss'];
			$codFormaPago = $_REQUEST['codFormaPago'];
			
			$this->escribe_log("ApiPay_trx","sid = ".$sid);	
			$this->escribe_log("ApiPay_trx","storeno = ".$storeno);	
			$this->escribe_log("ApiPay_trx","cajero = ".$cajero);	
			$this->escribe_log("ApiPay_trx","monto = ".$monto);	
			$this->escribe_log("ApiPay_trx","idBss = ".$idBss);	
			$fecha = date("Ymd");
			$hora = date("His");

			
			$mensaje = '{
							"pais": "CL",
							"canal": "POS",
							"moneda": "CLP",
							"empresa": "SSN",
							"local": "'.$storeno.'",
							"fecha": "'.$fecha.'",
							"hora": "'.$hora.'",
							"numeroDoc": "'.$sid.'",
							"operador": "99999999",
							"tipoTrx": "AN",
							"version": "1",
							"codFormaPago": "'.$codFormaPago.'",
							"posBodyRequest": {
								"Doc": "'.$sid.'",
								"authorizationCode": null,
								"idBss": "'.$idBss.'"
							}
						}';
					
							
			 
			$url = 'http://localhost:8000/cancelPayment';	
			$curl = curl_init();
			curl_setopt_array($curl, [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 300,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => "POST",
			CURLOPT_POSTFIELDS => $mensaje,
			CURLOPT_HTTPHEADER => [
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json"
			],
			]);
			
			$response = curl_exec($curl);
			$err = curl_error($curl);
			curl_close($curl);		
			
			$this->escribe_log("ApiPay_trx","URL --> ".$url);
			$this->escribe_log("ApiPay_trx","MENSAJE --> ".$mensaje);
			$this->escribe_log("ApiPay_trx","RESPONSE --> ".$response);
			
			$json = json_decode($response, true);
			
			if (isset($json['code'])) {
				if ($json['code'] == 200 && isset($json['posTransactionDetail'])) {
					// Caso exitoso
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $json)), 200); 
				} else {
					// Caso error/rechazado
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $json['message'])), 200); 
				}
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "respuesta invalida")), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}

	private function checkTrackingVoucher() 
	{  	
		try {	
			$sid = $_REQUEST['sid'];
			
			$conn = $this->conectarDBOracle();
			if (!$conn) {
				throw new Exception("No se pudo conectar a Oracle");
			}

			// UPDATE
			$sql = "UPDATE rps.voucher
					SET status = 9
					WHERE (tracking_no IS NULL OR TRIM(tracking_no) = '')
					AND sid = :sid and vou_type = 1";

			$stid = oci_parse($conn, $sql);
			oci_bind_by_name($stid, ":sid", $sid);

			$r = oci_execute($stid, OCI_NO_AUTO_COMMIT);
			if (!$r) {
				$e = oci_error($stid);
				throw new Exception("Error ejecutando UPDATE: ".$e['message']);
			}

			$rows = oci_num_rows($stid);

			if ($rows > 0) {
				// Se actualizó, commit y log
				oci_commit($conn);
				$this->escribe_log("Voucher", "SID: $sid actualizado a STATUS = 9");
			} else {
				// No se actualizó, obtener status actual
				$sqlSel = "SELECT status, tracking_no FROM rps.voucher WHERE sid = :sid";
				$stidSel = oci_parse($conn, $sqlSel);
				oci_bind_by_name($stidSel, ":sid", $sid);
				oci_execute($stidSel);

				$statusActual = null;
				$trackingActual = null;
				if ($row = oci_fetch_assoc($stidSel)) {
					$statusActual = $row['STATUS'];
					$trackingActual = $row['TRACKING_NO'];
				}

				oci_free_statement($stidSel);

				$this->escribe_log("Voucher", "SID: $sid no se actualizó. STATUS actual = $statusActual , TRACKING_NO = " .$trackingActual. "");
			}

			oci_free_statement($stid);
			oci_close($conn);

			$this->mostrarRespuesta(
				$this->convertirJson(array('estado' => "ok", "msg" => "ok")), 
				200
			);	
			
		} catch (Exception $e) {
			$this->mostrarRespuesta(
				$this->convertirJson(array('estado' => "error", "msg" => $e->getMessage())), 
				200
			);
		}				
	}
	
	private function getAsnTienda() 
	{  	
		try {
			$conn = $this->conectarDBOracle();

			$id_tienda = isset($_REQUEST['id_tienda']) && $_REQUEST['id_tienda'] != ''
				? $_REQUEST['id_tienda']
				: '';

			$fecha_desde = isset($_REQUEST['fecha_desde']) && $_REQUEST['fecha_desde'] != ''
				? $_REQUEST['fecha_desde']
				: date('Y-m-d');

			$fecha_hasta = isset($_REQUEST['fecha_hasta']) && $_REQUEST['fecha_hasta'] != ''
				? $_REQUEST['fecha_hasta']
				: date('Y-m-d');

			$guia = isset($_REQUEST['guia']) && $_REQUEST['guia'] != ''
				? $_REQUEST['guia']
				: '';

			if ($id_tienda == '') {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'Debe enviar id_tienda'
				]), 200);
				return;
			}

			$sql = "
				SELECT *
				FROM (
					SELECT 
						v.sid vou_sid,
						TO_CHAR(v.created_datetime, 'dd-mm-yyyy HH24:mi') fecha,
						s.sid sid_tienda_origen,
						s.store_name nombre_tienda_origen,
						v.tracking_no num_guia,
						v.vou_total total
					FROM rps.voucher v
					INNER JOIN rps.store s 
						ON s.sid = v.orig_store_sid
					WHERE v.store_sid = :id_tienda
					AND v.status = 3
					AND v.vou_class = 2
					AND v.active = 1
					AND v.created_datetime >= TO_DATE(:fecha_desde, 'YYYY-MM-DD')
					AND v.created_datetime < TO_DATE(:fecha_hasta, 'YYYY-MM-DD') + 1
					AND (
						:guia IS NULL
						OR UPPER(v.tracking_no) LIKE UPPER(:guia_like)
					)
					ORDER BY v.created_datetime DESC
				)
				WHERE ROWNUM <= 50
			";

			$stid = oci_parse($conn, $sql);

			$guia_bind = $guia == '' ? null : $guia;
			$guia_like = '%' . $guia . '%';

			oci_bind_by_name($stid, ':id_tienda', $id_tienda);
			oci_bind_by_name($stid, ':fecha_desde', $fecha_desde);
			oci_bind_by_name($stid, ':fecha_hasta', $fecha_hasta);
			oci_bind_by_name($stid, ':guia', $guia_bind);
			oci_bind_by_name($stid, ':guia_like', $guia_like);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => $e['message']
				]), 200);
				return;
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			if ($nrows > 0) {
				$this->mostrarRespuesta(strtolower($this->convertirJson([
					'estado' => 'ok',
					'data' => $res
				])), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'ok',
					'data' => []
				]), 200);
			}

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}				
	}
	
	private function getAsnDetalle() 
	{  	
		try {
			$conn = $this->conectarDBOracle();

			$vou_sid = isset($_REQUEST['vou_sid']) && $_REQUEST['vou_sid'] != ''
				? $_REQUEST['vou_sid']
				: '';

			if ($vou_sid == '') {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'Debe enviar vou_sid'
				]), 200);
				return;
			}

			$sql = "
				SELECT 
					vi.sid sid_linea,
					vi.vou_sid,
					vi.item_pos,
					vi.qty,
					vi.orig_qty,
					i.alu sku,
					i.upc,
					i.long_description nombre_producto
				FROM rps.vou_item vi
				INNER JOIN rps.invn_sbs_item i 
					ON i.sid = vi.item_sid
				WHERE vi.vou_sid = :vou_sid
				ORDER BY vi.item_pos ASC
			";

			$stid = oci_parse($conn, $sql);

			oci_bind_by_name($stid, ':vou_sid', $vou_sid);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => $e['message']
				]), 200);
				return;
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			if ($nrows > 0) {
				$this->mostrarRespuesta(strtolower($this->convertirJson([
					'estado' => 'ok',
					'data' => $res
				])), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'ok',
					'data' => []
				]), 200);
			}

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}				
	}
	
	private function actualizarAsnContado() 
	{  	
		try {
			$conn = $this->conectarDBOracle();

			$vou_sid = isset($_REQUEST['vou_sid']) && $_REQUEST['vou_sid'] != ''
				? $_REQUEST['vou_sid']
				: '';

			$items_json = isset($_REQUEST['items']) && $_REQUEST['items'] != ''
				? $_REQUEST['items']
				: '';

			if ($vou_sid == '') {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'Debe enviar vou_sid'
				]), 200);
				return;
			}

			if ($items_json == '') {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'Debe enviar items'
				]), 200);
				return;
			}

			$items = json_decode($items_json, true);

			if (!is_array($items)) {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'El parámetro items debe ser un JSON válido'
				]), 200);
				return;
			}

			foreach ($items as $item) {
				if (!isset($item['sid_linea']) || !isset($item['qty'])) {
					oci_rollback($conn);

					$this->mostrarRespuesta($this->convertirJson([
						'estado' => 'error',
						'msg' => 'Cada item debe contener sid_linea y qty'
					]), 200);
					return;
				}

				$sid_linea = $item['sid_linea'];
				$qty = $item['qty'];

				$sqlDetalle = "
					UPDATE rps.vou_item
					SET qty = :qty
					WHERE sid = :sid_linea
					AND vou_sid = :vou_sid
				";

				$stidDetalle = oci_parse($conn, $sqlDetalle);

				oci_bind_by_name($stidDetalle, ':qty', $qty);
				oci_bind_by_name($stidDetalle, ':sid_linea', $sid_linea);
				oci_bind_by_name($stidDetalle, ':vou_sid', $vou_sid);

				$rDetalle = oci_execute($stidDetalle, OCI_NO_AUTO_COMMIT);

				if (!$rDetalle) {
					$e = oci_error($stidDetalle);
					oci_rollback($conn);

					$this->mostrarRespuesta($this->convertirJson([
						'estado' => 'error',
						'msg' => $e['message']
					]), 200);
					return;
				}
			}

			$sqlVoucher = "
				UPDATE rps.voucher
				SET vou_class = 0,
					status = 3
				WHERE sid = :vou_sid
			";

			$stidVoucher = oci_parse($conn, $sqlVoucher);

			oci_bind_by_name($stidVoucher, ':vou_sid', $vou_sid);

			$rVoucher = oci_execute($stidVoucher, OCI_NO_AUTO_COMMIT);

			if (!$rVoucher) {
				$e = oci_error($stidVoucher);
				oci_rollback($conn);

				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => $e['message']
				]), 200);
				return;
			}

			oci_commit($conn);

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'ok',
				'msg' => 'ASN actualizado correctamente'
			]), 200);

		} catch (Exception $e) {
			if (isset($conn)) {
				oci_rollback($conn);
			}

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}				
	}

	private function getLogActualizaVersionWebClient()	{
		try {
			$accion = $_REQUEST['accion'] ?? 'UNDEFINED';
			$local  = $_REQUEST['local']  ?? 'UNKNOWN';
			$remote = $_REQUEST['remote'] ?? 'UNKNOWN';
			$ip     = $_SERVER['REMOTE_ADDR'] ?? 'NO_IP';

			$mensaje = "ip=$ip accion=$accion local=$local remote=$remote";
			
			$this->escribe_log('webclient_version', $mensaje);

			$this->mostrarRespuesta(
				$this->convertirJson(['status' => 'ok']),
				200
			);

		} catch (Exception $e) {

			$this->escribe_log(
				'webclient_version_error',
				'ERROR ' . $e->getMessage()
			);

			$this->mostrarRespuesta(
				$this->convertirJson(['status' => 'error']),
				500
			);
		}
	} 
	
	private function obtieneDatosTiendasMismaSubsidiaria($store) 
	{  	
		try {
			$conn = $this->conectarDBOracle();

			if (!$conn) {
				return json_encode([
					'estado' => 'error',
					'msg' => 'No se pudo conectar a Oracle'
				]);
			}

			$sql = "
				SELECT 
					s.sid,
					s.store_name
				FROM rps.store s
				WHERE s.sbs_sid = (
					SELECT sbs_sid 
					FROM rps.store 
					WHERE sid = :store
				)
				ORDER BY s.store_name ASC
			";

			$stid = oci_parse($conn, $sql);

			oci_bind_by_name($stid, ':store', $store);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				return json_encode([
					'estado' => 'error',
					'msg' => $e['message']
				]);
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			if ($nrows > 0) {
				return $this->convertirJson($res); 
			}

			return "[]";

		} catch (Exception $e) {
			return json_encode([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]);
		}			
	}


	private function getTiendasMismaSubsidiaria() 
	{  	
		try {
			$id_tienda = isset($_REQUEST['id_tienda']) ? $_REQUEST['id_tienda'] : '';

			if ($id_tienda == '') {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'Debe enviar id_tienda'
				]), 200);
				return;
			}

			$json_base = $this->obtieneDatosTiendasMismaSubsidiaria($id_tienda); 
			$data = json_decode($json_base, true);

			if (isset($data['estado']) && $data['estado'] == 'error') {
				$this->mostrarRespuesta($this->convertirJson($data), 200);
				return;
			}

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'ok',
				'data' => $data
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 500);
		}				
	}

	private function getListarTransferencias()
	{
		try {

			$sid_tienda = isset($_REQUEST['sid_tienda']) ? trim($_REQUEST['sid_tienda']) : null;
			$fecha_desde = isset($_REQUEST['fecha_desde']) ? trim($_REQUEST['fecha_desde']) : null;
			$fecha_hasta = isset($_REQUEST['fecha_hasta']) ? trim($_REQUEST['fecha_hasta']) : null;
			$in_store_sid = isset($_REQUEST['in_store_sid']) && trim($_REQUEST['in_store_sid']) !== ''
				? trim($_REQUEST['in_store_sid'])
				: null;

			if (!$sid_tienda || !$fecha_desde || !$fecha_hasta) {
				throw new Exception("sid_tienda, fecha_desde y fecha_hasta son obligatorios");
			}

			$conn = $this->conectarDBOracle();

			$query = "
				SELECT 
					sl.sid AS ID_TRANSFERENCIA,
                    TO_CHAR(sl.created_datetime, 'YYYY-MM-DD HH24:MI:SS') AS FECHA_CREACION,
                    sl.out_store_sid AS ORIGEN_SID,
                    sl.in_store_sid AS DESTINO_SID,
                    s.store_name AS DESTINO_NOMBRE,
                    sl.status AS ESTADO,
                    COUNT(si.sid) AS CANTIDAD_SKUS,
                    NVL(SUM(NVL(si.qty, 0)), 0) AS CANTIDAD_PRODUCTOS
				FROM rps.slip sl
				JOIN rps.store s 
					ON s.sid = sl.in_store_sid
				LEFT JOIN rps.slip_item si
					ON si.slip_sid = sl.sid
				WHERE sl.status = 3
				  AND sl.out_store_sid = :sid_tienda
				  AND sl.created_datetime >= TO_DATE(:fecha_desde, 'YYYY-MM-DD')
				  AND sl.created_datetime <  TO_DATE(:fecha_hasta, 'YYYY-MM-DD') + 1
			";

			if ($in_store_sid) {
				$query .= " AND sl.in_store_sid = :in_store_sid ";
			}

			$query .= "
				GROUP BY 
					sl.sid,
                    sl.created_datetime,
                    sl.out_store_sid,
                    sl.in_store_sid,
                    s.store_name,
                    sl.status
				ORDER BY sl.created_datetime DESC
			";

			$stmt = oci_parse($conn, $query);

			oci_bind_by_name($stmt, ":sid_tienda", $sid_tienda);
			oci_bind_by_name($stmt, ":fecha_desde", $fecha_desde);
			oci_bind_by_name($stmt, ":fecha_hasta", $fecha_hasta);

			if ($in_store_sid) {
				oci_bind_by_name($stmt, ":in_store_sid", $in_store_sid);
			}

			$ok = oci_execute($stmt);

			if (!$ok) {
				$e = oci_error($stmt);
				throw new Exception("Error ejecutando consulta de transferencias: " . $e['message']);
			}

			$resultados = [];

			while ($row = oci_fetch_assoc($stmt)) {
				$resultados[] = $row;
			}

			oci_free_statement($stmt);
			oci_close($conn);

			$this->mostrarRespuesta(
				$this->convertirJson([
					'estado' => "ok",
					'cantidad' => count($resultados),
					'data' => $resultados
				]),
				200
			);

		} catch (Exception $e) {

			$this->mostrarRespuesta(
				$this->convertirJson([
					'estado' => "error",
					'msg' => $e->getMessage()
				]),
				200
			);
		}
	}
	
	private function getCrearTransferencia()
	{
		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);
			$store_sid = $_REQUEST['sid'];   // SID tienda

			// 1️⃣ Obtener token
			$token = $this->obtenerToken($ip);

			// 2️⃣ Obtener insbssid e instoresid
			$query = "
				SELECT sbs_sid as insbssid,
					   sid     as instoresid
				FROM rps.store
				WHERE sid = :store
			";

			$conn = $this->conectarDBOracle();
			$stmt = oci_parse($conn, $query);
			oci_bind_by_name($stmt, ":store", $store_sid);
			oci_execute($stmt);

			$row = oci_fetch_assoc($stmt);

			if (!$row) {
				throw new Exception("No se encontró tienda con sid ".$store_sid);
			}

			$insbssid = $row["INSBSSID"];
			$instoresid = $row["INSTORESID"];

			oci_free_statement($stmt);
			oci_close($conn);

			// 3️⃣ Construir JSON
			$mensaje = json_encode([
				"data" => [[
					"originapplication" => "RAPPIDSALE",
					"status"            => 3,
					"insbssid"          => $insbssid,
					"instoresid"        => $instoresid
				]]
			]);

			$url = 'http://'.$ip.'/api/backoffice/transferslip';

			$curl = curl_init();

			curl_setopt_array($curl, [
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => "",
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_SSL_VERIFYPEER => false,
				CURLOPT_CUSTOMREQUEST => "POST",
				CURLOPT_POSTFIELDS => $mensaje,
				CURLOPT_HTTPHEADER => [
					"Auth-Session: $token",
					"Content-Type: application/json; charset=UTF-8",
					"Accept: application/json,version=2"
				],
			]);

			$response = curl_exec($curl);
			$err = curl_error($curl);

			curl_close($curl);

			if ($err) {
				$this->mostrarRespuesta(
					$this->convertirJson([
						'estado' => "error",
						'msg'    => $err
					]),
					200
				);
				return;
			}

			$json_response = json_decode($response, true);

			if (!isset($json_response['data'][0]['sid'])) {
				throw new Exception("No se pudo obtener SID de la transferencia creada");
			}

			$sid_transferencia = $json_response['data'][0]['sid'];

			$this->mostrarRespuesta(
				$this->convertirJson([
					'estado' => "ok",
					'sid_transferencia' => $sid_transferencia,
					'respuesta_raw' => $json_response
				]),
				200
			);

		} catch (Exception $e) {

			$this->mostrarRespuesta(
				$this->convertirJson([
					'estado' => "error",
					'msg'    => $e->getMessage()
				]),
				200
			);
		}
	}
	
	
	private function getTransferenciaDetalle()
	{
		try {
			$conn = $this->conectarDBOracle();

			$slip_sid = isset($_REQUEST['slip_sid']) && trim($_REQUEST['slip_sid']) != ''
				? trim($_REQUEST['slip_sid'])
				: '';

			if ($slip_sid == '') {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'Debe enviar slip_sid'
				]), 200);
				return;
			}

			$sql = "
				SELECT 
					si.sid AS sid_linea,
					si.slip_sid,
					si.item_sid AS itemsid,
					si.item_pos,
					si.qty,
					si.price,
					si.cost,
					si.row_version AS rowversion,
					i.alu AS sku,
					i.upc,
					i.long_description AS nombre_producto
				FROM rps.slip_item si
				INNER JOIN rps.invn_sbs_item i
					ON i.sid = si.item_sid
				WHERE si.slip_sid = :slip_sid
				ORDER BY si.item_pos ASC
			";

			$stid = oci_parse($conn, $sql);

			oci_bind_by_name($stid, ':slip_sid', $slip_sid);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => $e['message']
				]), 200);
				return;
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			oci_free_statement($stid);
			oci_close($conn);

			if ($nrows > 0) {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'ok',
					'cantidad' => $nrows,
					'data' => $res
				]), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'ok',
					'cantidad' => 0,
					'data' => []
				]), 200);
			}

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}
	}
	
	private function getAgregarItemTransferencia()
	{
		try {

			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$slip_sid = isset($_REQUEST['slip_sid']) ? trim($_REQUEST['slip_sid']) : null;
			$sid_tienda = isset($_REQUEST['sid_tienda']) ? trim($_REQUEST['sid_tienda']) : null;
			$codigo = isset($_REQUEST['codigo']) ? trim($_REQUEST['codigo']) : null;
			$cantidad = isset($_REQUEST['cantidad']) ? trim($_REQUEST['cantidad']) : null;

			if (!$slip_sid || !$sid_tienda || !$codigo || !$cantidad) {
				throw new Exception("Debe enviar slip_sid, sid_tienda, codigo y cantidad");
			}

			if (!is_numeric($cantidad) || floatval($cantidad) <= 0) {
				throw new Exception("La cantidad debe ser numérica y mayor a cero");
			}

			$cantidad = floatval($cantidad);

			// =====================================================
			// 1) OBTENER TOKEN PRISM
			// =====================================================
			$token = $this->obtenerToken($ip);

			if (!$token) {
				throw new Exception("No se pudo obtener token de Prism");
			}

			// =====================================================
			// 2) OBTENER SUBSIDIARIA DE LA TIENDA
			// =====================================================
			$conn = $this->conectarDBOracle();

			$sqlStore = "
				SELECT 
					s.sid,
					s.sbs_sid
				FROM rps.store s
				WHERE s.sid = :sid_tienda
			";

			$stmtStore = oci_parse($conn, $sqlStore);
			oci_bind_by_name($stmtStore, ":sid_tienda", $sid_tienda);

			if (!oci_execute($stmtStore)) {
				$e = oci_error($stmtStore);
				throw new Exception("Error obteniendo tienda: " . $e['message']);
			}

			$store = oci_fetch_assoc($stmtStore);

			oci_free_statement($stmtStore);
			oci_close($conn);

			if (!$store) {
				throw new Exception("No se encontró la tienda origen con sid " . $sid_tienda);
			}

			$sbs_sid = $store["SBS_SID"];

			// =====================================================
			// 3) BUSCAR PRODUCTO EN PRISM POR ALU O UPC
			// =====================================================
			$codigoFiltro = str_replace("'", "''", $codigo);
			$codigoFiltro = str_replace('"', '\"', $codigoFiltro);
			
			// Si el código tiene solo números, podemos buscar por ALU o UPC.
			// Si tiene letras, NO usamos UPC porque Prism puede fallar al intentar evaluar ese campo.
			$codigoEsNumerico = ctype_digit($codigoFiltro);

			if ($codigoEsNumerico) {
				$filter = '((alu,eq,"' . $codigoFiltro . '")OR(upc,eq,"' . $codigoFiltro . '"))'
						. 'AND(subsidiary_sid,eq,' . $sbs_sid . ')'
						. 'AND(active,eq,true)';
			} else {
				$filter = '(alu,eq,"' . $codigoFiltro . '")'
						. 'AND(subsidiary_sid,eq,' . $sbs_sid . ')'
						. 'AND(active,eq,true)';
			}

			$cols = implode(",", [
				"sid",
				"alu",
				"upc",
				"description1",
				"description2",
				"long_description",
				"subsidiary_sid",
				"cost"
			]);

			$urlInventory = "http://" . $ip . "/v1/rest/inventory"
				. "?cols=" . rawurlencode($cols)
				. "&filter=" . rawurlencode($filter)
				. "&page=1&page_size=10";

			$inventoryResponse = $this->prismRequest(
				"GET",
				$urlInventory,
				$token,
				null
			);

			if ($inventoryResponse["error"]) {
				throw new Exception("Error buscando producto en Prism: ".$urlInventory ."   ". $inventoryResponse["error"]);
			}

			$inventoryJson = json_decode($inventoryResponse["body"], true);

			if (!$inventoryJson) {
				throw new Exception("Respuesta inválida buscando producto en Prism: " . $inventoryResponse["body"]);
			}

			$inventoryJson = json_decode($inventoryResponse["body"], true);

			if (!$inventoryJson) {
				throw new Exception("Respuesta inválida buscando producto en Prism: " . $inventoryResponse["body"]);
			}

			/*
			 * Prism puede responder de dos formas:
			 * 1) Array directo:
			 *    [ { sid, alu, upc, description1, ... } ]
			 *
			 * 2) Objeto con data:
			 *    { data: [ { sid, alu, upc, description1, ... } ] }
			 */
			if (isset($inventoryJson["data"]) && is_array($inventoryJson["data"])) {
				$items = $inventoryJson["data"];
			} elseif (is_array($inventoryJson) && isset($inventoryJson[0]) && is_array($inventoryJson[0])) {
				$items = $inventoryJson;
			} else {
				$items = [];
			}

			if (count($items) == 0) {
				throw new Exception("No se encontró producto con ALU/UPC: " . $codigo);
			}

			$item = $items[0];

			$itemsid = isset($item["sid"]) ? $item["sid"] : null;

			if (!$itemsid) {
				throw new Exception("El producto encontrado no tiene SID");
			}

			$description1 = "";

			if (isset($item["description1"]) && $item["description1"] != "") {
				$description1 = $item["description1"];
			} elseif (isset($item["long_description"]) && $item["long_description"] != "") {
				$description1 = $item["long_description"];
			} elseif (isset($item["description2"]) && $item["description2"] != "") {
				$description1 = $item["description2"];
			} else {
				$description1 = $codigo;
			}

			// =====================================================
			// 4) VALIDAR CANTIDAD DISPONIBLE
			// =====================================================
			$urlAvailQty = "http://" . $ip . "/api/backoffice?action=getavailqty";

			$payloadAvailQty = json_encode([
				"data" => [[
					"itemsid" => $itemsid,
					"storesid" => $sid_tienda,
					"doctype" => "transferslip",
					"docsid" => $slip_sid
				]]
			]);

			$availResponse = $this->prismRequest(
				"POST",
				$urlAvailQty,
				$token,
				$payloadAvailQty
			);

			if ($availResponse["error"]) {
				throw new Exception("Error consultando disponibilidad en Prism: " . $availResponse["error"]);
			}

			$availJson = json_decode($availResponse["body"], true);

			if (!$availJson) {
				throw new Exception("Respuesta inválida consultando disponibilidad: " . $availResponse["body"]);
			}

			$cantidadDisponible = $this->extraerCantidadDisponiblePrism($availJson);

			if ($cantidadDisponible === null) {
				throw new Exception("No se pudo determinar cantidad disponible. Respuesta Prism: " . $availResponse["body"]);
			}

			if ($cantidadDisponible < $cantidad) {
				throw new Exception(
					"Stock insuficiente. Disponible: " . $cantidadDisponible . ", solicitado: " . $cantidad
				);
			}

			// =====================================================
			// 5) AGREGAR ITEM A LA TRANSFERENCIA
			// =====================================================
			$urlAddItem = "http://" . $ip . "/api/backoffice/transferslip/" . $slip_sid . "/slipitem";

			$payloadAddItem = json_encode([
				"data" => [[
					"originapplication" => "RProPrismWeb",
					"upc" => null,
					"description1" => $description1,
					"serialno" => null,
					"lotnumber" => null,
					"serialtype" => 0,
					"lottype" => 0,
					"qty" => $cantidad,
					"qstatus" => 1,
					"itemsid" => $itemsid,
					"slipsid" => $slip_sid
				]]
			]);

			$addItemResponse = $this->prismRequest(
				"POST",
				$urlAddItem,
				$token,
				$payloadAddItem
			);

			if ($addItemResponse["error"]) {
				throw new Exception("Error agregando producto a transferencia: " . $addItemResponse["error"]);
			}

			$addItemJson = json_decode($addItemResponse["body"], true);

			if (!$addItemJson) {
				throw new Exception("Respuesta inválida agregando producto: " . $addItemResponse["body"]);
			}

			// =====================================================
			// RESPUESTA FINAL
			// =====================================================
			$this->mostrarRespuesta(
				$this->convertirJson([
					"estado" => "ok",
					"msg" => "Producto agregado correctamente",
					"slip_sid" => $slip_sid,
					"sid_linea" => isset($addItemJson["data"][0]["sid"]) ? $addItemJson["data"][0]["sid"] : null,
					"producto" => [
						"itemsid" => $itemsid,
						"alu" => isset($item["alu"]) ? $item["alu"] : null,
						"upc" => isset($item["upc"]) ? $item["upc"] : null,
						"descripcion" => $description1,
						"cantidad" => $cantidad,
						"cantidad_disponible" => $cantidadDisponible
					],
					"respuesta_raw" => $addItemJson
				]),
				200
			);

		} catch (Exception $e) {

			$this->mostrarRespuesta(
				$this->convertirJson([
					"estado" => "error",
					"msg" => $e->getMessage()
				]),
				200
			);
		}
	}
	
	private function prismRequest($method, $url, $token, $payload = null)
	{

		$curl = curl_init();

		$headers = [
			"Auth-Session: " . $token,
			"Content-Type: application/json; charset=UTF-8",
			"Accept: application/json,version=2"
		];

		$options = [
			CURLOPT_URL => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => "",
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 60,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_CUSTOMREQUEST => $method,
			CURLOPT_HTTPHEADER => $headers
		];

		if ($payload !== null) {
			$options[CURLOPT_POSTFIELDS] = $payload;
		}

		curl_setopt_array($curl, $options);

		$body = curl_exec($curl);
		$error = curl_error($curl);
		$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

		curl_close($curl);

		if ($error) {
			return [
				"error" => $error,
				"http_code" => $httpCode,
				"body" => $body
			];
		}

		if ($httpCode < 200 || $httpCode >= 300) {
			return [
				"error" => "HTTP " . $httpCode . " - " . $body,
				"http_code" => $httpCode,
				"body" => $body
			];
		}

		return [
			"error" => null,
			"http_code" => $httpCode,
			"body" => $body
		];
	}
	
	private function extraerCantidadDisponiblePrism($json)
	{
		if (!isset($json["data"]) || !is_array($json["data"]) || count($json["data"]) == 0) {
			return null;
		}

		$row = $json["data"][0];

		$posiblesCampos = [
			"availqty",
			"avail_qty",
			"availableqty",
			"available_qty",
			"qty",
			"quantity",
			"available"
		];

		foreach ($posiblesCampos as $campo) {
			if (isset($row[$campo]) && is_numeric($row[$campo])) {
				return floatval($row[$campo]);
			}
		}

		return null;
	}
	
	private function getEditarCantidadItemTransferencia()
	{
		try {

			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$slip_sid = isset($_REQUEST['slip_sid']) ? trim($_REQUEST['slip_sid']) : null;
			$sid_linea = isset($_REQUEST['sid_linea']) ? trim($_REQUEST['sid_linea']) : null;
			$sid_tienda = isset($_REQUEST['sid_tienda']) ? trim($_REQUEST['sid_tienda']) : null;
			$cantidad = isset($_REQUEST['cantidad']) ? trim($_REQUEST['cantidad']) : null;

			if (!$slip_sid || !$sid_linea || !$sid_tienda || !$cantidad) {
				throw new Exception("Debe enviar slip_sid, sid_linea, sid_tienda y cantidad");
			}

			if (!is_numeric($cantidad) || floatval($cantidad) <= 0) {
				throw new Exception("La cantidad debe ser numérica y mayor a cero");
			}

			$cantidad = floatval($cantidad);

			// =====================================================
			// 1) OBTENER TOKEN PRISM
			// =====================================================
			$token = $this->obtenerToken($ip);

			if (!$token) {
				throw new Exception("No se pudo obtener token de Prism");
			}

			// =====================================================
			// 2) OBTENER DATOS DE LA LINEA
			// =====================================================
			$conn = $this->conectarDBOracle();

			$sqlLinea = "
				SELECT 
					si.sid AS sid_linea,
					si.slip_sid,
					si.item_sid AS itemsid,
					si.qty,
					si.price,
					si.cost,
					si.row_version AS rowversion
				FROM rps.slip_item si
				WHERE si.sid = :sid_linea
				  AND si.slip_sid = :slip_sid
			";

			$stmtLinea = oci_parse($conn, $sqlLinea);

			oci_bind_by_name($stmtLinea, ":sid_linea", $sid_linea);
			oci_bind_by_name($stmtLinea, ":slip_sid", $slip_sid);

			$okLinea = oci_execute($stmtLinea);

			if (!$okLinea) {
				$e = oci_error($stmtLinea);
				throw new Exception("Error obteniendo línea de transferencia: " . $e['message']);
			}

			$linea = oci_fetch_assoc($stmtLinea);

			oci_free_statement($stmtLinea);
			oci_close($conn);

			if (!$linea) {
				throw new Exception("No se encontró la línea " . $sid_linea . " para la transferencia " . $slip_sid);
			}

			$itemsid = $linea["ITEMSID"];
			$rowversion = isset($linea["ROWVERSION"]) ? intval($linea["ROWVERSION"]) : 1;
			$price = isset($linea["PRICE"]) ? floatval($linea["PRICE"]) : 0;
			$cost = isset($linea["COST"]) ? floatval($linea["COST"]) : 0;

			if (!$itemsid) {
				throw new Exception("No se pudo determinar item_sid de la línea");
			}

			// =====================================================
			// 3) VALIDAR DISPONIBILIDAD
			// =====================================================
			$urlAvailQty = "http://" . $ip . "/api/backoffice?action=getavailqty";

			$payloadAvailQty = json_encode([
				"data" => [[
					"itemsid" => $itemsid,
					"storesid" => $sid_tienda,
					"doctype" => "transferslip",
					"docsid" => $slip_sid
				]]
			]);

			$availResponse = $this->prismRequest(
				"POST",
				$urlAvailQty,
				$token,
				$payloadAvailQty
			);

			if ($availResponse["error"]) {
				throw new Exception("Error consultando disponibilidad en Prism: " . $availResponse["error"]);
			}

			$availJson = json_decode($availResponse["body"], true);

			if (!$availJson) {
				throw new Exception("Respuesta inválida consultando disponibilidad: " . $availResponse["body"]);
			}

			$cantidadDisponible = $this->extraerCantidadDisponiblePrism($availJson);

			if ($cantidadDisponible === null) {
				throw new Exception("No se pudo determinar cantidad disponible. Respuesta Prism: " . $availResponse["body"]);
			}

			if ($cantidadDisponible < $cantidad) {
				throw new Exception(
					"Stock insuficiente. Disponible: " . $cantidadDisponible . ", solicitado: " . $cantidad
				);
			}

			// =====================================================
			// 4) EDITAR CANTIDAD EN PRISM
			// =====================================================
			$extcost = $cost * $cantidad;
			$extprice = $price * $cantidad;

			$urlEditarItem = "http://" . $ip . "/api/backoffice/transferslip/" . $slip_sid . "/slipitem/" . $sid_linea;

			$payloadEditarItem = json_encode([
				"data" => [[
					"rowversion" => $rowversion,
					"qty" => $cantidad,
					"price" => $price,
					"cost" => $cost,
					"extcost" => $extcost,
					"extprice" => $extprice
				]]
			]);

			$editarResponse = $this->prismRequest(
				"PUT",
				$urlEditarItem,
				$token,
				$payloadEditarItem
			);

			if ($editarResponse["error"]) {
				throw new Exception("Error editando cantidad en Prism: " . $editarResponse["error"]);
			}

			$editarJson = json_decode($editarResponse["body"], true);

			if (!$editarJson) {
				throw new Exception("Respuesta inválida editando cantidad: " . $editarResponse["body"]);
			}

			// =====================================================
			// RESPUESTA FINAL
			// =====================================================
			$this->mostrarRespuesta(
				$this->convertirJson([
					"estado" => "ok",
					"msg" => "Cantidad actualizada correctamente",
					"slip_sid" => $slip_sid,
					"sid_linea" => $sid_linea,
					"itemsid" => $itemsid,
					"cantidad" => $cantidad,
					"cantidad_disponible" => $cantidadDisponible,
					"rowversion_usado" => $rowversion,
					"price" => $price,
					"cost" => $cost,
					"extprice" => $extprice,
					"extcost" => $extcost,
					"respuesta_raw" => $editarJson
				]),
				200
			);

		} catch (Exception $e) {

			$this->mostrarRespuesta(
				$this->convertirJson([
					"estado" => "error",
					"msg" => $e->getMessage()
				]),
				200
			);
		}
	}
	
	private function getProveedoresDevolucion()
	{
		try {
			$sid_tienda = isset($_REQUEST['sid_tienda']) ? trim($_REQUEST['sid_tienda']) : null;

			if (!$sid_tienda) {
				throw new Exception("Debe enviar sid_tienda");
			}

			$conn = $this->conectarDBOracle();

			$sql = "
				SELECT 
					ve.sid,
					ve.vend_code || ' ' || ve.vend_name AS nombre_proveedor
				FROM rps.vendor ve
				WHERE ve.active = 1
				  AND ve.sbs_sid = (
						SELECT sbs_sid 
						FROM rps.store 
						WHERE sid = :store
				  )
				ORDER BY 2 ASC
			";

			$stid = oci_parse($conn, $sql);
			oci_bind_by_name($stid, ':store', $sid_tienda);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				throw new Exception($e['message']);
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			oci_free_statement($stid);
			oci_close($conn);

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'ok',
				'cantidad' => $nrows,
				'data' => $nrows > 0 ? $res : []
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}
	}
	
	private function getListarDevolucionesPendientes()
	{
		try {
			$sid_tienda = isset($_REQUEST['sid_tienda']) ? trim($_REQUEST['sid_tienda']) : null;
			$fecha_desde = isset($_REQUEST['fecha_desde']) ? trim($_REQUEST['fecha_desde']) : null;
			$fecha_hasta = isset($_REQUEST['fecha_hasta']) ? trim($_REQUEST['fecha_hasta']) : null;
			$vend_sid = isset($_REQUEST['vend_sid']) && trim($_REQUEST['vend_sid']) !== ''
				? trim($_REQUEST['vend_sid'])
				: null;

			if (!$sid_tienda || !$fecha_desde || !$fecha_hasta) {
				throw new Exception("Debe enviar sid_tienda, fecha_desde y fecha_hasta");
			}

			$conn = $this->conectarDBOracle();

			$sql = "
				SELECT 
					v.sid AS id_devolucion,
					TO_CHAR(v.created_datetime, 'YYYY-MM-DD HH24:MI:SS') AS fecha_creacion,
					ve.vend_code || '-' || ve.vend_name AS proveedor_nombre,
					v.status AS estado,
					COUNT(vi.sid) AS cantidad_skus,
					NVL(SUM(NVL(vi.qty, 0)), 0) AS cantidad_productos
				FROM rps.voucher v
				INNER JOIN rps.vendor ve
					ON ve.sid = v.vend_sid
				LEFT JOIN rps.vou_item vi
					ON vi.vou_sid = v.sid
				WHERE v.vou_type = 1
				  AND v.vou_class = 0
				  AND v.status = 3
				  AND v.sbs_sid = (
						SELECT sbs_sid
						FROM rps.store
						WHERE sid = :sid_tienda
				  )
				  AND v.created_datetime >= TO_DATE(:fecha_desde, 'YYYY-MM-DD')
				  AND v.created_datetime <  TO_DATE(:fecha_hasta, 'YYYY-MM-DD') + 1
			";

			if ($vend_sid) {
				$sql .= " AND v.vend_sid = :vend_sid ";
			}

			$sql .= "
				GROUP BY 
					v.sid,
					v.created_datetime,
					ve.vend_code,
					ve.vend_name,
					v.status
				ORDER BY v.created_datetime DESC
			";

			$stid = oci_parse($conn, $sql);

			oci_bind_by_name($stid, ':sid_tienda', $sid_tienda);
			oci_bind_by_name($stid, ':fecha_desde', $fecha_desde);
			oci_bind_by_name($stid, ':fecha_hasta', $fecha_hasta);

			if ($vend_sid) {
				oci_bind_by_name($stid, ':vend_sid', $vend_sid);
			}

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				throw new Exception($e['message']);
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			oci_free_statement($stid);
			oci_close($conn);

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'ok',
				'cantidad' => $nrows,
				'data' => $nrows > 0 ? $res : []
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}
	}
	
	private function getCrearDevolucion()
	{
		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$sid_tienda = isset($_REQUEST['sid_tienda']) ? trim($_REQUEST['sid_tienda']) : null;
			$clerk_sid = isset($_REQUEST['clerk_sid']) ? trim($_REQUEST['clerk_sid']) : null;

			if (!$sid_tienda || !$clerk_sid) {
				throw new Exception("Debe enviar sid_tienda y clerk_sid");
			}

			$conn = $this->conectarDBOracle();

			$sqlStore = "
				SELECT 
					s.sid AS storesid,
					s.sbs_sid AS sbssid
				FROM rps.store s
				WHERE s.sid = :sid_tienda
			";

			$stmt = oci_parse($conn, $sqlStore);
			oci_bind_by_name($stmt, ':sid_tienda', $sid_tienda);

			if (!oci_execute($stmt)) {
				$e = oci_error($stmt);
				throw new Exception("Error obteniendo datos de tienda: " . $e['message']);
			}

			$store = oci_fetch_assoc($stmt);

			oci_free_statement($stmt);
			oci_close($conn);

			if (!$store) {
				throw new Exception("No se encontró tienda con sid " . $sid_tienda);
			}

			$token = $this->obtenerToken($ip);

			if (!$token) {
				throw new Exception("No se pudo obtener token de Prism");
			}

			$payload = json_encode([
				"data" => [[
					"originapplication" => "RSAMSONITE",
					"voureasonsid" => null,
					"sbssid" => $store["SBSSID"],
					"clerksid" => $clerk_sid,
					"storesid" => $store["STORESID"],
					"publishstatus" => 1,
					"voutype" => 1,
					"vouclass" => 0
				]]
			]);

			$url = "http://" . $ip . "/api/backoffice/receiving";

			$response = $this->prismRequest("POST", $url, $token, $payload);

			if ($response["error"]) {
				throw new Exception("Error creando devolución en Prism: " . $response["error"]);
			}

			$json = json_decode($response["body"], true);

			if (!$json || !isset($json["data"][0]["sid"])) {
				throw new Exception("No se pudo obtener SID de la devolución creada. Respuesta Prism: " . $response["body"]);
			}

			$vou_sid = $json["data"][0]["sid"];
			$rowversion = isset($json["data"][0]["rowversion"]) ? $json["data"][0]["rowversion"] : null;

			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "ok",
				"msg" => "Devolución creada correctamente",
				"vou_sid" => $vou_sid,
				"rowversion" => $rowversion,
				"respuesta_raw" => $json
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "error",
				"msg" => $e->getMessage()
			]), 200);
		}
	}
	
	private function getAsignarProveedorDevolucion()
	{
		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$vou_sid = isset($_REQUEST['vou_sid']) ? trim($_REQUEST['vou_sid']) : null;
			$vend_sid = isset($_REQUEST['vend_sid']) ? trim($_REQUEST['vend_sid']) : null;
			$clerk_sid = isset($_REQUEST['clerk_sid']) ? trim($_REQUEST['clerk_sid']) : null;

			if (!$vou_sid || !$vend_sid || !$clerk_sid) {
				throw new Exception("Debe enviar vou_sid, vend_sid y clerk_sid");
			}

			$rowversion = $this->obtieneRowversion("RPS.VOUCHER", $vou_sid);

			if ($rowversion === "" || $rowversion === null) {
				throw new Exception("No se pudo obtener rowversion de la devolución");
			}

			$token = $this->obtenerToken($ip);

			if (!$token) {
				throw new Exception("No se pudo obtener token de Prism");
			}

			$payload = json_encode([
				"data" => [[
					"rowversion" => intval($rowversion),
					"vendsid" => $vend_sid,
					"clerksid" => $clerk_sid
				]]
			]);

			$url = "http://" . $ip . "/api/backoffice/receiving/" . $vou_sid;

			$response = $this->prismRequest("PUT", $url, $token, $payload);

			if ($response["error"]) {
				throw new Exception("Error asignando proveedor en Prism: " . $response["error"]);
			}

			$json = json_decode($response["body"], true);

			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "ok",
				"msg" => "Proveedor asignado correctamente",
				"vou_sid" => $vou_sid,
				"vend_sid" => $vend_sid,
				"respuesta_raw" => $json
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "error",
				"msg" => $e->getMessage()
			]), 200);
		}
	}
	
	private function getAgregarItemDevolucion()
	{
		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$vou_sid = isset($_REQUEST['vou_sid']) ? trim($_REQUEST['vou_sid']) : null;
			$sid_tienda = isset($_REQUEST['sid_tienda']) ? trim($_REQUEST['sid_tienda']) : null;
			$codigo = isset($_REQUEST['codigo']) ? trim($_REQUEST['codigo']) : null;
			$cantidad = isset($_REQUEST['cantidad']) ? trim($_REQUEST['cantidad']) : null;

			if (!$vou_sid || !$sid_tienda || !$codigo || !$cantidad) {
				throw new Exception("Debe enviar vou_sid, sid_tienda, codigo y cantidad");
			}

			if (!is_numeric($cantidad) || floatval($cantidad) <= 0) {
				throw new Exception("La cantidad debe ser numérica y mayor a cero");
			}

			$cantidad = floatval($cantidad);

			$token = $this->obtenerToken($ip);

			if (!$token) {
				throw new Exception("No se pudo obtener token de Prism");
			}

			$producto = $this->buscarProductoPrismPorCodigo($ip, $token, $sid_tienda, $codigo);

			if (!$producto) {
				throw new Exception("No se encontró producto con ALU/UPC: " . $codigo);
			}

			$itemsid = isset($producto["sid"]) ? $producto["sid"] : null;

			if (!$itemsid) {
				throw new Exception("El producto encontrado no tiene SID");
			}

			$description1 = "";
			if (isset($producto["description1"]) && trim($producto["description1"]) !== "") {
				$description1 = trim($producto["description1"]);
			} elseif (isset($producto["long_description"]) && trim($producto["long_description"]) !== "") {
				$description1 = trim($producto["long_description"]);
			} else {
				$description1 = $codigo;
			}

			$price = isset($producto["price"]) ? floatval($producto["price"]) : 0;

			if ($price <= 0 && isset($producto["price_level1"])) {
				$price = floatval($producto["price_level1"]);
			}

			$payload = json_encode([
				"data" => [[
					"recvItem" => [
						"resource" => "recvitem",
						"endpoint" => "backoffice/receiving/:vousid/recvitem/:sid/",
						"dirty" => new stdClass(),
						"originapplication" => "RProPrismWeb",
						"itemsid" => $itemsid,
						"qty" => $cantidad,
						"upc" => 0,
						"description1" => $description1,
						"serialno" => null,
						"lotnumber" => null,
						"serialtype" => 0,
						"lottype" => 0,
						"price" => $price,
						"vousid" => $vou_sid
					]
				]]
			]);

			$url = "http://" . $ip . "/api/backoffice/receiving/" . $vou_sid . "?action=AddConsolidateVouItem";

			$response = $this->prismRequest("POST", $url, $token, $payload);

			if ($response["error"]) {
				throw new Exception("Error agregando producto a devolución: " . $response["error"]);
			}

			$json = json_decode($response["body"], true);

			if (!$json || !isset($json["data"][0]["sid"])) {
				throw new Exception("No se pudo obtener SID de la línea agregada. Respuesta Prism: " . $response["body"]);
			}

			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "ok",
				"msg" => "Producto agregado correctamente",
				"vou_sid" => $vou_sid,
				"sid_linea" => $json["data"][0]["sid"],
				"producto" => [
					"itemsid" => $itemsid,
					"alu" => isset($producto["alu"]) ? $producto["alu"] : null,
					"upc" => isset($producto["upc"]) ? $producto["upc"] : null,
					"descripcion" => $description1,
					"cantidad" => $cantidad
				],
				"respuesta_raw" => $json
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "error",
				"msg" => $e->getMessage()
			]), 200);
		}
	}
	
	private function getDevolucionDetalle()
	{
		try {
			$vou_sid = isset($_REQUEST['vou_sid']) ? trim($_REQUEST['vou_sid']) : null;

			if (!$vou_sid) {
				throw new Exception("Debe enviar vou_sid");
			}

			$conn = $this->conectarDBOracle();

			$sql = "
				SELECT 
					vi.sid AS sid_linea,
					vi.vou_sid,
					vi.item_sid AS itemsid,
					vi.item_pos,
					vi.qty,
					vi.price,
					vi.cost,
					vi.row_version AS rowversion,
					i.alu AS sku,
					i.upc,
					i.long_description AS nombre_producto
				FROM rps.vou_item vi
				INNER JOIN rps.invn_sbs_item i
					ON i.sid = vi.item_sid
				WHERE vi.vou_sid = :vou_sid
				ORDER BY vi.item_pos ASC
			";

			$stid = oci_parse($conn, $sql);
			oci_bind_by_name($stid, ':vou_sid', $vou_sid);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				throw new Exception($e['message']);
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			oci_free_statement($stid);
			oci_close($conn);

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'ok',
				'cantidad' => $nrows,
				'data' => $nrows > 0 ? $res : []
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => $e->getMessage()
			]), 200);
		}
	}
	
	private function getEditarCantidadItemDevolucion()
	{
		try {
			$ip = $this->obtenerIpParametro(__FUNCTION__);

			$vou_sid = isset($_REQUEST['vou_sid']) ? trim($_REQUEST['vou_sid']) : null;
			$sid_linea = isset($_REQUEST['sid_linea']) ? trim($_REQUEST['sid_linea']) : null;
			$cantidad = isset($_REQUEST['cantidad']) ? trim($_REQUEST['cantidad']) : null;

			if (!$vou_sid || !$sid_linea || !$cantidad) {
				throw new Exception("Debe enviar vou_sid, sid_linea y cantidad");
			}

			if (!is_numeric($cantidad) || floatval($cantidad) <= 0) {
				throw new Exception("La cantidad debe ser numérica y mayor a cero");
			}

			$cantidad = floatval($cantidad);

			$conn = $this->conectarDBOracle();

			$sqlLinea = "
				SELECT 
					vi.sid,
					vi.vou_sid,
					vi.row_version AS rowversion
				FROM rps.vou_item vi
				WHERE vi.sid = :sid_linea
				  AND vi.vou_sid = :vou_sid
			";

			$stmt = oci_parse($conn, $sqlLinea);
			oci_bind_by_name($stmt, ':sid_linea', $sid_linea);
			oci_bind_by_name($stmt, ':vou_sid', $vou_sid);

			if (!oci_execute($stmt)) {
				$e = oci_error($stmt);
				throw new Exception("Error obteniendo línea: " . $e['message']);
			}

			$linea = oci_fetch_assoc($stmt);

			oci_free_statement($stmt);
			oci_close($conn);

			if (!$linea) {
				throw new Exception("No se encontró la línea de devolución");
			}

			$rowversion = intval($linea["ROWVERSION"]);

			$token = $this->obtenerToken($ip);

			if (!$token) {
				throw new Exception("No se pudo obtener token de Prism");
			}

			$payload = json_encode([
				"data" => [[
					"rowversion" => $rowversion,
					"qty" => $cantidad
				]]
			]);

			$url = "http://" . $ip . "/api/backoffice/receiving/" . $vou_sid . "/recvitem/" . $sid_linea
				 . "?filter=rowversion,eq," . $rowversion;

			$response = $this->prismRequest("PUT", $url, $token, $payload);

			if ($response["error"]) {
				throw new Exception("Error editando cantidad en devolución: " . $response["error"]);
			}

			$json = json_decode($response["body"], true);

			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "ok",
				"msg" => "Cantidad actualizada correctamente",
				"vou_sid" => $vou_sid,
				"sid_linea" => $sid_linea,
				"cantidad" => $cantidad,
				"rowversion_usado" => $rowversion,
				"respuesta_raw" => $json
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				"estado" => "error",
				"msg" => $e->getMessage()
			]), 200);
		}
	}
	
	private function buscarProductoPrismPorCodigo($ip, $token, $sid_tienda, $codigo)
	{
		$conn = $this->conectarDBOracle();

		$sqlStore = "
			SELECT s.sbs_sid
			FROM rps.store s
			WHERE s.sid = :sid_tienda
		";

		$stmt = oci_parse($conn, $sqlStore);
		oci_bind_by_name($stmt, ':sid_tienda', $sid_tienda);

		if (!oci_execute($stmt)) {
			$e = oci_error($stmt);
			throw new Exception("Error obteniendo subsidiaria de tienda: " . $e['message']);
		}

		$store = oci_fetch_assoc($stmt);

		oci_free_statement($stmt);
		oci_close($conn);

		if (!$store) {
			throw new Exception("No se encontró tienda con sid " . $sid_tienda);
		}

		$sbs_sid = $store["SBS_SID"];

		$codigoFiltro = trim($codigo);
		$codigoFiltro = str_replace('"', '\"', $codigoFiltro);
		$codigoEsNumerico = ctype_digit($codigoFiltro);

		if ($codigoEsNumerico) {
			$filter = '((alu,eq,"' . $codigoFiltro . '")OR(upc,eq,"' . $codigoFiltro . '"))'
					. 'AND(subsidiary_sid,eq,' . $sbs_sid . ')'
					. 'AND(active,eq,true)';
		} else {
			$filter = '(alu,eq,"' . $codigoFiltro . '")'
					. 'AND(subsidiary_sid,eq,' . $sbs_sid . ')'
					. 'AND(active,eq,true)';
		}

		$cols = implode(",", [
			"sid",
			"alu",
			"upc",
			"description1",
			"description2",
			"long_description",
			"subsidiary_sid",
			"cost",
			"price"
		]);

		$urlInventory = "http://" . $ip . "/v1/rest/inventory"
			. "?cols=" . rawurlencode($cols)
			. "&filter=" . rawurlencode($filter)
			. "&page=1&page_size=10";

		$response = $this->prismRequest("GET", $urlInventory, $token, null);

		if ($response["error"]) {
			throw new Exception("Error buscando producto en Prism: " . $response["error"]);
		}

		$json = json_decode($response["body"], true);

		if (!$json) {
			throw new Exception("Respuesta inválida buscando producto en Prism: " . $response["body"]);
		}

		if (isset($json["data"]) && is_array($json["data"])) {
			$items = $json["data"];
		} elseif (is_array($json) && isset($json[0]) && is_array($json[0])) {
			$items = $json;
		} else {
			$items = [];
		}

		if (count($items) == 0) {
			return null;
		}

		return $items[0];
	}
	
	private function getTiendasPorPais()
	{
		try {

			$codigo_pais = isset($_REQUEST['codigo_pais']) ? strtoupper(trim($_REQUEST['codigo_pais'])) : null;

			if (!$codigo_pais) {
				throw new Exception("Debe enviar codigo_pais");
			}

			// Conversión código país Rappidsale/App -> Prism/RS
			$mapaPaises = [
				"AR" => "ARG",
				"CO" => "COL",
				"MX" => "MEX",
				"PE" => "PER",
				"UY" => "URY",
				"CL" => "CHL"
			];

			if (isset($mapaPaises[$codigo_pais])) {
				$codigo_pais_prism = $mapaPaises[$codigo_pais];
			} else {
				// Permite también recibir directamente el código Prism de 3 letras
				$codigo_pais_prism = $codigo_pais;
			}

			$conn = $this->conectarDBOracle();

			$sql = "
				SELECT 
					c.country_code,
					c.country_name,
					s.sid AS codigo_unico,
					s.store_no AS numero_tienda,
					s.store_name,
					s.server_address AS ip_primaria,
					s.udf4_string AS ip_secundaria
				FROM rps.store s
				INNER JOIN rps.subsidiary su
					ON su.sid = s.sbs_sid
				INNER JOIN rps.country c
					ON c.sid = su.country_sid
				WHERE s.active = 1
				  AND s.store_no > 1
				  AND c.country_code = :codigo_pais
				ORDER BY s.store_name ASC
			";

			$stid = oci_parse($conn, $sql);

			oci_bind_by_name($stid, ':codigo_pais', $codigo_pais_prism);

			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				throw new Exception("Error consultando tiendas por país: " . $e['message']);
			}

			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);

			oci_free_statement($stid);
			oci_close($conn);

			$this->mostrarRespuesta(
				$this->convertirJson([
					'estado' => 'ok',
					'codigo_pais' => $codigo_pais,
					'codigo_pais_prism' => $codigo_pais_prism,
					'cantidad' => $nrows,
					'data' => $nrows > 0 ? $res : []
				]),
				200
			);

		} catch (Exception $e) {

			$this->mostrarRespuesta(
				$this->convertirJson([
					'estado' => 'error',
					'msg' => $e->getMessage()
				]),
				200
			);
		}
	}
	
}  

$api = new Api();
$api->procesarLLamada();  

?>