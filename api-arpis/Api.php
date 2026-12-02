<?php 
require_once("Rest.php");
class Api extends Rest 
{  
	private $_conn = NULL;  
	private $_connCMS = NULL;  
	private $_metodo;  
	private $_argumentos; 
	private $_sbs_no = 7;
	private $_ip_hq = "10.30.66.80";	
	
	public function __construct()
	{  
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: *");
		header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
		header("Allow: GET, POST, PUT, DELETE");
		parent::__construct();  
		//$this->conectarDBOracle();  
		//$this->conectarDBOracleCms("127.0.0.1"); 
		ini_set('max_execution_time', 300);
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
		$usuario_db = $this->getVar("{iztDxOpIqg8YnpotWLK-jmzjm8hw6VAUdyFjA2nBchqq3Ls}");
		$pwd_db = $this->getVar("{N93q4_pYvVM_9LM1nqiEPutGLR8l-tMUzrdCk_woFECLv4PaE5Ad}");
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
	
	private function conectarDBOracleRpro9($ip) { 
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
			array('estado' => "error", "msg" => "El documento no posee items activos"),
			array('estado' => "error", "msg" => "No se encontro el documento con los filtros ingresados")
		);  
		return $errores[$id];  
	}

	private function escribe_log($archivo, $texto)
	{
		$ruta = "C:/Tekappy/Logs/WebClient/";

		// Crear la carpeta si no existe
		if (!is_dir($ruta)) {
			mkdir($ruta, 0777, true);
		}

		$archivoLog = $ruta . date("Ymd") . "_" . $archivo . ".log";

		$ddf = fopen($archivoLog, 'a');

		if ($ddf !== false) {
			fwrite($ddf, "[" . date("r") . "] " . $texto . "\r\n");
			fclose($ddf);
		}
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
	private function getCoordenadas() 
	{  	
		if ($_SERVER['REQUEST_METHOD'] != "POST") 
		{  
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
		}else{
			if (isset($_REQUEST['json'])) 
			{
				$dia_de_la_semana = date('N');

				$json =$_REQUEST['json'];
				$tienda =$_REQUEST['tienda'];
				$opcion =$_REQUEST['opcion'];
				$where = null;
				$array =json_decode($json, true);
				$contador = 0;
				foreach($array as $key => $val) {
					/*Para evitar que un usuario que no sepa la logica d elas coordenada obtenga una foto de la tarjeta se aplica el siguiente criterio
					en la primera coordena se le solicita al usuario que transforme en numero el dia de la semana donde 1 representa el lunes y 7 representa el domingo
					entonces si en la tarjeta impresa la coordenada es 20 y el dia es Lunes el usuario debera ingresar como primera coordena el 21
					el algoritomo de valicacion restara el dia de la semana para poder compararlo con el de la coordenada que se encuentra en la BBDD
					*/
					$contador = $contador + 1;
					if($contador == 1){
						$val = $val - $dia_de_la_semana;
					}	
					
					$where = $where."t.$key = $val AND ";
				}
				$where = substr($where,0,-4);
				
				$where = $where." AND t.ACTIVO = 'S'";
				$where = $where." AND p.ID_TARJETA = t.ID_TARJETA";
				$where = $where." AND (p.TIENDA = '$tienda' or p.TIENDA = '0' or 'A'='A$tienda')";
				$where = $where." AND p.ID_ACCION = '$opcion'";
				$where = $where." AND p.ACTIVO = 'S'";
				$where = $where." AND p.ID_ACCION = a.ID_ACCION";
				$where = $where." AND a.ACTIVO = 'S'";
				$where = $where." AND p.ID_USUARIO = u.ID_USUARIO";
				$where = $where." AND u.ACTIVO = 'S'";
				$where = $where." AND ROWNUM <= 1";

				
				$conn = $this->conectarDBOracle();
				try {
					
					$stid = oci_parse($conn, 	"SELECT count(*) estado, 
												CASE 
													WHEN count(*) > 0 THEN 'Coordenadas correctas' 
													ELSE 'Error en coordenadas' 
												END msg,
												u.ID_USUARIO, 
												u.NOMBRE AS nombre_usuario_tarjeta, 
												a.ID_ACCION
												FROM REPORTUSER.TC_TARJETA t, REPORTUSER.TC_PERMISO p,REPORTUSER.TC_ACCION a,REPORTUSER.TC_USUARIO u
												WHERE (".$where.") 
												OR ('S' IN (SELECT nvl(PHONE1,'N') FROM RPS.STORE WHERE STORE_NO = '$tienda'))
												GROUP BY 
													u.ID_USUARIO, u.NOMBRE, a.ID_ACCION				
												");	
					$r = oci_execute($stid);
					if (!$r) {
						$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}
					$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
					if($nrows  > 0)
					{
					   $this->mostrarRespuesta($this->convertirJson($res), 200); 
					}
					else
					{
						$this->mostrarRespuesta($this->convertirJson($this->devolverError(3)), 200); 		
					}
					
				} catch (Exception $e) {
					
				}	
							
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}		
		}		
	}  	
	
	
	private function getDirTiendas() 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select controller_no store_no ,controller_name nombre,address direccion
										from RPS.controller
										where address is not null ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
			   $this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(3)), 200); 		
			}
			
		} catch (Exception $e) {
			
		}			
	} 

private function getTypeSids(){
		try {
			
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "SELECT email.sid emlTypeSid,address.sid adrTypeSid, phone.sid phnTypeSid  FROM 
									rps.EMAIL_TYPE email , 
									rps.ADDRESS_TYPE address , 
									rps.PHONE_TYPE phone,
									rps.SUBSIDIARY sbs

									WHERE EMAIL.SBS_SID = sbs.SID AND ADDRESS.SBS_SID = sbs.SID AND phone.SBS_SID = sbs.SID
									FETCH FIRST 1 ROW ONLY");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 
			}

			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 
			}		
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}	
	}

private function getEmailsExistentes(){
		try {
			$email = "'".$_GET['email']."'";
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "  select CUST_SID
			from RPS.CUSTOMER_EMAIL 
			where EMAIL_ADDRESS like ".$email."");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$url = "/prism.shtml#/register/pos/docs/" . $sid . "/new";
				header("Location: $url");
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}		
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}			
	}
	
	
	private function getCabVenta() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	SELECT FOLIO,to_char(FECHA,'yyyy-mm-dd')||'T09:00:00.000-04:00' FECHA,PAYMENT,DOCUMENTO
											FROM REPORTUSER.HIST_VENTAS_V1
											WHERE FOLIO = '$numdocumento' 
											AND ROWNUM = 1 ");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
				   $stid2 = oci_parse($conn, "	SELECT 'S' EXISTE
												FROM RPS.DOCUMENT 
												WHERE TRACKING_NO = '$numdocumento' 
												AND ROWNUM = 1 ");
				   
				   $r2 = oci_execute($stid2);
					if (!$r2) {
						$e = oci_error($stid2);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}
					$nrows2 = oci_fetch_all($stid2, $res2, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				    
					if($nrows2  > 0)
					{
						$this->mostrarRespuesta($this->convertirJson($this->devolverError(5)), 200); 	
					}
					else
					{
						$this->mostrarRespuesta($this->convertirJson($res), 200); 
					}
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(4)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	}

	
	
	private function getDetVenta() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	SELECT V.FOLIO,V.SKU,V.ITEMPRICE,V.IVA,I.SID,V.QTY
											FROM REPORTUSER.HIST_VENTAS_V1 V, RPS.INVN_SBS_ITEM I
											WHERE V.FOLIO = '$numdocumento' 
											AND I.ALU = V.SKU
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	
	
	private function getEfectivo() 
	{  	
		try {
			if (isset($_REQUEST['sid'])) 
			{
				$sid =$_REQUEST['sid'];
				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	select  NVL(sum(amount) -max(z.drawer_leave_amount),0) efectivo
											from RPS.zout_control z, RPS.drawer_event de,RPS.drawer_event_currency dec 
											where z.sid = '$sid'
											and de.sid = z.close_drawer_event_sid
											and dec.drawer_event_sid = de.sid
											and dec.tender_type = 0
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	private function ipTienda($store_sid) 
	{  	
		try {
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	select controller_name nombre,address direccion
										from RPS.controller
										where address is not null 
										and STORE_SID = '$store_sid' ");
							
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
	

	
	private function getCierraVenta() 
	{  	
		try {
			if (isset($_REQUEST['numdocumento'])) 
			{
				$numdocumento =$_REQUEST['numdocumento'];
				$store_sid = $_REQUEST['store_sid'];
				$json_tienda = $this->ipTienda($store_sid);

				if($json_tienda != ""){
					$obj_json = json_decode($json_tienda, true);
					$obj_json2 = $obj_json[0];
					$ip = $obj_json2["DIRECCION"];
				}else{
					$ip = "127.0.0.1";
				}		
				
				$conn = $this->conectarDBOracleCms($ip);
				$stid = oci_parse($conn, "	UPDATE RPS.DOCUMENT
											SET STATUS = 4,
												DOC_NO = FISCAL_DOC_NO,
												TRACKING_NO = FISCAL_DOC_NO,
												INVC_POST_DATE = CREATED_DATETIME,
												MODIFIED_DATETIME = CURRENT_TIMESTAMP+ (24/3600) ,
												TENDER_TYPE = 0
											WHERE FISCAL_DOC_NO = '$numdocumento' 
											AND STATUS = 3
											AND ORIGIN_APPLICATION = 'HISTORICO'
											");
		
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}else {
						$stid = oci_parse($conn, "	UPDATE RPS.DOCUMENT_ITEM
													SET DIP_PRICE = PRICE,
														DIP_TAX_AMT = TAX_AMT
													WHERE DOC_SID IN (SELECT SID FROM RPS.DOCUMENT
																	WHERE FISCAL_DOC_NO = '$numdocumento' 
																	AND STATUS = 4
																	AND ORIGIN_APPLICATION = 'HISTORICO')
											    ");

						$r = oci_execute($stid);
					
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
						}else {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 
						}
					}	
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 
	
	
	private function getTokenCupones()
	{
		// LLama a las configuraciones del token 
		$login = $this->getConfiguracionPromotion('PROMOTION_LOGIN');
		$data_url = json_decode($login, true);
		$credential = $this->getConfiguracionPromotion('PROMOTION_CREDENTIAL');
		$data_credential = json_decode($credential, true);
		/* */
		$curl = curl_init();

		curl_setopt_array($curl, [
		CURLOPT_URL => $data_url[0]['VALOR'],
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => "",
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_CUSTOMREQUEST => "POST",
		CURLOPT_POSTFIELDS => "grant_type=client_credentials",
		CURLOPT_HTTPHEADER => [
		"Authorization: Basic ".$data_credential[0]['VALOR'],
		"Content-Type: application/x-www-form-urlencoded",
		],
		]);

		$response = curl_exec($curl);
		$err = curl_error($curl);

		curl_close($curl);

		if ($err) {
		  return "";
		} else {
		  return $response;
		}

	}	

	
	
private function getDescuentoFuncCloudPromoReintento($url, $stringJson){
					
	$token = $this->getTokenCupones();
	$tokenJson =json_decode($token, true);
	$access_token = $tokenJson['access_token'];
	$token_type = $tokenJson['token_type'];
	
	$curl = curl_init();

	curl_setopt_array($curl, [
	CURLOPT_URL => $url ,
	CURLOPT_RETURNTRANSFER => true,
	CURLOPT_ENCODING => "",
	CURLOPT_MAXREDIRS => 10,
	CURLOPT_TIMEOUT => 30,
	CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
	CURLOPT_SSL_VERIFYPEER => false,
	CURLOPT_CUSTOMREQUEST => "POST",
	CURLOPT_POSTFIELDS => $stringJson,
	CURLOPT_HTTPHEADER => [
	"Authorization: $token_type $access_token",
	"Content-Type: application/json",
	],
	]);

	$response = curl_exec($curl);
	
	$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

	$err = curl_error($curl);
	curl_close($curl);
	
	$msg_data = json_decode($response, true);
	
	//formato para status 400, 401, 500
	$mensaje = $msg_data['mensaje'];
	$detalles = $msg_data['detalles'];
	
	$status_codes_error = [400, 401];
		
					
	if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
		$estadoMensaje = array(
			'estado' => 'NOK',
			'mensaje' => 'Timeout'
		);
		
		$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
	}elseif ($http_status_code == 0) {         
		$estadoMensaje = array(
			'estado' => 'NOK',
			'mensaje' => 'Error de conexión. Por favor intente nuevamente. En caso de persistir comuníquese con soporte.'
		);
		
		$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
	}
	else{
		if (in_array($http_status_code, $status_codes_error)) {
			$estadoMensaje = array(
				'estado' => 'NOK',
				'mensaje' => $detalles[0]
			);

			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
		} else if ($http_status_code == 202){

			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
		}else{
			$estadoMensaje = array(
				'estado' => 'NOK',
				'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
			);
			
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
		}
	}
								
}
private function getDescuentoFuncCloudPromo() 
{  	
	try {
		if ($_SERVER['REQUEST_METHOD'] != "POST") 
		{  
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
		}else{
			if (isset($_REQUEST['json'])) 
			{
				$stringJson =$_REQUEST['json'];
				$url =  $_REQUEST['urlConfigurada'] . "/api/v1/cupones/consulta/validez/UY" ;

				$token = $this->getTokenCupones();
				$tokenJson =json_decode($token, true);
				$access_token = $tokenJson['access_token'];
				$token_type = $tokenJson['token_type'];
				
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
				CURLOPT_POSTFIELDS => $stringJson,
				CURLOPT_HTTPHEADER => [
				"Authorization: $token_type $access_token",
				"Content-Type: application/json",
				],
				]);

				$response = curl_exec($curl);
				
				$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

				$err = curl_error($curl);
				curl_close($curl);
				
				$msg_data = json_decode($response, true);
				
				//formato para status 400, 401, 500
				$mensaje = $msg_data['mensaje'];
				$detalles = $msg_data['detalles'];
				
				$status_codes_error = [400, 401];
					
								
				if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => 'Timeout'
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
				}elseif ($http_status_code == 0) {    
					$this->getDescuentoFuncCloudPromoReintento($url, $stringJson);
				}
				else{
					if (in_array($http_status_code, $status_codes_error)) {
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => $detalles[0]
						);

						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
					} else if ($http_status_code == 202){
			
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
					}else{
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Error no controlado. Comuníquese con Soporte.'.$http_status_code
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
					}
				}
				
			}else{
				//$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => $this->devolverError(2)
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
			}		
		}
	} catch (Exception $e) {
		//$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
		
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => 'Error no controlado. Comuníquese con Soporte.'.$http_status_code
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
	}	
} 
	
private function getConsumeCloudPromoReintento($url, $stringJson){
	$token = $this->getTokenCupones();
	$tokenJson =json_decode($token, true);
	$access_token = $tokenJson['access_token'];
	$token_type = $tokenJson['token_type'];

	$curl = curl_init();

	curl_setopt_array($curl, [
	CURLOPT_URL => $url ,
	CURLOPT_RETURNTRANSFER => true,
	CURLOPT_ENCODING => "",
	CURLOPT_MAXREDIRS => 10,
	CURLOPT_TIMEOUT => 30,
	CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
	CURLOPT_SSL_VERIFYPEER => false,
	CURLOPT_CUSTOMREQUEST => "POST",
	CURLOPT_POSTFIELDS => $stringJson,
	CURLOPT_HTTPHEADER => [
	"Authorization: $token_type $access_token",
	"Content-Type: application/json",
	],
	]);

	$response = curl_exec($curl);
	$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

	$err = curl_error($curl);
	curl_close($curl);
	
	$msg_data = json_decode($response, true);
	$mensaje = $msg_data['mensaje'];
	$detalles = $msg_data['detalles'];
	$status_codes_error = [400, 401, 500];

	if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
		$estadoMensaje = array(
			'estado' => 'NOK',
			'mensaje' => 'Timeout'
		);
		
		$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
    }elseif ($http_status_code == 0) {         
		$estadoMensaje = array(
			'estado' => 'NOK',
			'mensaje' => 'Error de conexión. Por favor intente nuevamente. En caso de persistir comuníquese con soporte.'
		);
		
		$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
	}
	else{
		if (in_array($http_status_code, $status_codes_error)) {
			$estadoMensaje = array(
				'estado' => 'NOK',
				'mensaje' => $detalles[0]
			);

			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
		} else if ($http_status_code == 202){
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
		}else{
			$estadoMensaje = array(
				'estado' => 'NOK',
				'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
			);
			
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
		}
	}
}
private function getConsumeCloudPromo() 
{  	
	try {
		if ($_SERVER['REQUEST_METHOD'] != "POST") 
		{  
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
		}else{
			if (isset($_REQUEST['json'])) 
			{
				$stringJson =$_REQUEST['json'];
				$url =  $_REQUEST['urlConfigurada'] . "/api/v1/cupones/utilizacion/UY";

				$token = $this->getTokenCupones();
				$tokenJson =json_decode($token, true);
				$access_token = $tokenJson['access_token'];
				$token_type = $tokenJson['token_type'];
				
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
				CURLOPT_POSTFIELDS => $stringJson,
				CURLOPT_HTTPHEADER => [
				"Authorization: $token_type $access_token",
				"Content-Type: application/json",
				],
				]);

				$response = curl_exec($curl);
				$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

				$err = curl_error($curl);
				curl_close($curl);
				
				$msg_data = json_decode($response, true);
				$mensaje = $msg_data['mensaje'];
				$detalles = $msg_data['detalles'];
				$status_codes_error = [400, 401, 500];
		
				if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => 'Timeout'
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
				}elseif ($http_status_code == 0) {    
					$this->getConsumeCloudPromoReintento($url, $stringJson);
				}
				else{
				
					if (in_array($http_status_code, $status_codes_error)) {
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => $detalles[0]
						);

						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
					} else if ($http_status_code == 202){
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
					}else{
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
					}
				}
			}else{
				//$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => $this->devolverError(2)
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
			}		
		}
	} catch (Exception $e) {
		//$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
		
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200);
	}	
} 
	
private function getReversaCloudPromoReintento($url, $stringJson){
	$token = $this->getTokenCupones();
	$tokenJson =json_decode($token, true);
	$access_token = $tokenJson['access_token'];
	$token_type = $tokenJson['token_type'];

	$curl = curl_init();

	curl_setopt_array($curl, [
	CURLOPT_URL => $url ,
	CURLOPT_RETURNTRANSFER => true,
	CURLOPT_ENCODING => "",
	CURLOPT_MAXREDIRS => 10,
	CURLOPT_TIMEOUT => 30,
	CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
	CURLOPT_SSL_VERIFYPEER => false,
	CURLOPT_CUSTOMREQUEST => "POST",
	CURLOPT_POSTFIELDS => $stringJson,
	CURLOPT_HTTPHEADER => [
	"Authorization: $token_type $access_token",
	"Content-Type: application/json",
	],
	]);

	$response = curl_exec($curl);
	
	$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

	$err = curl_error($curl);
	curl_close($curl);
	
	$msg_data = json_decode($response, true);
	$mensaje = $msg_data['mensaje'];
	$detalles = $msg_data['detalles'];
	$status_codes_error = [400, 401, 500];
	
	//$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($response))), 200); 						

		
	if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
		$estadoMensaje = array(
			'estado' => 'NOK',
			'mensaje' => 'Timeout'
		);
		
		$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
    }elseif ($http_status_code == 0) {         
		$estadoMensaje = array(
			'estado' => 'NOK',
			'mensaje' => 'Error de conexión. Por favor intente nuevamente. En caso de persistir comuníquese con soporte.'
		);
		
		$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
	}
	else{
		
		
		if (in_array($http_status_code, $status_codes_error)) {
			$estadoMensaje = array(
				'estado' => 'NOK',
				'mensaje' => $detalles[0]
			);

			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
		} else if ($http_status_code == 202){
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
		}else{
			$estadoMensaje = array(
				'estado' => 'NOK',
				'mensaje' => 'Error no controlado. Comuníquese con Soporte.'

			);
			
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
		}
	}
} 
	private function getReversaCloudPromo() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$url =  $_REQUEST['urlConfigurada'] . "/api/v1/cupones/utilizacion/UY" ;

					$token = $this->getTokenCupones();
					$tokenJson =json_decode($token, true);
					$access_token = $tokenJson['access_token'];
					$token_type = $tokenJson['token_type'];
					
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
					CURLOPT_POSTFIELDS => $stringJson,
					CURLOPT_HTTPHEADER => [
					"Authorization: $token_type $access_token",
					"Content-Type: application/json",
					],
					]);

					$response = curl_exec($curl);
					
					$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

					$err = curl_error($curl);
					curl_close($curl);
					
					$msg_data = json_decode($response, true);
					$mensaje = $msg_data['mensaje'];
					$detalles = $msg_data['detalles'];
					$status_codes_error = [400, 401, 500];
					
					//$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($response))), 200); 						

						
					if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Timeout'
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
					}elseif ($http_status_code == 0) {    
						$this->getReversaCloudPromoReintento($url, $stringJson);
					}
					else{
						
						
						if (in_array($http_status_code, $status_codes_error)) {
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => $detalles[0]
							);

							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						} else if ($http_status_code == 202){
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
						}else{
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => 'Error no controlado. Comuníquese con Soporte.'

							);
							
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						}
					}
				}else{
						//$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
					
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => $this->devolverError(2)
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
				}		
			}
		} catch (Exception $e) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e)), 200); 
		
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200);
		}	
	} 

	private function getReversaCloudPromoNF() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$url =  $_REQUEST['urlConfigurada'] . "/api/v1/cupones/utilizacion/no-funcionario/UY" ;

					$token = $this->getTokenCupones();
					$tokenJson =json_decode($token, true);
					$access_token = $tokenJson['access_token'];
					$token_type = $tokenJson['token_type'];
					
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
					CURLOPT_POSTFIELDS => $stringJson,
					CURLOPT_HTTPHEADER => [
					"Authorization: $token_type $access_token",
					"Content-Type: application/json",
					],
					]);

					$response = curl_exec($curl);
					
					$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

					$err = curl_error($curl);
					curl_close($curl);
					
					$msg_data = json_decode($response, true);
					$mensaje = $msg_data['mensaje'];
					$detalles = $msg_data['detalles'];
					$status_codes_error = [400, 401, 500];
					
					//$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($response))), 200); 						

						
					if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Timeout'
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
					}elseif ($http_status_code == 0) {    
						$this->getReversaCloudPromoReintento($url, $stringJson);
					}
					else{
						
						
						if (in_array($http_status_code, $status_codes_error)) {
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => $detalles[0]
							);

							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						} else if ($http_status_code == 202){
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
						}else{
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => 'Error no controlado. Comuníquese con Soporte.'

							);
							
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						}
					}
				}else{
						//$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
					
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => $this->devolverError(2)
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
				}		
			}
		} catch (Exception $e) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e)), 200); 
		
					$estadoMensaje = array(
						'estado' => 'NOK',
						'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
					);
					
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200);
		}	
	} 
	
	
				

	private function getMarcas() 
	{  	
		try {
			if (isset($_REQUEST['store_sid'])) 
			{
				$store_sid = $_REQUEST['store_sid'];

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	SELECT DISTINCT(A.DESCRIPTION3) FROM RPS.INVN_SBS_ITEM A
											INNER JOIN RPS.STORE S ON S.SBS_SID = A.SBS_SID
											");

				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			
		}			
	} 

	private function getFamilias() 
	{  	
		try {
			if (isset($_REQUEST['marca'])) 
			{
				$marca =$_REQUEST['marca'];
				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "	SELECT DISTINCT(a.DESCRIPTION4) FROM RPS.INVN_SBS_ITEM a
											INNER JOIN RPS.STORE s ON s.SBS_SID = a.SBS_SID
											WHERE DESCRIPTION3 = '$marca'
											");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
		}			
	} 	

	private function getZOutConfigTienda() 
	{  	
		try {
	
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	SELECT * FROM 
											(
												SELECT * FROM REPORTUSER.ARPIS_TP_ZOUT_CONFIG
												ORDER BY FECHA_MODIFICACION DESC
											)
											WHERE ROWNUM = 1 ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
			}		
			
			
		} catch (Exception $e) {
			
		}			
	} 
	
	private function getZOutSalesAmount() 
	{  	

			
		try {
			if (isset($_REQUEST['store_sid']) && isset($_REQUEST['zout_sid'])) 
			{
				$store_sid =$_REQUEST['store_sid'];
				$zout_sid =$_REQUEST['zout_sid'];
				
				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, " SELECT 
											NVL((
												SELECT SUM(t.amount)
												FROM RPS.TENDER t
												JOIN rps.DOCUMENT d ON t.DOC_SID = d.SID
												JOIN RPS.ZOUT_CONTROL zc ON zc.STORE_SID = d.STORE_SID
												WHERE zc.sid = $zout_sid
												  AND d.STORE_SID = $store_sid
												  AND d.ORIGIN_APPLICATION = 'RProPrismWeb'
												  AND d.status = 4
												  AND t.TENDER_TYPE = 0
												  AND d.created_datetime BETWEEN zc.PERIOD_BEGIN AND SYSDATE
											), 0)
											-
											NVL((
												SELECT SUM(de.currency_total)
												FROM rps.drawer_event de
												JOIN RPS.ZOUT_CONTROL zc ON 1=1
												WHERE de.event_type = 6
												  AND de.status = 2
												  AND de.active = 1
												  AND zc.sid = $zout_sid
												  AND de.event_datetime BETWEEN zc.PERIOD_BEGIN AND SYSDATE
											), 0) AS diferencia
										FROM dual");
										
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}
				$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
				if($nrows  > 0)
				{
					$this->mostrarRespuesta($this->convertirJson($res), 200); 
				}
				else
				{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
				}		
					
			}else{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}
		} catch (Exception $e) {
				
		}		
					
	}
	
	private function transmisionPromosProcedure() 
	{  	
			
		try {
			
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "CALL REPORTUSER.ARPIS_SYNC_RAPPIDSALE_PROMOS()");
						
			// Sólo en caso de que el procedimiento tenga parametros (:value1, :value2, :value3)
			// oci_bind_by_name($statement, ':value1', $value1);
			// oci_bind_by_name($statement, ':value2', $value2);
			// oci_bind_by_name($statement, ':value3', $value3);						
			
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			
			
			$this->mostrarRespuesta("Procedimiento de almacenado ARPIS_SYNC_RAPPIDSALE_PROMOS ejecutado correctamente", 200);
	
		} catch (Exception $e) {
				
		}		
					
	}
	
	
	private function getVerificaPrecios() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$milliseconds = floor(microtime(true) * 1000);
					$stringJson =$_REQUEST['json'];
					$objetoJson =json_decode($stringJson, true);
					$session = $objetoJson['session'];
					$sid = $objetoJson['sid'];
					$items = $objetoJson['items'];
					
					$mensaje = '[
									{
										"sid": "'.$milliseconds.'",
										"subsidiary_uid": "673643521000116257",
										"store_uid": "664180604000134881",
										"original_store_uid": "664180604000134881",
										"tracking_number": "",
										"fiscal_document_number": 0,
										"pos_flag1": "39 BOLETA ELECT",
										"origin_application": "TEMP",
										"so_cancel_flag": false,
										"receipt_type": 0
									}
								]';
													
					$url = "http://10.30.64.139/v1/rest/document";
					
					
					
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
					"Auth-Session: $session",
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
						foreach ($items as &$item) {
							$parts = explode('|', $item);
							$mensajeItem = '[
											{
												"origin_application": "TEMP",
												"fulfill_store_sid": "664180604000134881",
												"document_sid": "'.$milliseconds.'",
												"invn_sbs_item_sid":"'.$parts[0].'",
												"kit_type": 0,
												"item_type": 1,
												"quantity": '.$parts[1].'
											}
										]';
													
							$url2 = 'http://10.30.64.139/v1/rest/document/'.$milliseconds.'/item';
							
							
							
							$curl2 = curl_init();

							curl_setopt_array($curl2, [
							CURLOPT_URL => $url2,
							CURLOPT_RETURNTRANSFER => true,
							CURLOPT_ENCODING => "",
							CURLOPT_MAXREDIRS => 10,
							CURLOPT_TIMEOUT => 30,
							CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
							CURLOPT_SSL_VERIFYPEER => false,
							CURLOPT_CUSTOMREQUEST => "POST",
							CURLOPT_POSTFIELDS => $mensajeItem,
							CURLOPT_HTTPHEADER => [
							"Auth-Session: $session",
							"Content-Type: application/json; charset=UTF-8",
							"Accept: application/json,version=2"
							],
							]);

							$response2 = curl_exec($curl2);
							$err2 = curl_error($curl2);

							curl_close($curl2);
						}
							
						try {
							$conn = $this->conectarDBOracle();
							$stid = oci_parse($conn, "	update RPS.document_item T
														set (T.PRICE,T.TAX_AMT, T.DISC_PERC,T.DISC_AMT,T.DISCOUNT_REASON,T.DIP_PRICE,T.DIP_DISC_AMT) 
														= (select floor(T2.PRICE/10)*10, floor(T2.TAX_AMT/10)*10, T2.DISC_PERC,floor(T2.DISC_AMT/10)*10,T2.DISCOUNT_REASON,floor(T2.DIP_PRICE/10)*10,floor(T2.DIP_DISC_AMT/10)*10
																	 from RPS.document_item T2
																	 where T2.DOC_SID = $milliseconds
																	 and T2.ALU = T.ALU)
														where T.DOC_SID = $sid
														and T.ITEM_TYPE = 1
													");
					
							$r = oci_execute($stid);
							if (!$r) {
							
								$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
								$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
							}else {
									$url2 = 'http://10.30.64.139/v1/rest/document/'.$milliseconds;
							
							
							
									$curl2 = curl_init();

									curl_setopt_array($curl2, [
									CURLOPT_URL => $url2,
									CURLOPT_RETURNTRANSFER => true,
									CURLOPT_ENCODING => "",
									CURLOPT_MAXREDIRS => 10,
									CURLOPT_TIMEOUT => 30,
									CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
									CURLOPT_SSL_VERIFYPEER => false,
									CURLOPT_CUSTOMREQUEST => "DELETE",
									CURLOPT_HTTPHEADER => [
									"Auth-Session: $session",
									"Content-Type: application/json; charset=UTF-8",
									"Accept: application/json,version=2"
									],
									]);

									$response2 = curl_exec($curl2);
									$err2 = curl_error($curl2);

									curl_close($curl2);
								
										
								
								$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 
							}
							

						} catch (Exception $e) {
								$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
						}

					}
				}else{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				}		
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
		}	
	}
	
	private function getDocumentoRPro9() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				return $this->convertirJson($this->devolverError(1));  
			}else{

					$tipoDoc = $_REQUEST['TipoDocOrig'];
					$Folio = $_REQUEST['FolioFactOrg'];
					$Fecha = $_REQUEST['strFechaFactura'];
					$Tienda = $_REQUEST['Tienda'];
					
				
					$conn = $this->conectarDBOracleRpro9('10.30.66.126');
					$stid = oci_parse($conn, "	select to_char(i.post_date,'yyyy-mm-dd') FECH_DOC
													,i.invc_sid SID_DOC
													,i.invc_no NUM_DOC
													,'' RUC
													,'' NOMBRE
													,'' DIRECCION
													,s.store_no TIENDAORIG
													,s.store_name NOMTIENORIG
												from cms.invoice i,cms.store s
												where i.sbs_no = 7
												and i.store_no = '$Tienda'
												and i.invc_no = '$Folio'
												and to_char(i.post_date,'yyyy-mm-dd') = '$Fecha'
												and S.SBS_NO = i.sbs_no
												and s.store_no = i.store_no ");
							
					$r = oci_execute($stid);
					if (!$r) {
						$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}
					$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
					if($nrows  > 0)
					{
						
						$cabecera = $this->convertirJson($res); 
						$obj_json_cab = json_decode($cabecera, true);
						$obj_json_cab2 = $obj_json_cab[0];
						$Sid_Doc = $obj_json_cab2["SID_DOC"]; 
						$Fech_Doc = $obj_json_cab2["FECH_DOC"];
						$Num_doc = $obj_json_cab2["NUM_DOC"];
						$TiendaOrig =  $obj_json_cab2["TIENDAORIG"];
						$NomTienOrig = $obj_json_cab2["NOMTIENORIG"];
						
					   
					   $stid2 = oci_parse($conn, "	select inv.alu CODITEM
														   ,INV.DESCRIPTION1 NOMBREITEM
														  ,it.price PRECIOUNITARIO
														  ,it.qty CANTIDAD
														  ,it.price * it.qty TOTAL
													from cms.invoice i,cms.invc_item it, cms.invn_sbs inv
													where i.sbs_no = 7
													and i.store_no = $Tienda
													and i.invc_no = '$Folio'
													and to_char(i.post_date,'yyyy-mm-dd') = '$Fecha'
													and it.invc_sid = i.invc_sid
													and INV.ITEM_SID = IT.ITEM_SID
													
													");
					   
					   $r2 = oci_execute($stid2);
						if (!$r2) {
							$e = oci_error($stid2);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
						}
						$nrows2 = oci_fetch_all($stid2, $res2, null, null, OCI_FETCHSTATEMENT_BY_ROW);

						if($nrows2  > 0)
						{
							$detalleProd = "";
							$detalle_venta = $this->convertirJson($res2); 
							
							$result_json = json_decode($detalle_venta, true);
							$contador = 0;
							foreach ($result_json as $k => $producto) {

									$coditem = $producto["CODITEM"];
									$nombreitem = $producto["NOMBREITEM"];
									$preciounitario = $producto["PRECIOUNITARIO"];
									$cantidad = $producto["CANTIDAD"];
									$total = $producto["TOTAL"];
									
									if($contador  > 0){
										$detalleProd = $detalleProd.',';
										
									}	
									
									
									$detalleProd = $detalleProd.'{
																	"Sid_Doc": "'.$Sid_Doc.'",
																	"CODITEM": "'.$coditem .'",
																	"NOMBREITEM": "'.$nombreitem.'",
																	"PRECIOUNITARIO": "'.$preciounitario.'",
																	"CANTIDAD": "'.$cantidad.'",
																	"TOTAL": "'.$total.'"
																}';
																
									$contador = $contador + 1;
							}		
							
							$objetoJson = '{
								"WSESBCONSULTABOLETAPERU": {
									"CODRESULT": "00",
									"DESCRIPT": {
										"Cabecera": {
											"Sid_Doc": "'.$Sid_Doc.'", 
											"Fech_Doc": "'.$Fech_Doc.'",
											"Num_doc": "'.$Num_doc.'",
											"RUC": "",
											"Nombre": "",
											"Direccion": "",
											"TiendaOrig": "'.$TiendaOrig.'",
											"NomTienOrig": "'.$NomTienOrig.'",
											"Detalle": {
												"item": [
													'.$detalleProd .'
												]
											}
										}
									}
								}
							}';
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $objetoJson)), 200); 
						}
						else
						{
							
							
							$objetoJson = '{
								"WSESBCONSULTABOLETAPERU": {
									"CODRESULT": "00",
									"DESCRIPT": {
										"Cabecera": {
											"Sid_Doc": "'.$Sid_Doc.'", 
											"Fech_Doc": "'.$Fech_Doc.'",
											"Num_doc": "'.$Num_doc.'",
											"RUC": "",
											"Nombre": "",
											"Direccion": "",
											"TiendaOrig": "'.$TiendaOrig.'",
											"NomTienOrig": "'.$NomTienOrig.'",
											"Detalle": {
												"item": []
											}
										}
									}
								}
							}';
				
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $objetoJson)), 200); 
						}
					}
					else
					{
						$this->mostrarRespuesta($this->convertirJson($this->devolverError(7)), 200); 		
					}
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
		}	
	}
	

	private function getHuella() 
	{  	
		try {
	
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	SELECT FP, USER_SSID
										FROM reportuser.tc_fp 
										WHERE fp != 'No tiene'
							  ");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(6)), 200); 		
			}		
			
			
		} catch (Exception $e) {
			
		}			
	} 
	
	private function uploadInvFiles() {
		try{
			if ($_SERVER['REQUEST_METHOD'] == 'POST') {
				$name = isset($_POST['name']) ? $_POST['name'] : 'default_name';
				$store_code = $_POST['store_code'];
				$sbs_sid = $_POST['sbs_sid'];

				$tipo = $_POST['tipo'];
				$datetime = date('Y-m-d--H-i-s');
				$baseDir = 'C:\\ProgramData\\RetailPro\\Server\\WebClient\\Inventario';
				$uploadDir = $baseDir . '\\'. $tipo . '-' . $name . '-' . $datetime;

				$conn = $this->conectarDBOracle();

				$query = "INSERT INTO RPS.PI_ARCHIVOS (SID, STORE_NO, SBS_NO) 
						VALUES (:sid_inv, (SELECT STORE_NO FROM RPS.STORE WHERE STORE_CODE = :store_code),(SELECT SBS_NO FROM RPS.SUBSIDIARY WHERE SID = :sbs_sid) )";
				$stid = oci_parse($conn, $query);

				// Asignar los valores a los parámetros
				oci_bind_by_name($stid, ':store_code', $nombre);
				oci_bind_by_name($stid, ':store_code', $store_code);
				oci_bind_by_name($stid, ':sbs_sid', $sbs_sid);

				$r = oci_execute($stid);

				// Crear directorio si no existe
				if (!is_dir($uploadDir)) {
					mkdir($uploadDir, 0777, true);
				}

				$response = [];
				foreach ($_FILES['files']['name'] as $key => $filename) {
					$tempFilePath = $_FILES['files']['tmp_name'][$key];
					$destinationFilePath = $uploadDir . '\\' . basename($filename);

					// Mueve el archivo al directorio
					if (move_uploaded_file($tempFilePath, $destinationFilePath)) {
						$response[] = "Archivo movido satisfactoriamente: " . $filename;
					} else {
						$response[] = "Error al subir archivo: " . $filename;
					}
				}

				
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				} else {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "success", "msg" => "Registro insertado correctamente")), 200);
				}

			} else {
				header('Content-Type: application/json');
				echo json_encode(["error" => "Invalid request method."]);
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}
	
	private function getCredentials(){
		try{
			$sid = "'".$_GET['amount']."'";
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "  select EMPL_NAME
			from RPS.EMPLOYEE 
			where SID like ".$sid."");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}
	private function getEmplDefault(){
		try{
			$nombre = $_GET['nombre'];
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "  select sid
			from RPS.EMPLOYEE 
			where empl_name = '".$nombre."'");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}
	
	private function getVersionFromProxy() {
		$url = "http://127.0.0.1:8888/SmartVersion"; 
		// Initialize cURL session
		$ch = curl_init();
    
		// Set cURL options
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		
		// Execute cURL request
		$response = curl_exec($ch);
		
		// Check for errors
		if($response === false) {
			// Handle error
			$error = curl_error($ch);
			curl_close($ch);
			return "Error: " . $error;
		}
		
		// Close cURL session
		curl_close($ch);
		
		// Decode JSON response
		$jsonData = json_decode($response, true);
		
		// Check if JSON decoding was successful
		if($jsonData === null) {
			return "Error: Failed to decode JSON";
		}
		
		// Extract version from JSON data
		$version = $jsonData['version'];
		
		return $version;
	}
	
	private function sendFacturacion(){
		$this->escribe_log("IntegracionFacturacionUru", "*******************Inicio Proceso *********************");

		$finEscrito = false;
		$self = $this;
		register_shutdown_function(function () use (&$finEscrito, $self) {
			if ($finEscrito) return;
			$self->escribe_log("IntegracionFacturacionUru", "*******************Fin Proceso *********************");
			$finEscrito = true;
		});

		$respBody = ["estado" => "ERROR", "pos_mensaje" => "Error interno"];
		$respHttpCode = 200;

		$curl = null;

		try {
			// 1) Validar método
			if ($_SERVER["REQUEST_METHOD"] !== "POST") {
				$respBody = $this->devolverError(1);
				$respHttpCode = 405;
				return;
			}

			// 2) Leer parámetros
			$sid     = $_GET["sid"]     ?? null;
			$proceso = $_GET["proceso"] ?? null;
			$session = $_GET["session"] ?? "";

			// 3) Construir payload
			$jsonData = json_encode(["proceso" => $proceso, "sid" => $sid]);
			$url = "http://localhost:9090/v1/procesos/facturacion";

			$this->escribe_log("IntegracionFacturacionUru", $jsonData);
			$this->escribe_log("IntegracionFacturacionUru", $url);

			// 4) Llamada al facturador
			$curl = curl_init();
			curl_setopt_array($curl, [
				CURLOPT_URL            => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT        => 30,
				CURLOPT_CUSTOMREQUEST  => "POST",
				CURLOPT_POSTFIELDS     => $jsonData,
				CURLOPT_HTTPHEADER     => [
					"Auth-Session: $session",
					"Content-Type: application/json; charset=UTF-8"
				],
			]);

			$jsonResp = curl_exec($curl);
			$err      = curl_error($curl); 
			$httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

			$this->escribe_log("IntegracionFacturacionUru", "Respuesta FactuUruguay " . (string)$jsonResp);
			$this->escribe_log("IntegracionFacturacionUru", "Codigo HTTP " . $httpCode);

			// 5) Error de comunicación/transporte
			if ($jsonResp === false || $err !== "") {
				$this->escribe_log("IntegracionFacturacionUru", "Respuesta error " . $err);
				$respBody = [
					"estado" => "ERROR",
					"pos_mensaje" => "No se encontró respuesta del facturador, por favor intentar de nuevo"
				];
				$respHttpCode = 200;
				return;
			}

			// 6) Validar JSON
			$respArr = json_decode((string)$jsonResp, true);
			if (!is_array($respArr)) {
				$respBody = ["estado" => "ERROR", "pos_mensaje" => "Respuesta inválida del facturador"];
				$respHttpCode = 200;
				return;
			}

			// 7) Regla: HTTP 202 se devuelve tal cual (sin validar QR)
			if ($httpCode === 202) {
				$respBody = $respArr;
				$respHttpCode = 202;
				return;
			}

			// 8) Validar estado / QR
			$estado = strtoupper(trim((string)($respArr["estado"] ?? "")));
			$qr = trim((string)($respArr["datos_proceso"]["qr"] ?? ""));

			// Si el facturador responde error, devolver tal cual
			if ($estado !== "OK") {
				$respBody = $respArr;
				$respHttpCode = $httpCode ?: 200;
				return;
			}

			// Si estado=OK se exige QR
			if ($qr === "") {
				$respBody = [
					"estado" => "ERROR",
					"pos_mensaje" => "No se encontró respuesta del facturador por favor volver a intentar"
				];
				$respHttpCode = $httpCode ?: 200;
				return;
			}

			// 9) OK
			$respBody = $respArr;
			$respHttpCode = $httpCode ?: 200;

		} catch (Throwable $e) {
			$this->escribe_log("IntegracionFacturacionUru", "EXCEPTION -> " . $e->getMessage());
			$respBody = ["estado" => "ERROR", "pos_mensaje" => "Error interno"];
			$respHttpCode = 200;

		} finally {
			if ($curl) curl_close($curl);

			$this->escribe_log("IntegracionFacturacionUru", "*******************Fin Proceso *********************");
			$finEscrito = true;
			$this->mostrarRespuesta($this->convertirJson($respBody), $respHttpCode);
		}
	}

	private function updateDocumentFact(){
		try{
			if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{
			$cust0 = $_GET['cust0'];
			$cust1 = $_GET['cust1'];
			$sid = $_GET['sid'];

			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "UPDATE RPS.DOCUMENT
										SET CUSTOM0 = '$cust0',
											CUSTOM1 = '$cust1'
										WHERE SID = '$sid' 
										");
			}
			$r = oci_execute($stid);
			if (!$r) {
			
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200);
			}
			
		}catch(Exception $e){
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}

		
	}

	private function sendVentaAProxy() {

		try {
            if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{

				
				$sid =  $_GET['sid'];
				$monto =  floatval($_GET['monto']);
				$cuotas =  intval($_GET['cuotas']);
				$origen =  $_GET['origen'];

				$data = array(
					"sid" => $sid,
					"monto" => $monto,
					"cuotas" => $cuotas,
					"origen" => $origen
				);
				
				$jsonData = json_encode($data);

				$url = "http://localhost:9090/v1/procesos/ventas";

				// Initialize cURL session
				$curl = curl_init();

				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_CUSTOMREQUEST => "POST",
					CURLOPT_POSTFIELDS => $jsonData,
					CURLOPT_HTTPHEADER => [
					"Auth-Session: $session",
					"Content-Type: application/json; charset=UTF-8"
					]
				]);
					
				$jsonResp = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);

				$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

				// Prepare the response
				if ($err) {
					$response = array('estado' => "error", "msg" => $err);
				} else {
					$this->mostrarRespuesta($jsonResp, $httpCode);
				}
           	} 
       	} catch (Exception $e) {
           	$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
        }  		
	}

	private function sendCancelacionAProxy() {

		try {
            if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{

				$sid =  $_GET['sid'];
				$ticket = $_GET['ticket'];
				var_dump("sid : ");
				var_dump($sid);
				$data = array(
					"sid" => $sid,
					"ticket" => $ticket,
				);
				
				$jsonData = json_encode($data);

				$url = "http://localhost:9090/v1/procesos/anulaciones";

				// Initialize cURL session
				$curl = curl_init();

				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_CUSTOMREQUEST => "POST",
					CURLOPT_POSTFIELDS => $jsonData,
					CURLOPT_HTTPHEADER => [
					"Auth-Session: $session",
					"Content-Type: application/json; charset=UTF-8"
					]
				]);
					
				$jsonResp = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);

				$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

				// Prepare the response
				if ($err) {
					$response = array('estado' => "error", "msg" => $err);
				} else {
					$this->mostrarRespuesta($jsonResp, $httpCode);
				}
           	} 
       	} catch (Exception $e) {
           	$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
        }  

	}

	private function sendDevolucionAProxy() {

		try {
            if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{

				
				$sid =  $_GET['sid'];
				$monto =  $_GET['monto'];
				$ticket =  $_GET['ticket'];

				$data = array(
					"sid" => $sid,
					"ticket" => $ticket,
					"monto" => $monto
				);
				
				$jsonData = json_encode($data);

				$url = "http://localhost:9090/v1/procesos/devoluciones";

				// Initialize cURL session
				$curl = curl_init();

				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_CUSTOMREQUEST => "POST",
					CURLOPT_POSTFIELDS => $jsonData,
					CURLOPT_HTTPHEADER => [
					"Auth-Session: $session",
					"Content-Type: application/json; charset=UTF-8"
					]
				]);
					
				$jsonResp = curl_exec($curl);
				$err = curl_error($curl);
				curl_close($curl);

				$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

				// Prepare the response
				if ($err) {
					$response = array('estado' => "error", "msg" => $err);
				} else {
					$this->mostrarRespuesta($jsonResp, $httpCode);
				}
           	} 
       	} catch (Exception $e) {
           	$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
        }    
		
	}
	
	private function sendConsultaAProxy(){
		try {
            if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{
               
                    $referencia = $_GET['referencia'];
					$json = '{
							"referencia": "'.$referencia.'"
						}';


					$url = "http://127.0.0.1:8888/SmartConsulta"; 
					// Initialize cURL session
					$curl = curl_init();

					curl_setopt_array($curl, [
						CURLOPT_URL => $url,
						CURLOPT_RETURNTRANSFER => true,
	
						CURLOPT_CUSTOMREQUEST => "POST",
						CURLOPT_POSTFIELDS => $json,
						CURLOPT_HTTPHEADER => [
						"Auth-Session: $session",
						"Content-Type: application/json; charset=UTF-8"
						]
						
						]);

						$response = curl_exec($curl);
						$err = curl_error($curl);

						curl_close($curl);
					if ($err) {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
					} else {
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 
					}
            }
        } catch (Exception $e) {
            $this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
        }  
	}
	
	private function getVersionamientoTienda() {  	
		try {
			//Aqui apunto al servidor de la tienda
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "SELECT ID, NOMBRE, VERSION, 
									  TO_DATE(TO_CHAR(FECHA, 'YYYY-MM-DD'), 'YYYY-MM-DD') AS FECHA,
									  ARCHIVO, ACTIVO
									  FROM REPORTUSER.TKPY_TP_CONTROL_VERSIONES
									  WHERE ACTIVO = 'S'");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				return $this->convertirJson($r);
			}
			else
			{
				return ""; 		
			}		
			
			
		} catch (Exception $e) {
			error_log($e->getMessage());
		}			
	}
	
	private function getVersionamientoHQ() {  	
		try {
			//Aqui apunto al servidor de HQ
			$conn = $this->conectarDBOracleCms("10.30.66.10");
			$stid = oci_parse($conn, "SELECT ID, NOMBRE, VERSION, 
									  TO_DATE(TO_CHAR(FECHA, 'YYYY-MM-DD'), 'YYYY-MM-DD') AS FECHA,
									  ARCHIVO, ACTIVO
									  FROM REPORTUSER.TKPY_TP_CONTROL_VERSIONES
									  WHERE ACTIVO = 'S'");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				return $this->convertirJson($r);
			}
			else
			{
				return ""; 		
			}		
			
			
		} catch (Exception $e) {
			error_log($e->getMessage());
		}			
	}

	private function getDescargaArchivo(){
		echo 'Llegamos a la funcion';
		$jsonHQ = $this->getVersionamientoHQ();
		$jsonTienda = $this->getVersionamientoTienda();
		// Ambas funciones devuelven resultados
		if($jsonHQ != "" && $jsonTienda != ""){
			// Convierte los JSON a arrays para poder compararlos
			$arrayHQ = json_decode($jsonHQ, true);
			$arrayTienda = json_decode($jsonTienda, true);
			echo $arrayHQ;
			echo "-------------------------------";
			echo $arrayTienda;
	
			// Compara las versiones
			if($arrayHQ[0]['VERSION'] == /*$arrayTienda[0]['VERSION']*/ '1'){
				echo "Las versiones son iguales.";
			} else {
				echo "Las versiones son diferentes.";
				$filePath = 'http://10.30.66.10/WebClient/Versiones/WebClient.zip';
				$tempFolder = './Temporal/';
				// Comprueba si el archivo existe
				$fileContent = @file_get_contents($filePath);

            	// Verifica si se pudo obtener el contenido del archivo
				if($fileContent === false){
					echo "No se pudo descargar el archivo.";
				} else {
					// Guarda el contenido del archivo en la carpeta temporal
					$saved = file_put_contents($tempFolder."WebClient.zip", $fileContent);
					// Verifica si se pudo guardar el archivo
					if($saved === false){
						echo "No se pudo guardar el archivo en la carpeta temporal.";
					} else {
						echo "El archivo ha sido descargado y guardado en la carpeta temporal.";
						try {
							$this->comprimirOld();
							echo "Se ha respaldado la version actual de la Tienda.";
						} catch (Exception $e) {
							echo 'Error al respaldar la versión actual de la Tienda: ',  $e->getMessage(), "\n";
						}
						try {
							$this->actualizar();
							echo "Se ha actualizado la version actual de la Tienda.";
						} catch (Exception $e) {
							echo 'Error al actualizar la versión actual de la Tienda: ',  $e->getMessage(), "\n";
						}
						try {
							$this->setVersionamientoTienda();
							echo "Se ha actualizado la version actual de la Tienda en la base de Datos.";
						} catch (Exception $e) {
							echo 'Error al actualizar la versión en la base de datos: ',  $e->getMessage(), "\n";
						}
					}
				}
			}
		} else {
			echo "No se pudo obtener la información de una o ambas funciones.";
		}
	}

	private function comprimirOld() {
		$jsonTienda = $this->getVersionamientoTienda();
		if ($jsonTienda != "") {
			$arrayTienda = json_decode($jsonTienda, true);
			$path = $arrayTienda[0]['ARCHIVO'];
			// Quitamos "C:\\" del inicio
			$path = substr($path, 3);
			// Quitamos "\Versiones" del final
			$path = substr($path, 0, -9);
	
			// Establecer la ruta del directorio y el nombre del archivo zip
			$directorio = $path;
			$zipArchivo = dirname($directorio) . DIRECTORY_SEPARATOR . $arrayTienda['NOMBRE'] . $arrayTienda['FECHA'] . '.zip';
	
			// Crear un nuevo objeto ZipArchive
			$zip = new ZipArchive();
			// Abrir el archivo zip
			if ($zip->open($zipArchivo, ZipArchive::CREATE) !== TRUE) {
				exit("No se puede abrir el archivo <$zipArchivo>\n");
			}
	
			// Obtener el contenido del archivo desde la URL
			$fileContents = @file_get_contents($directorio);
			if ($fileContents !== FALSE) {
				// Añadir el contenido al archivo zip
				$zip->addFromString(basename($directorio), $fileContents);
	
				// Cerrar el archivo zip
				$zip->close();
			} else {
				echo "No se pudo abrir la URL <$directorio>\n";
			}
		}
	}
	

	private function actualizar(){
		$jsonTienda = $this->getVersionamientoTienda();
		$arrayTienda = json_decode($jsonTienda, true);
		$path = $arrayTienda[0]['ARCHIVO'];
		// Quitamos "C:\\" del inicio
		$path = substr($path, 3);
		// Quitamos "\Versiones" del final
		$path = substr($path, 0, -19);

		// Establecer la ruta del directorio y el nombre del archivo zip
		$directorio = $path;
		$tempFolder = './Temporal/';
		$zipArchivo = $tempFolder."WebClient.zip";
		//$directorioDestino = DIRECTORY_SEPARATOR.$directorio;
		$directorioDestino = './Temporal/';

		// Crear un nuevo objeto ZipArchive
		$zip = new ZipArchive;
		$res = $zip->open($zipArchivo);
	
		if ($res === TRUE) {
			// Extraer el archivo zip al directorio de destino
			$zip->extractTo($directorioDestino);
			// Cerrar el archivo zip
			$zip->close();
			echo 'El archivo ha sido descomprimido correctamente.';
		} else {
			echo 'No se pudo descomprimir el archivo.';
		}
	}

	private function setVersionamientoTienda() { 

		$jsonTienda = $this->getVersionamientoTienda();
		$arrayTienda = json_decode($jsonTienda, true);

		try {
			// Aquí apunto al servidor de la tienda
			$conn = $this->conectarDBOracle();

			// Aquí puedes obtener los valores que quieres insertar
			$nombre = $arrayTienda[0]['NOMBRE']; // Obtén el nombre
			$version = $arrayTienda[0]['VERSION']+0.1; // Obtén la versión
			$fecha = date('Y-m-d'); // Obtén la fecha
			$archivo = $arrayTienda[0]['ARCHIVO']; // Obtén el archivo
			$activo = $arrayTienda[0]['ACTIVO']; // Obtén el estado activo

			$query = "INSERT INTO REPORTUSER.TKPY_TP_CONTROL_VERSIONES (NOMBRE, VERSION, FECHA, ARCHIVO, ACTIVO) 
					  VALUES (:nombre, :version, TO_DATE(:fecha, 'YYYY-MM-DD'), :archivo, :activo)";
			$stid = oci_parse($conn, $query);

			// Asignar los valores a los parámetros
			oci_bind_by_name($stid, ':nombre', $nombre);
			oci_bind_by_name($stid, ':version', $version);
			oci_bind_by_name($stid, ':fecha', $fecha);
			oci_bind_by_name($stid, ':archivo', $archivo);
			oci_bind_by_name($stid, ':activo', $activo);

			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "success", "msg" => "Registro insertado correctamente")), 200);
			}
		} catch (Exception $e) {
			error_log($e->getMessage());
		}
	}

	private function HuelleroAProxy() {
		try {
			if ($_SERVER['REQUEST_METHOD'] != "GET") {  
				return $this->convertirJson($this->devolverError(1));  
			} else {
				$url = "http://0.0.0.0:8882/GetFingerprint"; 
				// Initialize cURL session
				$curl = curl_init();
	
				curl_setopt_array($curl, [
					CURLOPT_URL => $url,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 30,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_SSL_VERIFYPEER => false,
					CURLOPT_CUSTOMREQUEST => "GET",
					CURLOPT_HTTPHEADER => [
						"Auth-Session: $session",
						"Content-Type: application/json; charset=UTF-8",
						"Accept: application/json"
					],
					CURLOPT_PROXY => "10.30.80.165:8882",
					CURLOPT_PROXYTYPE => CURLPROXY_HTTP,
				]);
	
				$response = curl_exec($curl);
				$err = curl_error($curl);
	
				curl_close($curl);
	
				if ($err) {
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $err)), 200); 
				} else {
					// Agregar mensaje de conexión exitosa por proxy
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Conexión exitosa por proxy", "response" => $response)), 200); 
				}
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}  		
	}
	
	private function guardarCustom8(){
		try{
			if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{
			$refSmart =$_GET['refSmart'];
			$sid = $_GET['sid'];
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "	UPDATE RPS.DOCUMENT
										SET CUSTOM8 = '$refSmart',
											DOC_NO = FISCAL_DOC_NO,
											TRACKING_NO = FISCAL_DOC_NO,
											INVC_POST_DATE = CREATED_DATETIME,
											MODIFIED_DATETIME = CURRENT_TIMESTAMP+ (24/3600) ,
											TENDER_TYPE = 0
										WHERE SID = '$sid' 
										");
			}
			$r = oci_execute($stid);
			if (!$r) {
			
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200);
			}
			
		}catch(Exception $e){
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}

		
	}


	private function getActualizaDepositoZout() 
	{  	

		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$json = json_decode($stringJson, true);

					$drawerCloseSid = $json['drawerCloseSid'];
					$depositAmount = $json['depositAmount'];
					
					try {
						
						$query_update = "		UPDATE RPS.ZOUT_CONTROL 
													SET DEPOSIT_AMOUNT = $depositAmount,
													REPORT_XML = UPDATEXML(
													  XMLType(REPORT_XML),
													  '/XZOUT/TENDERSBREAKOUT/CASH/DEPOSIT/text()',
													  $depositAmount
												   ).getClobVal()
													WHERE CLOSE_DRAWER_EVENT_SID = $drawerCloseSid
												";
		
						
						$conn = $this->conectarDBOracle();
						$stid = oci_parse($conn, $query_update);
				
						$r = oci_execute($stid);
						if (!$r) {
							$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
						}else {
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 
						}
						
		
					} catch (Exception $e) {
							$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
					}

				}else{
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				}	
			}

			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
		}				
	}

	private function getLineasVenta(){
		try{
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "select valor from reportuser.tkp_configuracion_prism where activo = 1 and NOMBRE_CONFIGURACION = 'Validar_Nro._de_lineas'");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function getDocumentoHQ() {  	
		try {

			$sid = $_GET['sid'];
			//Aqui apunto al servidor de HQ
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "SELECT tender_type FROM rps.TENDER WHERE doc_sid = ".$sid."");
							
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}

			// Obtener los resultados
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}else{
				$conn = $this->conectarDBOracleCms("zlaw1184.samsonite.com");
				$stid = oci_parse($conn, "SELECT tender_type FROM rps.TENDER WHERE doc_sid = ".$sid."");
								
				$r = oci_execute($stid);
				if (!$r) {
					$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
					$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				}

				// Obtener los resultados
				$result =array();        
				while($row =oci_fetch_assoc($stid)) {
					$result[] = $row; 
				}

				if(count($result) > 0){
					$this->mostrarRespuesta($this->convertirJson($result),200);
				}else{
					//
					$conn = $this->conectarDBOracleRpro9('10.30.66.125');
					$stid = oci_parse($conn, "SELECT tender_type FROM cms.invc_tender WHERE invc_sid = ".$sid."");
									
					$r = oci_execute($stid);
					if (!$r) {
						$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}

					// Obtener los resultados
					$result =array();        
					while($row =oci_fetch_assoc($stid)) {
						$result[] = $row; 
					}

					if(count($result) > 0){
						$this->mostrarRespuesta($this->convertirJson($result),200);
					}else{
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 
					}
				}
			}
				
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}			
	}

	private function getConfiguracion(){
		try {
			//Obtiene configuracion a consultar
			$opc = $_GET['opc'];

			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT ACTIVO, VALOR FROM REPORTUSER.TKP_CONFIGURACION_PRISM WHERE NOMBRE_CONFIGURACION = '".$opc."'");
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}		
	}

	private function getConfiguracionPromotion($nombre_configuracion){
		try {

			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT ACTIVO, VALOR FROM REPORTUSER.TKP_CONFIGURACION_PRISM WHERE NOMBRE_CONFIGURACION = '".$nombre_configuracion."'");
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				return null;
			}
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}
			      
			return $this->convertirJson($result);
			
		} catch (Exception $e) {
			return null;
		}		
	}



	
/*
	private function getConfiguracionIP($opc){
		try{
			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT VALOR FROM REPORTUSER.TKP_CONFIGURACION_PRISM WHERE NOMBRE_CONFIGURACION = '".$opc."'");
			$r = oci_execute($stid);

			// Verificar si la consulta se ejecutó correctamente
        if ($r) {
            // Obtener el resultado
            $row = oci_fetch_assoc($stid);
            
            // Retornar el valor si existe
            if ($row && isset($row['VALOR'])) {
                return $row['VALOR'];
            } else {
                return null;  // Si no se encontró ningún resultado
            }
        } else {
            return null;  // En caso de fallo en la ejecución
        }

		}catch(Exception $e){
			return 0;
		}
	}*/

	private function putResponsableCoordenadas() 
	{  	
		if ($_SERVER['REQUEST_METHOD'] != "POST") 
		{  
			$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
		}else{
			if (isset($_REQUEST['sid']) && isset($_REQUEST['tienda']) && 
				isset($_REQUEST['id_accion']) && isset($_REQUEST['id_usuario']) && 
				isset($_REQUEST['nombre_usuario_tarjeta']) && isset($_REQUEST['coordenadas']) ) 
			{				
				$sid =$_REQUEST['sid'];
				$tienda = $_REQUEST['tienda'];
				$id_accion =$_REQUEST['id_accion'];
				$id_usuario =$_REQUEST['id_usuario'];
				$nombre_usuario_tarjeta =$_REQUEST['nombre_usuario_tarjeta'];
				$coordenadas =$_REQUEST['coordenadas'];

				$formatedResponsableRegistro = $id_accion . ' | ' . $id_usuario . ' | ' . $nombre_usuario_tarjeta . ' | ' . $coordenadas;

				$array_accion_document = ['PAGO', 'PRECIO'];
				$array_accion_voucher = ['ASN'];
				$array_accion_document_nc_no_ref = ['NC'];

				$query = "";
				//QUERY APLICADA PARA ACCIONES CORRESPONDIENTE A: 
				
				//TABLA DOCUMENT
				//PARA NC SIN REF
				if(in_array($id_accion, $array_accion_document_nc_no_ref)){
					$query = " UPDATE RPS.DOCUMENT
								SET HIST_DISC_REASON4 = '$formatedResponsableRegistro'
								WHERE SID = $sid
								AND STORE_NO = '$tienda' 
							";
				}

				//OTROS CASOS
				if(in_array($id_accion, $array_accion_document)){
					$query = " UPDATE RPS.DOCUMENT
								SET HIST_DISC_REASON5 = '$formatedResponsableRegistro'
								WHERE SID = $sid
								AND STORE_NO = '$tienda' 
							";
				}

		        //TABLA VOUCHER
				if(in_array($id_accion, $array_accion_voucher)){
					$query = " UPDATE RPS.VOUCHER
								SET CUST_FLD = '$formatedResponsableRegistro'
								WHERE SID = $sid 
							";
				}


				$conn = $this->conectarDBOracle();
				try {
					$stid = oci_parse($conn, $query);
									
					$r = oci_execute($stid);
					if (!$r) {
						$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
					}
					else
					{
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200); 
					}
					
				} catch (Exception $e) {
					$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
				}	
							
									
			}else{
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
			}		
		}		
	} 

	private function getAmbiente(){
		try {
			//Obtiene configuracion a consultar
			$opc = $_GET['opc'];

			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT VALOR FROM REPORTUSER.TKP_CONFIGURACION_PRISM WHERE NOMBRE_CONFIGURACION = '".$opc."'");
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}else{
				$this->mostrarRespuesta($this->convertirJson(array("VALOR" => "PROD")), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}		
	}
	
	private function getDocumentItemPorSid(){
		try {
			//Obtiene configuracion a consultar
			$sid = $_GET['sid'];

			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT SID, ALU, COMM4_AMT, COMM5_AMT, PRICE, ROW_VERSION, NOTE5 FROM RPS.DOCUMENT_ITEM WHERE SID ='".$sid."'");
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}		
	}

	private function getConfiguracionHQ(){
		try {
			//Obtiene configuracion a consultar
			$opc = $_GET['opc'];
			$hostname = $_GET['hostname'];

			$conn = $this->conectarDBOracleCms($hostname);
			
			$stid = oci_parse($conn, "SELECT ACTIVO, VALOR FROM REPORTUSER.TKP_CONFIGURACION_PRISM WHERE NOMBRE_CONFIGURACION = '".$opc."'");
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}		
	} 

	private function getClerkSid(){
		try{
			$nombre = $_GET['nombre'];
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "select sid
			from RPS.EMPLOYEE 
			where EMPL_NAME = '".$nombre."'");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function getAsnQty(){
		try{
			$store_name = $_GET['store_name'];
			$sid = $_GET['sid'];
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "SELECT isiq.sid, isi.ALU ,isiq.QTY  CANTIDADTIENDA, vi.ORIG_QTY, vi.QTY FROM
				rps.INVN_SBS_ITEM isi
				INNER JOIN rps.INVN_SBS_ITEM_QTY isiq  ON isiq.INVN_SBS_ITEM_SID  = isi.SID
				INNER JOIN rps.STORE s ON s.SID  = isiq.STORE_SID
				INNER JOIN rps.VOU_ITEM vi  ON  vi.ITEM_SID = isi.SID
				INNER JOIN rps.voucher v ON vi.VOU_SID = v.SID 		
				WHERE s.STORE_NAME LIKE '".$store_name."%'
				AND v.SID IN ('".$sid."')");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function updateError(){
		try{
			$errorGuia = $_GET['error_guia'];
			$sid = $_GET['sid'];
			$proceso = $_GET['proceso'];

			$conn = $this->conectarDBOracle();

			if($proceso == 1){
				$stid = oci_parse($conn, " UPDATE RPS.VOUCHER
								SET NOTE = '".$errorGuia."', VOU_CLASS = 2, HELD = 0 WHERE SID = '".$sid."'");
			}else{
				$stid = oci_parse($conn, " UPDATE RPS.VOUCHER
								SET NOTE = '".$errorGuia."' WHERE SID = '".$sid."'");
			}
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function logRecepcion() {
		
		try{
			$condition = $_GET['condicion'];
			$logDirectory = 'C:/Tekappy/LogsRecepciones';
			$message = $_GET['msg'];

			// Verificar si la carpeta principal existe, si no, crearla
			if (!file_exists($logDirectory)) {
				mkdir($logDirectory, 0777, true);
			}
		
			// Establecer las rutas para cada condición
			$logFilePath = '';
		
			if ($condition === 'sin_diferencias') {
				$logFilePath = $logDirectory . '/SinDiferencias';
				if (!file_exists($logFilePath)) {
					mkdir($logFilePath, 0777, true);
				}
				$logFilePath = $logDirectory . '/SinDiferencias/recepciones.log';
				
			} elseif ($condition === 'con_diferencias') {
				// Crear la carpeta si no existe
				$conDiferenciasDir = $logDirectory . '/ConDiferencias';
				if (!file_exists($conDiferenciasDir)) {
					mkdir($conDiferenciasDir, 0777, true);
				}
				
				// Aquí, dependiendo si se muestra el modal o no, se creará una subcarpeta
				$logFilePath = $conDiferenciasDir . '/recepciones.log';
				
				if (strpos($message, 'modal') !== false) {
					// Crear la subcarpeta para Modal si se menciona en el mensaje
					$modalDir = $conDiferenciasDir . '/Modal';
					if (!file_exists($modalDir)) {
						mkdir($modalDir, 0777, true);
					}
					$logFilePath = $modalDir . '/recepciones.log';
				}
			}
			
			// Escribir el mensaje de log
			if ($logFilePath !== '') {
				$logMessage = "[" . date("Y-m-d H:i:s") . "] " . $message . "\n";
				
				// Asegurarse de que el archivo se cree si no existe, y luego se le agregue contenido
				file_put_contents($logFilePath, $logMessage, FILE_APPEND);
			}
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
		
	}

	/*
	 * logDevolucion - Portado desde MX (UY v1.1)
	 * Log de intentos de devolucion a una tienda distinta.
	 */
	private function logDevolucion() {
		
		try{
			$logDirectory = 'C:/Tekappy/LogsDevoluciones';
			$message = $_GET['msg'];

			if (!file_exists($logDirectory)) {
				mkdir($logDirectory, 0777, true);
			}

			$logFilePath = $logDirectory . '/devoluciones.log';
			$logMessage = "[" . date("Y-m-d H:i:s") . "] " . $message . "\n";
			file_put_contents($logFilePath, $logMessage, FILE_APPEND);
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
		
	}

	private function updateDocItem() {
		try {
			$sid = $_GET['sid'];
			$note5 = $_GET['note5'];
			$commission4_amount = isset($_GET['commission4_amount']) ? $_GET['commission4_amount'] : null;
			$commission5_amount = isset($_GET['commission5_amount']) ? $_GET['commission5_amount'] : null;
	
			$conn = $this->conectarDBOracle();
			
			$query = "UPDATE rps.DOCUMENT_ITEM SET NOTE5 = '" . $note5 . "'";
			
			if (!is_null($commission4_amount)) {
				$query .= ", COMM4_AMT = '" . $commission4_amount . "'";
			}

			if (!is_null($commission5_amount)) {
				$query .= ", COMM5_AMT = '" . $commission5_amount . "'";
			}

			$query .= " WHERE SID = '" . $sid . "'";

			$stid = oci_parse($conn, $query);
			
			$r = oci_execute($stid);
			
			
			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
				return;
			}
			
			if (oci_num_rows($stid) > 0) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Registro actualizado correctamente")), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "No se realizó actualización")), 200);
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e->getMessage())), 200);
		}
	}

	private function getDocumentoRef(){
		try{
			$sid = $_GET['sid'];
			
			$conn = $this->conectarDBOracle();

			$stid = oci_parse($conn, "  select CUSTOM0, CUSTOM1, CUSTOM2, CUSTOM3, CUSTOM4, CUSTOM7, TRACKING_NO
			from RPS.DOCUMENT 
			where SID = (select ref_sale_sid from rps.document where sid = ".$sid." )");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "sin campos")), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function getDescuentoNoFuncCloudPromo() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$url =  $_REQUEST['urlConfigurada'] . "/api/v1/cupones/consulta/validez/no-funcionario/UY" ;

					$token = $this->getTokenCupones();
					$tokenJson =json_decode($token, true);
					$access_token = $tokenJson['access_token'];
					$token_type = $tokenJson['token_type'];
					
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
					CURLOPT_POSTFIELDS => $stringJson,
					CURLOPT_HTTPHEADER => [
					"Authorization: $token_type $access_token",
					"Content-Type: application/json",
					],
					]);

					$response = curl_exec($curl);
					
					$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

					$err = curl_error($curl);
					curl_close($curl);
					
					$msg_data = json_decode($response, true);
					
					//formato para status 400, 401, 500
					$mensaje = $msg_data['mensaje'];
					$detalles = $msg_data['detalles'];
					
					$status_codes_error = [400, 401];
						
									
					if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Timeout'
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
					}elseif ($http_status_code == 0) {    
						$this->getDescuentoFuncCloudPromoReintento($url, $stringJson);
					}
					else{
						if (in_array($http_status_code, $status_codes_error)) {
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => $detalles[0]
							);

							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						} else if ($http_status_code == 202){
				
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
						}else{
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => 'Error no controlado. Comuníquese con Soporte.'.$http_status_code
							);
							
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						}
					}
					
				}else{
					//$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
					
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => $this->devolverError(2)
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
				}		
			}
		} catch (Exception $e) {
			//$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
			
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Error no controlado. Comuníquese con Soporte.'.$http_status_code
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
		}	
	}

	private function getConfiguracionParamPRISM($opc){
		try {
			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT ACTIVO, VALOR FROM REPORTUSER.TKP_CONFIGURACION_PRISM WHERE NOMBRE_CONFIGURACION = '".$opc."' AND ROWNUM <= 1 " );
			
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

	private function getDocumentoRefConRef(){
		try{
			$sid = $_GET['sid'];
			
			//$jsonResponse = $this->getConfiguracionParamPRISM("HOSTNAME_HQ");
			//$config = json_decode($jsonResponse, true)[0];
			$conn = $this->conectarDBOracleCms('10.30.66.80');

			$stid = oci_parse($conn, "  select CUSTOM0, CUSTOM1, CUSTOM2, CUSTOM3, CUSTOM4, CUSTOM7, TRACKING_NO
			from RPS.DOCUMENT 
			where SID =".$sid."");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "sin campos")), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function getConsumeCloudPromoNoFunc() 
	{  	
		try {
			if ($_SERVER['REQUEST_METHOD'] != "POST") 
			{  
				$this->mostrarRespuesta($this->convertirJson($this->devolverError(1)), 405);  
			}else{
				if (isset($_REQUEST['json'])) 
				{
					$stringJson =$_REQUEST['json'];
					$url =  $_REQUEST['urlConfigurada'] . "/api/v1/cupones/utilizacion/no-funcionario/UY";

					$token = $this->getTokenCupones();
					$tokenJson =json_decode($token, true);
					$access_token = $tokenJson['access_token'];
					$token_type = $tokenJson['token_type'];
					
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
					CURLOPT_POSTFIELDS => $stringJson,
					CURLOPT_HTTPHEADER => [
					"Authorization: $token_type $access_token",
					"Content-Type: application/json",
					],
					]);

					$response = curl_exec($curl);
					$http_status_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

					$err = curl_error($curl);
					curl_close($curl);
					
					$msg_data = json_decode($response, true);
					$mensaje = $msg_data['mensaje'];
					$detalles = $msg_data['detalles'];
					$status_codes_error = [400, 401, 500];
			
					if ($http_status_code == CURLE_OPERATION_TIMEOUTED) {         
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Timeout'
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 						
					}elseif ($http_status_code == 0) {    
						$this->getConsumeCloudPromoReintento($url, $stringJson);
					}
					else{
					
						if (in_array($http_status_code, $status_codes_error)) {
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => $detalles[0]
							);

							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						} else if ($http_status_code == 202){
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($msg_data))), 200); 
						}else{
							$estadoMensaje = array(
								'estado' => 'NOK',
								'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
							);
							
							$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
						}
					}
				}else{
					//$this->mostrarRespuesta($this->convertirJson($this->devolverError(2)), 200);
					
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => $this->devolverError(2)
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200); 
				}		
			}
		} catch (Exception $e) {
			//$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200); 
			
						$estadoMensaje = array(
							'estado' => 'NOK',
							'mensaje' => 'Error no controlado. Comuníquese con Soporte.'
						);
						
						$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => json_encode($estadoMensaje))), 200);
		}	

		
	} 

	private function updateDocItemNF() {
		try {
			$sid = $_GET['sid'];
			$note6 = $_GET['note6'];
			$note7 = $_GET['note7'];
			$doc_sid = $_GET['doc_sid'];
			$monto_dsco_total = $_GET['monto_dsco_total'];
			$porcentaje_dsco_final = $_GET['porcentaje_dsco_final'];
			$ticket = $_GET['ticket'];
			$due_amt = $_GET['due_amt'];
			$commission2_amount = isset($_GET['commission2_amount']) ? $_GET['commission2_amount'] : null;
			$commission3_amount = isset($_GET['commission3_amount']) ? $_GET['commission3_amount'] : null;
			$price = isset($_GET['price']) ? $_GET['price'] : null;
			$amt_flag = $_GET['amt_flag'];
			$tax_amt = $_GET['tax_amt'];
	
			$conn = $this->conectarDBOracle();
			
			$query = "UPDATE rps.DOCUMENT_ITEM SET NOTE7 = '" . $note7 . "'";
			
			if (!is_null($commission2_amount)) {
				$query .= ", COMM2_AMT = '" . $commission2_amount . "'";
			}

			if (!is_null($commission3_amount)) {
				$query .= ", COMM3_AMT = '" . $commission3_amount . "'";
			}

			$query .= " WHERE SID = '" . $sid . "'";

			$stid = oci_parse($conn, $query);
			
			$r = oci_execute($stid);

			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
				return;
			}
			
			$query = "UPDATE rps.DOCUMENT SET  UDF4_FLOAT = " . $monto_dsco_total . " , UDF5_FLOAT = " . $porcentaje_dsco_final . " , NOTES_LOSTDOC = '" . $ticket . "'";
			$query .= " WHERE SID = '" . $doc_sid . "'";

			$stid = oci_parse($conn, $query);
			
			$r = oci_execute($stid);

			
			
			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
				return;
			}
			
			if (oci_num_rows($stid) > 0) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Registro actualizado correctamente")), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "No se realizó actualización")), 200);
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e->getMessage())), 200);
		}
	}

	private function getDatosCuponesNoFunc(){
		try{
			$sid = $_GET['sid'];
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "  select SALE_TOTAL_AMT, NOTES_LOSTDOC, UDF4_FLOAT, UDF5_FLOAT FROM RPS.DOCUMENT where SID like '".$sid."'");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function logCupones() {
		
		try{
			$condition = $_GET['condicion'];
			$tipo = $_GET['tipo'];
			$logDirectory = 'C:/Tekappy/LogsCupones';
			$message = $_GET['msg'];

			// Verificar si la carpeta principal existe, si no, crearla
			if (!file_exists($logDirectory)) {
				mkdir($logDirectory, 0777, true);
			}
		
			// Establecer las rutas para cada condición
			$logFilePath = '';
			
			if($tipo === 'funcionario'){
				if ($condition === 'consultas') {
					$logFilePath = $logDirectory . '/CuponesFuncionario/Consultas';
					if (!file_exists($logFilePath)) {
						mkdir($logFilePath, 0777, true);
					}
					$logFilePath = $logDirectory . '/CuponesFuncionario/Consultas/consultas.log';
					
				} elseif ($condition === 'consumos') {
					// Crear la carpeta si no existe
					$conDiferenciasDir = $logDirectory . '/CuponesFuncionario/Consumos';
					if (!file_exists($conDiferenciasDir)) {
						mkdir($conDiferenciasDir, 0777, true);
					}
					
					// Aquí, dependiendo si se muestra el modal o no, se creará una subcarpeta
					$logFilePath = $conDiferenciasDir . '/consumos.log';	
				}
			}else{
				if ($condition === 'consultas') {
					$logFilePath = $logDirectory . '/CuponesNoFuncionario/Consultas';
					if (!file_exists($logFilePath)) {
						mkdir($logFilePath, 0777, true);
					}
					$logFilePath = $logDirectory . '/CuponesNoFuncionario/Consultas/consultas.log';
					
				} elseif ($condition === 'consumos') {
					// Crear la carpeta si no existe
					$conDiferenciasDir = $logDirectory . '/CuponesNoFuncionario/Consumos';
					if (!file_exists($conDiferenciasDir)) {
						mkdir($conDiferenciasDir, 0777, true);
					}
					
					// Aquí, dependiendo si se muestra el modal o no, se creará una subcarpeta
					$logFilePath = $conDiferenciasDir . '/consumos.log';	
				}
			}

			// Escribir el mensaje de log
			if ($logFilePath !== '') {
				$logMessage = "[" . date("Y-m-d H:i:s") . "] " . $message . "\n";
				
				// Asegurarse de que el archivo se cree si no existe, y luego se le agregue contenido
				file_put_contents($logFilePath, $logMessage, FILE_APPEND);
			}

			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Log ingresado con exito")), 200);
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
		
	}

	private function logVentas(){
		try{
			$logDirectory = 'C:/Tekappy/Logs/WebClient';
	
			// Verificar si la carpeta principal existe, si no, crearla
			if (!file_exists($logDirectory)) {
				mkdir($logDirectory, 0777, true);
			}
	
			// --------------------------------------------------------------
			// Armar la lista de entradas a escribir, sea que venga en formato
			// de lote (nuevo) o en formato simple (viejo, retrocompatibilidad).
			// --------------------------------------------------------------
			$entries = array();
	
			$rawBody = file_get_contents('php://input');
			$bodyJson = ($rawBody !== false && $rawBody !== '') ? json_decode($rawBody, true) : null;
	
			if (is_array($bodyJson) && isset($bodyJson['logs']) && is_array($bodyJson['logs'])) {
				// ---- Modo LOTE ----
				foreach ($bodyJson['logs'] as $logEntry) {
					$entries[] = array(
						'seq'       => isset($logEntry['seq']) ? $logEntry['seq'] : null,
						'ts'        => (isset($logEntry['ts']) && $logEntry['ts'] !== '') ? $logEntry['ts'] : date("Y-m-d H:i:s"),
						'condicion' => isset($logEntry['condicion']) ? $logEntry['condicion'] : '',
						'msg'       => isset($logEntry['msg']) ? $logEntry['msg'] : ''
					);
				}
			} else {
				// ---- Modo SIMPLE (compatibilidad con llamadas antiguas via querystring) ----
				$entries[] = array(
					'seq'       => null,
					'ts'        => date("Y-m-d H:i:s"),
					'condicion' => isset($_GET['condicion']) ? $_GET['condicion'] : '',
					'msg'       => isset($_GET['msg']) ? $_GET['msg'] : ''
				);
			}
	
			// --------------------------------------------------------------
			// Escribir cada entrada, EN ORDEN, en el archivo que corresponda
			// segun su condicion. LOCK_EX evita que dos requests concurrentes
			// entrelacen sus lineas dentro del mismo archivo.
			// --------------------------------------------------------------
			foreach ($entries as $entry) {
				$condicion = $entry['condicion'];
				$logFilePath = '';
	
				if ($condicion === 'venta') {
					$logFilePath = $logDirectory . '/Proceso_pago';
					if (!file_exists($logFilePath)) {
						mkdir($logFilePath, 0777, true);
					}
					$logFilePath = $logDirectory . '/Proceso_pago/proceso_pago.log';
	
				} elseif ($condicion === 'facturacion') {
					$conDiferenciasDir = $logDirectory . '/Facturacion';
					if (!file_exists($conDiferenciasDir)) {
						mkdir($conDiferenciasDir, 0777, true);
					}
					$logFilePath = $conDiferenciasDir . '/facturacion.log';
				}
	
				if ($logFilePath !== '') {
					$seqTag = ($entry['seq'] !== null && $entry['seq'] !== '') ? ' (seq:' . $entry['seq'] . ')' : '';
					$logMessage = "[" . $entry['ts'] . "]" . $seqTag . " " . $entry['msg'] . "\n";
	
					// FILE_APPEND + LOCK_EX: se escribe de forma secuencial y sin
					// entrelazarse con otra escritura concurrente al mismo archivo.
					file_put_contents($logFilePath, $logMessage, FILE_APPEND | LOCK_EX);
				}
			}
	
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Log ingresado con exito")), 200);
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function getSubRazones(){
		try{
			$nombre = "'".$_GET['nombre']."'";
			$conn = $this->conectarDBOracle();
			$stid = oci_parse($conn, "  select NOMBRE_SUB_RAZON
			from REPORTUSER.TKP_SUB_RAZONES 
			where RAZON_DESC like ".$nombre."  AND ACTIVO = 1");
							
			$r = oci_execute($stid);
			
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			$nrows = oci_fetch_all($stid, $res, null, null, OCI_FETCHSTATEMENT_BY_ROW);
			if($nrows  > 0)
			{
				$this->mostrarRespuesta($this->convertirJson($res), 200); 
			}
			else
			{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}


		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function setItemDiscount(){
		try {
			$conn = $this->conectarDBOracle();
			$origin_application =  $_GET["origin_application"];
			$spread = $_GET["spread"];
			$lock_type = $_GET["lock_type"];
			$disc_orig_value = $_GET["disc_orig_value"];
			$prev_price = $_GET["prev_price"];
			$disc_type = $_GET["disc_type"];
			$disc_value = $_GET["disc_value"];
			$disc_reason = $_GET["disc_reason"];
			$disc_source = $_GET["disc_source"];
			$disc_pos = $_GET["disc_pos"];
			$controller_sid = $_GET["controller_sid"];
			$doc_item_sid = $_GET["doc_item_sid"];
			$dsc_promo_name = $_GET["dsc_promo_name"];
			$dsc_promo_group = $_GET["dsc_promo_group"];
			$new_price = $_GET["new_price"];
			$new_disc_perc = $_GET['new_disc_perc'];
			$new_disc_amt = $_GET["new_disc_amt"];

			$stmt = oci_parse($conn, "DELETE FROM RPS.DOCUMENT_ITEM_DISC WHERE DOC_ITEM_SID = :doc_item_sid AND DISC_PROMO_GROUP = :disc_promo_group");
			oci_bind_by_name($stmt, ":doc_item_sid", $doc_item_sid);
			oci_bind_by_name($stmt, ":disc_promo_group", $dsc_promo_group);
			$r = oci_execute($stmt);
			


			$sql = "INSERT INTO RPS.DOCUMENT_ITEM_DISC (
				SID, DISC_ORIG_VALUE, PREV_PRICE, ORIGIN_APPLICATION,
				SPREAD, LOCK_TYPE, DISC_TYPE, DISC_VALUE, DISC_REASON, DISC_SOURCE, DISC_POS, CREATED_BY, CONTROLLER_SID, DOC_ITEM_SID, ROW_VERSION, CREATED_DATETIME, DISC_PROMO_NAME, DISC_PROMO_GROUP, NEW_PRICE, NEW_DISC_PERC, NEW_DISC_AMT 
			  ) VALUES (
				rps.getsid(), :disc_orig_value, :prev_price, :origin_application, :spread, :lock_type,
				:disc_type, :disc_value, :disc_reason, :disc_source, :disc_pos, 'SYSADMIN', :controller_sid, :doc_item_sid, 1, SYSTIMESTAMP, :disc_promo_name, :disc_promo_group, :new_price, :new_disc_perc, :new_disc_amt  
			  )";
			  
			  $stmt = oci_parse($conn, $sql);
			  
			  oci_bind_by_name($stmt, ":disc_orig_value", $disc_orig_value);
			  oci_bind_by_name($stmt, ":prev_price", $prev_price);
			  oci_bind_by_name($stmt, ":origin_application", $origin_application);
			  oci_bind_by_name($stmt, ":spread", $spread);
			  oci_bind_by_name($stmt, ":lock_type", $lock_type);
			  oci_bind_by_name($stmt, ":disc_type", $disc_type);
			  oci_bind_by_name($stmt, ":disc_value", $disc_value);
			  oci_bind_by_name($stmt, ":disc_reason", $disc_reason);
			  oci_bind_by_name($stmt, ":disc_source", $disc_source);
			  oci_bind_by_name($stmt, ":disc_pos", $disc_pos);
			  oci_bind_by_name($stmt, ":controller_sid", $controller_sid);
			  oci_bind_by_name($stmt, ":doc_item_sid", $doc_item_sid);
			  oci_bind_by_name($stmt, ":disc_promo_name", $dsc_promo_name);
			  oci_bind_by_name($stmt, ":disc_promo_group", $dsc_promo_group);
			  oci_bind_by_name($stmt, ":new_disc_perc", $new_disc_perc);
			  oci_bind_by_name($stmt, ":new_price", $new_price);
			  oci_bind_by_name($stmt, ":new_disc_amt", $new_disc_amt);
			  
			$r = oci_execute($stmt);
			
			if (!$r) {
				$e = oci_error($stmt);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}		
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function setItemDiscountPrism(){
		try {
			$input = json_decode(file_get_contents("php://input"), true);
			$descuentos = $input['descuentos'];

			$conn = $this->conectarDBOracle();

			foreach ($descuentos as $d) {
				$stmt = oci_parse($conn, "DELETE FROM RPS.DOCUMENT_ITEM_DISC disc
						WHERE EXISTS (
						SELECT 1
						FROM RPS.DOCUMENT_ITEM item
						WHERE item.SID = disc.DOC_ITEM_SID
						AND item.DOC_SID = ".$d['doc_item_sid']."
						)");
				
				$r = oci_execute($stmt);
			
				$sql = "INSERT INTO RPS.DOCUMENT_ITEM_DISC (
					SID, CONTROLLER_SID, CREATED_BY, CREATED_DATETIME,
					DISC_ORIG_VALUE, DISC_POS, DISC_PROMO_GROUP, DISC_PROMO_NAME,
					DISC_REASON, DISC_SOURCE, DISC_TYPE, DISC_VALUE, DOC_ITEM_SID,
					LOCK_TYPE, MODIFIED_BY, MODIFIED_DATETIME, NEW_DISC_AMT, NEW_DISC_PERC,
					NEW_PRICE, NEW_TAX_PERC, ORIGIN_APPLICATION, POST_DATE,
					PREV_PRICE, ROW_VERSION, SPREAD, SPREAD_DOC_DISC_SID, TENANT_SID
				) VALUES (
					rps.getsid(), :controller_sid, :created_by, TO_TIMESTAMP_TZ(:created_datetime, 'YYYY-MM-DD\"T\"HH24:MI:SS.FF3TZH:TZM'),
					:disc_orig_value, :disc_pos, :disc_promo_group, :disc_promo_name,
					:disc_reason, :disc_source, :disc_type, :disc_value, :doc_item_sid,
					:lock_type, :modified_by, 
					CASE WHEN :modified_datetime IS NULL OR :modified_datetime = '' THEN NULL
						ELSE TO_TIMESTAMP_TZ(:modified_datetime, 'YYYY-MM-DD\"T\"HH24:MI:SS.FF3TZH:TZM') END,
					:new_disc_amt, :new_disc_perc,
					:new_price, :new_tax_perc, :origin_application, NULLIF(:post_date, ''),
					:prev_price, :row_version, :spread, NULLIF(:spread_doc_disc_sid, ''), :tenant_sid
				)";

				$stmt = oci_parse($conn, $sql);

				$spread = isset($d['spread']) ? (int)(bool)$d['spread'] : 0;
				// BIND
			
				oci_bind_by_name($stmt, ":controller_sid", $d['controller_sid']);
				oci_bind_by_name($stmt, ":created_by", $d['created_by']);
				oci_bind_by_name($stmt, ":created_datetime", $d['created_datetime']);
				oci_bind_by_name($stmt, ":disc_orig_value", $d['disc_orig_value']);
				oci_bind_by_name($stmt, ":disc_pos", $d['disc_pos']);
				oci_bind_by_name($stmt, ":disc_promo_group", $d['dsc_promo_group']);
				oci_bind_by_name($stmt, ":disc_promo_name", $d['dsc_promo_name']);
				oci_bind_by_name($stmt, ":disc_reason", $d['disc_reason']);
				oci_bind_by_name($stmt, ":disc_source", $d['disc_source']);
				oci_bind_by_name($stmt, ":disc_type", $d['disc_type']);
				oci_bind_by_name($stmt, ":disc_value", $d['disc_value']);
				oci_bind_by_name($stmt, ":doc_item_sid", $d['doc_item_sid']);
				oci_bind_by_name($stmt, ":lock_type", $d['lock_type']);
				oci_bind_by_name($stmt, ":modified_by", $d['modified_by']);
				oci_bind_by_name($stmt, ":modified_datetime", $d['modified_datetime']);
				oci_bind_by_name($stmt, ":new_disc_amt", $d['new_disc_amt']);
				oci_bind_by_name($stmt, ":new_disc_perc", $d['new_disc_perc']);
				oci_bind_by_name($stmt, ":new_price", $d['new_price']);
				oci_bind_by_name($stmt, ":new_tax_perc", $d['new_tax_perc']);
				oci_bind_by_name($stmt, ":origin_application", $d['origin_application']);
				oci_bind_by_name($stmt, ":post_date", $d['post_date']);
				oci_bind_by_name($stmt, ":prev_price", $d['prev_price']);
				oci_bind_by_name($stmt, ":row_version", $d['row_version']);
				oci_bind_by_name($stmt, ":spread", $spread);
				oci_bind_by_name($stmt, ":spread_doc_disc_sid", $d['spread_doc_disc_sid']);
				oci_bind_by_name($stmt, ":tenant_sid", $d['tenant_sid']);

				$r = oci_execute($stmt);
				if (!$r) {
					$e = oci_error($stmt);
					$this->mostrarRespuesta($this->convertirJson([
						'estado' => "error", 
						"msg" => $e['message'],
						"detalle" => $e
					]), 200);
					return;
				}
			}

			$this->mostrarRespuesta($this->convertirJson(['estado' => "ok", "msg" => "Todos los descuentos insertados"]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(['estado' => "error", "msg" => "error interno"]), 200);
		}
	}

	private function setItemDiscountPrismFunc(){
        try {
            $this->escribe_log("InsertarDescuento", "inicio nueva consulta");
 
            $input = json_decode(file_get_contents("php://input"), true);
            $descuentos = $input['descuentos'];
            $sid = $input['sid'];
 
            $this->escribe_log("InsertarDescuento", "input recibido: " . json_encode($input));
 
            $prev_pos = count($descuentos);
            $ultima_pos = count($descuentos) + 1 ;
 
            $this->escribe_log("InsertarDescuento", "cantidad de descuentos a insertar: " . count($descuentos) . " | prev_pos: $prev_pos | ultima_pos: $ultima_pos");
 
            $conn = $this->conectarDBOracle();
            $this->escribe_log("InsertarDescuento", "conexion a Oracle establecida");
 
            $contador = 0;
            foreach ($descuentos as $d) {
 
                $contador++;
                $this->escribe_log("InsertarDescuento", "procesando descuento #$contador: " . json_encode($d));
 
                // Normalizar campos que pueden venir vacíos ('') desde el JSON pero son numéricos/fecha en Oracle
                $post_date = (isset($d['post_date']) && $d['post_date'] !== '') ? $d['post_date'] : null;
                $spread_doc_disc_sid = (isset($d['spread_doc_disc_sid']) && $d['spread_doc_disc_sid'] !== '') ? $d['spread_doc_disc_sid'] : null;
                $modified_datetime = (isset($d['modified_datetime']) && $d['modified_datetime'] !== '') ? $d['modified_datetime'] : null;
 
                $this->escribe_log("InsertarDescuento", "normalizado | post_date: " . var_export($post_date, true) . " | spread_doc_disc_sid: " . var_export($spread_doc_disc_sid, true) . " | modified_datetime: " . var_export($modified_datetime, true));
 
                $sql = "INSERT INTO RPS.DOCUMENT_ITEM_DISC (
                    SID, CONTROLLER_SID, CREATED_BY, CREATED_DATETIME,
                    DISC_ORIG_VALUE, DISC_POS, DISC_PROMO_GROUP, DISC_PROMO_NAME,
                    DISC_REASON, DISC_SOURCE, DISC_TYPE, DISC_VALUE, DOC_ITEM_SID,
                    LOCK_TYPE, MODIFIED_BY, MODIFIED_DATETIME, NEW_DISC_AMT, NEW_DISC_PERC,
                    NEW_PRICE, NEW_TAX_PERC, ORIGIN_APPLICATION, POST_DATE,
                    PREV_PRICE, ROW_VERSION, SPREAD, SPREAD_DOC_DISC_SID, TENANT_SID
                ) VALUES (
                    rps.getsid(), :controller_sid, :created_by, TO_TIMESTAMP_TZ(:created_datetime, 'YYYY-MM-DD\"T\"HH24:MI:SS.FF3TZH:TZM'),
                    :disc_orig_value, :disc_pos, :disc_promo_group, :disc_promo_name,
                    :disc_reason, :disc_source, :disc_type, :disc_value, :doc_item_sid,
                    :lock_type, :modified_by,
                    CASE WHEN :modified_datetime IS NULL THEN NULL
                        ELSE TO_TIMESTAMP_TZ(:modified_datetime, 'YYYY-MM-DD\"T\"HH24:MI:SS.FF3TZH:TZM') END,
                    :new_disc_amt, :new_disc_perc,
                    :new_price, :new_tax_perc, :origin_application, :post_date,
                    :prev_price, :row_version, :spread, :spread_doc_disc_sid, :tenant_sid
                )";
 
                $stmt = oci_parse($conn, $sql);
 
                $spread = isset($d['spread']) ? (int)(bool)$d['spread'] : 0;
                // BIND
 
                oci_bind_by_name($stmt, ":controller_sid", $d['controller_sid']);
                oci_bind_by_name($stmt, ":created_by", $d['created_by']);
                oci_bind_by_name($stmt, ":created_datetime", $d['created_datetime']);
                oci_bind_by_name($stmt, ":disc_orig_value", $d['disc_orig_value']);
                oci_bind_by_name($stmt, ":disc_pos", $d['disc_pos']);
                oci_bind_by_name($stmt, ":disc_promo_group", $d['disc_promo_group']);
                oci_bind_by_name($stmt, ":disc_promo_name", $d['disc_promo_name']);
                oci_bind_by_name($stmt, ":disc_reason", $d['disc_reason']);
                oci_bind_by_name($stmt, ":disc_source", $d['disc_source']);
                oci_bind_by_name($stmt, ":disc_type", $d['disc_type']);
                oci_bind_by_name($stmt, ":disc_value", $d['disc_value']);
                oci_bind_by_name($stmt, ":doc_item_sid", $d['doc_item_sid']);
                oci_bind_by_name($stmt, ":lock_type", $d['lock_type']);
                oci_bind_by_name($stmt, ":modified_by", $d['modified_by']);
                oci_bind_by_name($stmt, ":modified_datetime", $modified_datetime);
                oci_bind_by_name($stmt, ":new_disc_amt", $d['new_disc_amt']);
                oci_bind_by_name($stmt, ":new_disc_perc", $d['new_disc_perc']);
                oci_bind_by_name($stmt, ":new_price", $d['new_price']);
                oci_bind_by_name($stmt, ":new_tax_perc", $d['new_tax_perc']);
                oci_bind_by_name($stmt, ":origin_application", $d['origin_application']);
                oci_bind_by_name($stmt, ":post_date", $post_date);
                oci_bind_by_name($stmt, ":prev_price", $d['prev_price']);
                oci_bind_by_name($stmt, ":row_version", $d['row_version']);
                oci_bind_by_name($stmt, ":spread", $spread);
                oci_bind_by_name($stmt, ":spread_doc_disc_sid", $spread_doc_disc_sid);
                oci_bind_by_name($stmt, ":tenant_sid", $d['tenant_sid']);
 
                $sql_log = strtr($sql, [
                    ":controller_sid"      => "'" . ($d['controller_sid'] ?? '') . "'",
                    ":created_by"           => "'" . ($d['created_by'] ?? '') . "'",
                    ":created_datetime"     => "'" . ($d['created_datetime'] ?? '') . "'",
                    ":disc_orig_value"      => $d['disc_orig_value'] ?? 'NULL',
                    ":disc_pos"             => $d['disc_pos'] ?? 'NULL',
                    ":disc_promo_group"     => "'" . ($d['disc_promo_group'] ?? '') . "'",
                    ":disc_promo_name"      => "'" . ($d['disc_promo_name'] ?? '') . "'",
                    ":disc_reason"          => "'" . ($d['disc_reason'] ?? '') . "'",
                    ":disc_source"          => $d['disc_source'] ?? 'NULL',
                    ":disc_type"            => $d['disc_type'] ?? 'NULL',
                    ":disc_value"           => $d['disc_value'] ?? 'NULL',
                    ":doc_item_sid"         => "'" . ($d['doc_item_sid'] ?? '') . "'",
                    ":lock_type"            => $d['lock_type'] ?? 'NULL',
                    ":modified_by"          => "'" . ($d['modified_by'] ?? '') . "'",
                    ":modified_datetime"    => $modified_datetime === null ? 'NULL' : "'" . $modified_datetime . "'",
                    ":new_disc_amt"         => $d['new_disc_amt'] ?? 'NULL',
                    ":new_disc_perc"        => $d['new_disc_perc'] ?? 'NULL',
                    ":new_price"            => $d['new_price'] ?? 'NULL',
                    ":new_tax_perc"         => $d['new_tax_perc'] ?? 'NULL',
                    ":origin_application"   => "'" . ($d['origin_application'] ?? '') . "'",
                    ":post_date"            => $post_date === null ? 'NULL' : "'" . $post_date . "'",
                    ":prev_price"           => $d['prev_price'] ?? 'NULL',
                    ":row_version"          => $d['row_version'] ?? 'NULL',
                    ":spread"               => $spread,
                    ":spread_doc_disc_sid"  => $spread_doc_disc_sid === null ? 'NULL' : "'" . $spread_doc_disc_sid . "'",
                    ":tenant_sid"           => "'" . ($d['tenant_sid'] ?? '') . "'",
                ]);
 
                $this->escribe_log("InsertarDescuento", "QUERY INSERT #$contador: " . $sql_log);
 
                $this->escribe_log("InsertarDescuento", "ejecutando INSERT para doc_item_sid: " . $d['doc_item_sid']);
 
                $r = oci_execute($stmt);
                if (!$r) {
                    $e = oci_error($stmt);
                    $this->escribe_log("InsertarDescuento", "ERROR en INSERT descuento #$contador: " . json_encode($e));
                    $this->mostrarRespuesta($this->convertirJson([
                        'estado' => "error",
                        "msg" => $e['message'],
                        "detalle" => $e
                    ]), 200);
                    return;
                }
 
                $this->escribe_log("InsertarDescuento", "INSERT descuento #$contador exitoso");
            }
 
            $this->escribe_log("InsertarDescuento", "todos los inserts finalizados, iniciando UPDATE de DISC_POS con ultima_pos=$ultima_pos para sid=$sid");
 
            $sql = "UPDATE RPS.DOCUMENT_ITEM_DISC SET DISC_POS = :ultima_pos  WHERE DISC_REASON = 'DCTOFUNCIONARIO'
                AND DOC_ITEM_SID IN (
                SELECT SID FROM RPS.DOCUMENT_ITEM WHERE DOC_SID = :sid )
                ";
 
            $stmt = oci_parse($conn, $sql);
 
            oci_bind_by_name($stmt, ":ultima_pos", $ultima_pos);
            oci_bind_by_name($stmt, ":sid", $sid);
 
            $r = oci_execute($stmt);
            if (!$r) {
                $e = oci_error($stmt);
                $this->escribe_log("InsertarDescuento", "ERROR en UPDATE DISC_POS: " . json_encode($e));
                $this->mostrarRespuesta($this->convertirJson([
                    'estado' => "error",
                    "msg" => $e['message'],
                    "detalle" => $e
                ]), 200);
                return;
            }
 
            $this->escribe_log("InsertarDescuento", "UPDATE DISC_POS exitoso, iniciando UPDATE de PREV_PRICE / NEW_DISC_AMT");
 
            $sql = "UPDATE RPS.DOCUMENT_ITEM_DISC d
				SET
					d.PREV_PRICE = CASE
						WHEN (
							SELECT d2.NEW_PRICE
							FROM RPS.DOCUMENT_ITEM_DISC d2
							WHERE d2.DOC_ITEM_SID = d.DOC_ITEM_SID
							AND d2.DISC_REASON <> 'DCTOFUNCIONARIO'
							AND d2.DISC_POS = (
								SELECT MAX(d3.DISC_POS)
								FROM RPS.DOCUMENT_ITEM_DISC d3
								WHERE d3.DOC_ITEM_SID = d.DOC_ITEM_SID
									AND d3.DISC_REASON <> 'DCTOFUNCIONARIO'
							)
						) IS NOT NULL
						THEN (
							SELECT d2.NEW_PRICE
							FROM RPS.DOCUMENT_ITEM_DISC d2
							WHERE d2.DOC_ITEM_SID = d.DOC_ITEM_SID
							AND d2.DISC_REASON <> 'DCTOFUNCIONARIO'
							AND d2.DISC_POS = (
								SELECT MAX(d3.DISC_POS)
								FROM RPS.DOCUMENT_ITEM_DISC d3
								WHERE d3.DOC_ITEM_SID = d.DOC_ITEM_SID
									AND d3.DISC_REASON <> 'DCTOFUNCIONARIO'
							)
						)
						ELSE d.PREV_PRICE
					END,

					d.NEW_DISC_AMT = CASE
						WHEN (
							SELECT d2.NEW_PRICE
							FROM RPS.DOCUMENT_ITEM_DISC d2
							WHERE d2.DOC_ITEM_SID = d.DOC_ITEM_SID
							AND d2.DISC_REASON <> 'DCTOFUNCIONARIO'
							AND d2.DISC_POS = (
								SELECT MAX(d3.DISC_POS)
								FROM RPS.DOCUMENT_ITEM_DISC d3
								WHERE d3.DOC_ITEM_SID = d.DOC_ITEM_SID
									AND d3.DISC_REASON <> 'DCTOFUNCIONARIO'
							)
						) IS NOT NULL
						THEN (
							SELECT d2.NEW_PRICE
							FROM RPS.DOCUMENT_ITEM_DISC d2
							WHERE d2.DOC_ITEM_SID = d.DOC_ITEM_SID
							AND d2.DISC_REASON <> 'DCTOFUNCIONARIO'
							AND d2.DISC_POS = (
								SELECT MAX(d3.DISC_POS)
								FROM RPS.DOCUMENT_ITEM_DISC d3
								WHERE d3.DOC_ITEM_SID = d.DOC_ITEM_SID
									AND d3.DISC_REASON <> 'DCTOFUNCIONARIO'
							)
						) - d.NEW_PRICE
						ELSE d.NEW_DISC_AMT
					END

				WHERE d.DISC_REASON = 'DCTOFUNCIONARIO'
				AND d.DOC_ITEM_SID IN (
					SELECT SID
					FROM RPS.DOCUMENT_ITEM
					WHERE DOC_SID = :sid
				)";

            $stmt = oci_parse($conn, $sql);
 
            oci_bind_by_name($stmt, ":ultima_pos", $ultima_pos);
            oci_bind_by_name($stmt, ":sid", $sid);
 
            $r = oci_execute($stmt);
            if (!$r) {
                $e = oci_error($stmt);
                $this->escribe_log("InsertarDescuento", "ERROR en UPDATE PREV_PRICE/NEW_DISC_AMT: " . json_encode($e));
                $this->mostrarRespuesta($this->convertirJson([
                    'estado' => "error",
                    "msg" => $e['message'],
                    "detalle" => $e
                ]), 200);
                return;
            }
 
            $this->escribe_log("InsertarDescuento", "UPDATE PREV_PRICE/NEW_DISC_AMT exitoso. Proceso completado correctamente para sid=$sid");
 
            $this->mostrarRespuesta($this->convertirJson(['estado' => "ok", "msg" => "Todos los descuentos insertados"]), 200);
 
        } catch (Exception $e) {
            $this->escribe_log("InsertarDescuento", "EXCEPCION capturada: " . $e->getMessage());
            $this->mostrarRespuesta($this->convertirJson(['estado' => "error", "msg" => "error interno"]), 200);
        }
    }



	private function setTipoConsumoNF(){
		try {
			$conn = $this->conectarDBOracle();
			$tipo =  $_GET["tipo"];
			$sid = $_GET["sid"];
			

			$sql = "UPDATE RPS.DOCUMENT_ITEM_DISC SET TMP_DATA = :tipo WHERE UPPER(DISC_PROMO_GROUP) IN (SELECT tcp.VALOR FROM
				REPORTUSER.TKP_CONFIGURACION_PRISM tcp
				WHERE tcp.NOMBRE_CONFIGURACION ='TIPO_DESC_CNF' AND ACTIVO = 1) 
			 	AND DOC_ITEM_SID IN ( 
				SELECT SID FROM RPS.DOCUMENT_ITEM WHERE DOC_SID = :sid )
				";
			  
			  $stmt = oci_parse($conn, $sql);
			  
			  oci_bind_by_name($stmt, ":tipo", $tipo);
			  oci_bind_by_name($stmt, ":sid", $sid);
			  
			  
			$r = oci_execute($stmt);
			
			if (!$r) {
				$e = oci_error($stmt);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
			}
			else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => $response)), 200); 		
			}		
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function getCuponesNCNF(){
		try {
			$conn = $this->conectarDBOracle();
			$sid = $_GET["sid"];
			$cupon = $_GET["cupon"];
			$alu = $_GET["alu"];

			$sql = "SELECT 
				di.sid AS doc_item_sid,
				di.qty,
			FROM rps.document_item di
			WHERE di.doc_sid = :sid AND di.alu = :alu";
			  
			$stmt = oci_parse($conn, $sql);

			oci_bind_by_name($stmt, ":sid", $sid);
			oci_bind_by_name($stmt, ":alu", $alu);
			  		  
			$r = oci_execute($stmt);
			
			if (!$r) {
				$e = oci_error($stmt);
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				return;
			}
	
			// Recorrer los resultados
			$data = array();
			while ($row = oci_fetch_assoc($stmt)) {
				$data[] = $row;
			}
	
			// Devolver datos en formato JSON
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "data" => $data)), 200);
		
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}


	private function getCuponesVentaNF(){
		try {
			$conn = $this->conectarDBOracle();
			$sid = $_GET["sid"];

			$sql = "SELECT 
					alu,
					CUPON,
					DISC_POS,
					DISC_VALUE,
					PREV_PRICE,
					NEW_PRICE,
					NEW_DISC_PERC,
					vta - dev AS qty_finalizados
				FROM (
					SELECT
						di.alu AS alu,
						did.DISC_PROMO_NAME AS CUPON,
						did.DISC_POS,
						did.DISC_VALUE,
						did.PREV_PRICE,
						did.NEW_PRICE,
						did.NEW_DISC_PERC,		
						CASE
							WHEN did.TMP_DATA = 'VTA' THEN SUM(di.qty)
							ELSE 0
						END AS vta,
						CASE
							WHEN did.TMP_DATA = 'DEV' THEN SUM(di.qty)
							ELSE 0
						END AS dev
					FROM rps.DOCUMENT_ITEM_DISC did
					JOIN rps.DOCUMENT_ITEM di ON did.doc_item_sid = di.sid
					JOIN rps.DOCUMENT d ON di.doc_sid = d.sid
					WHERE UPPER(did.DISC_PROMO_GROUP) IN (SELECT tcp.VALOR FROM
						REPORTUSER.TKP_CONFIGURACION_PRISM tcp
						WHERE tcp.NOMBRE_CONFIGURACION ='TIPO_DESC_CNF' AND ACTIVO = 1)  
					AND d.status = 4
					AND d.sid = :sid
					GROUP BY 
						di.alu,
						did.DISC_PROMO_NAME,
						did.TMP_DATA,
						did.DISC_POS,
						did.DISC_VALUE,
						did.PREV_PRICE,
						did.NEW_PRICE,
						did.NEW_DISC_PERC
				)";
			  
			$stmt = oci_parse($conn, $sql);

			oci_bind_by_name($stmt, ":sid", $sid);
			  		  
			$r = oci_execute($stmt);
			
			if (!$r) {
				$e = oci_error($stmt);
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 	
				return;
			}
	
			// Recorrer los resultados
			$data = array();
			while ($row = oci_fetch_assoc($stmt)) {
				$data[] = $row;
			}
	
			// Devolver datos en formato JSON
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "data" => $data)), 200);
		
			
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function deleteDescuentoManual(){
		try {

			$conn = $this->conectarDBOracle();
			$doc_sid = $_GET['doc_sid'];

			$stmt = oci_parse($conn, "DELETE FROM RPS.DOCUMENT_ITEM_DISC WHERE DOC_ITEM_SID IN (SELECT SID FROM RPS.DOCUMENT_ITEM WHERE DOC_SID = ".$doc_sid.") AND UPPER(DISC_REASON) = 'PUT_MANUAL_ITEM'");
			$r = oci_execute($stmt);
			
			$this->mostrarRespuesta($this->convertirJson(['estado' => "ok", "msg" => "Todos los descuentos insertados"]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(['estado' => "error", "msg" => "error interno"]), 200);
		}
	}

	private function updateFact(){
		try{
			if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{
				$customer_field = $_GET['customer_field'];
				$udf_clob1 = $_GET['udf_clob1'];
				$custom0 = $_GET['custom0'];
				$custom1 = $_GET['custom1'];
				$custom2 = $_GET['custom2'];
				$custom3 = $_GET['custom3'];
				$custom7 = $_GET['custom7'];
				$tracking_no = $_GET['tracking_no'];
				$fiscal_doc_no = $_GET['fiscal_doc_no'];
				$sid = $_GET['sid'];
				$version_wc = $_GET['version_wc'];

				$conn = $this->conectarDBOracle();
				
				$stid = oci_parse($conn, "UPDATE RPS.DOCUMENT
				SET CUSTOM0 = '$custom0',
					CUSTOM1 = '$custom1',
					CUSTOM2 = '$custom2',
					CUSTOM3 = '$custom3',
					CUSTOM5 = '$fiscal_doc_no',
					CUSTOM7 = '$custom7',
					UDF_CLOB = '$udf_clob1',
					CUST_FIELD = '$customer_field',
					CREATED_DATETIME = SYSDATE,
					POST_DATE = SYSDATE,
					COMMENT2 = 'RP',
					TRACKING_NO = '$tracking_no',
					FISCAL_DOC_NO = '$fiscal_doc_no',
					UDF3_FLOAT = $version_wc  
				WHERE SID = '$sid' 
				");
			}
			$r = oci_execute($stid);
			if (!$r) {
			
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200);
			}
			
		}catch(Exception $e){
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}
	}

	private function updateNcFact(){
		try{
			if ($_SERVER['REQUEST_METHOD'] != "POST")
            {  
                return $this->convertirJson($this->devolverError(1));  
            }else{
				$doc_ref = $_GET['doc_ref'];
				$fecha_ref = $_GET['fecha_ref'];
				$sid = $_GET['sid'];

				$conn = $this->conectarDBOracle();
				$stid = oci_parse($conn, "UPDATE RPS.DOCUMENT
				SET CUSTOM5 = '$doc_ref',
					CUSTOM7 = '$fecha_ref'
				WHERE SID = '$sid' 
				");
					
			}
			$r = oci_execute($stid);
			if (!$r) {
			
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Proceso ejecutado exitosamente")), 200);
			}
			
		}catch(Exception $e){
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}

		
	}

	private function deleteDocItemComm() {
		try {
			$sid = $_GET['sid'];
	
			$conn = $this->conectarDBOracle();
			
			$query = "UPDATE rps.DOCUMENT_ITEM SET NOTE5 = NULL";
			
			$query .= ", COMM4_AMT = NULL";
		
			$query .= ", COMM5_AMT = NULL";

			$query .= " WHERE DOC_SID = '" . $sid . "'";

			$stid = oci_parse($conn, $query);
			
			$r = oci_execute($stid);
			
			
			if (!$r) {
				$e = oci_error($stid);
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
				return;
			}
			
			if (oci_num_rows($stid) > 0) {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "Registro actualizado correctamente")), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "ok", "msg" => "No se realizó actualización")), 200);
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e->getMessage())), 200);
		}
	}

	private function deleteDescuentoCupons() {
		try {
			$conn = $this->conectarDBOracle();

			// Leer datos desde el cuerpo JSON
			$input = json_decode(file_get_contents("php://input"), true);
			$doc_sid =  $_GET['doc_sid'];
			$grupos = isset($input["grupos"]) && is_array($input["grupos"]) ? $input["grupos"] : [];

			// Validar doc_sid
			if ($doc_sid <= 0) {
				throw new Exception("doc_sid inválido");
			}

			// Armar lista de grupos
			$grupoStr = "";
			if (!empty($grupos)) {
				$gruposUpper = array_map('strtoupper', $grupos);
				$gruposEscaped = array_map(function($val) {
					return "'" . addslashes($val) . "'";
				}, $gruposUpper);
				$grupoStr = implode(",", $gruposEscaped);
			}

			// Construir la consulta con lógica agrupada correctamente
			$query = "
				DELETE FROM RPS.DOCUMENT_ITEM_DISC 
				WHERE DOC_ITEM_SID IN (
					SELECT SID FROM RPS.DOCUMENT_ITEM WHERE DOC_SID = :doc_sid
				)
				AND (
					UPPER(DISC_REASON) IN ('PUT_MANUAL_ITEM', 'DCTOFUNCIONARIO')
					" . (!empty($grupoStr) ? "OR UPPER(DISC_PROMO_GROUP) IN ($grupoStr)" : "") . "
				)
			";

			$stmt = oci_parse($conn, $query);
			oci_bind_by_name($stmt, ":doc_sid", $doc_sid);

			$r = oci_execute($stmt);

			if (!$r) {
				$e = oci_error($stmt);
				throw new Exception($e["message"]);
			}

			$this->mostrarRespuesta($this->convertirJson([
				'estado' => "ok",
				"msg" => "Descuentos eliminados correctamente"
			]), 200);

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => "error",
				"msg" => "Error: " . $e->getMessage()
			]), 500);
		}
	}

	private function compararTotalesDocumento() {
		try {
			$conn = $this->conectarDBOracle();
			$doc_sid = $_GET['doc_sid'];

			$query = "
				SELECT 
					d.sid,
					d.transaction_total_amt,
					d.transaction_total_tax_amt,
					d.sale_subtotal,
					NVL(it.total_price, 0) AS total_price,
					NVL(it.total_tax, 0) AS total_tax,
					ROUND(NVL(it.total_price, 0) - d.transaction_total_amt, 2) AS diff_total_amt,
					ROUND(NVL(it.total_tax, 0) - d.transaction_total_tax_amt, 2) AS diff_total_tax_amt
				FROM rps.document d
				LEFT JOIN (
					SELECT 
						doc_sid,
						ROUND(SUM(price * qty), 2) AS total_price,
						ROUND(SUM(tax_amt * qty), 2) AS total_tax
					FROM rps.document_item
					WHERE doc_sid = :doc_sid
					GROUP BY doc_sid
				) it ON it.doc_sid = d.sid
				WHERE d.sid = :doc_sid
			";

			$stmt = oci_parse($conn, $query);
			oci_bind_by_name($stmt, ":doc_sid", $doc_sid);
			oci_execute($stmt);

			$result = oci_fetch_assoc($stmt);

			if ($result) {
				// Evaluar si hay diferencias
				$hayDiferencias = ($result['DIFF_TOTAL_AMT'] != 0 || $result['DIFF_TOTAL_TAX_AMT'] != 0);

				// Retornar respuesta con bandera de diferencias
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'ok',
					'diferencias' => $hayDiferencias,
					'datos' => $result
				]), 200);
			} else {
				$this->mostrarRespuesta($this->convertirJson([
					'estado' => 'error',
					'msg' => 'No se encontró el documento.'
				]), 404);
			}

		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson([
				'estado' => 'error',
				'msg' => 'Error interno'
			]), 500);
		}
	}

	private function getEmpleadoEmail(){
		try {
			//Obtiene configuracion a consultar
			$sid = $_GET['sid'];

			$conn = $this->conectarDBOracle();
			
			$stid = oci_parse($conn, "SELECT email_address FROM rps.customer_email WHERE cust_sid IN 
				(SELECT cust_sid FROM rps.EMPLOYEE WHERE sid = '".$sid."')");
			
			$r = oci_execute($stid);
			if (!$r) {
				$e = oci_error($stid);  // Para errores de oci_execute, pase el gestor de sentencia
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200);
			}
			$result =array();        
			while($row =oci_fetch_assoc($stid)) {
				$result[] = $row; 
			}

			if(count($result) > 0){
				$this->mostrarRespuesta($this->convertirJson($result),200);
			}else{
				$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => $e['message'])), 200); 
			}
			
		} catch (Exception $e) {
			$this->mostrarRespuesta($this->convertirJson(array('estado' => "error", "msg" => "error")), 200);
		}		
	}


}  


$api = new Api();
$api->procesarLLamada();  

?>